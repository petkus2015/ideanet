"""Mozog cez Claude Code: Jarvis je nadstavba nad Claude, ktorý máte nainštalovaný a prihlásený.

Netreba platený API kľúč – používa sa vaše predplatné Claude (Pro/Max), s ktorým ste
prihlásení v Claude Code (`claude`). Každá otázka spustí `claude -p`, rozhovor pokračuje
cez --resume. Nástroje Jarvisa (domácnosť, počítač) dostane Claude cez lokálny MCP server,
vyhľadávanie a čítanie webu cez vstavané nástroje WebSearch a WebFetch.
"""
from __future__ import annotations

import glob
import json
import os
import re
import shutil
import subprocess
import threading
import time
from datetime import datetime
from pathlib import Path
from typing import Callable

from brain import DAYS, SENTENCE_END, SYSTEM_PROMPT
from mcp_server import ToolServer
from paths import DATA
from toolkit import Toolkit

EXTRA_PATH = ["/opt/homebrew/bin", "/usr/local/bin", str(Path.home() / ".local" / "bin"),
              str(Path.home() / ".claude" / "local"), str(Path.home() / ".npm-global" / "bin"),
              str(Path.home() / ".bun" / "bin")]

CLI_NOTE = """

Beží v rámci Claude Code. Nástroje Jarvisa majú mená mcp__jarvis__… (napr. mcp__jarvis__ha_call_service, \
mcp__jarvis__pc_open). Na aktuálne informácie použi WebSearch, na prečítanie stránky WebFetch."""


def _env() -> dict:
    env = dict(os.environ)
    parts = env.get("PATH", "").split(os.pathsep)
    env["PATH"] = os.pathsep.join(parts + [p for p in EXTRA_PATH if p not in parts])
    env.setdefault("MCP_TOOL_TIMEOUT", "300000")  # potvrdenie hlasom môže chvíľu trvať
    env.pop("ANTHROPIC_API_KEY", None)  # vždy predplatné, nie platené API
    return env


def find_claude(configured: str = "") -> str | None:
    """Nájde príkaz `claude` aj pri spustení z Finderu (tam je PATH veľmi krátka)."""
    if configured:
        return configured if os.path.exists(os.path.expanduser(configured)) else None
    found = shutil.which("claude", path=_env()["PATH"])
    if found:
        return found
    home = Path.home()
    candidates = sorted(glob.glob(str(home / "Library/Application Support/Claude/claude-code/*/claude")), reverse=True)
    candidates += [str(home / ".claude/local/claude")]
    return next((c for c in candidates if os.access(c, os.X_OK)), None)


class ClaudeCodeError(RuntimeError):
    pass


