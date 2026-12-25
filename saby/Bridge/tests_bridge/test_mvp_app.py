"""Control API of the Mac bridge (mvp_app.py) — Architecture 4.4, NFR-05, TD-1, TD-3.

Run from the repository root:  python -m unittest discover -s tests_bridge -t .
"""
import os
import sys
import tempfile
import unittest
from pathlib import Path
from unittest import mock

ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT))

import mvp_app  # noqa: E402


class FakeAnalyzer:
    def __init__(self, score):
        self.score = score
        self.calls = 0

    def analyze(self, pcm):
        self.calls += 1
        abnormal = self.score >= 0.5
        return {"binary": "abnormal" if abnormal else "normal", "verdict": "abnormal" if abnormal else "normal",
                "label": "x", "abnormal": abnormal, "confidence": max(self.score, 1 - self.score), "score": self.score}


class ControlApiTest(unittest.TestCase):
    def setUp(self):
        mvp_app.app.testing = True
        self.client = mvp_app.app.test_client()
        mvp_app.state.update(recording=False, recording_started=None, monitor_enabled=False, capture_mode="test", last_seen=None)
        mvp_app.capture.clear()

    def test_status_reports_offline_without_packets(self):
        response = self.client.get("/api/status")
        self.assertEqual(200, response.status_code)
        body = response.get_json()
        self.assertFalse(body["online"])
        self.assertEqual(0, body["recording_progress"])
        self.assertNotIn("last_recording", body)

    def test_no_cors_headers_are_sent(self):
        response = self.client.get("/api/status", headers={"Origin": "http://evil.example"})
        self.assertNotIn("Access-Control-Allow-Origin", response.headers)

    def test_endpoints_outside_the_contract_are_gone(self):
        # served stored audio (NFR-05) or device secrets (AP password, pairing token)
        for method, url in [("get", "/api/events"), ("get", "/api/devices"), ("get", "/events/test.wav"),
                            ("post", "/api/events/test.wav/analyze")]:
            response = getattr(self.client, method)(url, json={})
            self.assertEqual(404, response.status_code, url)

    def test_commands_must_be_json(self):
        for url in ["/api/test/start", "/api/test/stop", "/api/monitor", "/api/device/wifi", "/api/device/provision"]:
            response = self.client.post(url, data="enabled=1", content_type="application/x-www-form-urlencoded")
            self.assertEqual(415, response.status_code, url)
            response = self.client.post(url, data="x", content_type="text/plain")
            self.assertEqual(415, response.status_code, url)

    def test_monitor_toggle(self):
        response = self.client.post("/api/monitor", json={"enabled": True})
        self.assertEqual(200, response.status_code)
        self.assertTrue(mvp_app.state["monitor_enabled"])
        mvp_app.state.update(recording=True, capture_mode="monitor")
        self.client.post("/api/monitor", json={"enabled": False})
        self.assertFalse(mvp_app.state["monitor_enabled"])
        self.assertFalse(mvp_app.state["recording"])

    def test_wifi_rejects_separators_and_short_passwords(self):
        for payload in [{"ssid": "", "password": "long-enough"}, {"ssid": "Home|x", "password": "long-enough"},
                        {"ssid": "Home", "password": "short"}, {"ssid": "Home", "password": "a|bcdefgh"},
                        {"ssid": "Home\nWIFI_RESET", "password": "long-enough"}, {"ssid": "Home", "password": "long-enough\nX"}]:
            response = self.client.post("/api/device/wifi", json=payload)
            self.assertEqual(422, response.status_code, payload)

    def test_wifi_without_usb_reports_409(self):
        with mock.patch.object(mvp_app, "usb_port", return_value=None):
            response = self.client.post("/api/device/wifi", json={"ssid": "Home", "password": "long-enough"})
        self.assertEqual(409, response.status_code)
        self.assertFalse(response.get_json()["ok"])

    def test_test_start_waits_for_wifi_stream_and_stop_clears_it(self):
        with mock.patch.object(mvp_app, "usb_port", return_value=None):
            response = self.client.post("/api/test/start", json={})
        self.assertTrue(response.get_json()["waiting_for_device"])
        self.assertTrue(mvp_app.state["recording"])
        response = self.client.post("/api/test/stop", json={})
        self.assertEqual({"ok": True}, response.get_json())
        self.assertFalse(mvp_app.state["recording"])


class NoAudioIsKeptTest(unittest.TestCase):
    """NFR-05 / ADR-006, resolving TD-1: neither monitoring nor test mode writes audio."""

    def setUp(self):
        self.forwarded = []
        mock.patch.object(mvp_app, "saby_post", lambda path, payload: self.forwarded.append((path, payload))).start()
        self.addCleanup(mock.patch.stopall)

    def _files(self, directory):
        return sorted(p.name for p in Path(directory).rglob("*"))

    def test_classify_clip_writes_nothing_and_forwards_the_result(self):
        mvp_app.analyzer = FakeAnalyzer(0.9)
        with tempfile.TemporaryDirectory() as tmp:
            cwd = os.getcwd()
            os.chdir(tmp)
            try:
                before_root = self._files(ROOT / "events") if (ROOT / "events").exists() else []
                result = mvp_app.classify_clip(b"\x00\x00" * 80_000)
                self.assertEqual([], self._files(tmp))
                after_root = self._files(ROOT / "events") if (ROOT / "events").exists() else []
                self.assertEqual(before_root, after_root)
            finally:
                os.chdir(cwd)
        self.assertTrue(result["abnormal"])
        self.assertEqual("/api/v1/device/classifications", self.forwarded[0][0])

    def test_forwarded_confidence_is_that_of_the_predicted_class(self):
        cases = (("abnormal", "abnormal", 0.9), ("normal", "normal", 0.8), ("normal", "noise", 0.95), ("normal", "invalid", 1.0))
        for binary, verdict, confidence in cases:
            mvp_app.forward_classification({"binary": binary, "verdict": verdict, "confidence": confidence})
        sent = [payload for _, payload in self.forwarded]
        # FR-06: the label is always binary; the model's own verdict travels alongside
        self.assertEqual([(b, c, v) for b, v, c in cases], [(p["label"], p["confidence"], p["verdict"]) for p in sent])
        self.assertEqual(5, sent[0]["clip_seconds"])
        self.assertLessEqual(sent[0]["clip_seconds"], 5)

    def test_receiver_path_has_no_file_writes(self):
        source = (ROOT / "mvp_app.py").read_text(encoding="utf-8")
        self.assertNotIn("wave.open", source)
        self.assertNotIn(".wav", source)
        self.assertNotIn("analysis.json", source)


class BindingTest(unittest.TestCase):
    def test_control_api_defaults_to_loopback(self):
        source = (ROOT / "mvp_app.py").read_text(encoding="utf-8")
        self.assertIn('"--http-host", default="127.0.0.1"', source)
        self.assertIn("app.run(args.http_host", source)
        self.assertNotIn('app.run("0.0.0.0"', source)


if __name__ == "__main__":
    unittest.main()
