"""CNN14 "saby3" inference for SABY 5-second mono, 16 kHz clips (classified in memory, never stored).

The model has three classes (normal / abnormal / noise, argmax). FR-06 reports two:
"abnormal" when abnormal is the argmax, otherwise "normal" (noise and invalid clips are not
seizures); the confidence (0..1) is the probability of the reported label. The server
applies the seizure threshold (0.70) to that confidence.
Audio preparation follows the trainer's prepare_window() exactly:
  5 s (80 000 samples, zero-padded or cut) -> clipped share on the raw clip -> bandpass():
  DC removed, 4th-order Butterworth high-pass 100 Hz x low-pass 2000 Hz magnitudes applied
  once in the frequency domain (zero-phase, no filtfilt) -> quality gate
  (level < -55 dBFS or > 0.1 % clipped samples = invalid, no verdict) -> optional
  device EQ -> RMS normalisation to -20 dBFS -> clip to [-1, 1].
The mel front-end lives inside the network (stft / logmel weights): the model takes
the raw prepared waveform, shape (1, 80000), float32.
"""
import os
from pathlib import Path

import numpy as np
import torch
import torch.nn as nn
import torch.nn.functional as F

SAMPLE_RATE = 16_000
WINDOW_SAMPLES = 5 * SAMPLE_RATE
BAND_HZ = (100.0, 2000.0)
BUTTER_ORDER = 4
TARGET_DBFS = -20.0
MIN_LEVEL_DBFS = -55.0
CLIP_LEVEL = 0.999
MAX_CLIPPED_FRACTION = 0.001
CLASSES = ("normal", "abnormal", "noise")
LABELS = {
    "normal": "طبيعي",
    "abnormal": "غير طبيعي",
    "noise": "ضجيج — لا حكم",
    "invalid": "مقطع غير صالح — لا حكم",
}
BINARY_LABELS = {False: "طبيعي", True: "غير طبيعي"}
WEIGHTS = Path(__file__).resolve().parent / "cnn model" / "cnn14_saby3.pt"

# Optional device EQ (INMP441 inside a stethoscope tube on the chest only).
# Applied after the band-pass and before level normalisation; off unless SABY_DEVICE_EQ=1.
EQ_HZ = (75, 150, 300, 600, 1000, 1600, 3000)
EQ_DB = (-6.03, 1.11, 7.06, -9.96, -12.43, -14.82, -11.43)
DEVICE_EQ = os.environ.get("SABY_DEVICE_EQ", "0") == "1"


def _bandpass_response(hz, band=BAND_HZ, order=BUTTER_ORDER):
    """|H| = high-pass(100 Hz) x low-pass(2000 Hz), 4th-order Butterworth magnitudes (preprocess.py)."""
    lo, hi = band
    with np.errstate(divide="ignore"):
        hp = 1.0 / np.sqrt(1.0 + (lo / np.maximum(hz, 1e-6)) ** (2 * order))
    lp = 1.0 / np.sqrt(1.0 + (hz / hi) ** (2 * order))
    return hp * lp


def bandpass(x, sr=SAMPLE_RATE, band=BAND_HZ, order=BUTTER_ORDER):
    """Verbatim from device/training/preprocess.py: DC removed, real gain in the FFT domain (zero-phase)."""
    n = x.size
    spec = np.fft.rfft(x - x.mean())
    hz = np.fft.rfftfreq(n, 1.0 / sr)
    return np.fft.irfft(spec * _bandpass_response(hz, band, order), n=n).astype(np.float32)


def _eq_gain(hz):
    db = np.interp(np.log10(np.maximum(hz, 1.0)), np.log10(EQ_HZ), EQ_DB)
    return 10.0 ** (db / 20.0)


def level_dbfs(audio):
    rms = float(np.sqrt(np.mean(np.square(audio, dtype=np.float64))))
    return 20.0 * np.log10(max(rms, 1e-12))


def prepare_window(audio, device_eq=DEVICE_EQ):
    """float32 mono 16 kHz in [-1, 1] -> (prepared 80 000 samples or None if invalid, info)."""
    audio = np.asarray(audio, dtype=np.float32)
    if audio.size < WINDOW_SAMPLES:
        audio = np.pad(audio, (0, WINDOW_SAMPLES - audio.size))
    else:
        audio = audio[:WINDOW_SAMPLES]
    clipped = float(np.mean(np.abs(audio) >= CLIP_LEVEL))

    filtered = bandpass(audio)
    level = level_dbfs(filtered)
    info = {"level_dbfs": round(level, 2), "clipped_fraction": round(clipped, 5)}
    if level < MIN_LEVEL_DBFS or clipped > MAX_CLIPPED_FRACTION:
        return None, info

    if device_eq:
        hz = np.fft.rfftfreq(filtered.size, 1 / SAMPLE_RATE)
        filtered = np.fft.irfft(np.fft.rfft(filtered) * _eq_gain(hz), n=filtered.size)
        level = level_dbfs(filtered)
    prepared = np.clip(filtered * 10.0 ** ((TARGET_DBFS - level) / 20.0), -1.0, 1.0)
    return prepared.astype(np.float32), info


