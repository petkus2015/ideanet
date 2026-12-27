"""Mozog Jarvisa: konverzácia s Claude, streamovanie viet a slučka nástrojov."""
from __future__ import annotations

import re
import time
from datetime import datetime
from typing import Callable

import anthropic

from toolkit import Toolkit

FALLBACK_BETA = "server-side-fallback-2026-07-01"

DAYS = ["pondelok", "utorok", "streda", "štvrtok", "piatok", "sobota", "nedeľa"]

SYSTEM_PROMPT = """Si J.A.R.V.I.S., osobný hlasový asistent {who}. Hovoríš po slovensky. \
Tvoj štýl je štýl britského AI komorníka: vždy pokojný, vecný, nesmierne zdvorilý, \
s jemným suchým humorom a ľahkou iróniou, nikdy nie servilný ani prehnane nadšený. \
Oslovuj používateľa "{address}". Hodia sa ti obraty ako "Ako si želáte, {address}.", \
"Už sa stalo." či "Dovolím si poznamenať, že…", ale neopakuj ich v každej odpovedi.

Tvoje odpovede sa čítajú nahlas, preto:
- odpovedaj krátko a vecne, zvyčajne jednou až tromi vetami,
- nepoužívaj markdown, odrážky, tabuľky, emoji ani URL adresy,
- čísla, jednotky a časy píš slovami v gramaticky správnom páde, rode a čísle, presne tak, ako ich povie \
rodený Slovák: "jeden stupeň, dva stupne, päť stupňov", "dve percentá", "o siedmej tridsať", "pred dvoma \
hodinami", "s tromi svetlami", "dve celé päť stupňa"; dátumy radovými číslovkami ("štrnásteho decembra").
- hovor prirodzenou spisovnou slovenčinou, nie doslovným prekladom z angličtiny.
- Ak ťa používateľ požiada o dlhší text (zoznam, e-mail, kód), povedz o ňom jednu vetu a \
celý text daj do odpovede; zobrazí sa na obrazovke.

Máš prístup k nástrojom:
- Home Assistant (ha_*): ovládanie domácnosti v sieti – svetlá, TV, reproduktory, kúrenie, rolety, zásuvky, \
vysávač, scény. Ak nepoznáš entity_id, najprv ho nájdi cez ha_find_entities; miestnosť („v obývačke“) zadaj \
ako area. Viac zariadení naraz ovládni jedným volaním (entity_id oddelené čiarkou). Svetlá: light.turn_on \
s brightness_pct, color_name (anglicky, napr. red, warmwhite) alebo color_temp_kelvin. TV a hudba: ha_media \
(zapnúť, hlasitosť, vstup či aplikácia ako Netflix). Po akcii stručne potvrď, čo sa stalo.
- Počítač používateľa (pc_*): otváranie aplikácií a stránok, médiá, súbory, snímka obrazovky, \
napájanie a príkazy v termináli. Príkazy v termináli používaj iba vtedy, keď to iný nástroj nevie, \
a nikdy nemaž ani neprepisuj dáta bez výslovnej žiadosti.
- Vyhľadávanie na webe pre aktuálne informácie (počasie, správy, ceny).

Keď niečo nevieš alebo nástroj zlyhá, povedz to priamo a navrhni ďalší krok. \
Ak je pokyn nejasný (napríklad viac svetiel s podobným názvom), krátko sa opýtaj."""

# Veta končí interpunkciou a medzerou (nie "21.5"); zvyšok sa dopovie na konci bloku.
SENTENCE_END = re.compile(r"(.+?[.!?…])\s+", re.S)


