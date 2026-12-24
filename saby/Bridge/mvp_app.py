#!/usr/bin/env python3
import argparse
import json
import os
import secrets
import socket
import struct
import threading
import time
import urllib.error
import urllib.request
from datetime import datetime, timezone
from pathlib import Path

try:  # pyserial: one serial API for macOS (/dev/cu.usbmodem*) and Windows (COMn)
    import serial
    from serial.tools import list_ports
except ImportError:  # pragma: no cover - lets the module be imported for tests without it
    serial = None
    list_ports = None

from flask import Flask, jsonify, request

try:
    from cnn_inference import Analyzer
except ImportError:  # pragma: no cover - torch missing: the bridge reports "model unavailable"
    Analyzer = None

ROOT = Path(__file__).resolve().parent
DEVICES_FILE = ROOT / "devices.json"
SAMPLE_RATE = 16_000
RECORD_SECONDS = 5
HEADER = struct.Struct("<HHI")
PACKET_SIZE = HEADER.size + 640
USB_FRAME = struct.Struct("<IHH")
USB_FRAME_MAGIC = 0x59424153  # bytes "SABY" (firmware v4)
ID_PREFIX = "SABY-"
app = Flask(__name__)
lock = threading.Lock()
capture = bytearray()
analyzer = None
state = {
    "device_id": None,
    "packets": 0,
    "lost": 0,
    "last_seen": None,
    "device_ip": None,
    "recording": False,
    "recording_started": None,
    "model": "CNN14 loading",
    "last_analysis": None,
    "capture_mode": "test",
    "monitor_enabled": False,
    "saby": None,
}

# --- SABY (Laravel) link -------------------------------------------------
# Every classification is pushed to the Laravel server with the device's
# identity key (NFR-04); Laravel stores only events, never audio (NFR-05).
SABY = {
    "url": os.environ.get("SABY_URL"),
    "code": os.environ.get("SABY_DEVICE_CODE"),
    "key": os.environ.get("SABY_DEVICE_KEY"),
}
MONITOR_EVERY = 15


def saby_post(path, payload):
    if not SABY["url"] or not SABY["key"]:
        return
    code = SABY["code"] or state.get("device_id")
    if not code:
        return

    def send():
        request = urllib.request.Request(
            SABY["url"].rstrip("/") + path,
            data=json.dumps(payload).encode(),
            method="POST",
            headers={
                "Content-Type": "application/json",
                "Accept": "application/json",
                "X-Device-Code": code,
                "X-Device-Key": SABY["key"],
            },
        )
        try:
            with urllib.request.urlopen(request, timeout=5) as response:
                body = json.loads(response.read() or b"{}")
                with lock:
                    state["saby"] = {"ok": True, "at": time.time(), "response": body}
        except (urllib.error.URLError, OSError, ValueError) as error:
            with lock:
                state["saby"] = {"ok": False, "at": time.time(), "error": str(error)}

    threading.Thread(target=send, daemon=True).start()


def forward_classification(result):
    if not result:
        return
    saby_post("/api/v1/device/classifications", {
        # FR-06: "normal" / "abnormal" and the confidence of that label (0..1)
        "label": result["binary"],
        "confidence": round(float(result["confidence"]), 4),
        # the model's own verdict (normal / abnormal / noise / invalid), for the optional episode rule
        "verdict": result["verdict"],
        "captured_at": datetime.now(timezone.utc).isoformat(),
        "clip_seconds": RECORD_SECONDS,
    })


def monitor_loop():
    """UC-SNS-01: capture a <= 5 s clip every 15 s while the device streams."""
    while True:
        time.sleep(MONITOR_EVERY)
        with lock:
            if not state["monitor_enabled"]:
                continue
            online = bool(state["last_seen"] and time.time() - state["last_seen"] < 3)
            if online and not state["recording"]:
                capture.clear()
                state["recording"] = True
                state["recording_started"] = None
                state["capture_mode"] = "monitor"


