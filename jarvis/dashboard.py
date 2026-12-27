"""Stav okna Jarvisa: čo práve robí a čo ukázať v bočných dashboardoch.

Čistý Python bez GUI: dostáva udalosti (počúvam, otázka, nástroj, veta odpovede…)
a skladá z nich `view` – slovník, ktorý okno (ui/app.js) iba vykreslí.
"""
from __future__ import annotations

import json
import os
import threading
from typing import Any, Callable
from urllib.parse import urlparse

IDLE, LISTENING, THINKING, SPEAKING = "pokoj", "počúva", "rozmýšľa", "hovorí"

PANELS = {
    "home": ("Domácnosť", "Akcie"),
    "pc": ("Počítač", "Akcie"),
    "web": ("Zdroje", "Vyhľadávanie"),
    "code": ("Projekt", "Kroky"),
}
CAPTIONS = {
    "home": "Ovládam domácnosť…",
    "pc": "Pracujem na počítači…",
    "web": "Hľadám na webe…",
    "code": "Pracujem na projekte…",
    None: "Premýšľam…",
}
OFF_STATES = {"off", "closed", "locked", "unavailable", "unknown", "idle", "standby", "paused", "not_home"}
STATE_SK = {
    "on": "zapnuté", "off": "vypnuté", "open": "otvorené", "closed": "zatvorené", "opening": "otvára sa",
    "closing": "zatvára sa", "locked": "zamknuté", "unlocked": "odomknuté", "playing": "hrá", "paused": "pauza",
    "idle": "nečinné", "standby": "pohotovosť", "unavailable": "nedostupné", "unknown": "neznámy",
    "heat": "kúri", "cool": "chladí", "auto": "automaticky", "home": "doma", "not_home": "preč",
}
ICONS = {"climate": "°C", "lock": "LCK", "cover": "ROL", "sensor": "SEN", "binary_sensor": "SEN",
         "media_player": "▶", "scene": "SC", "script": "SCR", "camera": "CAM", "vacuum": "VAC"}
MEDIA_SK = {"on": "zapnúť", "off": "vypnúť", "volume": "hlasitosť", "volume_up": "hlasnejšie", "volume_down": "tichšie",
            "mute": "stlmiť", "unmute": "zrušiť stlmenie", "play": "prehrať", "pause": "pauza", "play_pause": "prehrať/pauza",
            "stop": "zastaviť", "next": "ďalšia", "previous": "predošlá", "source": "vstup"}
MAX_DEVICES, MAX_STEPS, MAX_SOURCES, MAX_FILES = 6, 7, 6, 8
# vlastné nástroje Claude Code (práca na projektoch)
CODE_TOOLS = {"Read", "Edit", "MultiEdit", "Write", "NotebookEdit", "NotebookRead", "Bash", "BashOutput",
              "KillShell", "Glob", "Grep", "LS", "TodoWrite", "Task", "Agent"}
FILE_STATE = {"Read": "prečítaný", "NotebookRead": "prečítaný", "Edit": "upravený", "MultiEdit": "upravený",
              "NotebookEdit": "upravený", "Write": "zapísaný"}


def _short_path(path: str) -> str:
    home = os.path.expanduser("~")
    return "~" + path[len(home):] if path.startswith(home) else path


def category(tool: str) -> str | None:
    if tool.startswith("ha_"):
        return "home"
    if tool.startswith("pc_"):
        return "pc"
    if tool in ("web_search", "web_fetch"):
        return "web"
    if tool in CODE_TOOLS:
        return "code"
    return None


def describe(tool: str, data: dict) -> str:
    """Krátky ľudský popis volania nástroja pre zoznam krokov."""
    d = data or {}
    if tool == "ha_call_service":
        target = d.get("entity_id") or "všetko"
        extra = ", ".join(f"{k} {v}" for k, v in (d.get("data") or {}).items())
        return f"{d.get('domain')}.{d.get('service')} → {target}" + (f" ({extra})" if extra else "")
    if tool == "ha_find_entities":
        return "hľadám: " + (" · ".join(filter(None, (d.get("search"), d.get("area"), d.get("domain")))) or "všetky zariadenia")
    if tool == "ha_media":
        return " ".join(filter(None, (d.get("entity_id"), MEDIA_SK.get(d.get("action", ""), d.get("action")), d.get("value"))))
    if tool == "ha_get_state":
        return d.get("entity_id", "")
    if tool == "ha_assist":
        return d.get("text", "")
    if tool == "pc_run_command":
        return d.get("command", "")
    if tool in ("pc_open",):
        return d.get("target", "")
    if tool in ("pc_list_dir", "pc_read_file"):
        return d.get("path", "")
    if tool in ("pc_media", "pc_power"):
        return d.get("action", "")
    if tool == "pc_screenshot":
        return "snímka obrazovky"
    if tool == "pc_system_info":
        return "stav systému"
    if tool == "web_search":
        return d.get("query", "")
    if tool == "web_fetch":
        return d.get("url", "")
    if tool in FILE_STATE:
        return _short_path(d.get("file_path") or d.get("notebook_path") or "")
    if tool == "Bash":
        return d.get("description") or d.get("command", "")
    if tool in ("Glob", "Grep"):
        return d.get("pattern", "") + (f"  v {_short_path(d['path'])}" if d.get("path") else "")
    if tool in ("Task", "Agent"):
        return d.get("description", "pomocník")
    if tool == "TodoWrite":
        todos = d.get("todos") or []
        return f"plán: {len(todos)} krokov"
    text = json.dumps(d, ensure_ascii=False)
    return text if len(text) <= 80 else text[:79] + "…"


