"""Rozpoznanie reči (Whisper), hlasový odtlačok (ECAPA) a hlasový výstup (Edge TTS)."""
from __future__ import annotations

import asyncio
import queue
import re
import threading
from pathlib import Path

import numpy as np

RATE = 16000


# ---------------------------------------------------------------- reč → text
class SpeechToText:
    def __init__(self, model_size: str = "small", device: str = "auto", language: str = "sk") -> None:
        from faster_whisper import WhisperModel

        compute = "int8" if device == "cpu" else "default"
        self.model = WhisperModel(model_size, device=device, compute_type=compute)
        self.language = language

    def transcribe(self, audio: np.ndarray) -> str:
        segments, _ = self.model.transcribe(
            audio.astype(np.float32) / 32768.0,
            language=self.language,
            beam_size=1,
            vad_filter=True,
            initial_prompt="Jarvis, zapni svetlo v obývačke. Aké je počasie? Otvor Spotify.",
        )
        text = " ".join(s.text.strip() for s in segments).strip()
        # Odstráni budiace slovo, ak ho Whisper zachytil.
        return re.sub(r"^\W*(hey|hej|ej)?\W*(jarvis|džarvis|darvis)\b\W*", "", text, flags=re.I).strip()


# ---------------------------------------------------------- hlasový odtlačok
class VoicePrint:
    """Overenie hovoriaceho: porovná hlas s vaším nahratým odtlačkom (kosínusová podobnosť)."""

    SOURCE = "speechbrain/spkrec-ecapa-voxceleb"

    def __init__(self, path: str, threshold: float = 0.45) -> None:
        from speechbrain.inference.speaker import EncoderClassifier

        savedir = Path(path).parent / "models" / "ecapa"
        kwargs = {}
        try:  # Windows bez práv na symlinky: kopírovať namiesto odkazov
            from speechbrain.utils.fetching import LocalStrategy
            kwargs["local_strategy"] = LocalStrategy.COPY
        except ImportError:
            pass
        self.encoder = EncoderClassifier.from_hparams(source=self.SOURCE, savedir=str(savedir),
                                                      run_opts={"device": "cpu"}, **kwargs)
        self.path = Path(path)
        self.threshold = threshold
        self.reference = np.load(self.path) if self.path.exists() else None

    @property
    def enrolled(self) -> bool:
        return self.reference is not None

    def embed(self, audio: np.ndarray) -> np.ndarray:
        import torch

        wav = torch.from_numpy(audio.astype(np.float32) / 32768.0).unsqueeze(0)
        with torch.no_grad():
            emb = self.encoder.encode_batch(wav).squeeze().cpu().numpy()
        return emb / np.linalg.norm(emb)

    def score(self, audio: np.ndarray) -> float:
        if self.reference is None:
            raise RuntimeError("Hlasový odtlačok ešte neexistuje – spustite: python jarvis.py enroll")
        return float(np.dot(self.embed(audio), self.reference))

    def is_owner(self, audio: np.ndarray) -> tuple[bool, float]:
        s = self.score(audio)
        return s >= self.threshold, s

    def enroll(self, samples: list[np.ndarray]) -> list[float]:
        embs = [self.embed(a) for a in samples]
        ref = np.mean(embs, axis=0)
        ref /= np.linalg.norm(ref)
        self.path.parent.mkdir(parents=True, exist_ok=True)
        np.save(self.path, ref)
        self.reference = ref
        return [float(np.dot(e, ref)) for e in embs]


# ---------------------------------------------------------------- text → reč
def speakable(text: str) -> str:
    text = re.sub(r"```.*?```", " (kód je na obrazovke) ", text, flags=re.S)
    text = re.sub(r"\[([^\]]+)\]\([^)]+\)", r"\1", text)
    text = re.sub(r"https?://\S+", "odkaz", text)
    text = re.sub(r"[*_#`>|]", "", text).strip()
    from slovak import spoken  # čísla, jednotky a časy slovami v správnom tvare
    return spoken(text)


# Hlasy na výber v Nastaveniach: (popis, hlas, rýchlosť, výška, efekt). Prirodzené, nie filmový robot.
VOICE_PRESETS = {
    "lukas": ("Lukáš – prirodzený", "sk-SK-LukasNeural", "+0%", "+0Hz", "none"),
    "lukas_calm": ("Lukáš – pokojný, hlbší", "sk-SK-LukasNeural", "-6%", "-4Hz", "none"),
    "lukas_warm": ("Lukáš – teplý, ako v miestnosti", "sk-SK-LukasNeural", "-3%", "-2Hz", "room"),
    "viktoria": ("Viktória – prirodzená", "sk-SK-ViktoriaNeural", "+0%", "+0Hz", "none"),
}