def load_devices():
    if not DEVICES_FILE.exists():
        return []
    try:
        return json.loads(DEVICES_FILE.read_text())
    except (OSError, json.JSONDecodeError):
        return []


def save_devices(devices):
    DEVICES_FILE.write_text(json.dumps(devices, ensure_ascii=False, indent=2))


def serial_safe(value):
    return "|" not in value and not any(ord(ch) < 32 or ord(ch) == 127 for ch in value)


ESPRESSIF_VID = 0x303A  # ESP32-C3 native USB (USB Serial/JTAG)


def usb_port():
    if list_ports is None:
        return None
    ports = list(list_ports.comports())
    for port in ports:
        if port.vid == ESPRESSIF_VID:
            return port.device
    for port in ports:
        if "usbmodem" in port.device:
            return port.device
    return None


def open_usb(port):
    """Open the unit at 115200 8N1 without toggling DTR/RTS (which would reset an ESP32-C3)."""
    connection = serial.Serial()
    connection.port = port
    connection.baudrate = 115200
    connection.timeout = 0.25
    connection.dtr = False
    connection.rts = False
    connection.open()
    return connection


def send_serial_command(command, timeout=7):
    port = usb_port()
    if not port or serial is None:
        raise RuntimeError("لم يتم العثور على جهاز متصل عبر USB")
    connection = open_usb(port)
    try:
        time.sleep(1.2)
        connection.reset_input_buffer()
        connection.write((command + "\n").encode())
        deadline = time.time() + timeout
        response = bytearray()
        while time.time() < deadline:
            chunk = connection.read(connection.in_waiting or 1)
            if chunk:
                response.extend(chunk)
                if any(marker in response for marker in (b"PROVISIONED|", b"PROVISION_ERROR|", b"IDENTITY|", b"WIFI_SAVED|", b"WIFI_ERROR|", b"WIFI_CLEARED", b"STATUS|")):
                    break
        return response.decode(errors="replace")
    finally:
        connection.close()


def capture_usb_audio(timeout=12):
    port = usb_port()
    if not port or serial is None:
        raise RuntimeError("لم يتم العثور على جهاز USB")
    connection = open_usb(port)
    try:
        time.sleep(0.2)
        connection.reset_input_buffer()
        connection.write(b"USB_TEST\n")
        deadline = time.time() + timeout
        buffer = bytearray()
        pcm = bytearray()
        marker = b"USB_AUDIO_BEGIN|16000|80000"
        started = False
        magic_bytes = struct.pack("<I", USB_FRAME_MAGIC)
        while time.time() < deadline and len(pcm) < SAMPLE_RATE * 2 * RECORD_SECONDS:
            chunk = connection.read(connection.in_waiting or 1)
            if not chunk:
                continue
            buffer.extend(chunk)
            if not started:
                marker_at = buffer.find(marker)
                if marker_at < 0:
                    if len(buffer) > 4096:
                        del buffer[:-4096]
                    continue
                line_end = buffer.find(b"\n", marker_at + len(marker))
                if line_end < 0:
                    continue
                del buffer[:line_end + 1]
                started = True
            while started:
                frame_at = buffer.find(magic_bytes)
                if frame_at < 0:
                    if len(buffer) > 3:
                        del buffer[:-3]
                    break
                if frame_at:
                    del buffer[:frame_at]
                if len(buffer) < USB_FRAME.size:
                    break
                magic, byte_count, _sequence = USB_FRAME.unpack_from(buffer)
                if magic != USB_FRAME_MAGIC or byte_count != 640:
                    del buffer[0]
                    continue
                frame_size = USB_FRAME.size + byte_count
                if len(buffer) < frame_size:
                    break
                pcm.extend(buffer[USB_FRAME.size:frame_size])
                del buffer[:frame_size]
        required = SAMPLE_RATE * 2 * RECORD_SECONDS
        if len(pcm) < required:
            raise RuntimeError(f"وصل {len(pcm)} من {required} بايت عبر USB")
        return bytes(pcm[:required])
    finally:
        connection.close()