def _parse(result: Any) -> Any:
    if isinstance(result, str):
        try:
            return json.loads(result)
        except ValueError:
            return result
    return result


def _keep_area(new: dict, old: dict | None) -> dict:
    if old and old.get("sub") != old.get("id") and new.get("sub") == new.get("id"):
        new["sub"] = old["sub"]  # miestnosť z ha_find_entities
    return new


def _device(s: dict, changed: bool = False) -> dict:
    eid = s.get("entity_id", "")
    domain = eid.split(".")[0]
    attrs = s.get("attributes") or {}
    raw = str(s.get("state", ""))
    name = s.get("name") or attrs.get("friendly_name") or eid
    temp = s.get("temperature", attrs.get("temperature"))
    bright = s.get("brightness", attrs.get("brightness"))
    unit = s.get("unit_of_measurement", attrs.get("unit_of_measurement", ""))
    if domain == "climate" and temp is not None:
        state = f"{temp} °C"
    elif domain == "media_player" and raw not in OFF_STATES and raw:
        vol = s.get("volume_level", attrs.get("volume_level"))
        what = s.get("media_title") or s.get("source") or attrs.get("media_title") or attrs.get("source") or STATE_SK.get(raw, raw)
        state = what + (f" · {round(vol * 100)} %" if isinstance(vol, (int, float)) else "")
    elif raw == "on" and isinstance(bright, (int, float)):
        state = f"{round(bright / 2.55)} %"
    elif unit:
        state = f"{raw} {unit}"
    else:
        state = STATE_SK.get(raw, raw)
    lit = raw not in OFF_STATES and raw != ""
    icon = ICONS.get(domain) or ("ON" if raw == "on" else "OFF" if raw == "off" else domain[:3].upper())
    sub = s.get("area") or eid
    return {"id": eid, "name": name, "sub": sub, "state": state, "icon": icon, "lit": lit, "changed": changed}


def _site(url: str) -> str:
    host = urlparse(url).netloc
    return host[4:] if host.startswith("www.") else host


