"""CNN14 saby3 classifier (FR-05 / FR-06): the trainer's prepare_window() and the 3-class argmax."""
import sys
import unittest
from pathlib import Path

import numpy as np

ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT))

import cnn_inference  # noqa: E402

RATE = cnn_inference.SAMPLE_RATE


def band_energy_ratio(audio, low=100, high=2000):
    spectrum = np.abs(np.fft.rfft(audio)) ** 2
    hz = np.fft.rfftfreq(audio.size, 1 / RATE)
    outside = spectrum[(hz < low) | (hz > high)].sum()
    return outside / max(spectrum.sum(), 1e-12)


def pcm(audio):
    return (np.clip(audio, -1, 1) * 32767).astype("<i2").tobytes()


class PrepareWindowTest(unittest.TestCase):
    def setUp(self):
        self.noise = np.random.default_rng(0).standard_normal(5 * RATE).astype(np.float32) * 0.2

    def test_tc19_band_pass_attenuates_out_of_band_energy(self):
        prepared, _ = cnn_inference.prepare_window(self.noise)
        self.assertEqual((80_000,), prepared.shape)
        self.assertEqual(np.float32, prepared.dtype)
        self.assertGreater(band_energy_ratio(self.noise), 0.5)
        # white noise: 76 % out of band before; a 4th-order roll-off leaves about 10 %
        self.assertLess(band_energy_ratio(prepared), 0.15)

    def test_butterworth_response_is_minus_3_db_at_the_band_edges(self):
        gain = cnn_inference._bandpass_response(np.array([100.0, 2000.0, np.sqrt(100 * 2000)]))
        np.testing.assert_allclose(gain, [1 / np.sqrt(2), 1 / np.sqrt(2), 1.0], rtol=1e-4)

    def test_bandpass_matches_the_trainer_formula(self):
        x = self.noise
        hz = np.fft.rfftfreq(x.size, 1 / RATE)
        hp = 1.0 / np.sqrt(1.0 + (100.0 / np.maximum(hz, 1e-6)) ** 8)
        lp = 1.0 / np.sqrt(1.0 + (hz / 2000.0) ** 8)
        expected = np.fft.irfft(np.fft.rfft(x - x.mean()) * hp * lp, n=x.size).astype(np.float32)
        np.testing.assert_array_equal(expected, cnn_inference.bandpass(x))
        self.assertEqual(np.float32, cnn_inference.bandpass(x).dtype)

    def test_output_is_rms_normalised_to_minus_20_dbfs_and_bounded(self):
        prepared, info = cnn_inference.prepare_window(self.noise)
        self.assertAlmostEqual(-20.0, cnn_inference.level_dbfs(prepared), delta=0.2)
        self.assertLessEqual(float(np.abs(prepared).max()), 1.0)
        self.assertIn("level_dbfs", info)

    def test_mean_is_removed(self):
        prepared, _ = cnn_inference.prepare_window(self.noise + 0.3)
        self.assertLess(abs(float(prepared.mean())), 1e-3)

    def test_short_clips_are_padded_and_long_ones_cut(self):
        self.assertEqual(80_000, cnn_inference.prepare_window(self.noise[:16_000])[0].size)
        self.assertEqual(80_000, cnn_inference.prepare_window(np.tile(self.noise, 2))[0].size)

    def test_quiet_clip_is_invalid(self):
        prepared, info = cnn_inference.prepare_window(np.zeros(80_000, dtype=np.float32))
        self.assertIsNone(prepared)
        self.assertLess(info["level_dbfs"], -55)
        self.assertIsNone(cnn_inference.prepare_window(self.noise * 1e-3)[0])  # about -70 dBFS

    def test_clipped_clip_is_invalid(self):
        clipped = self.noise.copy()
        clipped[:200] = 1.0  # 0.25 % of the samples at full scale
        self.assertIsNone(cnn_inference.prepare_window(clipped)[0])
        clipped[:200] = self.noise[:200]
        clipped[:50] = 1.0  # 0.06 %: still accepted
        self.assertIsNotNone(cnn_inference.prepare_window(clipped)[0])

    def test_device_eq_is_off_by_default(self):
        plain, _ = cnn_inference.prepare_window(self.noise)
        with_eq, _ = cnn_inference.prepare_window(self.noise, device_eq=True)
        self.assertFalse(cnn_inference.DEVICE_EQ)
        self.assertFalse(np.allclose(plain, with_eq))


@unittest.skipUnless(cnn_inference.WEIGHTS.exists(), "model weights missing")
class AnalyzeTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.analyzer = cnn_inference.Analyzer()
        t = np.arange(80_000) / RATE
        cls.clip = pcm(0.3 * np.sin(2 * np.pi * 440 * t) + np.random.default_rng(1).standard_normal(t.size) * 0.05)

    def test_weights_are_the_three_class_saby3_model(self):
        self.assertEqual("cnn14_saby3.pt", cnn_inference.WEIGHTS.name)
        self.assertEqual(3, self.analyzer.model.head.out_features)

    def test_tc20_verdict_is_the_argmax_of_three_probabilities(self):
        result = self.analyzer.analyze(self.clip)
        p = result["probabilities"]
        self.assertEqual(("normal", "abnormal", "noise"), tuple(p))
        self.assertAlmostEqual(1.0, sum(p.values()), places=3)
        self.assertEqual(max(p, key=p.get), result["verdict"])
        self.assertEqual(p["abnormal"], result["score"])
        self.assertEqual(cnn_inference.LABELS[result["verdict"]], result["detail"])

    def test_fr06_label_is_binary_with_a_confidence_between_0_and_1(self):
        for pcm_bytes in (self.clip, pcm(np.random.default_rng(2).standard_normal(80_000) * 0.3), b"\x00\x00" * 80_000):
            result = self.analyzer.analyze(pcm_bytes)
            abnormal = result["verdict"] == "abnormal"
            self.assertEqual("abnormal" if abnormal else "normal", result["binary"])
            self.assertEqual("غير طبيعي" if abnormal else "طبيعي", result["label"])
            self.assertEqual(abnormal, result["abnormal"])
            self.assertGreaterEqual(result["confidence"], 0.0)
            self.assertLessEqual(result["confidence"], 1.0)
            self.assertAlmostEqual(result["score"] if abnormal else 1 - result["score"], result["confidence"], places=4)

    def test_invalid_clip_gets_no_verdict(self):
        result = self.analyzer.analyze(b"\x00\x00" * 80_000)
        self.assertEqual("invalid", result["verdict"])
        self.assertFalse(result["abnormal"])
        self.assertEqual(("normal", 1.0), (result["binary"], result["confidence"]))
        self.assertIsNone(result["probabilities"])

    def test_white_noise_is_recognised_as_noise(self):
        self.assertEqual("noise", self.analyzer.analyze(pcm(np.random.default_rng(2).standard_normal(80_000) * 0.3))["verdict"])

    def test_inference_is_deterministic(self):
        self.assertEqual(self.analyzer.analyze(self.clip), self.analyzer.analyze(self.clip))


if __name__ == "__main__":
    unittest.main()