# --- Control API -----------------------------------------------------------
# Consumed only by SABY's HttpMacBridgeGateway, server-to-server (Architecture
# 4.4: /api/status, /api/device/detect, /api/test/start|stop, /api/monitor,
# /api/device/wifi). It has no authentication (TD-3), so it listens on
# 127.0.0.1 only, sends no CORS headers (no web page on another origin may read
# it) and accepts commands only as JSON: a cross-site <form> or "simple" fetch
# cannot send application/json without a CORS preflight, which is refused.

@app.before_request
def require_json_commands():
    if request.method == "POST" and not request.is_json:
        return jsonify({"ok": False, "error": "يجب إرسال الأوامر بصيغة JSON"}), 415
    return None


@app.get("/api/status")
def status():
    with lock:
        result = dict(state)
    result["online"] = bool(result["last_seen"] and time.time() - result["last_seen"] < 3)
    if result["recording"] and result["recording_started"]:
        result["recording_progress"] = min(100, int((time.time() - result["recording_started"]) / RECORD_SECONDS * 100))
    else:
        result["recording_progress"] = 0
    return jsonify(result)


@app.get("/api/device/detect")
def detect_device():
    port = usb_port()
    return jsonify({"connected": bool(port), "port": port})


@app.post("/api/device/provision")
def provision_device():
    try:
        identity_response = send_serial_command("IDENTIFY", timeout=3)
    except (OSError, RuntimeError) as error:
        return jsonify({"ok": False, "error": str(error)}), 409
    for line in identity_response.splitlines():
        if line.startswith("IDENTITY|" + ID_PREFIX):
            _, existing_id, existing_password, existing_token = line.split("|", 3)
            existing = next((item for item in load_devices() if item.get("device_id") == existing_id), None)
            if not existing:
                existing = {
                    "device_id": existing_id,
                    "ap_name": ID_PREFIX + existing_id[len(ID_PREFIX):],
                    "ap_password": existing_password,
                    "pairing_token": existing_token,
                    "created_at": time.time(),
                    "status": "provisioned",
                }
                devices_list = load_devices()
                devices_list.append(existing)
                save_devices(devices_list)
            return jsonify({"ok": True, "device": existing, "existing": True})
    device_id = ID_PREFIX + secrets.token_hex(3).upper()
    ap_password = "M" + secrets.token_urlsafe(9).replace("-", "A").replace("_", "B")[:11]
    pairing_token = secrets.token_hex(16)
    try:
        response = send_serial_command(f"PROVISION|{device_id}|{ap_password}|{pairing_token}")
    except (OSError, RuntimeError) as error:
        return jsonify({"ok": False, "error": str(error)}), 409
    if f"PROVISIONED|{device_id}" not in response:
        return jsonify({"ok": False, "error": "لم يؤكد الجهاز حفظ الهوية", "serial": response[-500:]}), 409
    record = {
        "device_id": device_id,
        "ap_name": ID_PREFIX + device_id[len(ID_PREFIX):],
        "ap_password": ap_password,
        "pairing_token": pairing_token,
        "created_at": time.time(),
        "status": "provisioned",
    }
    devices_list = [item for item in load_devices() if item.get("device_id") != device_id]
    devices_list.append(record)
    save_devices(devices_list)
    with lock:
        state["device_id"] = device_id
    return jsonify({"ok": True, "device": record})


@app.post("/api/monitor")
def set_monitor():
    """Start/stop the automatic 5 s / 15 s capture loop (driven from the dashboard)."""
    payload = request.get_json(silent=True) or {}
    enabled = bool(payload.get("enabled"))
    with lock:
        state["monitor_enabled"] = enabled
        if not enabled and state["recording"] and state["capture_mode"] == "monitor":
            capture.clear()
            state["recording"] = False
            state["recording_started"] = None
            state["capture_mode"] = "test"
    return jsonify({"ok": True, "monitor_enabled": enabled,
                    "message": "بدأت المراقبة: مقطع 5 ثوانٍ كل 15 ثانية" if enabled else "أُوقفت المراقبة والتسجيل"})