class Dashboard:
    """Drží stav okna. Každá zmena zavolá on_change(view)."""

    def __init__(self, on_change: Callable[[dict], None] | None = None, voice: bool = False) -> None:
        self.on_change = on_change or (lambda view: None)
        self.lock = threading.RLock()
        self.voice = voice
        self.state = IDLE
        self.verified: str | None = None
        self.confirm_q: dict | None = None
        self.enroll: dict | None = None
        self.setup = False       # chýba Claude Code aj API kľúč → okno otvorí Nastavenia
        self.subtitles = False   # text odpovede v okne (inak len hlas)
        self.speaks = False      # odpovede zaznejú nahlas
        self.can_enroll = False  # hlasové knižnice sú k dispozícii
        self._new_task("")
        self.heard = ""

    # ------------------------------------------------------------ stavy
    def _new_task(self, heard: str) -> None:
        self.heard = heard
        self.reply = ""
        self.caption = ""
        self.error = False
        self.cat: str | None = None
        self.steps: list[dict] = []
        self.devices: dict[str, dict] = {}
        self.sources: list[dict] = []
        self.files: dict[str, dict] = {}
        self.metrics: list[dict] = []
        self.procs: list[dict] = []

    def _emit(self) -> None:
        self.on_change(self.view())

    def idle(self) -> None:
        with self.lock:
            self.state = IDLE
            if not self.reply:
                self.heard = ""
                self.caption = ""
            self._emit()

    def listening(self) -> None:
        with self.lock:
            self.state = LISTENING
            self._new_task("")
            self.caption = "Počúvam, pane…"
            self._emit()

    def set_verified(self, name: str | None) -> None:
        with self.lock:
            self.verified = name
            self._emit()

    def begin(self, text: str) -> None:
        """Nová úloha: vyčistí dashboardy a prejde do práce."""
        with self.lock:
            self._new_task(text)
            self.state = THINKING
            self.caption = CAPTIONS[None]
            self._emit()

    def sentence(self, text: str) -> None:
        with self.lock:
            self.reply = f"{self.reply} {text}".strip()
            self.state = SPEAKING
            self._emit()

    def fail(self, text: str) -> None:
        with self.lock:
            self.reply = text
            self.error = True
            self.state = SPEAKING
            self._emit()

    # ------------------------------------------------------------ nástroje
    def event(self, kind: str, data: dict) -> None:
        with self.lock:
            getattr(self, "_on_" + kind, lambda d: None)(data)
            self._emit()

    def _open_category(self, tool: str) -> None:
        cat = category(tool)
        if cat:
            self.cat = cat
        self.state = THINKING
        self.caption = CAPTIONS[self.cat]

    def _step(self, sid: str) -> dict | None:
        return next((s for s in self.steps if s["id"] == sid), None)

    def _on_tool(self, d: dict) -> None:
        self._open_category(d["name"])
        self._file(d["name"], d.get("input") or {}, "run")
        self.steps.append({"id": d["id"], "tool": d["name"], "text": describe(d["name"], d.get("input") or {}), "status": "run"})

    def _on_tool_done(self, d: dict) -> None:
        step = self._step(d["id"])
        result = _parse(d.get("result"))
        failed = bool(d.get("is_error")) or (isinstance(result, str) and "nepotvrdil" in result)
        if step:
            step["status"] = "err" if failed else "ok"
        self._file(d["name"], d.get("input") or {}, "err" if failed else "ok")
        if failed:
            return
        name, inp = d["name"], d.get("input") or {}
        if name == "ha_find_entities" and isinstance(result, dict):
            for s in result.get("entities", [])[:MAX_DEVICES]:
                self.devices.setdefault(s["entity_id"], _device(s))
        elif name == "ha_get_state" and isinstance(result, dict):
            changed = self.devices.get(result.get("entity_id", ""), {}).get("changed", False)
            self.devices[result["entity_id"]] = _keep_area(_device(result, changed), self.devices.get(result["entity_id"]))
        elif name == "ha_media":
            changed = result.get("changed", []) if isinstance(result, dict) else []
            for s in changed:
                self.devices[s["entity_id"]] = _keep_area(_device(s, True), self.devices.get(s["entity_id"]))
            if not changed and inp.get("entity_id"):
                eid = inp["entity_id"]
                dev = self.devices.get(eid) or _device({"entity_id": eid, "state": ""})
                dev["changed"] = True
                dev["state"] = MEDIA_SK.get(inp.get("action", ""), "✓") + (f" {inp['value']}" if inp.get("value") else "")
                self.devices[eid] = dev
        elif name == "ha_call_service":
            changed = result.get("changed", []) if isinstance(result, dict) else []
            for s in changed:
                self.devices[s["entity_id"]] = _keep_area(_device(s, True), self.devices.get(s["entity_id"]))
            if not changed:  # HA nevrátil nový stav – aspoň označíme cieľ
                for eid in filter(None, (e.strip() for e in str(inp.get("entity_id", "")).split(","))):
                    dev = self.devices.get(eid) or _device({"entity_id": eid, "state": ""})
                    dev["changed"] = True
                    dev["state"] = dev["state"] or "✓"
                    self.devices[eid] = dev
        elif name == "pc_system_info" and isinstance(result, dict):
            pass  # metriky dodáva živé meranie (set_pc)

    def _file(self, tool: str, inp: dict, status: str) -> None:
        """Súbory, ktoré Claude pri práci na projekte číta a mení (ľavý panel „Projekt“)."""
        path = inp.get("file_path") or inp.get("notebook_path")
        if tool not in FILE_STATE or not path:
            return
        f = self.files.get(path) or {"id": path, "name": os.path.basename(path), "sub": _short_path(os.path.dirname(path)),
                                     "icon": (os.path.splitext(path)[1][1:4] or "TXT").upper(), "changed": False}
        writes = tool not in ("Read", "NotebookRead")
        if status == "err":
            f["state"] = "zamietnuté" if writes else "chyba"
        elif status == "run":
            f["state"] = "čakám…" if writes else "čítam…"
        else:
            f["state"] = FILE_STATE[tool]
            f["changed"] = f["changed"] or writes
        f["lit"] = f["changed"]
        self.files.pop(path, None)
        self.files[path] = f  # naposledy použitý na koniec

    def _on_search(self, d: dict) -> None:
        self._open_category("web_search")
        if not self._step(d["id"]):
            self.steps.append({"id": d["id"], "tool": "web_search", "text": d.get("query", ""), "status": "run"})

    def _on_sources(self, d: dict) -> None:
        step = self._step(d["id"])
        if step:
            step["status"] = "err" if d.get("error") else "ok"
        seen = {s["url"] for s in self.sources}
        for r in d.get("results", []):
            if r.get("url") and r["url"] not in seen and len(self.sources) < MAX_SOURCES:
                self.sources.append({"url": r["url"], "site": _site(r["url"]), "title": r.get("title", "")})
                seen.add(r["url"])

    # ------------------------------------------------------------ počítač
    def wants_pc(self) -> bool:
        return self.cat == "pc" and self.state in (THINKING, SPEAKING)

    def set_pc(self, metrics: list[dict], procs: list[dict]) -> None:
        with self.lock:
            self.metrics, self.procs = metrics, procs
            self._emit()

    # ------------------------------------------------------------ potvrdenie
    def ask(self, question: str, buttons: bool, voice: bool) -> None:
        with self.lock:
            self.confirm_q = {"question": question, "buttons": buttons, "voice": voice}
            self._emit()

    def set_enroll(self, info: dict | None) -> None:
        with self.lock:
            self.enroll = info
            self._emit()

    def clear_ask(self) -> None:
        with self.lock:
            self.confirm_q = None
            self._emit()

    # ------------------------------------------------------------ výstup
    def view(self) -> dict:
        with self.lock:
            left = right = None
            if self.cat:
                ltitle, rtitle = PANELS[self.cat]
                if self.cat == "home" and self.devices:
                    items = list(self.devices.values())
                    items.sort(key=lambda x: not x["changed"])
                    left = {"title": ltitle, "kind": "home", "items": items[:MAX_DEVICES]}
                elif self.cat == "pc":
                    left = {"title": ltitle, "kind": "pc", "items": self.metrics}
                elif self.cat == "web" and self.sources:
                    left = {"title": ltitle, "kind": "web", "items": self.sources}
                elif self.cat == "code" and self.files:
                    items = list(self.files.values())[::-1]
                    items.sort(key=lambda x: not x["changed"])
                    left = {"title": ltitle, "kind": "home", "items": items[:MAX_FILES]}
                right = {"title": rtitle, "steps": self.steps[-MAX_STEPS:],
                         "procs": self.procs if self.cat == "pc" else []}
            elif self.steps:
                right = {"title": "Akcie", "steps": self.steps[-MAX_STEPS:], "procs": []}
            return {
                "state": self.state,
                "voice": self.voice,
                "subtitles": self.subtitles,
                "speaks": self.speaks,
                "verified": self.verified,
                "heard": self.heard,
                "caption": self.caption,
                "reply": self.reply,
                "error": self.error,
                "confirm": self.confirm_q,
                "enroll": self.enroll,
                "setup": self.setup,
                "left": left,
                "right": right,
            }


