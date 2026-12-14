"""Okno Jarvisa (pywebview): centrované oko a dashboardy podľa toho, na čom práve pracuje.

Okno je HTML z priečinka ui/; Python mu posiela stav (dashboard.Dashboard.view)
a okno volá späť metódy triedy Api (písaný príkaz, mikrofón, potvrdenie).
Hlas, Claude a nástroje bežia v samostatnom vlákne, okno zostáva plynulé.
"""
from __future__ import annotations

import json
import queue
import sys
import threading
import time
from pathlib import Path

from dashboard import Dashboard, sample_pc

UI_DIR = Path(__file__).resolve().parent / "ui"


class Api:
    """Metódy volateľné z okna cez window.pywebview.api.*"""

    def __init__(self, app: "App") -> None:
        self._app = app

    def ready(self) -> dict:
        self._app.loaded.set()
        return self._app.dash.view()

    def send_text(self, text: str) -> None:
        text = str(text).strip()[:2000]
        if text:
            self._app.cmds.put(("text", text))

    def mic(self) -> None:
        if self._app.dash.voice:
            self._app.cmds.put(("mic", None))

    def answer(self, yes: bool) -> None:
        if self._app.jarvis:
            self._app.jarvis.answer(bool(yes))


class App:
    def __init__(self, cfg: dict, voice: bool, mute: bool) -> None:
        self.cfg, self.want_voice, self.mute = cfg, voice, mute
        self.window = None
        self.jarvis = None
        self.loaded = threading.Event()
        self.cmds: queue.Queue = queue.Queue()
        self._pending: dict | None = None
        self._dirty = threading.Event()
        self.dash = Dashboard(on_change=self._push, voice=False)

    # ------------------------------------------------------------ okno
    def _push(self, view: dict) -> None:
        """Zmena stavu → okno. Rýchle zmeny sa zlúčia, posiela sa vždy len najnovší stav."""
        self._pending = view
        self._dirty.set()

    def _pusher(self) -> None:
        self.loaded.wait()
        while True:
            self._dirty.wait()
            self._dirty.clear()
            view, self._pending = self._pending, None
            if view is None or self.window is None:
                continue
            try:
                self.window.evaluate_js("window.jarvisUI && jarvisUI.render(%s)" % json.dumps(view, ensure_ascii=False))
            except Exception as exc:  # okno sa zatvára
                print(f"  [okno] {exc}")
            time.sleep(0.03)

    def _pc_meter(self) -> None:
        """Kým Jarvis pracuje na počítači, dashboard ukazuje živé hodnoty."""
        try:
            import psutil
            psutil.cpu_percent(interval=None)  # prvé meranie je vždy 0
        except ImportError:
            return
        while True:
            time.sleep(1.5)
            if self.dash.wants_pc():
                try:
                    self.dash.set_pc(*sample_pc())
                except Exception as exc:
                    print(f"  [pc] {exc}")

    # ------------------------------------------------------------ jadro
    def _start_jarvis(self):
        from jarvis import Jarvis

        self.dash.caption = "Spúšťam systémy…"
        self.dash.idle()
        if self.want_voice:
            try:
                j = Jarvis(self.cfg, "voice", ui=self.dash)
                if self.mute and j.speaker:
                    j.speaker.enabled = False
                self.dash.voice = True
                return j
            except SystemExit as exc:  # napr. chýba hlasový odtlačok
                reason = str(exc).splitlines()[0]
            except Exception as exc:  # chýba knižnica alebo mikrofón
                reason = f"Hlas sa nepodarilo spustiť ({exc.__class__.__name__}: {exc})."
            print(f"  [hlas] {reason}")
            self.dash.fail(reason + " Pokračujem bez mikrofónu – príkazy píšte.")
        self.cfg["speaker"]["enabled"] = False
        j = Jarvis(self.cfg, "text", ui=self.dash)
        j.confirm_in_window = True
        self.dash.voice = False
        return j

    def engine(self) -> None:
        try:
            self.jarvis = self._start_jarvis()
        except Exception as exc:
            self.dash.fail(f"Jarvis sa nespustil: {exc}")
            raise
        if self.dash.voice:
            self._voice_loop()
        else:
            self.dash.caption = ""
            self.dash.idle()
            self._text_loop()

    def _hold_reply(self) -> None:
        """Bez hlasu nechá odpoveď a dashboardy chvíľu otvorené na prečítanie."""
        seconds = min(14.0, 3.0 + len(self.dash.reply) / 18)
        try:
            cmd = self.cmds.get(timeout=seconds)
            self.cmds.put(cmd)  # nový príkaz preruší čakanie
        except queue.Empty:
            pass

    def _text_loop(self) -> None:
        while True:
            kind, text = self.cmds.get()
            if kind == "text":
                self.jarvis.handle_text(text)
                self._hold_reply()
                self.dash.idle()

    def _voice_loop(self) -> None:
        from audio import WakeWord, beep

        j, v = self.jarvis, self.cfg["voice"]
        wake = WakeWord(v["wake_word"], v["wake_threshold"])
        with j.mic:
            j.say("Systémy online. Som pripravený.")
            j.speaker.wait()
            self.dash.reply = ""
            self.dash.idle()
            j.mic.flush()
            while True:
                try:
                    kind, text = self.cmds.get_nowait()
                except queue.Empty:
                    kind = None
                if kind == "text":
                    j.handle_text(text)
                    self._after_reply()
                elif kind == "mic":
                    beep()
                    self._conversation(None)
                elif wake.detected(j.mic.read()):
                    wake_audio = j.mic.recent()
                    beep()
                    self._conversation(wake_audio)
                    wake.reset()

    def _after_reply(self) -> None:
        j = self.jarvis
        if j.speaker and j.speaker.enabled:
            j.speaker.wait()
        else:
            self._hold_reply()
        j.mic.flush()
        self.dash.idle()

    def _conversation(self, wake_audio) -> None:
        """Jedna výmena + pokračovanie bez budiaceho slova (ako v termináli)."""
        import numpy as np

        j, v = self.jarvis, self.cfg["voice"]
        self.dash.listening()
        audio = j.mic.record_utterance(start_timeout=5 if wake_audio is not None else 6)
        verify = audio if wake_audio is None or audio is None else np.concatenate([wake_audio, audio])
        ok = audio is not None and j.handle_audio(audio, verify_with=verify)
        while ok:
            j.speaker.wait()
            j.mic.flush()
            self.dash.listening()
            follow = j.mic.record_utterance(start_timeout=v["follow_up_seconds"])
            ok = follow is not None and j.handle_audio(follow)
        self._after_reply()

    # ------------------------------------------------------------ spustenie
    def run(self) -> None:
        try:
            import webview
        except ImportError:
            sys.exit("Okno potrebuje balík pywebview:  pip install pywebview\n"
                     "(alebo spustite Jarvisa v termináli:  python jarvis.py voice)")
        self.window = webview.create_window(
            "J.A.R.V.I.S.", url=str(UI_DIR / "index.html"), js_api=Api(self),
            width=1280, height=800, min_size=(380, 640), background_color="#05080F",
        )
        threading.Thread(target=self._pusher, daemon=True).start()
        threading.Thread(target=self._pc_meter, daemon=True).start()
        threading.Thread(target=self.engine, daemon=True).start()
        webview.start()


def run(cfg: dict, voice: bool = True, mute: bool = False) -> None:
    print("\n  J.A.R.V.I.S. sa spúšťa v okne…")
    App(cfg, voice, mute).run()
    print("  Jarvis: Dovidenia.")