def apply_preset(v: dict) -> dict:
    """Ak je zvolený hlas zo zoznamu, prepíše tts_voice/rate/pitch/effect. Prázdne = vlastné nastavenie."""
    p = VOICE_PRESETS.get(v.get("preset", ""))
    if p:
        v["tts_voice"], v["tts_rate"], v["tts_pitch"], v["tts_effect"] = p[1:]
    return v


ENV_FPS = 30


def envelope(samples: np.ndarray, rate: int, fps: int = ENV_FPS) -> list[float]:
    """Hlasitosť reči po krokoch 1/fps s (0–1), aby oko v okne kmitalo presne podľa hlasu."""
    step = max(1, rate // fps)
    n = len(samples) // step
    if n == 0:
        return []
    x = samples[: n * step].astype(np.float32).reshape(n, step)
    rms = np.sqrt(np.mean(x * x, axis=1))
    ref = float(np.percentile(rms, 95)) or 1.0  # hlasné slabiky ≈ 1, pauzy ≈ 0 – pre každú vetu zvlášť
    lv = np.sqrt(np.clip(rms / ref, 0.0, 1.0))
    lv[rms < 120] = 0.0  # ticho
    return [round(float(v), 2) for v in lv]


class Speaker:
    """Hovorí vety v poradí na pozadí, aby prvá veta zaznela skôr, než je hotová celá odpoveď."""

    def __init__(self, voice: str = "sk-SK-LukasNeural", rate: str = "+0%", enabled: bool = True,
                 pitch: str = "+0Hz", effect: str = "none") -> None:
        self.voice, self.rate, self.pitch, self.effect, self.enabled = voice, rate, pitch, effect, enabled
        self.on_audio = None  # zavolá sa s obálkou hlasitosti tesne pred prehraním (oko v okne)
        self.q: queue.Queue[str] = queue.Queue()
        self._offline = None
        threading.Thread(target=self._worker, daemon=True).start()

    def say(self, text: str) -> None:
        text = speakable(text)
        if self.enabled and text:
            self.q.put(text)

    def wait(self) -> None:
        self.q.join()

    def _worker(self) -> None:
        while True:
            text = self.q.get()
            try:
                self._play(text)
            except Exception as exc:
                print(f"  [hlas] {exc}")
            finally:
                self.q.task_done()

    def _play(self, text: str) -> None:
        import sounddevice as sd

        try:
            samples, rate = self._edge(text)
        except Exception as exc:  # bez internetu → offline hlas systému
            print(f"  [hlas] Edge TTS nedostupné ({exc}), používam offline hlas.")
            return self._pyttsx3(text)
        if self.effect != "none":
            from voice_fx import apply
            samples = apply(samples, rate, self.effect)
        if self.on_audio:
            try:
                self.on_audio(envelope(samples, rate), ENV_FPS)
            except Exception as exc:
                print(f"  [okno] {exc}")
        sd.play(samples, rate)
        sd.wait()

    def _edge(self, text: str) -> tuple[np.ndarray, int]:
        import edge_tts
        import miniaudio

        async def synth() -> bytes:
            data = bytearray()
            async for chunk in edge_tts.Communicate(text, self.voice, rate=self.rate,
                                                          pitch=self.pitch).stream():
                if chunk["type"] == "audio":
                    data.extend(chunk["data"])
            return bytes(data)

        mp3 = asyncio.run(synth())
        decoded = miniaudio.decode(mp3, output_format=miniaudio.SampleFormat.SIGNED16,
                                   nchannels=1, sample_rate=24000)
        return np.frombuffer(decoded.samples, dtype=np.int16), 24000

    def _pyttsx3(self, text: str) -> None:
        import pyttsx3

        if self._offline is None:
            self._offline = pyttsx3.init()
            for v in self._offline.getProperty("voices"):
                if "sk" in (v.id + str(v.languages) + v.name).lower():
                    self._offline.setProperty("voice", v.id)
                    break
        self._offline.say(text)
        self._offline.runAndWait()
