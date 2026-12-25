"""FR-05 / AC-05 evidence: spectrum of one clip before and after the noise filter.

Plots the power spectrum of a 5 s clip as received and after the same
band-pass filter the classifier applies before every prediction
(cnn_inference.prepare_window: 4th-order Butterworth 100-2000 Hz). Only the figure is written;
the audio itself is never saved (NFR-05).

    python tools/fr05_spectrum_report.py --usb          # live 5 s clip from the unit over USB
    python tools/fr05_spectrum_report.py --wav clip.wav # an existing 16 kHz mono PCM16 clip
    python tools/fr05_spectrum_report.py                # synthetic test clip (labelled as such)
"""
import argparse
import sys
import wave
from datetime import datetime
from pathlib import Path

import numpy as np

ROOT = Path(__file__).resolve().parents[1]
sys.path.insert(0, str(ROOT))

import cnn_inference  # noqa: E402

RATE = cnn_inference.SAMPLE_RATE
LOW_HZ, HIGH_HZ = 100, 2000


def synthetic_clip(seconds=5, seed=7):
    """Breathing-band tones (300/600 Hz) buried in mains hum and broadband hiss."""
    t = np.arange(seconds * RATE) / RATE
    rng = np.random.default_rng(seed)
    breath = 0.25 * np.sin(2 * np.pi * 300 * t) + 0.15 * np.sin(2 * np.pi * 600 * t)
    breath *= 0.5 * (1 + np.sin(2 * np.pi * 0.5 * t))  # ~30 breaths per minute
    hum = 0.35 * np.sin(2 * np.pi * 50 * t)
    hiss = 0.12 * rng.standard_normal(t.size)
    whine = 0.2 * np.sin(2 * np.pi * 5200 * t)
    audio = np.clip(breath + hum + hiss + whine, -1, 1)
    return (audio * 32767).astype("<i2").tobytes()


def read_wav(path):
    with wave.open(str(path), "rb") as clip:
        if clip.getframerate() != RATE or clip.getsampwidth() != 2 or clip.getnchannels() != 1:
            raise SystemExit(f"{path}: expected 16 kHz mono PCM16")
        return clip.readframes(clip.getnframes())


def power_db(signal):
    window = np.hanning(signal.size)
    spectrum = np.abs(np.fft.rfft(signal * window)) ** 2
    freqs = np.fft.rfftfreq(signal.size, 1 / RATE)
    return freqs, 10 * np.log10(spectrum / spectrum.max() + 1e-12)


def out_of_band_share(signal):
    spectrum = np.abs(np.fft.rfft(signal)) ** 2
    freqs = np.fft.rfftfreq(signal.size, 1 / RATE)
    return spectrum[(freqs < LOW_HZ) | (freqs > HIGH_HZ)].sum() / max(spectrum.sum(), 1e-12)


def main():
    parser = argparse.ArgumentParser(description=__doc__, formatter_class=argparse.RawDescriptionHelpFormatter)
    source = parser.add_mutually_exclusive_group()
    source.add_argument("--wav", type=Path, help="16 kHz mono PCM16 clip")
    source.add_argument("--usb", action="store_true", help="capture 5 s from the unit over USB")
    parser.add_argument("--out", type=Path, default=ROOT / "docs" / "reports" / "fr05_spectrum.png")
    args = parser.parse_args()

    if args.usb:
        import mvp_app
        pcm, label = mvp_app.capture_usb_audio(), "real clip from the sensor unit (USB)"
    elif args.wav:
        pcm, label = read_wav(args.wav), f"real clip: {args.wav.name}"
    else:
        pcm, label = synthetic_clip(), "SYNTHETIC test clip (re-run with --usb for a real one)"

    raw = np.frombuffer(pcm, dtype="<i2").astype(np.float32)[: RATE * 5]
    raw /= max(float(np.abs(raw).max()), 1e-9)
    filtered, _ = cnn_inference.prepare_window(np.frombuffer(pcm, dtype="<i2").astype(np.float32) / 32768.0)
    if filtered is None:
        raise SystemExit("clip rejected by the quality gate (too quiet or clipped) - record again")
    filtered = filtered[: raw.size]

    import matplotlib
    matplotlib.use("Agg")
    import matplotlib.pyplot as plt

    fig, axes = plt.subplots(2, 1, figsize=(10, 7), sharex=True)
    for ax, signal, title in ((axes[0], raw, "Before filtering"), (axes[1], filtered, f"After {LOW_HZ}-{HIGH_HZ} Hz band-pass")):
        freqs, db = power_db(signal)
        ax.plot(freqs, db, linewidth=0.7, color="#1f6feb" if ax is axes[0] else "#2da44e")
        ax.axvspan(LOW_HZ, HIGH_HZ, color="#d0d7de", alpha=0.35, label="pass band")
        ax.set_ylim(-120, 5)
        ax.set_ylabel("Power (dB)")
        ax.set_title(f"{title} — energy outside the band: {out_of_band_share(signal) * 100:.2f}%")
        ax.legend(loc="upper right")
        ax.grid(alpha=0.3)
    axes[1].set_xlabel("Frequency (Hz)")
    axes[1].set_xlim(0, RATE / 2)
    fig.suptitle(f"SABY FR-05 — spectrum before/after noise filtering\n{label} · {datetime.now():%Y-%m-%d %H:%M}")
    fig.tight_layout()

    args.out.parent.mkdir(parents=True, exist_ok=True)
    fig.savefig(args.out, dpi=130)
    print(f"saved {args.out}")
    print(f"out-of-band energy: before {out_of_band_share(raw) * 100:.2f}% -> after {out_of_band_share(filtered) * 100:.4f}%")


if __name__ == "__main__":
    main()
