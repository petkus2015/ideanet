"""J.A.R.V.I.S. – hlasový asistent s Claude, Home Assistant a prístupom k PC.

Použitie:
    python jarvis.py              okno Jarvisa + hlas ("Hey Jarvis", overenie hlasu)
    python jarvis.py gui --no-voice   okno bez mikrofónu (príkazy sa píšu)
    python jarvis.py voice        hlasový režim v termináli (bez okna)
    python jarvis.py enroll       nahrá váš hlasový odtlačok
    python jarvis.py text         písaný režim (bez mikrofónu)
    python jarvis.py ptt          hlas na Enter (bez budiaceho slova)
    python jarvis.py check        overí pripojenie ku Claude a Home Assistant
    python jarvis.py voice-test   prehrá ukážku hlasu (aj porovnanie s efektom a bez neho)
    python jarvis.py voices       vypíše dostupné hlasy (slovenské, britské, viacjazyčné)
"""
from __future__ import annotations

import argparse
import re
import sys
import threading

import anthropic

import config
import paths
import tools_ha
import tools_pc
from brain import Brain
from brain_cli import ClaudeCodeBrain, ClaudeCodeError, find_claude
from toolkit import Toolkit

YES = re.compile(r"\b(áno|ano|hej|jasné|jasne|potvrdzujem|môžeš|mozes|daj|spusti|urob|ok|okej|yes)\b", re.I)
NO = re.compile(r"\b(nie|nerob|zruš|zrus|stop|počkaj|pockaj)\b", re.I)

ENROLL_SENTENCES = [
    "Jarvis, zapni svetlo v obývačke a stlm ho na polovicu.",
    "Aké bude zajtra počasie v Bratislave?",
    "Otvor mi prosím Spotify a pusti niečo pokojné.",
    "Pripomeň mi, že o siedmej mám hovor s klientom.",
    "Koľko voľného miesta mám na disku a čo najviac zaťažuje počítač?",
    "Dobrú noc, vypni všetky svetlá a zamkni dvere.",
]


def brain_kind(cfg: dict) -> str:
    """Ktorý mozog použiť: "claude_code" (vaše predplatné), "api" (platený kľúč) alebo "" (žiadny)."""
    backend = cfg["claude"].get("backend", "auto")
    has_cli = bool(find_claude(cfg["claude"].get("claude_path", "")))
    if backend == "claude_code" or (backend == "auto" and has_cli):
        return "claude_code" if has_cli else ""
    return "api" if config.has_api_key(cfg) else ""


def make_brain(cfg: dict, toolkit: Toolkit, confirm=None):
    if brain_kind(cfg) == "claude_code":
        return ClaudeCodeBrain(cfg, toolkit, cfg["user"]["name"], confirm)
    return Brain(cfg, toolkit, cfg["user"]["name"])


