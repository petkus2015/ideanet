"""Okno Jarvisa (pywebview): centrované oko a dashboardy podľa toho, na čom práve pracuje.

Okno je HTML z priečinka ui/; Python mu posiela stav (dashboard.Dashboard.view)
a okno volá späť metódy triedy Api (písaný príkaz, mikrofón, potvrdenie).
Hlas, Claude a nástroje bežia v samostatnom vlákne, okno zostáva plynulé.
"""
from __future__ import annotations

import json
import os
import queue
import sys
import threading
import time
from pathlib import Path

import config
import keychain
from dashboard import Dashboard, sample_pc
from paths import CODE, DATA, FROZEN, log_file

UI_DIR = CODE / "ui"
ENROLL_TRIES = 3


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

    # ------------------------------------------------------------ nastavenia
    def get_settings(self) -> dict:
        return self._app.settings()

    def save_settings(self, data: dict) -> dict:
        return self._app.save_settings(data or {})

    def start_enroll(self) -> None:
        self._app.cmds.put(("enroll", None))

    def set_subtitles(self, on: bool) -> None:
        self._app.set_subtitles(on)

    def preview_voice(self, preset: str) -> None:
        threading.Thread(target=self._app.preview_voice, args=(preset,), daemon=True).start()

    def find_ha(self) -> dict:
        import tools_ha
        return {"urls": tools_ha.discover()}

    def test_ha(self, url: str, token: str) -> dict:
        return self._app.test_ha(url, token)

    def open_url(self, url: str) -> None:
        import webbrowser
        if url.startswith(("http://", "https://")):
            webbrowser.open(url)

    def cancel_enroll(self) -> None:
        self._app.enroll_cancel.set()


