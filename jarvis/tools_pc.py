"""Nástroje na ovládanie počítača (Windows, macOS, Linux)."""
from __future__ import annotations

import base64
import io
import os
import platform
import shutil
import subprocess
import sys
import webbrowser
from datetime import datetime
from pathlib import Path
from typing import Callable

from toolkit import Toolkit

ConfirmFn = Callable[[str], bool]
SYSTEM = platform.system()  # "Windows" | "Darwin" | "Linux"
MAX_OUT = 4000


def _open(target: str) -> None:
    if SYSTEM == "Windows":
        os.startfile(target)  # type: ignore[attr-defined]
    elif SYSTEM == "Darwin":
        subprocess.Popen(["open", target])
    else:
        subprocess.Popen(["xdg-open", target])


def _launch_app(name: str) -> None:
    if SYSTEM == "Windows":
        # `start` nájde aplikácie z PATH aj registrované (chrome, spotify, notepad...).
        subprocess.Popen(f'start "" "{name}"', shell=True)
    elif SYSTEM == "Darwin":
        subprocess.Popen(["open", "-a", name])
    else:
        exe = shutil.which(name) or shutil.which(name.lower())
        if not exe:
            raise RuntimeError(f"Aplikácia '{name}' sa nenašla v PATH")
        subprocess.Popen([exe], start_new_session=True)