class Jarvis:
    def __init__(self, cfg: dict, mode: str, ui=None) -> None:
        self.cfg, self.mode = cfg, mode
        self.ui = ui  # dashboard.Dashboard pre okno, alebo None v termináli
        self.confirm_in_window = False  # okno bez mikrofónu: potvrdenie tlačidlami
        self._answer: bool | None = None
        self._answered = threading.Event()
        self.mic = self.stt = self.vp = self.speaker = None
        if mode in ("voice", "ptt"):
            self._init_voice()
        self.toolkit = Toolkit()
        tools_pc.register(self.toolkit, cfg["pc"], self.confirm)
        ha_cfg = cfg["home_assistant"]
        if ha_cfg["url"] and ha_cfg["token"]:
            ha = tools_ha.HomeAssistant(ha_cfg["url"], ha_cfg["token"])
            tools_ha.register(self.toolkit, ha, ha_cfg["confirm_domains"], self.confirm, cfg["user"]["language"])
        else:
            print("  (Home Assistant nie je nastavený – v config.toml doplňte url a token.)")
        self.brain = make_brain(cfg, self.toolkit, self.confirm)

    # ------------------------------------------------------------ inicializácia
    def _init_voice(self) -> None:
        from audio import Mic
        from voice import Speaker, SpeechToText, VoicePrint

        v, s = self.cfg["voice"], self.cfg["speaker"]
        print("  Načítavam rozpoznávanie reči…")
        self.stt = SpeechToText(v["stt_model"], v["stt_device"], self.cfg["user"]["language"])
        if s["enabled"]:
            print("  Načítavam overenie hlasu…")
            self.vp = VoicePrint(s["voiceprint"], s["threshold"])
            if not self.vp.enrolled:
                sys.exit("Hlasový odtlačok chýba. Najprv spustite:  python jarvis.py enroll\n"
                         "(alebo v config.toml nastavte [speaker] enabled = false)")
        self.speaker = Speaker(v["tts_voice"], v["tts_rate"], pitch=v["tts_pitch"], effect=v["tts_effect"])
        self.mic = Mic(v["input_device"] or None)

    # --------------------------------------------------------------- výstup
    def say(self, text: str) -> None:
        print(f"  Jarvis: {text}")
        if self.ui:
            self.ui.sentence(text)
        if self.speaker:
            self.speaker.say(text)

    def _on_sentence(self, sentence: str) -> None:
        self.say(sentence)

    def _fail(self, text: str) -> None:
        print(f"  Jarvis: {text}")
        if self.ui:
            self.ui.fail(text)
        if self.speaker:
            self.speaker.say(text)

    # ------------------------------------------------------------ potvrdenie
    def confirm(self, question: str) -> bool:
        if self.confirm_in_window:
            return self._confirm_in_window(question)
        if self.mode == "text":
            ans = input(f"  Jarvis: {question} [áno/nie] ").strip()
            return bool(YES.search(ans)) and not NO.search(ans)
        if self.ui:
            self.ui.ask(question, buttons=False, voice=True)
        try:
            return self._confirm_by_voice(question)
        finally:
            if self.ui:
                self.ui.clear_ask()

    def _confirm_in_window(self, question: str, timeout: float = 120) -> bool:
        """Okno bez mikrofónu: otázka s tlačidlami Áno / Nie (bez odpovede = nie)."""
        print(f"  Jarvis: {question} (čakám na potvrdenie v okne)")
        self._answered.clear()
        self._answer = None
        self.ui.ask(question, buttons=True, voice=False)
        try:
            self._answered.wait(timeout)
            return bool(self._answer)
        finally:
            self.ui.clear_ask()

    def answer(self, yes: bool) -> None:
        """Odpoveď z tlačidla v okne (platí iba pre okno bez mikrofónu)."""
        if self.confirm_in_window:
            self._answer = yes
            self._answered.set()

    def _confirm_by_voice(self, question: str) -> bool:
        self.say(question + " Povedzte áno alebo nie.")
        self.speaker.wait()
        self.mic.flush()
        for _ in range(2):
            audio = self.mic.record_utterance(start_timeout=7, max_seconds=6)
            if audio is None:
                break
            if not self._verify(audio, quiet=True):
                self.say("Potvrdenie musí prísť od vás.")
                self.speaker.wait()
                self.mic.flush()
                continue
            ans = self.stt.transcribe(audio)
            print(f"  Vy: {ans}")
            return bool(YES.search(ans)) and not NO.search(ans)
        self.say("Bez potvrdenia to nespustím.")
        return False

    # --------------------------------------------------------------- jadro
    def _verify(self, audio, quiet: bool = False) -> bool:
        if self.vp is None:
            return True
        ok, score = self.vp.is_owner(audio)
        print(f"  [hlas] zhoda {score:.2f} (prah {self.vp.threshold:.2f}) → {'vy' if ok else 'cudzí hlas'}")
        if self.ui and ok:
            self.ui.set_verified(self.cfg["user"]["name"] or "vy")
        if not ok and not quiet and self.cfg["speaker"]["reply_to_strangers"]:
            self.say("Prepáčte, váš hlas nepoznám. Poslúcham iba svojho majiteľa.")
        return ok

    def handle_text(self, text: str) -> None:
        if self.ui:
            self.ui.begin(text)
        try:
            self.brain.ask(text, on_sentence=self._on_sentence,
                           on_tool=lambda name: print(f"  ⚙  {name}"),
                           on_event=self.ui.event if self.ui else None)
        except anthropic.AuthenticationError:
            self._fail("Nemám platný kľúč ku Claude API. Skontrolujte nastavenie.")
        except anthropic.RateLimitError:
            self._fail("Claude je momentálne preťažený, skúste to o chvíľu.")
        except anthropic.APIConnectionError:
            self._fail("Nemám spojenie s internetom.")
        except anthropic.APIStatusError as exc:
            print(f"  [API] {exc.status_code}: {exc.message}")
            self._fail("Pri spojení s Claude nastala chyba.")
        except ClaudeCodeError as exc:
            self._fail(str(exc))
        except Exception as exc:  # napr. chýbajúci kľúč – okno nesmie spadnúť
            import traceback
            traceback.print_exc()
            self._fail(f"Nastala chyba: {exc}")

    def handle_audio(self, audio, verify_with=None) -> bool:
        """Spracuje nahratú výpoveď. Vráti False, ak nebola od majiteľa alebo bola prázdna."""
        if not self._verify(verify_with if verify_with is not None else audio):
            return False
        text = self.stt.transcribe(audio)
        if not text:
            return False
        print(f"\n  Vy: {text}")
        if re.fullmatch(r"\W*(ďakujem|dakujem|to je všetko|stačí|nič)\W*", text, re.I):
            self.say("Rád som pomohol.")
            return False
        self.handle_text(text)
        return True

    # --------------------------------------------------------------- režimy
    def run_voice(self) -> None:
        import numpy as np

        from audio import WakeWord, beep

        v = self.cfg["voice"]
        wake = WakeWord(v["wake_word"], v["wake_threshold"])
        with self.mic:
            self.say("Systémy online. Som pripravený.")
            self.speaker.wait()
            self.mic.flush()
            print(f"\n  Počúvam… povedzte „Hey Jarvis“.  (Ctrl+C ukončí)\n")
            while True:
                if not wake.detected(self.mic.read()):
                    continue
                wake_audio = self.mic.recent()
                beep()
                audio = self.mic.record_utterance(start_timeout=5)
                if audio is not None:
                    # hlas overujeme na budiacom slove + príkaze spolu (dlhšia vzorka = presnejšie)
                    ok = self.handle_audio(audio, verify_with=np.concatenate([wake_audio, audio]))
                    while ok:  # pokračovanie bez budiaceho slova
                        self.speaker.wait()
                        self.mic.flush()
                        follow = self.mic.record_utterance(start_timeout=v["follow_up_seconds"])
                        ok = follow is not None and self.handle_audio(follow)
                self.speaker.wait()
                self.mic.flush()
                wake.reset()

    def run_ptt(self) -> None:
        with self.mic:
            while True:
                input("\n  [Enter] a hovorte… ")
                self.mic.flush()
                audio = self.mic.record_utterance(start_timeout=6)
                if audio is not None:
                    self.handle_audio(audio)
                    self.speaker.wait()

    def run_text(self) -> None:
        print("  Písaný režim. Prázdny riadok alebo Ctrl+C ukončí, /novy začne novú konverzáciu.\n")
        while True:
            text = input("  Vy: ").strip()
            if not text:
                break
            if text == "/novy":
                self.brain.reset()
                continue
            self.handle_text(text)


