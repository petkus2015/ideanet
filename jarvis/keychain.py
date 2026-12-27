"""Tajomstvá (API kľúč, token Home Assistant) v Kľúčenke macOS cez nástroj `security`.

Na iných systémoch vracia None a kľúče sa čítajú z config.toml alebo z premenných prostredia.
"""
from __future__ import annotations

import platform
import subprocess

SERVICE = "Jarvis"
AVAILABLE = platform.system() == "Darwin"


def get(name: str) -> str | None:
    if not AVAILABLE:
        return None
    try:
        out = subprocess.run(["security", "find-generic-password", "-s", SERVICE, "-a", name, "-w"],
                             capture_output=True, text=True, timeout=10)
    except (OSError, subprocess.TimeoutExpired):
        return None
    return out.stdout.strip() or None if out.returncode == 0 else None


def set(name: str, value: str) -> bool:  # noqa: A001 - zámerne krátke meno: keychain.set(...)
    if not AVAILABLE:
        return False
    if not value:
        subprocess.run(["security", "delete-generic-password", "-s", SERVICE, "-a", name],
                       capture_output=True, timeout=10)
        return True
    # -U prepíše existujúcu položku; hodnota ide cez argument (nie do súboru ani logu)
    out = subprocess.run(["security", "add-generic-password", "-s", SERVICE, "-a", name, "-w", value, "-U"],
                         capture_output=True, timeout=10)
    return out.returncode == 0