def register(kit: Toolkit, cfg: dict, confirm: ConfirmFn) -> None:
    allowed = [Path(p).expanduser().resolve() for p in cfg.get("allowed_paths", ["~"])]

    def check_path(path: str) -> Path:
        p = Path(path).expanduser().resolve()
        if not any(p == a or a in p.parents for a in allowed):
            raise PermissionError(f"Cesta {p} je mimo povolených priečinkov {', '.join(map(str, allowed))}")
        return p

    @kit.add(
        "pc_open",
        "Otvorí na počítači aplikáciu (podľa názvu, napr. 'spotify', 'chrome', 'notepad', 'calc'), "
        "webovú adresu (https://...) alebo súbor či priečinok (cesta).",
        {"target": {"type": "string"}},
        ["target"],
    )
    def pc_open(target: str):
        if target.startswith(("http://", "https://")):
            webbrowser.open(target)
            return f"Otvorené v prehliadači: {target}"
        p = Path(target).expanduser()
        if p.exists():
            _open(str(check_path(str(p))))
            return f"Otvorené: {p}"
        _launch_app(target)
        return f"Spúšťam aplikáciu: {target}"

    @kit.add(
        "pc_system_info",
        "Stav počítača: čas, operačný systém, vyťaženie CPU, pamäť, disk, batéria a najnáročnejšie procesy.",
        {},
    )
    def pc_system_info():
        import psutil

        procs = sorted(
            (p.info for p in psutil.process_iter(["name", "memory_percent"]) if p.info.get("memory_percent")),
            key=lambda i: i["memory_percent"], reverse=True,
        )[:5]
        battery = psutil.sensors_battery() if hasattr(psutil, "sensors_battery") else None
        disk = psutil.disk_usage(str(Path.home().anchor or "/"))
        return {
            "time": datetime.now().strftime("%d. %m. %Y %H:%M"),
            "os": f"{SYSTEM} {platform.release()}",
            "cpu_percent": psutil.cpu_percent(interval=0.5),
            "memory_percent": psutil.virtual_memory().percent,
            "disk_free_gb": round(disk.free / 1e9, 1),
            "battery": None if battery is None else {"percent": battery.percent, "plugged": battery.power_plugged},
            "top_memory": [{"name": p["name"], "mem_pct": round(p["memory_percent"], 1)} for p in procs],
        }

    @kit.add(
        "pc_media",
        "Ovládanie médií a hlasitosti počítača (mediálne klávesy).",
        {"action": {"type": "string", "enum": ["play_pause", "next", "previous", "volume_up", "volume_down", "mute"]},
         "times": {"type": "integer", "description": "Koľkokrát stlačiť (pre hlasitosť, 1–20)."}},
        ["action"],
    )
    def pc_media(action: str, times: int = 1):
        import pyautogui

        key = {"play_pause": "playpause", "next": "nexttrack", "previous": "prevtrack",
               "volume_up": "volumeup", "volume_down": "volumedown", "mute": "volumemute"}[action]
        pyautogui.press(key, presses=max(1, min(times, 20)))
        return f"Hotovo: {action} ×{max(1, min(times, 20))}"

    @kit.add(
        "pc_screenshot",
        "Urobí snímku obrazovky, aby si videl, čo má používateľ na monitore.",
        {},
    )
    def pc_screenshot():
        import pyautogui

        img = pyautogui.screenshot()
        img.thumbnail((1568, 1568))
        buf = io.BytesIO()
        img.convert("RGB").save(buf, format="JPEG", quality=80)
        return [
            {"type": "image", "source": {"type": "base64", "media_type": "image/jpeg",
                                         "data": base64.b64encode(buf.getvalue()).decode()}},
            {"type": "text", "text": "Snímka obrazovky používateľa."},
        ]

    @kit.add(
        "pc_list_dir",
        "Vypíše obsah priečinka (len v povolených priečinkoch, predvolene domovský).",
        {"path": {"type": "string", "description": "Cesta, napr. ~/Downloads"}},
        ["path"],
    )
    def pc_list_dir(path: str):
        p = check_path(path)
        items = sorted(p.iterdir(), key=lambda x: x.stat().st_mtime, reverse=True)[:80]
        return [
            {"name": i.name + ("/" if i.is_dir() else ""), "size_kb": None if i.is_dir() else round(i.stat().st_size / 1024),
             "modified": datetime.fromtimestamp(i.stat().st_mtime).strftime("%Y-%m-%d %H:%M")}
            for i in items
        ] or "Priečinok je prázdny."

    @kit.add(
        "pc_read_file",
        "Prečíta textový súbor (prvých ~20 000 znakov).",
        {"path": {"type": "string"}},
        ["path"],
    )
    def pc_read_file(path: str):
        p = check_path(path)
        text = p.read_text(encoding="utf-8", errors="replace")
        return text[:20000] + ("\n…(skrátené)" if len(text) > 20000 else "")

    @kit.add(
        "pc_power",
        "Zamkne, uspí, vypne alebo reštartuje počítač. Vypnutie a reštart vždy potvrdzuje používateľ.",
        {"action": {"type": "string", "enum": ["lock", "sleep", "shutdown", "restart"]}},
        ["action"],
    )
    def pc_power(action: str):
        if action in ("shutdown", "restart", "sleep") and not confirm(
            {"shutdown": "Mám naozaj vypnúť počítač?", "restart": "Mám naozaj reštartovať počítač?",
             "sleep": "Mám uspať počítač?"}[action]):
            return "Používateľ akciu nepotvrdil."
        cmds = {
            "Windows": {"lock": "rundll32.exe user32.dll,LockWorkStation",
                        "sleep": "rundll32.exe powrprof.dll,SetSuspendState 0,1,0",
                        "shutdown": "shutdown /s /t 5", "restart": "shutdown /r /t 5"},
            "Darwin": {"lock": "pmset displaysleepnow", "sleep": "pmset sleepnow",
                       "shutdown": "osascript -e 'tell app \"System Events\" to shut down'",
                       "restart": "osascript -e 'tell app \"System Events\" to restart'"},
            "Linux": {"lock": "loginctl lock-session", "sleep": "systemctl suspend",
                      "shutdown": "systemctl poweroff", "restart": "systemctl reboot"},
        }[SYSTEM]
        subprocess.Popen(cmds[action], shell=True)
        return f"Vykonávam: {action}"

    if not cfg.get("allow_commands", True):
        return

    shell_name = "PowerShell" if SYSTEM == "Windows" else "bash/zsh"

    @kit.add(
        "pc_run_command",
        f"Spustí príkaz v termináli počítača ({shell_name}, {SYSTEM}) a vráti výstup. "
        "Používaj na úlohy, ktoré iné nástroje nepokrývajú. Každý príkaz musí používateľ potvrdiť hlasom, "
        "preto v 'explanation' stručne po slovensky povedz, čo príkaz urobí.",
        {"command": {"type": "string"},
         "explanation": {"type": "string", "description": "Krátke vysvetlenie pre používateľa, čo príkaz robí."}},
        ["command", "explanation"],
    )
    def pc_run_command(command: str, explanation: str):
        print(f"\n  ⚙  Príkaz: {command}")
        if cfg.get("confirm_commands", True) and not confirm(f"{explanation}. Mám to spustiť?"):
            return "Používateľ príkaz nepotvrdil, nič sa nespustilo."
        argv = ["powershell", "-NoProfile", "-Command", command] if SYSTEM == "Windows" else [
            os.environ.get("SHELL", "/bin/bash"), "-c", command]
        try:
            proc = subprocess.run(argv, capture_output=True, text=True, timeout=120,
                                  encoding="utf-8", errors="replace", cwd=str(Path.home()))
        except subprocess.TimeoutExpired:
            return "Príkaz prekročil limit 120 s a bol ukončený."
        out = (proc.stdout or "") + (("\n[stderr]\n" + proc.stderr) if proc.stderr else "")
        if len(out) > MAX_OUT:
            out = out[:MAX_OUT] + f"\n…(skrátené z {len(out)} znakov)"
        return {"exit_code": proc.returncode, "output": out or "(bez výstupu)"}


if __name__ == "__main__":  # rýchly test: python tools_pc.py
    k = Toolkit()
    register(k, {"allowed_paths": ["~"], "allow_commands": False}, lambda q: False)
    print(k.run("pc_system_info", {}), file=sys.stderr)