# ------------------------------------------------------------------ príkazy
def enroll(cfg: dict) -> None:
    from audio import Mic
    from voice import VoicePrint

    vp = VoicePrint(cfg["speaker"]["voiceprint"], cfg["speaker"]["threshold"])
    samples = []
    print("\n  Nahrávanie hlasového odtlačku. Čítajte vety normálnym hlasom, v bežnom prostredí.\n")
    with Mic(cfg["voice"]["input_device"] or None) as mic:
        for i, sentence in enumerate(ENROLL_SENTENCES, 1):
            while True:
                input(f"  {i}/{len(ENROLL_SENTENCES)}  Stlačte Enter a prečítajte:\n      „{sentence}“ ")
                mic.flush()
                audio = mic.record_utterance(start_timeout=6, max_seconds=12, silence_seconds=1.2)
                if audio is not None and len(audio) > 16000 * 1.5:
                    samples.append(audio)
                    print("      ✓ nahraté\n")
                    break
                print("      Nič som nepočul, skúste znova.\n")
    scores = vp.enroll(samples)
    suggested = max(0.25, min(scores) - 0.15)
    print(f"  Odtlačok uložený: {vp.path}")
    print(f"  Zhoda vašich vzoriek s odtlačkom: {', '.join(f'{s:.2f}' for s in scores)}")
    print(f"  Odporúčaný prah v config.toml → [speaker] threshold = {suggested:.2f}")


def check(cfg: dict) -> None:
    client = anthropic.Anthropic(api_key=cfg["claude"]["api_key"]) if cfg["claude"]["api_key"] else anthropic.Anthropic()
    try:
        m = client.models.retrieve(cfg["claude"]["model"])
        print(f"  ✓ Claude API: {m.display_name}")
    except anthropic.APIError as exc:
        print(f"  ✗ Claude API: {exc}")
    ha_cfg = cfg["home_assistant"]
    if ha_cfg["url"] and ha_cfg["token"]:
        try:
            print(f"  ✓ Home Assistant: {tools_ha.HomeAssistant(ha_cfg['url'], ha_cfg['token']).ping()}")
        except Exception as exc:
            print(f"  ✗ Home Assistant: {exc}")
    else:
        print("  – Home Assistant nie je nastavený")
    vp = cfg["speaker"]["voiceprint"]
    print(f"  {'✓' if __import__('os').path.exists(vp) else '–'} Hlasový odtlačok: {vp}")


def voice_test(cfg: dict, text: str | None) -> None:
    from voice import Speaker

    v = cfg["voice"]
    text = text or (f"Dobrý večer, pane {cfg['user']['name']}. " if cfg["user"]["name"] else "Dobrý večer, pane. ")
    text += "Všetky systémy sú online. Teplota v dielni je dvadsaťjeden stupňov a dvere sú zamknuté."
    runs = [(f"s efektom „{v['tts_effect']}“", v["tts_effect"])] if v["tts_effect"] != "none" else []
    for label, effect in runs + [("bez efektu", "none")]:
        print(f"  ▶ {v['tts_voice']}, rýchlosť {v['tts_rate']}, výška {v['tts_pitch']}, {label}")
        sp = Speaker(v["tts_voice"], v["tts_rate"], pitch=v["tts_pitch"], effect=effect)
        sp.say(text)
        sp.wait()
        if effect == "none":
            break