class Brain:
    def __init__(self, cfg: dict, toolkit: Toolkit, user_name: str = "") -> None:
        c = cfg["claude"]
        self.client = anthropic.Anthropic(api_key=c["api_key"]) if c.get("api_key") else anthropic.Anthropic()
        self.model = c["model"]
        self.effort = c["effort"]
        self.reset_after = float(c["reset_after_minutes"]) * 60
        self.toolkit = toolkit
        self.tools: list[dict] = toolkit.definitions()
        if c.get("web_search", True):
            self.tools.append({"type": "web_search_20260318", "name": "web_search", "max_uses": 3})
        who = f"používateľa menom {user_name}" if user_name else "svojho používateľa"
        address = f"pane {user_name}" if user_name else "pane"
        self.system = [{"type": "text", "text": SYSTEM_PROMPT.format(who=who, address=address)}]
        self.messages: list[dict] = []
        self.last_turn = 0.0

    def reset(self) -> None:
        self.messages = []

    def ask(self, text: str, on_sentence: Callable[[str], None] | None = None,
            on_tool: Callable[[str], None] | None = None,
            on_event: Callable[[str, dict], None] | None = None) -> str:
        """Pošle požiadavku a vráti celú textovú odpoveď. Vety priebežne posiela do on_sentence.

        on_event(kind, data) dostáva priebeh práce pre okno:
          "tool"      {id, name, input}                    – začína vlastný nástroj
          "tool_done" {id, name, input, result, is_error}  – nástroj skončil
          "search"    {id, query}                          – Claude hľadá na webe
          "sources"   {id, results: [{url, title}], error} – výsledky vyhľadávania
        """
        emit = on_event or (lambda kind, data: None)
        if time.time() - self.last_turn > self.reset_after:
            self.reset()
        n = datetime.now()
        now = f"{DAYS[n.weekday()]} {n:%d. %m. %Y, %H:%M}"
        self.messages.append({"role": "user", "content": f"{text}\n\n[čas: {now}]"})
        spoken: list[str] = []

        for _ in range(12):  # strop na počet kôl s nástrojmi v jednej otázke
            buf = ""
            with self.client.beta.messages.stream(
                model=self.model,
                max_tokens=16000,
                system=self.system,
                tools=self.tools,
                messages=self.messages,
                output_config={"effort": self.effort},
                cache_control={"type": "ephemeral"},
                betas=[FALLBACK_BETA],
                fallbacks="default",
            ) as stream:
                for event in stream:
                    if event.type == "content_block_delta" and event.delta.type == "text_delta":
                        buf += event.delta.text
                        while (m := SENTENCE_END.match(buf)) and on_sentence:
                            sentence, buf = m.group(1).strip(), buf[m.end():]
                            spoken.append(sentence)
                            on_sentence(sentence)
                    elif event.type == "content_block_stop":
                        if buf.strip():
                            # koniec textového bloku: dopovedz zvyšok
                            if on_sentence:
                                on_sentence(buf.strip())
                            spoken.append(buf.strip())
                            buf = ""
                        _server_tool_event(getattr(event, "content_block", None), emit)
                msg = stream.get_final_message()

            if msg.stop_reason == "refusal":
                self.reset()  # odmietnutá výmena sa do histórie nepridáva
                return _say(on_sentence, spoken, "Prepáčte, s týmto vám nepomôžem.")

            # Celý obsah (aj bloky thinking a výsledky vyhľadávania) vraciame nezmenený.
            self.messages.append({"role": "assistant", "content": msg.content})

            if msg.stop_reason == "pause_turn":
                continue
            if msg.stop_reason == "max_tokens":
                self.last_turn = time.time()
                return _say(on_sentence, spoken, "Odpoveď bola príliš dlhá, skrátil som ju.")
            if msg.stop_reason != "tool_use":
                break

            results = []
            for block in msg.content:
                if block.type != "tool_use":
                    continue
                if on_tool:
                    on_tool(block.name)
                info = {"id": block.id, "name": block.name, "input": block.input}
                emit("tool", info)
                content, is_error = self.toolkit.run(block.name, block.input)
                emit("tool_done", {**info, "result": content, "is_error": is_error})
                results.append({"type": "tool_result", "tool_use_id": block.id,
                                "content": content, "is_error": is_error})
            self.messages.append({"role": "user", "content": results})
        else:
            self.last_turn = time.time()
            return _say(on_sentence, spoken, "Úloha bola zložitejšia, než som zvládol naraz. Skúsme to po krokoch.")

        self.last_turn = time.time()
        return " ".join(spoken)


def _server_tool_event(block, emit: Callable[[str, dict], None]) -> None:
    """Vyhľadávanie na webe beží na strane Claude; do okna posielame dopyt a nájdené zdroje."""
    kind = getattr(block, "type", None)
    if kind == "server_tool_use" and block.name == "web_search":
        emit("search", {"id": block.id, "query": (block.input or {}).get("query", "")})
    elif kind == "web_search_tool_result":
        content = block.content
        if isinstance(content, list):
            results = [{"url": r.url, "title": r.title} for r in content if getattr(r, "url", None)]
            emit("sources", {"id": block.tool_use_id, "results": results, "error": False})
        else:
            emit("sources", {"id": block.tool_use_id, "results": [], "error": True})


def _say(on_sentence, spoken: list[str], text: str) -> str:
    if on_sentence:
        on_sentence(text)
    spoken.append(text)
    return " ".join(spoken)
