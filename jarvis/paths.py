"""Kde Jarvis hľadá svoje súbory: zdrojový priečinok, alebo zbalená aplikácia (Jarvis.app)."""
from __future__ import annotations

import os
import platform
import sys
from pathlib import Path

FROZEN = bool(getattr(sys, "frozen", False))  # beží zo zbalenej aplikácie (PyInstaller)
SYSTEM = platform.system()

# Súbory, ktoré prišli s aplikáciou (ui/, config.example.toml).
CODE = Path(getattr(sys, "_MEIPASS", Path(__file__).resolve().parent))


def _data_dir() -> Path:
    if os.environ.get("JARVIS_HOME"):
        return Path(os.environ["JARVIS_HOME"]).expanduser()
    if not FROZEN:
        return Path(__file__).resolve().parent  # zo zdrojákov: config.toml vedľa jarvis.py
    if SYSTEM == "Darwin":
        return Path.home() / "Library" / "Application Support" / "Jarvis"
    if SYSTEM == "Windows":
        return Path(os.environ.get("APPDATA", Path.home())) / "Jarvis"
    return Path(os.environ.get("XDG_CONFIG_HOME", Path.home() / ".config")) / "jarvis"


# Vaše nastavenia, hlasový odtlačok a stiahnuté modely (aplikácia sama sa nemení).
DATA = _data_dir()


def log_file() -> Path:
    if SYSTEM == "Darwin":
        return Path.home() / "Library" / "Logs" / "Jarvis.log"
    return DATA / "jarvis.log"


def redirect_output() -> None:
    """Aplikácia spustená z Finderu nemá terminál: výpisy idú do logu (Konzola → Jarvis.log)."""
    path = log_file()
    path.parent.mkdir(parents=True, exist_ok=True)
    stream = open(path, "a", encoding="utf-8", buffering=1)
    sys.stdout = sys.stderr = stream