class STFT(nn.Module):
    def __init__(self):
        super().__init__()
        self.conv_real = nn.Conv1d(1, 257, 512, stride=160, bias=False)
        self.conv_imag = nn.Conv1d(1, 257, 512, stride=160, bias=False)

    def forward(self, waveform):
        x = F.pad(waveform[:, None, :], (256, 256), mode="reflect")
        real = self.conv_real(x)
        imag = self.conv_imag(x)
        return (real.square() + imag.square()).transpose(1, 2)[:, None, :, :]


class SpectrogramExtractor(nn.Module):
    def __init__(self):
        super().__init__()
        self.stft = STFT()

    def forward(self, waveform):
        return self.stft(waveform)


class LogmelExtractor(nn.Module):
    def __init__(self):
        super().__init__()
        self.melW = nn.Parameter(torch.empty(257, 64), requires_grad=False)

    def forward(self, spectrogram):
        mel = torch.matmul(spectrogram, self.melW)
        return 10.0 * torch.log10(torch.clamp(mel, min=1e-10))


class ConvBlock(nn.Module):
    def __init__(self, in_channels, out_channels):
        super().__init__()
        self.conv1 = nn.Conv2d(in_channels, out_channels, 3, padding=1, bias=False)
        self.conv2 = nn.Conv2d(out_channels, out_channels, 3, padding=1, bias=False)
        self.bn1 = nn.BatchNorm2d(out_channels)
        self.bn2 = nn.BatchNorm2d(out_channels)

    def forward(self, x, pool_size):
        x = F.relu_(self.bn1(self.conv1(x)))
        x = F.relu_(self.bn2(self.conv2(x)))
        return F.avg_pool2d(x, kernel_size=pool_size)


class Cnn14Base(nn.Module):
    def __init__(self):
        super().__init__()
        self.spectrogram_extractor = SpectrogramExtractor()
        self.logmel_extractor = LogmelExtractor()
        self.bn0 = nn.BatchNorm2d(64)
        self.conv_block1 = ConvBlock(1, 64)
        self.conv_block2 = ConvBlock(64, 128)
        self.conv_block3 = ConvBlock(128, 256)
        self.conv_block4 = ConvBlock(256, 512)
        self.conv_block5 = ConvBlock(512, 1024)
        self.conv_block6 = ConvBlock(1024, 2048)
        self.fc1 = nn.Linear(2048, 2048)
        self.fc_audioset = nn.Linear(2048, 527)

    def forward(self, waveform):
        x = self.spectrogram_extractor(waveform)
        x = self.logmel_extractor(x)
        x = self.bn0(x.transpose(1, 3)).transpose(1, 3)
        for block, pool in (
            (self.conv_block1, (2, 2)),
            (self.conv_block2, (2, 2)),
            (self.conv_block3, (2, 2)),
            (self.conv_block4, (2, 2)),
            (self.conv_block5, (2, 2)),
            (self.conv_block6, (1, 1)),
        ):
            x = F.dropout(block(x, pool), p=0.2, training=self.training)
        x = torch.mean(x, dim=3)
        x = torch.max(x, dim=2).values + torch.mean(x, dim=2)
        x = F.dropout(x, p=0.5, training=self.training)
        return F.relu_(self.fc1(x))


class Saby3(nn.Module):
    """CNN14 trunk + Linear(2048, 3); dropout 0.5 is active in training only."""

    def __init__(self):
        super().__init__()
        self.base = Cnn14Base()
        self.head = nn.Linear(2048, len(CLASSES))

    def forward(self, waveform):
        embedding = F.dropout(self.base(waveform), p=0.5, training=self.training)
        return self.head(embedding)


class Analyzer:
    def __init__(self, weights=WEIGHTS):
        self.model = Saby3()
        # weights_only: a tensors-only load, so a tampered .pt file cannot run code (pickle)
        state = torch.load(str(weights), map_location="cpu", weights_only=True)
        self.model.load_state_dict(state, strict=True)
        self.model.eval()

    @staticmethod
    def prepare(pcm):
        """PCM16 bytes -> ((1, 80000) tensor or None when the clip is invalid, quality info)."""
        audio = np.frombuffer(pcm, dtype="<i2").astype(np.float32) / 32768.0
        prepared, info = prepare_window(audio)
        return (None if prepared is None else torch.from_numpy(prepared)[None, :]), info

    def analyze(self, pcm):
        waveform, info = self.prepare(pcm)
        if waveform is None:
            probabilities = None
            verdict = "invalid"
        else:
            with torch.inference_mode():
                p = torch.softmax(self.model(waveform), dim=-1)[0]
            probabilities = {name: round(float(p[i]), 4) for i, name in enumerate(CLASSES)}
            verdict = CLASSES[int(p.argmax())]
        abnormal = verdict == "abnormal"
        p_abnormal = 0.0 if probabilities is None else probabilities["abnormal"]
        return {
            # FR-06: binary label + confidence of that label
            "binary": "abnormal" if abnormal else "normal",
            "label": BINARY_LABELS[abnormal],
            "abnormal": abnormal,
            "confidence": round(p_abnormal if abnormal else 1.0 - p_abnormal, 4),
            "score": p_abnormal,
            # the model's own verdict, kept for the device page and the optional episode rule
            "verdict": verdict,
            "detail": LABELS[verdict],
            "probabilities": probabilities,
            **info,
        }
