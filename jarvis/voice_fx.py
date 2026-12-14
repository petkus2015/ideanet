"""Zvukový efekt „jarvis“: hlas AI komorníka – teplý, pokojný, s jemným digitálnym leskom.

Reťazec: orezanie basov a rušivých výšok → zvýraznenie zrozumiteľnosti → krátky modulovaný
chorus (digitálny lesk) → malá miestnosť (dojem hlasu z celej dielne) → normalizácia.
Všetko čisté numpy (+ scipy, ak je k dispozícii pre filtre).
"""
from __future__ import annotations

import numpy as np

PRESETS = {
    # sila efektov 0–1
    "jarvis": {"shimmer": 0.30, "room": 0.18, "presence": 0.35},
    "jarvis_strong": {"shimmer": 0.50, "room": 0.28, "presence": 0.45},
    "room": {"shimmer": 0.0, "room": 0.12, "presence": 0.20},  # len teplo a malá miestnosť
    "none": None,
}


def _filters(x: np.ndarray, rate: int, presence: float) -> np.ndarray:
    try:
        from scipy.signal import butter, sosfilt
    except ImportError:
        return x
    x = sosfilt(butter(2, 90, "highpass", fs=rate, output="sos"), x)
    x = sosfilt(butter(4, min(9500, rate / 2 - 500), "lowpass", fs=rate, output="sos"), x)
    # zvýraznenie 2–4,5 kHz (zrozumiteľnosť, „rádiový“ charakter)
    band = sosfilt(butter(2, [2000, 4500], "bandpass", fs=rate, output="sos"), x)
    return x + presence * band


def _shimmer(x: np.ndarray, rate: int, amount: float) -> np.ndarray:
    """Dve kópie s veľmi krátkym, pomaly sa meniacim oneskorením – kovový, digitálny nádych."""
    n = np.arange(len(x), dtype=np.float64)
    t = n / rate
    out = x.copy()
    for base_ms, depth_ms, hz, gain in ((6.0, 1.5, 0.35, 0.6), (11.0, 2.5, 0.22, 0.4)):
        delay = (base_ms + depth_ms * np.sin(2 * np.pi * hz * t)) * rate / 1000.0
        out += amount * gain * np.interp(n - delay, n, x, left=0.0)
    return out


def _room(x: np.ndarray, rate: int, amount: float) -> np.ndarray:
    """Krátka ozvena malej miestnosti (~0,35 s) cez konvolúciu v FFT."""
    length = int(0.35 * rate)
    rng = np.random.default_rng(7)  # vždy rovnaký „priestor“
    ir = rng.normal(size=length) * np.exp(-np.linspace(0, 9, length))
    for ms, g in ((17, 0.5), (29, 0.35), (41, 0.25), (59, 0.18)):  # skoré odrazy
        ir[int(ms * rate / 1000)] += g * 4
    ir /= np.sqrt(np.sum(ir ** 2))
    size = 1 << int(np.ceil(np.log2(len(x) + length)))
    wet = np.fft.irfft(np.fft.rfft(x, size) * np.fft.rfft(ir, size), size)[: len(x) + length]
    dry = np.concatenate([x, np.zeros(length)])
    return dry + amount * wet


def apply(samples: np.ndarray, rate: int, preset: str = "jarvis") -> np.ndarray:
    """int16 → int16 s efektom. Neznámy alebo 'none' preset vráti vstup bez zmeny."""
    p = PRESETS.get(preset)
    if not p or len(samples) == 0:
        return samples
    x = samples.astype(np.float64) / 32768.0
    peak_in = np.max(np.abs(x)) or 1.0
    x = _filters(x, rate, p["presence"])
    x = _shimmer(x, rate, p["shimmer"])
    x = _room(x, rate, p["room"])
    x *= min(0.89, peak_in * 1.05) / (np.max(np.abs(x)) or 1.0)  # rovnaká hlasitosť, bez skreslenia
    return (x * 32767).astype(np.int16)
