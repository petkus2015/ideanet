"""Načítanie konfigurácie z config.toml (s predvolenými hodnotami)."""
from __future__ import annotations

import copy
import json
import os
import re
import tomllib
from pathlib import Path

import keychain
from paths import CODE, DATA

HERE = DATA  # config.toml a voiceprint.npy (v zbalenej aplikácii: ~/Library/Application Support/Jarvis)

DEFAULTS: dict = {
    "claude": {
        "model": "claude-opus-5-5",
        "effort": "low",            # low = najrýchlejšie odpovede pre hlas
        "web_search": True,
        "api_key": "",              # radšej ANTHROPIC_API_KEY alebo `ant auth login`
        "reset_after_minutes": 10,  # po tejto nečinnosti začne novú konverzáciu
        # auto = Claude Code (vaše predplatné), ak je nainštalovaný; inak platené API s kľúčom
        "backend": "auto",          # auto | claude_code | api
        "claude_path": "",          # cesta k príkazu claude, ak ho Jarvis nenájde sám
        "cli_model": "",            # model pre Claude Code (prázdne = váš predvolený)
        "code_tools": True,         # Claude smie pracovať so súbormi, kódom a terminálom (vlastné nástroje Claude Code)
        "work_dir": "~",            # priečinok, v ktorom Claude pracuje (projekty)
        "confirm_edits": True,
        "user_mcp": True,           # aj vaše služby z Claude Code (MCP servery, konektory claude.ai: Gmail, Drive, GitHub…)      # pred úpravou súboru sa opýta; príkazy v termináli sa pýtajú vždy
        "task_minutes": 30,         # najdlhšia úloha (napr. väčšia úprava projektu)
    },
    "user": {
        "name": "",
        "language": "sk",
    },
    "voice": {
        "wake_word": "hey_jarvis",
        "wake_threshold": 0.5,
        "stt_model": "small",
        "stt_device": "auto",
        "preset": "lukas",          # hlas zo zoznamu (voice.VOICE_PRESETS); "" = vlastné tts_*
        "tts_voice": "sk-SK-LukasNeural",
        "tts_rate": "+0%",
        "tts_pitch": "+0Hz",
        "tts_effect": "none",
        "follow_up_seconds": 6,
        "input_device": "",
    },
    "ui": {
        "subtitles": False,         # text odpovede v okne; predvolene len hlas
    },
    "speaker": {
        "enabled": True,
        "threshold": 0.45,
        "voiceprint": "voiceprint.npy",
        "reply_to_strangers": True,
    },
    "home_assistant": {
        "url": "",
        "token": "",
        "confirm_domains": ["lock", "alarm_control_panel", "cover", "garage_door"],
    },
    "pc": {
        "allow_commands": True,
        "confirm_commands": True,
        "allowed_paths": ["~"],
    },
}


def _merge(base: dict, override: dict) -> dict:
    out = copy.deepcopy(base)
    for key, value in override.items():
        if isinstance(value, dict) and isinstance(out.get(key), dict):
            out[key] = _merge(out[key], value)
        else:
            out[key] = value
    return out


def path() -> Path:
    return HERE / "config.toml"


def load(path: str | os.PathLike | None = None) -> dict:
    cfg_path = Path(path) if path else HERE / "config.toml"
    data: dict = {}
    if cfg_path.exists():
        with open(cfg_path, "rb") as fh:
            data = tomllib.load(fh)
    cfg = _merge(DEFAULTS, data)
    # Tajomstvá môžu prísť aj z prostredia, aby neboli v súbore.
    cfg["home_assistant"]["token"] = (os.environ.get("HA_TOKEN") or cfg["home_assistant"]["token"]
                                      or keychain.get("home_assistant_token") or "")
    if not cfg["claude"]["api_key"] and not os.environ.get("ANTHROPIC_API_KEY"):
        cfg["claude"]["api_key"] = keychain.get("anthropic_api_key") or ""
    cfg["home_assistant"]["url"] = os.environ.get("HA_URL", cfg["home_assistant"]["url"]).rstrip("/")
    vp = Path(cfg["speaker"]["voiceprint"])
    cfg["speaker"]["voiceprint"] = str(vp if vp.is_absolute() else HERE / vp)
    from voice import apply_preset
    apply_preset(cfg["voice"])
    return cfg


def has_api_key(cfg: dict) -> bool:
    return bool(cfg["claude"]["api_key"] or os.environ.get("ANTHROPIC_API_KEY") or os.environ.get("ANTHROPIC_AUTH_TOKEN"))


def _toml_value(value) -> str:
    if isinstance(value, bool):
        return "true" if value else "false"
    if isinstance(value, (int, float)):
        return repr(value)
    if isinstance(value, (list, tuple)):
        return "[" + ", ".join(_toml_value(v) for v in value) + "]"
    return json.dumps(str(value), ensure_ascii=False)  # TOML basic string = JSON string


def update(changes: dict[tuple[str, str], object], cfg_path: Path | None = None) -> Path:
    """Zmení hodnoty v config.toml a zachová komentáre. Chýbajúci súbor vytvorí zo vzoru."""
    cfg_path = cfg_path or path()
    if cfg_path.exists():
        lines = cfg_path.read_text(encoding="utf-8").splitlines()
    else:
        example = CODE / "config.example.toml"
        lines = example.read_text(encoding="utf-8").splitlines() if example.exists() else []
    pending = dict(changes)
    section = None
    out: list[str] = []

    def flush(sec):  # kľúče sekcie, ktoré v súbore neboli
        for (s, k), v in list(pending.items()):
            if s == sec:
                out.append(f"{k} = {_toml_value(v)}")
                del pending[(s, k)]

    for line in lines:
        head = re.match(r"\s*\[([^\]]+)\]\s*$", line)
        if head:
            flush(section)
            section = head.group(1).strip()
            out.append(line)
            continue
        m = re.match(r"(\s*#?\s*)([A-Za-z_]+)(\s*=\s*)(.*)$", line)
        if m and (section, m.group(2)) in pending:
            value = pending.pop((section, m.group(2)))
            cm = re.search(r'\s+#[^"\]]*$', m.group(4))  # komentár za hodnotou ponecháme
            comment = cm.group(0) if cm and not m.group(1).strip() else ""
            out.append(f"{m.group(2)} = {_toml_value(value)}{comment}")
            continue
        out.append(line)
    flush(section)
    for sec in sorted({s for s, _ in pending}):
        out += ["", f"[{sec}]"]
        flush(sec)
    cfg_path.parent.mkdir(parents=True, exist_ok=True)
    cfg_path.write_text("\n".join(out) + "\n", encoding="utf-8")
    try:
        os.chmod(cfg_path, 0o600)  # môže obsahovať token
    except OSError:
        pass
    tomllib.loads(cfg_path.read_text(encoding="utf-8"))  # overenie, že je stále platný TOML
    return cfg_path