@app.post("/api/device/wifi")
def configure_wifi():
    """Save home Wi-Fi on the USB-attached device (no setup hotspot needed)."""
    payload = request.get_json(silent=True) or {}
    ssid = str(payload.get("ssid", "")).strip()
    password = str(payload.get("password", ""))
    # The serial line is WIFI|ssid|pass plus a newline: a pipe or a control
    # character (newline, NUL ...) would let a caller inject a second device command.
    if not ssid or len(ssid) > 32 or not serial_safe(ssid) or not serial_safe(password) or (password and not 8 <= len(password) <= 63):
        return jsonify({"ok": False, "error": "اسم الشبكة أو كلمة المرور غير صالحين"}), 422
    try:
        response = send_serial_command(f"WIFI|{ssid}|{password}", timeout=5)
    except (OSError, RuntimeError) as error:
        return jsonify({"ok": False, "error": str(error)}), 409
    if f"WIFI_SAVED|{ssid}" not in response:
        return jsonify({"ok": False, "error": "لم يؤكد الجهاز حفظ الشبكة — حدّث برنامج الجهاز (v3)", "serial": response[-300:]}), 409
    return jsonify({"ok": True, "ssid": ssid, "message": "حُفظت الشبكة؛ الجهاز يعيد التشغيل ويتصل بها الآن"})


@app.get("/api/device/wifi")
def device_wifi_status():
    try:
        response = send_serial_command("STATUS", timeout=3)
    except (OSError, RuntimeError) as error:
        return jsonify({"ok": False, "error": str(error)}), 409
    for line in response.splitlines():
        if line.startswith("STATUS|"):
            parts = line.split("|")
            if len(parts) >= 7:
                return jsonify({"ok": True, "device_id": parts[1], "wifi": parts[2], "rssi": int(parts[3] or 0),
                                "ip": parts[4], "ssid": parts[5], "server": parts[6]})
    return jsonify({"ok": False, "error": "الجهاز لم يرد على STATUS — حدّث برنامج الجهاز (v3)"}), 409


@app.post("/api/test/start")
def start_test():
    with lock:
        online = bool(state["last_seen"] and time.time() - state["last_seen"] < 3)
    if not online and usb_port():
        with lock:
            capture.clear()
            state["recording"] = True
            state["recording_started"] = time.time()
        try:
            pcm = capture_usb_audio()
            result = classify_clip(pcm)
            return jsonify({"ok": True, "seconds": RECORD_SECONDS, "completed": True, "analysis": result, "source": "usb_device"})
        except (OSError, RuntimeError) as error:
            return jsonify({"ok": False, "error": str(error)}), 500
        finally:
            with lock:
                state["recording"] = False
                state["recording_started"] = None
    with lock:
        capture.clear()
        state["recording"] = True
        state["capture_mode"] = "test"
        state["recording_started"] = time.time() if state["last_seen"] and time.time() - state["last_seen"] < 3 else None
    return jsonify({"ok": True, "seconds": RECORD_SECONDS, "waiting_for_device": state["recording_started"] is None})


@app.post("/api/test/stop")
def stop_test():
    with lock:
        state["recording"] = False
        state["recording_started"] = None
        capture.clear()
    return jsonify({"ok": True})


def classify_clip(pcm):
    """Classify a <= 5 s clip in memory and forward the result to SABY.

    NFR-05 / ADR-006 (resolves TD-1): no clip is ever written to disk, in
    monitoring or in test mode; the PCM bytes are dropped after classification.
    """
    result = analyzer.analyze(pcm) if analyzer else None
    forward_classification(result)
    with lock:
        state["last_analysis"] = result
    return result