def list_voices() -> None:
    import asyncio

    import edge_tts

    voices = asyncio.run(edge_tts.list_voices())
    for vo in sorted(voices, key=lambda x: x["ShortName"]):
        name = vo["ShortName"]
        if name.startswith(("sk-", "cs-", "en-GB-")) or "Multilingual" in name:
            print(f"  {name:38} {vo['Gender']:7} {vo['Locale']}")
    print("\n  Hlas nastavte v config.toml → [voice] tts_voice. Viacjazyčné hlasy (Multilingual)\n"
          "  vedia aj po slovensky, s cudzím prízvukom – vyskúšajte ich cez voice-test.")


def selftest() -> None:
    """Kontrola zbalenej aplikácie (CI): načítajú sa všetky knižnice a pribalené súbory."""
    import importlib

    failed = []
    for mod in ["brain_cli", "mcp_server", "slovak", "anthropic", "requests", "psutil", "numpy", "sounddevice", "openwakeword", "onnxruntime",
                "faster_whisper", "ctranslate2", "edge_tts", "miniaudio", "speechbrain.inference.speaker",
                "torch", "torchaudio", "webview", "gui", "dashboard", "voice", "voice_fx", "audio",
                "tools_ha", "tools_pc"]:
        try:
            importlib.import_module(mod)
            print(f"  ✓ {mod}")
        except Exception as exc:
            failed.append(mod)
            print(f"  ✗ {mod}: {exc.__class__.__name__}: {exc}")
    import openwakeword

    from audio import _bundled
    checks = {
        "ui/index.html": (paths.CODE / "ui" / "index.html").exists(),
        "config.example.toml": (paths.CODE / "config.example.toml").exists(),
        "hey_jarvis model": _bundled(openwakeword, "hey_jarvis"),
    }
    for name, ok in checks.items():
        print(f"  {'✓' if ok else '✗'} {name}")
        if not ok:
            failed.append(name)
    try:
        from openwakeword.model import Model
        import numpy as np
        m = Model(wakeword_models=["hey_jarvis"], inference_framework="onnx")
        m.predict(np.zeros(1280, dtype=np.int16))
        print("  ✓ budiace slovo beží")
    except Exception as exc:
        failed.append("wakeword")
        print(f"  ✗ budiace slovo: {exc}")
    print("SELFTEST " + ("OK" if not failed else "FAILED: " + ", ".join(failed)))
    sys.exit(1 if failed else 0)


def main() -> None:
    ap = argparse.ArgumentParser(description="J.A.R.V.I.S. – hlasový asistent")
    ap.add_argument("command", nargs="?", default="gui",
                    choices=["gui", "voice", "text", "ptt", "enroll", "check", "voice-test", "voices"])
    ap.add_argument("text", nargs="?", help="vlastný text pre voice-test")
    ap.add_argument("--config", help="cesta ku config.toml")
    ap.add_argument("--mute", action="store_true", help="nehovoriť nahlas")
    ap.add_argument("--no-voice", action="store_true", help="okno bez mikrofónu (príkazy sa píšu)")
    ap.add_argument("--selftest", action="store_true", help=argparse.SUPPRESS)
    # macOS pri spustení z Finderu môže pridať argument -psn_…
    args = ap.parse_args([a for a in sys.argv[1:] if not a.startswith("-psn_")])
    if args.selftest:
        return selftest()
    if paths.FROZEN and args.command == "gui" and not sys.stdout.isatty():
        paths.redirect_output()
    cfg = config.load(args.config)

    if args.command == "enroll":
        return enroll(cfg)
    if args.command == "check":
        return check(cfg)
    if args.command == "voice-test":
        return voice_test(cfg, args.text)
    if args.command == "voices":
        return list_voices()
    if args.command == "gui":
        import gui
        return gui.run(cfg, voice=not args.no_voice, mute=args.mute)
    if args.command == "text":
        cfg["speaker"]["enabled"] = False

    print("\n  J.A.R.V.I.S. sa spúšťa…")
    jarvis = Jarvis(cfg, args.command)
    if args.mute and jarvis.speaker:
        jarvis.speaker.enabled = False
    try:
        {"voice": jarvis.run_voice, "ptt": jarvis.run_ptt, "text": jarvis.run_text}[args.command]()
    except (KeyboardInterrupt, EOFError):
        print("\n  Jarvis: Dovidenia.")


if __name__ == "__main__":
    main()
