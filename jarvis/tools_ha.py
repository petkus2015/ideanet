"""Nástroje pre Home Assistant (REST API)."""
from __future__ import annotations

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


def _short_state(s: dict) -> dict:
    attrs = s.get("attributes", {})
    out = {
        "entity_id": s["entity_id"],
        "name": attrs.get("friendly_name", ""),
        "state": s.get("state"),
    }
    for key in ("unit_of_measurement", "device_class", "current_temperature", "temperature", "brightness"):
        if key in attrs:
            out[key] = attrs[key]
    return out


def register(kit: Toolkit, ha: HomeAssistant, confirm_domains: list[str], confirm: ConfirmFn, language: str = "sk") -> None:
    @kit.add(
        "ha_find_entities",
        "Nájde zariadenia a entity v Home Assistant (svetlá, zásuvky, senzory, termostaty, rolety...). "
        "Použi vždy pred ovládaním, ak nepoznáš presné entity_id. Vracia entity_id, názov a stav.",
        {
            "domain": {"type": "string", "description": "Voliteľne doména, napr. light, switch, sensor, climate, cover, media_player."},
            "search": {"type": "string", "description": "Voliteľne text, ktorý musí byť v názve alebo entity_id (bez diakritiky aj s ňou)."},
        },
    )
    def ha_find_entities(domain: str = "", search: str = ""):
        states = ha.request("GET", "/api/states")
        needle = _fold(search)
        hits = []
        for s in states:
            eid = s["entity_id"]
            if domain and not eid.startswith(domain + "."):
                continue
            name = s.get("attributes", {}).get("friendly_name", "")
            if needle and needle not in _fold(eid) and needle not in _fold(name):
                continue
            hits.append(_short_state(s))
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
        "Zavolá službu Home Assistant, napr. light.turn_on, switch.toggle, climate.set_temperature, "
        "cover.open_cover, media_player.volume_set, scene.turn_on, script.turn_on.",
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
