"""FR-05 / AC-05: the spectrum report is produced and shows the filter removing out-of-band energy."""
import subprocess
import sys
import tempfile
import unittest
from pathlib import Path

import numpy as np

ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT / "tools"))

import fr05_spectrum_report as report  # noqa: E402
import cnn_inference  # noqa: E402


class SpectrumReportTest(unittest.TestCase):
    def test_filter_removes_out_of_band_energy_of_the_test_clip(self):
        pcm = report.synthetic_clip()
        raw = np.frombuffer(pcm, dtype="<i2").astype(np.float32)
        filtered, _ = cnn_inference.prepare_window(raw / 32768.0)

        self.assertGreater(report.out_of_band_share(raw), 0.5)
        # 4th-order Butterworth: out-of-band energy is attenuated, not removed outright
        self.assertLess(report.out_of_band_share(filtered), 0.05)

    def test_script_writes_the_figure(self):
        with tempfile.TemporaryDirectory() as tmp:
            out = Path(tmp) / "spectrum.png"
            subprocess.run([sys.executable, str(ROOT / "tools" / "fr05_spectrum_report.py"), "--out", str(out)],
                           check=True, capture_output=True, cwd=ROOT)
            self.assertGreater(out.stat().st_size, 10_000)


if __name__ == "__main__":
    unittest.main()
