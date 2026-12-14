"""Mikrofón, budiace slovo a nahrávanie jednej výpovede."""
from __future__ import annotations

import collections
import queue

import numpy as np

RATE = 16000
FRAME = 1280  # 80 ms – veľkosť rámca, ktorú očakáva openWakeWord


class Mic:
    def __init__(self, device: str | int | None = None) -> None:
        import sounddevice as sd

        if isinstance(device, str) and device.isdigit():
            device = int(device)
        self.q: queue.Queue[np.ndarray] = queue.Queue()
        self.history: collections.deque[np.ndarray] = collections.deque(maxlen=int(2.5 * RATE / FRAME))
        self.on_level = None  # zavolá sa s úrovňou 0–1 počas nahrávania výpovede (oko v okne)
        self.stream = sd.InputStream(samplerate=RATE, channels=1, dtype="int16", blocksize=FRAME,
                                     device=device or None, callback=self._callback)

    def _callback(self, indata, frames, t, status) -> None:
        self.q.put(indata[:, 0].copy())

    def __enter__(self):
        self.stream.start()
        return self

    def __exit__(self, *exc) -> None:
        self.stream.stop()
        self.stream.close()

    def read(self) -> np.ndarray:
        frame = self.q.get()
        self.history.append(frame)
        return frame

    def recent(self) -> np.ndarray:
        """Posledné ~2,5 s zvuku (obsahuje aj budiace slovo)."""
        return np.concatenate(list(self.history)) if self.history else np.zeros(0, np.int16)

    def flush(self) -> None:
        """Zahodí zvuk nazbieraný počas toho, ako Jarvis hovoril."""
        while not self.q.empty():
            try:
                self.q.get_nowait()
            except queue.Empty:
                break
        self.history.clear()

    def record_utterance(self, start_timeout: float = 5.0, max_seconds: float = 20.0,
                         silence_seconds: float = 0.9) -> np.ndarray | None:
        """Nahrá jednu výpoveď: čaká na reč, skončí po tichu. Vráti int16 pole alebo None."""
        frames: list[np.ndarray] = []
        # Hladina šumu z nedávneho zvuku (tichšie rámce pred/okolo budiaceho slova),
        # aby sme zachytili aj vetu vyslovenú hneď za "Hey Jarvis".
        levels = [_rms(h) for h in self.history]
        noise = float(np.percentile(levels, 20)) if levels else None
        speech_started = False
        silent_for = 0.0
        frame_sec = FRAME / RATE
        waited = 0.0  # počítame podľa rámcov, nie hodín – presné aj pri oneskorení
        while True:
            f = self.read()
            rms = _rms(f)
            if self.on_level:
                self.on_level(loudness(rms))
            if noise is None:
                noise = rms
            threshold = max(noise * 2.5, 350.0)
            if not speech_started:
                noise = 0.9 * noise + 0.1 * rms if rms < threshold else noise
                frames = (frames + [f])[-4:]  # kúsok pred začiatkom reči
                if rms > threshold:
                    speech_started = True
                else:
                    waited += frame_sec
                    if waited > start_timeout:
                        return None
                continue
            frames.append(f)
            silent_for = silent_for + frame_sec if rms < threshold else 0.0
            if silent_for >= silence_seconds or len(frames) * frame_sec >= max_seconds:
                break
        audio = np.concatenate(frames)
        return audio if len(audio) > RATE * 0.4 else None


def loudness(rms: float) -> float:
    """RMS (int16) → vnímaná hlasitosť 0–1 (logaritmicky, ticho ≈ 0, hlasná reč ≈ 1)."""
    if rms <= 0:
        return 0.0
    return float(min(1.0, max(0.0, (np.log10(rms) - 2.4) / 1.4)))


def _rms(frame: np.ndarray) -> float:
    return float(np.sqrt(np.mean(frame.astype(np.float32) ** 2))) if len(frame) else 0.0


class WakeWord:
    def __init__(self, model: str, threshold: float = 0.5) -> None:
        import openwakeword
        from openwakeword.model import Model

        if not model.endswith((".onnx", ".tflite")) and not _bundled(openwakeword, model):
            openwakeword.utils.download_models(model_names=[model])
        self.model = Model(wakeword_models=[model], inference_framework="onnx")
        self.threshold = threshold

    def detected(self, frame: np.ndarray) -> bool:
        scores = self.model.predict(frame)
        return max(scores.values(), default=0.0) >= self.threshold

    def reset(self) -> None:
        self.model.reset()


def _bundled(openwakeword, model: str) -> bool:
    """Modely pribalené v aplikácii (Jarvis.app) netreba sťahovať – a do balíka sa ani nedá zapisovať."""
    import os

    paths = [m["model_path"] for name, m in getattr(openwakeword, "MODELS", {}).items() if name.startswith(model)]
    paths += [m["model_path"] for m in getattr(openwakeword, "FEATURE_MODELS", {}).values()]
    return bool(paths) and all(os.path.exists(p.replace(".tflite", ".onnx")) for p in paths)


def beep(freq: float = 880.0, ms: int = 120, volume: float = 0.2) -> None:
    """Krátky tón "počúvam" (neblokuje)."""
    import sounddevice as sd

    t = np.linspace(0, ms / 1000, int(24000 * ms / 1000), endpoint=False)
    tone = (np.sin(2 * np.pi * freq * t) * volume * np.hanning(len(t))).astype(np.float32)
    sd.play(tone, 24000)
