"""Načítanie konfigurácie z config.toml (s predvolenými hodnotami)."""
from __future__ import annotations

import copy
import os
import tomllib
from pathlib import Path

HERE = Path(__file__).resolve().parent

DEFAULTS: dict = {
    "claude": {
        "model": "claude-opus-5-5",
        "effort": "low",            # low = najrýchlejšie odpovede pre hlas
        "web_search": True,
        "api_key": "",              # radšej ANTHROPIC_API_KEY alebo `ant auth login`
        "reset_after_minutes": 10,  # po tejto nečinnosti začne novú konverzáciu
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
        "tts_voice": "sk-SK-LukasNeural",
        "tts_rate": "-4%",
        "tts_pitch": "-7Hz",
        "tts_effect": "jarvis",
        "follow_up_seconds": 6,
        "input_device": "",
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


def load(path: str | os.PathLike | None = None) -> dict:
    cfg_path = Path(path) if path else HERE / "config.toml"
    data: dict = {}
    if cfg_path.exists():
        with open(cfg_path, "rb") as fh:
            data = tomllib.load(fh)
    cfg = _merge(DEFAULTS, data)
    # Tajomstvá môžu prísť aj z prostredia, aby neboli v súbore.
    cfg["home_assistant"]["token"] = os.environ.get("HA_TOKEN", cfg["home_assistant"]["token"])
    cfg["home_assistant"]["url"] = os.environ.get("HA_URL", cfg["home_assistant"]["url"]).rstrip("/")
    vp = Path(cfg["speaker"]["voiceprint"])
    cfg["speaker"]["voiceprint"] = str(vp if vp.is_absolute() else HERE / vp)
    return cfg