class App:
    def __init__(self, cfg: dict, voice: bool, mute: bool) -> None:
        self.cfg, self.want_voice, self.mute = cfg, voice, mute
        self.window = None
        self.jarvis = None
        self.loaded = threading.Event()
        self.enroll_cancel = threading.Event()
        self.cmds: queue.Queue = queue.Queue()
        self.live: queue.Queue = queue.Queue()
        self._pending: dict | None = None
        self._dirty = threading.Event()
        self.dash = Dashboard(on_change=self._push, voice=False)
        self.dash.subtitles = bool(cfg["ui"]["subtitles"])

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

    # ------------------------------------------------------------ hlas → oko
    def _live_sender(self) -> None:
        """Úroveň hlasu ide do okna mimo bežného stavu, aby oko kmitalo bez oneskorenia."""
        self.loaded.wait()
        while True:
            js = self.live.get()
            try:
                if self.window is not None:
                    self.window.evaluate_js(js)
            except Exception as exc:
                print(f"  [okno] {exc}")

    def voice_env(self, env: list[float], fps: int) -> None:
        self.live.put("window.jarvisUI && jarvisUI.speak(%s, %d)" % (json.dumps(env), fps))

    def mic_level(self, x: float) -> None:
        if self.live.qsize() < 3:  # radšej vynechať úroveň než meškať
            self.live.put("window.jarvisUI && jarvisUI.listen(%.2f)" % x)

    def _hook_levels(self, j) -> None:
        if j.speaker:
            j.speaker.on_audio = self.voice_env
        if j.mic:
            j.mic.on_level = self.mic_level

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
        vp_missing = self.cfg["speaker"]["enabled"] and not Path(self.cfg["speaker"]["voiceprint"]).exists()
        from jarvis import brain_kind
        if not brain_kind(self.cfg):
            self.dash.setup = True
            self.dash.fail("Vitajte, pane. Potrebujem Claude Code s vaším predplatným: v Termináli spustite "
                           "curl -fsSL https://claude.ai/install.sh | bash, potom príkaz claude a prihláste sa. "
                           "Potom ma reštartujte.")
        if self.want_voice and vp_missing:
            self.dash.fail("Ešte nepoznám váš hlas. Otvorte Nastavenia a kliknite na „Nahrať hlas“. "
                           "Dovtedy mi príkazy píšte.")
        elif self.want_voice:
            try:
                j = Jarvis(self.cfg, "voice", ui=self.dash)
                if self.mute and j.speaker:
                    j.speaker.enabled = False
                self.dash.voice = True
                self.dash.speaks = bool(j.speaker and j.speaker.enabled)
                self._hook_levels(j)
                return j
            except SystemExit as exc:  # napr. chýba hlasový odtlačok
                reason = str(exc).splitlines()[0]
            except Exception as exc:  # chýba knižnica alebo mikrofón
                reason = f"Hlas sa nepodarilo spustiť ({exc.__class__.__name__}: {exc})."
            print(f"  [hlas] {reason}")
            self.dash.fail(reason + " Pokračujem bez mikrofónu – príkazy píšte.")
        if self.want_voice:
            self.dash.can_enroll = True
        self.cfg["speaker"]["enabled"] = False
        j = Jarvis(self.cfg, "text", ui=self.dash)
        j.confirm_in_window = True
        self.dash.voice = self.dash.speaks = False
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
            if not self.dash.error:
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
            if kind == "enroll":
                self._enroll()
            elif kind == "text":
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
                elif kind == "enroll":
                    self._enroll(j.mic, j.vp)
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

    # ------------------------------------------------------------ nastavenia
    def settings(self) -> dict:
        from brain_cli import find_claude
        from jarvis import brain_kind
        from voice import VOICE_PRESETS

        cfg = config.load()
        env_key = bool(os.environ.get("ANTHROPIC_API_KEY"))
        return {
            "name": cfg["user"]["name"],
            "brain": brain_kind(cfg),
            "claude_path": find_claude(cfg["claude"].get("claude_path", "")) or "",
            "voice_preset": cfg["voice"].get("preset", ""),
            "voice_presets": [{"id": k, "label": p[0]} for k, p in VOICE_PRESETS.items()],
            "subtitles": bool(cfg["ui"]["subtitles"]),
            "code_tools": bool(cfg["claude"]["code_tools"]),
            "work_dir": cfg["claude"]["work_dir"],
            "confirm_edits": bool(cfg["claude"]["confirm_edits"]),
            "user_mcp": bool(cfg["claude"]["user_mcp"]),
            "has_api_key": config.has_api_key(cfg),
            "api_key_from_env": env_key,
            "ha_url": cfg["home_assistant"]["url"],
            "has_ha_token": bool(cfg["home_assistant"]["token"]),
            "speaker_enabled": bool(cfg["speaker"]["enabled"]),
            "enrolled": Path(cfg["speaker"]["voiceprint"]).exists(),
            "can_enroll": self.dash.can_enroll,
            "keychain": keychain.AVAILABLE,
            "data_dir": str(DATA),
            "log": str(log_file()) if FROZEN else "",
        }

    def save_settings(self, d: dict) -> dict:
        try:
            changes = {
                ("user", "name"): str(d.get("name", "")).strip()[:60],
                ("home_assistant", "url"): str(d.get("ha_url", "")).strip().rstrip("/"),
                ("speaker", "enabled"): bool(d.get("speaker_enabled", True)),
            }
            if "code_tools" in d:
                work = str(d.get("work_dir", "")).strip() or "~"
                if not Path(os.path.expanduser(work)).is_dir():
                    return {"ok": False, "error": f"Priečinok {work} neexistuje."}
                changes[("claude", "code_tools")] = bool(d["code_tools"])
                changes[("claude", "work_dir")] = work
                changes[("claude", "confirm_edits")] = bool(d.get("confirm_edits", True))
                changes[("claude", "user_mcp")] = bool(d.get("user_mcp", True))
            if d.get("voice_preset") in __import__("voice").VOICE_PRESETS:
                changes[("voice", "preset")] = d["voice_preset"]
            for field, (section, key, kc_name) in {
                "api_key": ("claude", "api_key", "anthropic_api_key"),
                "ha_token": ("home_assistant", "token", "home_assistant_token"),
            }.items():
                value = str(d.get(field, "")).strip()
                if not value:
                    continue  # prázdne pole = ponechať uložený kľúč
                if keychain.AVAILABLE and keychain.set(kc_name, value):
                    changes[(section, key)] = ""  # kľúč je v Kľúčenke, nie v súbore
                else:
                    changes[(section, key)] = value
            config.update(changes)
        except Exception as exc:
            return {"ok": False, "error": str(exc)}
        threading.Timer(0.4, restart).start()
        return {"ok": True}

    def test_ha(self, url: str, token: str) -> dict:
        import tools_ha

        url = (url or "").strip().rstrip("/")
        token = (token or "").strip() or config.load()["home_assistant"]["token"]
        if not url:
            return {"ok": False, "message": "Zadajte adresu Home Assistant."}
        if not token:
            return {"ok": False, "message": "Chýba token – vytvorte ho tlačidlom vyššie."}
        try:
            return {"ok": True, "message": tools_ha.HomeAssistant(url, token).summary()}
        except Exception as exc:
            text = str(exc)
            if "401" in text:
                text = "Home Assistant odmietol token. Vytvorte nový a vložte ho sem."
            elif "Connection" in text or "Max retries" in text or "timed out" in text:
                text = "Na tejto adrese Home Assistant neodpovedá. Skúste Nájsť v sieti."
            return {"ok": False, "message": text}

    def set_subtitles(self, on: bool) -> None:
        self.dash.subtitles = bool(on)
        self.dash._emit()
        try:
            config.update({("ui", "subtitles"): bool(on)})
        except Exception as exc:
            print(f"  [nastavenia] {exc}")

    def preview_voice(self, preset: str) -> None:
        from voice import VOICE_PRESETS, Speaker

        p = VOICE_PRESETS.get(preset)
        if not p:
            return
        name = self.cfg["user"]["name"]
        text = (f"Dobrý deň, {name}. " if name else "Dobrý deň. ") + \
            "Takto budem znieť. V obývačke je dvadsaťjeden stupňov a dvere sú zamknuté."
        try:
            sp = Speaker(p[1], p[2], pitch=p[3], effect=p[4])
            sp.on_audio = self.voice_env
            sp.say(text)
        except Exception as exc:
            print(f"  [hlas] {exc}")

    # ------------------------------------------------------------ hlasový odtlačok
    def _enroll(self, mic=None, vp=None) -> None:
        """Sprievodca v okne: prečítate 6 viet, Jarvis si uloží odtlačok vášho hlasu."""
        from jarvis import ENROLL_SENTENCES

        self.enroll_cancel.clear()
        total = len(ENROLL_SENTENCES)
        show = lambda **kw: self.dash.set_enroll({"total": total, **kw})  # noqa: E731
        show(step=0, sentence="", status="loading", message="Pripravujem mikrofón a model hlasu…")
        own_mic = None
        try:
            from audio import Mic
            from voice import VoicePrint

            if vp is None:
                vp = VoicePrint(self.cfg["speaker"]["voiceprint"], self.cfg["speaker"]["threshold"])
            if mic is None:
                own_mic = mic = Mic(self.cfg["voice"]["input_device"] or None).__enter__()
                mic.on_level = self.mic_level
            samples = []
            for i, sentence in enumerate(ENROLL_SENTENCES, 1):
                for attempt in range(ENROLL_TRIES):
                    if self.enroll_cancel.is_set():
                        show(step=i, sentence="", status="cancelled", message="Nahrávanie zrušené.")
                        return
                    show(step=i, sentence=sentence, status="listening",
                         message="Prečítajte nahlas:" if attempt == 0 else "Nič som nepočul, skúste znova:")
                    mic.flush()
                    audio = mic.record_utterance(start_timeout=8, max_seconds=12, silence_seconds=1.2)
                    if audio is not None and len(audio) > 16000 * 1.5:
                        samples.append(audio)
                        break
                else:
                    show(step=i, sentence="", status="error", message="Nepočul som vás. Skontrolujte mikrofón a skúste to znova.")
                    return
            show(step=total, sentence="", status="saving", message="Ukladám odtlačok vášho hlasu…")
            scores = vp.enroll(samples)
            threshold = round(max(0.25, min(scores) - 0.15), 2)
            config.update({("speaker", "enabled"): True, ("speaker", "threshold"): threshold})
            print(f"  [hlas] odtlačok uložený, zhoda {', '.join(f'{s:.2f}' for s in scores)}, prah {threshold}")
            show(step=total, sentence="", status="done",
                 message="Hotovo, pane. Váš hlas poznám. Reštartujem sa, aby som počúval na „Hey Jarvis“.")
            time.sleep(2.5)
            restart()
        except Exception as exc:
            print(f"  [hlas] nahrávanie zlyhalo: {exc}")
            show(step=0, sentence="", status="error", message=f"Nahrávanie zlyhalo: {exc}")
        finally:
            if own_mic is not None:
                own_mic.__exit__(None, None, None)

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
        threading.Thread(target=self._live_sender, daemon=True).start()
        threading.Thread(target=self._pc_meter, daemon=True).start()
        threading.Thread(target=self.engine, daemon=True).start()
        webview.start()


def restart() -> None:
    """Spustí aplikáciu nanovo (po zmene nastavení alebo nahratí hlasu)."""
    print("  Reštartujem…", flush=True)
    args = sys.argv[1:] if FROZEN else sys.argv
    os.execv(sys.executable, [sys.executable, *args])


def run(cfg: dict, voice: bool = True, mute: bool = False) -> None:
    print("\n  J.A.R.V.I.S. sa spúšťa v okne…")
    DATA.mkdir(parents=True, exist_ok=True)
    App(cfg, voice, mute).run()
    print("  Jarvis: Dovidenia.")