class ClaudeCodeBrain:
    def __init__(self, cfg: dict, toolkit: Toolkit, user_name: str = "") -> None:
        c = cfg["claude"]
        self.claude = find_claude(c.get("claude_path", ""))
        self.model = c.get("cli_model", "")
        self.reset_after = float(c["reset_after_minutes"]) * 60
        self.web = c.get("web_search", True)
        self.tools = ToolServer(toolkit)
        who = f"používateľa menom {user_name}" if user_name else "svojho používateľa"
        address = f"pane {user_name}" if user_name else "pane"
        self.system = SYSTEM_PROMPT.format(who=who, address=address) + CLI_NOTE
        self.session: str | None = None
        self.last_turn = 0.0
        self.proc: subprocess.Popen | None = None
        DATA.mkdir(parents=True, exist_ok=True)

    @property
    def available(self) -> bool:
        return bool(self.claude)

    def reset(self) -> None:
        self.session = None

    def _command(self, prompt: str) -> list[str]:
        builtin = "WebSearch,WebFetch" if self.web else ""
        cmd = [self.claude, "-p", prompt,
               "--output-format", "stream-json", "--verbose", "--include-partial-messages",
               "--system-prompt", self.system,
               "--tools", builtin,
               "--strict-mcp-config", "--mcp-config", self.tools.mcp_config(),
               "--allowedTools", "mcp__jarvis", *(["WebSearch", "WebFetch"] if self.web else []),
               "--setting-sources", "user"]
        if self.model:
            cmd += ["--model", self.model]
        if self.session:
            cmd += ["--resume", self.session]
        return cmd

    def ask(self, text: str, on_sentence: Callable[[str], None] | None = None,
            on_tool: Callable[[str], None] | None = None,
            on_event: Callable[[str, dict], None] | None = None) -> str:
        if not self.claude:
            raise ClaudeCodeError("Claude Code nie je nainštalovaný.")
        if time.time() - self.last_turn > self.reset_after:
            self.reset()
        emit = on_event or (lambda kind, data: None)
        say = on_sentence or (lambda s: None)
        self.tools.emit = lambda kind, data: (on_tool(data["name"]) if on_tool and kind == "tool" else None, emit(kind, data))
        n = datetime.now()
        prompt = f"{text}\n\n[čas: {DAYS[n.weekday()]} {n:%d. %m. %Y, %H:%M}]"

        spoken: list[str] = []
        buf = ""
        web_calls: dict[str, str] = {}  # id → WebSearch | WebFetch
        result: dict = {}
        self.proc = subprocess.Popen(self._command(prompt), stdout=subprocess.PIPE, stderr=subprocess.PIPE,
                                     stdin=subprocess.DEVNULL, text=True, encoding="utf-8", errors="replace",
                                     cwd=str(DATA), env=_env(), bufsize=1)
        err_lines: list[str] = []
        threading.Thread(target=lambda: err_lines.extend(self.proc.stderr), daemon=True).start()
        killer = threading.Timer(300, self.proc.kill)
        killer.start()
        try:
            for line in self.proc.stdout:
                try:
                    ev = json.loads(line)
                except ValueError:
                    continue
                kind = ev.get("type")
                if kind == "system" and ev.get("subtype") == "init":
                    self.session = ev.get("session_id") or self.session
                elif kind == "stream_event":
                    e = ev.get("event") or {}
                    if e.get("type") == "content_block_delta" and (e.get("delta") or {}).get("type") == "text_delta":
                        buf += e["delta"]["text"]
                        while m := SENTENCE_END.match(buf):
                            sentence, buf = m.group(1).strip(), buf[m.end():]
                            spoken.append(sentence)
                            say(sentence)
                    elif e.get("type") == "content_block_stop" and buf.strip():
                        spoken.append(buf.strip())
                        say(buf.strip())
                        buf = ""
                elif kind == "assistant":
                    for block in (ev.get("message") or {}).get("content", []):
                        if block.get("type") != "tool_use" or block.get("name") not in ("WebSearch", "WebFetch"):
                            continue
                        web_calls[block["id"]] = block["name"]
                        inp = block.get("input") or {}
                        if block["name"] == "WebSearch":
                            emit("search", {"id": block["id"], "query": inp.get("query", "")})
                        else:
                            emit("tool", {"id": block["id"], "name": "web_fetch", "input": {"url": inp.get("url", "")}})
                elif kind == "user":
                    content = (ev.get("message") or {}).get("content")
                    for block in content if isinstance(content, list) else []:
                        tid = block.get("tool_use_id")
                        if block.get("type") != "tool_result" or tid not in web_calls:
                            continue
                        raw = _text(block.get("content"))
                        if web_calls[tid] == "WebSearch":
                            emit("sources", {"id": tid, "results": _links(raw), "error": bool(block.get("is_error"))})
                        else:
                            emit("tool_done", {"id": tid, "name": "web_fetch", "input": {}, "result": raw[:200],
                                               "is_error": bool(block.get("is_error"))})
                elif kind == "result":
                    result = ev
                    self.session = ev.get("session_id") or self.session
            self.proc.wait()
        finally:
            killer.cancel()
            self.tools.emit = lambda kind, data: None
        if buf.strip():
            spoken.append(buf.strip())
            say(buf.strip())

        self.last_turn = time.time()
        if result.get("is_error") or self.proc.returncode not in (0, None) and not spoken:
            detail = (result.get("result") or "".join(err_lines) or "").strip()
            print(f"  [claude] {result.get('subtype', '')} {detail[:500]}")
            if re.search(r"log ?in|logged|auth|credential|/login", detail, re.I):
                raise ClaudeCodeError("Claude Code nie je prihlásený. V Termináli spustite príkaz claude a prihláste sa.")
            if re.search(r"limit|usage|quota", detail, re.I):
                raise ClaudeCodeError("Vyčerpali ste limit predplatného Claude. Skúste to neskôr.")
            if "No conversation found" in detail:
                self.reset()
            if not spoken:
                raise ClaudeCodeError("Claude Code neodpovedal: " + (detail[:160] or "neznáma chyba"))
        if not spoken and result.get("result"):
            spoken.append(result["result"].strip())
            say(spoken[-1])
        return " ".join(spoken)


def _text(content) -> str:
    if isinstance(content, str):
        return content
    if isinstance(content, list):
        return "\n".join(c.get("text", "") for c in content if isinstance(c, dict))
    return ""


def _links(raw: str) -> list[dict]:
    """Výsledok WebSearch obsahuje zoznam odkazov ako JSON: [{"title": …, "url": …}, …]."""
    out = []
    for m in re.finditer(r'\{"title":\s*"((?:[^"\\]|\\.)*)",\s*"url":\s*"([^"]+)"\}', raw):
        try:
            title = json.loads(f'"{m.group(1)}"')
        except ValueError:
            title = m.group(1)
        out.append({"title": title, "url": m.group(2)})
    return out
