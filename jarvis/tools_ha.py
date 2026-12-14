"""Nástroje pre Home Assistant (REST API)."""
from __future__ import annotations

import socket
import time
from concurrent.futures import ThreadPoolExecutor
from typing import Callable

import requests

from toolkit import Toolkit

ConfirmFn = Callable[[str], bool]


class HomeAssistant:
    def __init__(self, url: str, token: str, timeout: float = 10.0) -> None:
        self.url = url.rstrip("/")
        self.session = requests.Session()
        self.session.headers.update({"Authorization": f"Bearer {token}", "Content-Type": "application/json"})
        self.timeout = timeout

    def request(self, method: str, path: str, payload: dict | None = None):
        resp = self.session.request(method, f"{self.url}{path}", json=payload, timeout=self.timeout)
        if resp.status_code == 401:
            raise RuntimeError("Home Assistant odmietol token (401). Skontrolujte long-lived access token.")
        resp.raise_for_status()
        return resp.json() if resp.content else None

    def ping(self) -> str:
        return self.request("GET", "/api/")["message"]

    def template(self, tpl: str) -> str:
        resp = self.session.post(f"{self.url}/api/template", json={"template": tpl}, timeout=self.timeout)
        resp.raise_for_status()
        return resp.content.decode("utf-8", errors="replace")

    _areas: tuple[float, dict[str, str]] = (0.0, {})

    def areas(self) -> dict[str, str]:
        """entity_id → názov miestnosti (z oblastí v Home Assistant). Uloží sa na minútu."""
        stamp, cached = self._areas
        if time.time() - stamp < 60:
            return cached
        tpl = "{% for a in areas() %}{% for e in area_entities(a) %}{{ e }}|{{ area_name(a) }}\n{% endfor %}{% endfor %}"
        out: dict[str, str] = {}
        try:
            for line in self.template(tpl).splitlines():
                eid, _, name = line.partition("|")
                if eid.strip() and name.strip():
                    out[eid.strip()] = name.strip()
        except Exception:  # staršia verzia HA alebo bez oblastí
            pass
        self._areas = (time.time(), out)
        return out

    def summary(self) -> str:
        states = self.request("GET", "/api/states")
        cfg = self.request("GET", "/api/config")
        areas = set(self.areas().values())
        lights = sum(s["entity_id"].startswith("light.") for s in states)
        tvs = sum(s["entity_id"].startswith("media_player.") for s in states)
        return (f"Pripojené: {cfg.get('location_name', 'Home Assistant')} (verzia {cfg.get('version', '?')}) – "
                f"{len(states)} entít, {lights} svetiel, {tvs} prehrávačov/TV, {len(areas)} miestností.")


# ---------------------------------------------------------------- hľadanie v sieti
def _is_ha(url: str, timeout: float = 1.5) -> bool:
    try:
        r = requests.get(f"{url}/manifest.json", timeout=timeout)
        return r.ok and "Home Assistant" in r.text
    except requests.RequestException:
        return False


def _local_ip() -> str | None:
    try:
        with socket.socket(socket.AF_INET, socket.SOCK_DGRAM) as s:
            s.connect(("10.255.255.255", 1))  # nič sa neposiela, len zistí adresu v lokálnej sieti
            return s.getsockname()[0]
    except OSError:
        return None


def _port_open(host: str, port: int = 8123, timeout: float = 0.4) -> bool:
    try:
        with socket.create_connection((host, port), timeout=timeout):
            return True
    except OSError:
        return False


def discover() -> list[str]:
    """Nájde Home Assistant v lokálnej sieti: homeassistant.local a potom celá podsieť na porte 8123."""
    found: list[str] = []
    for url in ("http://homeassistant.local:8123", "http://homeassistant:8123"):
        if _is_ha(url):
            found.append(url)
    ip = _local_ip()
    if ip and not ip.startswith("127."):
        base = ip.rsplit(".", 1)[0]
        hosts = [f"{base}.{i}" for i in range(1, 255)]
        with ThreadPoolExecutor(64) as pool:
            open_hosts = [h for h, ok in zip(hosts, pool.map(_port_open, hosts)) if ok]
        for h in open_hosts:
            url = f"http://{h}:8123"
            if _is_ha(url):
                found.append(url)
    return found