# ---------------------------------------------------------------- meranie PC
def sample_pc(top: int = 5) -> tuple[list[dict], list[dict]]:
    """Živé hodnoty pre dashboard Počítač (psutil)."""
    import os

    import psutil

    def color(pct: float, good_high: bool = False) -> str:
        bad = pct < 20 if good_high else pct > 85
        mid = pct < 40 if good_high else pct > 60
        return "#ff6b4a" if bad else "#ffb347" if mid else "#3fd08a"

    cpu = psutil.cpu_percent(interval=None)
    mem = psutil.virtual_memory()
    root = os.environ.get("SystemDrive", "C:") + "\\" if os.name == "nt" else "/"
    disk = psutil.disk_usage(root)
    metrics = [
        {"label": "Procesor", "value": f"{cpu:.0f} %", "pct": cpu, "color": color(cpu)},
        {"label": "Pamäť", "value": f"{mem.percent:.0f} %", "pct": mem.percent, "color": color(mem.percent)},
        {"label": f"Disk {root.rstrip(chr(92))}", "value": f"{disk.free / 1e9:.0f} GB voľných",
         "pct": disk.percent, "color": color(disk.percent)},
    ]
    bat = psutil.sensors_battery() if hasattr(psutil, "sensors_battery") else None
    if bat is not None:
        metrics.append({"label": "Batéria" + (" (nabíja sa)" if bat.power_plugged else ""),
                        "value": f"{bat.percent:.0f} %", "pct": bat.percent, "color": color(bat.percent, True)})
    by_name: dict[str, int] = {}
    for p in psutil.process_iter(["name", "memory_info"]):
        info = p.info
        if info.get("memory_info") and info.get("name"):
            name = info["name"].removesuffix(".exe")
            by_name[name] = by_name.get(name, 0) + info["memory_info"].rss
    procs = []
    for name, rss in sorted(by_name.items(), key=lambda kv: -kv[1])[:top]:
        gb = rss / 1e9
        procs.append({"name": name, "mem": f"{gb:.1f} GB" if gb >= 1 else f"{rss / 1e6:.0f} MB",
                      "color": "#ff8a5b" if gb > 2 else "#ffd27a" if gb > 1 else "#dbe6f1"})
    return metrics, procs
