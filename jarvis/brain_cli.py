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

CODE_NOTE = """

Smieš pracovať aj na projektoch a súboroch vlastnými nástrojmi Claude Code (Read, Glob, Grep, Edit, Write, Bash…). \
Pracovný priečinok je {work_dir}; projekty hľadaj v ňom. Ak má používateľ v Claude Code pripojené služby \
(nástroje mcp__… okrem mcp__jarvis__, napr. Gmail, Drive, GitHub, Kalendár), smieš ich použiť – aj ich \
použitie Jarvis nechá potvrdiť. Úpravy súborov a príkazy v termináli Jarvis \
automaticky nechá potvrdiť používateľa – nepýtaj sa ho na ne sám, jednoducho ich urob; ak niečo zamietne, \
neskúšaj to obísť. Popis príkazu (description pri Bash) píš po slovensky a krátko, napr. \
"spustím testy" – používateľ ho počuje ako otázku. Kód ani dlhé výpisy nečítaj nahlas: povedz stručne, čo si zistil alebo zmenil \
(ktoré súbory a prečo) a či testy prešli."""

READ_ONLY = ["Read", "Glob", "Grep", "LS", "TodoWrite", "Task", "Agent", "ToolSearch", "BashOutput", "NotebookRead"]
EDIT_TOOLS = ["Edit", "MultiEdit", "Write", "NotebookEdit"]


def permission_question(tool: str, inp: dict) -> str:
    """Otázka, ktorú Jarvis položí (nahlas / v okne), keď sa Claude Code pýta na povolenie."""
    def short(s: str, n: int = 140) -> str:
        s = " ".join(str(s).split())
        return s if len(s) <= n else s[: n - 1] + "…"

    path = inp.get("file_path") or inp.get("notebook_path") or ""
    name = os.path.basename(path) or path
    if tool == "Bash":
        what = inp.get("description") or inp.get("command", "")
        return f"Mám spustiť príkaz: {short(what)}?"
    if tool in ("Edit", "MultiEdit", "NotebookEdit"):
        return f"Mám upraviť súbor {name}?"
    if tool == "Write":
        return f"Mám {'prepísať' if path and os.path.exists(path) else 'vytvoriť'} súbor {name}?"
    if tool == "KillShell":
        return "Mám zastaviť bežiaci príkaz?"
    if tool.startswith("mcp__"):  # služba z Claude Code, napr. mcp__claude_ai_Gmail__send_message
        parts = tool.split("__")
        service = parts[1].removeprefix("claude_ai_").replace("_", " ") if len(parts) > 1 else tool
        action = parts[2].replace("_", " ") if len(parts) > 2 else ""
        return f"Mám použiť {service}: {action}?" if action else f"Mám použiť {service}?"
    return f"Mám použiť nástroj {tool.removeprefix('mcp__')}?" + (f" ({short(path)})" if path else "")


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
    def __init__(self, cfg: dict, toolkit: Toolkit, user_name: str = "",
                 confirm: Callable[[str], bool] | None = None) -> None:
        c = cfg["claude"]
        self.claude = find_claude(c.get("claude_path", ""))
        self.model = c.get("cli_model", "")
        self.reset_after = float(c["reset_after_minutes"]) * 60
        self.web = c.get("web_search", True)
        self.code = bool(c.get("code_tools", True))
        self.confirm_edits = bool(c.get("confirm_edits", True))
        self.user_mcp = bool(c.get("user_mcp", True)) and self.code
        self.task_seconds = float(c.get("task_minutes", 30)) * 60
        work = Path(os.path.expanduser(c.get("work_dir") or "~"))
        self.work_dir = work if work.is_dir() else DATA
        self.tools = ToolServer(toolkit)
        if self.code:
            self.confirm = confirm
            self.tools.ask = self._permission
        who = f"používateľa menom {user_name}" if user_name else "svojho používateľa"
        address = f"pane {user_name}" if user_name else "pane"
        self.system = SYSTEM_PROMPT.format(who=who, address=address) + CLI_NOTE + \
            (CODE_NOTE.format(work_dir=self.work_dir) if self.code else "")
        self.session: str | None = None
        self.last_turn = 0.0
        self.proc: subprocess.Popen | None = None
        DATA.mkdir(parents=True, exist_ok=True)

    @property
    def available(self) -> bool:
        return bool(self.claude)

    def reset(self) -> None:
        self.session = None

    def _permission(self, tool: str, inp: dict) -> tuple[bool, str]:
        """Claude Code chce upraviť súbor / spustiť príkaz → Jarvis sa opýta (hlasom alebo v okne)."""
        if not self.confirm:
            return False, "Potvrdenie nie je k dispozícii."
        ok = self.confirm(permission_question(tool, inp))
        return ok, "" if ok else "Používateľ to nepovolil. Neskúšaj to obísť; povedz, čo by bolo treba urobiť."

    def _command(self, prompt: str) -> list[str]:
        web = ["WebSearch", "WebFetch"] if self.web else []
        allowed = ["mcp__jarvis", *web]
        if self.code:  # vlastné nástroje Claude Code; čítanie bez pýtania, zmeny cez Jarvisa
            builtin = "default"
            allowed += READ_ONLY + ([] if self.confirm_edits else EDIT_TOOLS)
        else:
            builtin = ",".join(web)
        cmd = [self.claude, "-p", prompt,
               "--output-format", "stream-json", "--verbose", "--include-partial-messages",
               "--system-prompt", self.system,
               "--tools", builtin,
               *([] if self.user_mcp else ["--strict-mcp-config"]),  # vaše služby z Claude Code + nástroje Jarvisa
               "--mcp-config", self.tools.mcp_config(),
               "--allowedTools", *allowed,
               "--setting-sources", "user,project,local" if self.code else "user"]
        if self.code:
            cmd += ["--permission-prompt-tool", "mcp__jarvis__confirm_action"]
            if not self.web:
                cmd += ["--disallowedTools", "WebSearch", "WebFetch"]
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
        code_calls: dict[str, dict] = {}  # id → vlastné nástroje Claude Code (Read, Edit, Bash…)
        result: dict = {}
        self.proc = subprocess.Popen(self._command(prompt), stdout=subprocess.PIPE, stderr=subprocess.PIPE,
                                     stdin=subprocess.DEVNULL, text=True, encoding="utf-8", errors="replace",
                                     cwd=str(self.work_dir if self.code else DATA), env=_env(), bufsize=1)
        err_lines: list[str] = []
        threading.Thread(target=lambda: err_lines.extend(self.proc.stderr), daemon=True).start()
        killer = threading.Timer(self.task_seconds if self.code else 300, self.proc.kill)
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
                        if block.get("type") != "tool_use":
                            continue
                        name = block.get("name", "")
                        if name not in ("WebSearch", "WebFetch"):
                            if not name.startswith("mcp__jarvis__") and name != "ToolSearch":  # mcp__jarvis__ hlási MCP server
                                info = {"id": block["id"], "name": name, "input": block.get("input") or {}}
                                code_calls[block["id"]] = info
                                emit("tool", info)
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
                        if block.get("type") == "tool_result" and tid in code_calls:
                            emit("tool_done", {**code_calls.pop(tid), "result": _text(block.get("content"))[:300],
                                               "is_error": bool(block.get("is_error"))})
                            continue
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