SHORT_ATTRS = ("unit_of_measurement", "device_class", "current_temperature", "temperature", "brightness",
               "color_mode", "color_temp_kelvin", "current_position", "volume_level", "is_volume_muted",
               "source", "media_title", "media_artist", "app_name", "hvac_action", "preset_mode")


def _short_state(s: dict, area: str = "") -> dict:
    attrs = s.get("attributes", {})
    out = {
        "entity_id": s["entity_id"],
        "name": attrs.get("friendly_name", ""),
        "state": s.get("state"),
    }
    if area:
        out["area"] = area
    for key in SHORT_ATTRS:
        if key in attrs:
            out[key] = attrs[key]
    if s["entity_id"].startswith("media_player.") and attrs.get("source_list"):
        out["sources"] = attrs["source_list"][:25]
    return out


def register(kit: Toolkit, ha: HomeAssistant, confirm_domains: list[str], confirm: ConfirmFn, language: str = "sk") -> None:
    @kit.add(
        "ha_find_entities",
        "Nájde zariadenia a entity v Home Assistant (svetlá, TV a prehrávače, zásuvky, senzory, termostaty, "
        "rolety...). Použi vždy pred ovládaním, ak nepoznáš presné entity_id. Vracia entity_id, názov, "
        "miestnosť (area) a stav; pri TV aj zoznam vstupov/aplikácií (sources).",
        {
            "domain": {"type": "string", "description": "Voliteľne doména, napr. light, switch, sensor, climate, cover, media_player, remote."},
            "search": {"type": "string", "description": "Voliteľne text, ktorý musí byť v názve alebo entity_id (bez diakritiky aj s ňou)."},
            "area": {"type": "string", "description": "Voliteľne miestnosť, napr. obývačka, kuchyňa, spálňa."},
        },
    )
    def ha_find_entities(domain: str = "", search: str = "", area: str = ""):
        states = ha.request("GET", "/api/states")
        areas = ha.areas()
        needle, room = _fold(search), _fold(area)
        hits = []
        for s in states:
            eid = s["entity_id"]
            if domain and not eid.startswith(domain + "."):
                continue
            name = s.get("attributes", {}).get("friendly_name", "")
            where = areas.get(eid, "")
            if room and room not in _fold(where) and room not in _fold(name) and room not in _fold(eid):
                continue
            if needle and needle not in _fold(eid) and needle not in _fold(name) and needle not in _fold(where):
                continue
            hits.append(_short_state(s, where))
        if not hits:
            return "Nenašla sa žiadna entita. Skús iný výraz alebo bez filtra domény."
        return {"count": len(hits), "entities": hits[:60], "truncated": len(hits) > 60}

    @kit.add(
        "ha_get_state",
        "Vráti aktuálny stav a atribúty jednej entity Home Assistant.",
        {"entity_id": {"type": "string"}},
        ["entity_id"],
    )
    def ha_get_state(entity_id: str):
        s = ha.request("GET", f"/api/states/{entity_id}")
        attrs = {k: v for k, v in s.get("attributes", {}).items() if not isinstance(v, (list, dict)) or len(str(v)) < 300}
        return {"entity_id": entity_id, "state": s.get("state"), "attributes": attrs, "last_changed": s.get("last_changed")}

    @kit.add(
        "ha_call_service",
        "Zavolá službu Home Assistant, napr. light.turn_on (data: brightness_pct, color_name, "
        "color_temp_kelvin, transition), light.turn_off, switch.toggle, climate.set_temperature, "
        "cover.open_cover / set_cover_position, vacuum.start, scene.turn_on, script.turn_on, "
        "remote.send_command. Na TV radšej ha_media. Viac entít oddeľ čiarkou.",
        {
            "domain": {"type": "string", "description": "Doména služby, napr. light."},
            "service": {"type": "string", "description": "Názov služby, napr. turn_on."},
            "entity_id": {"type": "string", "description": "Cieľová entita (alebo viac oddelených čiarkou)."},
            "data": {"type": "object", "description": "Ďalšie parametre, napr. {\"brightness_pct\": 40} alebo {\"temperature\": 21}."},
        },
        ["domain", "service"],
    )
    def ha_call_service(domain: str, service: str, entity_id: str = "", data: dict | None = None):
        payload = dict(data or {})
        if entity_id:
            ids = [e.strip() for e in entity_id.split(",") if e.strip()]
            payload["entity_id"] = ids[0] if len(ids) == 1 else ids
        if domain in confirm_domains or any(e.split(".")[0] in confirm_domains for e in entity_id.split(",") if e):
            if not confirm(f"Mám naozaj vykonať {domain}.{service} pre {entity_id or 'všetko'}?"):
                return "Používateľ akciu nepotvrdil, nič sa nevykonalo."
        changed = ha.request("POST", f"/api/services/{domain}/{service}", payload) or []
        return {"ok": True, "changed": [_short_state(s) for s in changed][:20]}

    @kit.add(
        "ha_media",
        "Ovládanie TV, reproduktorov a prehrávačov (media_player): zapnúť/vypnúť, hlasitosť, stlmiť, "
        "prehrať/pauza/ďalšia, prepnúť vstup alebo aplikáciu (HDMI 1, Netflix, YouTube…).",
        {
            "entity_id": {"type": "string", "description": "media_player.… (nájdi cez ha_find_entities, domain media_player)."},
            "action": {"type": "string", "enum": ["on", "off", "volume", "volume_up", "volume_down", "mute", "unmute",
                                                  "play", "pause", "play_pause", "stop", "next", "previous", "source"]},
            "value": {"type": "string", "description": "Pri volume číslo 0–100, pri source názov vstupu alebo aplikácie."},
        },
        ["entity_id", "action"],
    )
    def ha_media(entity_id: str, action: str, value: str = ""):
        simple = {"on": "turn_on", "off": "turn_off", "volume_up": "volume_up", "volume_down": "volume_down",
                  "play": "media_play", "pause": "media_pause", "play_pause": "media_play_pause",
                  "stop": "media_stop", "next": "media_next_track", "previous": "media_previous_track"}
        data: dict = {"entity_id": entity_id}
        if action in simple:
            service = simple[action]
        elif action in ("mute", "unmute"):
            service, data["is_volume_muted"] = "volume_mute", action == "mute"
        elif action == "volume":
            try:
                level = float(str(value).replace("%", "").replace(",", "."))
            except ValueError:
                return "Hlasitosť musí byť číslo 0–100."
            service, data["volume_level"] = "volume_set", max(0.0, min(1.0, level / 100 if level > 1 else level))
        elif action == "source":
            sources = ha.request("GET", f"/api/states/{entity_id}").get("attributes", {}).get("source_list") or []
            match = next((x for x in sources if _fold(x) == _fold(value)), None) or \
                next((x for x in sources if _fold(value) in _fold(x)), None)
            if not match:
                return {"error": f"Vstup „{value}“ nepoznám.", "sources": sources[:40]}
            service, data["source"] = "select_source", match
        else:
            return f"Neznáma akcia {action}."
        changed = ha.request("POST", f"/api/services/media_player/{service}", data) or []
        return {"ok": True, "service": f"media_player.{service}",
                "changed": [_short_state(s) for s in changed][:5]}

    @kit.add(
        "ha_assist",
        "Pošle príkaz v prirodzenom jazyku priamo do Home Assistant Assist (vrátane jeho vlastných "
        "intentov a automatizácií). Hodí sa, keď sa príkaz v HA dá povedať jednou vetou.",
        {"text": {"type": "string"}},
        ["text"],
    )
    def ha_assist(text: str):
        res = ha.request("POST", "/api/conversation/process", {"text": text, "language": language})
        speech = (res or {}).get("response", {}).get("speech", {}).get("plain", {}).get("speech", "")
        return {"response_type": (res or {}).get("response", {}).get("response_type"), "speech": speech}


_FOLD = str.maketrans("áäčďéíĺľňóôŕšťúýžÁÄČĎÉÍĹĽŇÓÔŔŠŤÚÝŽ", "aacdeillnoorstuyzAACDEILLNOORSTUYZ")


def _fold(text: str) -> str:
    return text.translate(_FOLD).lower().replace("_", " ")