def receiver(port):
    sock = socket.socket(socket.AF_INET, socket.SOCK_DGRAM)
    sock.setsockopt(socket.SOL_SOCKET, socket.SO_RCVBUF, 4 * 1024 * 1024)
    sock.bind(("0.0.0.0", port))
    sock.settimeout(0.5)
    expected = None
    required_bytes = SAMPLE_RATE * 2 * RECORD_SECONDS
    while True:
        try:
            data, address = sock.recvfrom(65_535)
        except socket.timeout:
            continue
        if len(data) != PACKET_SIZE:
            continue
        magic, rate, sequence = HEADER.unpack_from(data)
        if magic != 0xA51E or rate != SAMPLE_RATE:
            continue
        completed = None
        with lock:
            state["packets"] += 1
            state["device_ip"] = address[0]
            state["last_seen"] = time.time()
            state["lost"] += max(0, sequence - expected) if expected is not None else 0
            expected = (sequence + 1) & 0xFFFFFFFF
            if state["recording"]:
                if state["recording_started"] is None:
                    state["recording_started"] = time.time()
                capture.extend(data[HEADER.size:])
                if len(capture) >= required_bytes:
                    completed = bytes(capture[:required_bytes])
                    state["capture_mode"] = "test"
                    capture.clear()
                    state["recording"] = False
                    state["recording_started"] = None
        if completed:
            classify_clip(completed)


def discovery_receiver(port=5006):
    sock = socket.socket(socket.AF_INET, socket.SOCK_DGRAM)
    sock.setsockopt(socket.SOL_SOCKET, socket.SO_REUSEADDR, 1)
    sock.bind(("0.0.0.0", port))
    while True:
        data, address = sock.recvfrom(512)
        try:
            message = data.decode().strip().split("|")
        except UnicodeDecodeError:
            continue
        if len(message) != 3 or message[0] != "SABY_DISCOVER":
            continue
        device_id, token = message[1], message[2]
        authorized = any(item.get("device_id") == device_id and item.get("pairing_token") == token for item in load_devices())
        if authorized:
            sock.sendto(b"SABY_SERVER", address)


if __name__ == "__main__":
    parser = argparse.ArgumentParser()
    parser.add_argument("--port", type=int, default=5005)
    parser.add_argument("--http-port", type=int, default=8080)
    parser.add_argument("--http-host", default="127.0.0.1",
                        help="Control API address; keep 127.0.0.1 (it has no authentication, TD-3)")
    parser.add_argument("--saby-url", default=SABY["url"], help="Laravel base URL, e.g. http://127.0.0.1:8000")
    parser.add_argument("--saby-key", default=SABY["key"], help="device identity key (or SABY_DEVICE_KEY)")
    parser.add_argument("--saby-code", default=SABY["code"], help="device code (defaults to the provisioned ID)")
    parser.add_argument("--monitor", action="store_true", help="auto-capture 5 s every 15 s while streaming")
    args = parser.parse_args()
    SABY.update(url=args.saby_url, key=args.saby_key, code=args.saby_code)
    if Analyzer is None:
        raise SystemExit("cnn_inference/torch غير متاح: ثبّت المتطلبات قبل تشغيل الجسر")
    analyzer = Analyzer()
    state["model"] = "CNN14 ready"
    known_devices = load_devices()
    if known_devices:
        state["device_id"] = known_devices[-1].get("device_id")
    threading.Thread(target=discovery_receiver, daemon=True).start()
    threading.Thread(target=receiver, args=(args.port,), daemon=True).start()
    state["monitor_enabled"] = args.monitor
    threading.Thread(target=monitor_loop, daemon=True).start()
    if SABY["url"]:
        print(f"SABY link -> {SABY['url']} as {SABY['code'] or state['device_id']}" + ("" if SABY["key"] else " (missing key!)"), flush=True)
    # UDP receivers stay on 0.0.0.0 (the sensor unit streams over Wi-Fi);
    # the unauthenticated Control API does not leave this Mac.
    app.run(args.http_host, args.http_port, debug=False)
