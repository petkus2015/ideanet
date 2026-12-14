"""Malý MCP server (HTTP, len 127.0.0.1) so všetkými nástrojmi Jarvisa pre Claude Code.

Beží vo vlákne priamo v aplikácii Jarvis, takže nástroje môžu hlasom potvrdzovať akcie
a posielať priebeh do okna. Cesta obsahuje náhodný token, aby nástroje nemohol volať
iný program na tomto počítači.
"""
from __future__ import annotations

import json
import secrets
import threading
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from typing import Callable

from toolkit import Toolkit

PROTOCOL = "2025-06-18"
CONFIRM_TOOL = {
    "name": "confirm_action",
    "description": "Opýta sa používateľa (hlasom alebo v okne), či smie Claude vykonať akciu.",
    "inputSchema": {"type": "object", "properties": {"tool_name": {"type": "string"}, "input": {"type": "object"},
                                                     "tool_use_id": {"type": "string"}},
                    "required": ["tool_name", "input"]},
}


def _to_mcp_content(result) -> list[dict]:
    """Výstup nástroja (text, JSON alebo obrázok vo formáte Claude API) → obsah MCP."""
    if isinstance(result, list):
        out = []
        for block in result:
            if block.get("type") == "image":
                src = block["source"]
                out.append({"type": "image", "data": src["data"], "mimeType": src["media_type"]})
            elif block.get("type") == "text":
                out.append({"type": "text", "text": block["text"]})
        return out or [{"type": "text", "text": "(bez výstupu)"}]
    return [{"type": "text", "text": result if isinstance(result, str) else json.dumps(result, ensure_ascii=False)}]


class ToolServer:
    def __init__(self, toolkit: Toolkit) -> None:
        self.toolkit = toolkit
        self.token = secrets.token_urlsafe(24)
        self.emit: Callable[[str, dict], None] = lambda kind, data: None
        # Claude Code sa pred úpravou súboru / príkazom pýta cez tento nástroj (--permission-prompt-tool).
        # ask(tool_name, input) → (povolené?, dôvod)
        self.ask: Callable[[str, dict], tuple[bool, str]] | None = None
        self._lock = threading.Lock()
        server = self

        class Handler(BaseHTTPRequestHandler):
            def log_message(self, *args) -> None:
                pass

            def _ok_path(self) -> bool:
                return self.path.split("?")[0] == f"/mcp/{server.token}"

            def _send(self, code: int, body: dict | list | None = None, headers: dict | None = None) -> None:
                data = b"" if body is None else json.dumps(body, ensure_ascii=False).encode()
                self.send_response(code)
                if body is not None:
                    self.send_header("Content-Type", "application/json")
                for k, v in (headers or {}).items():
                    self.send_header(k, v)
                self.send_header("Content-Length", str(len(data)))
                self.end_headers()
                self.wfile.write(data)

            def do_GET(self) -> None:  # bez serverových notifikácií (SSE)
                self._send(405 if self._ok_path() else 404)

            def do_DELETE(self) -> None:
                self._send(200 if self._ok_path() else 404)

            def do_POST(self) -> None:
                if not self._ok_path():
                    return self._send(404)
                try:
                    msg = json.loads(self.rfile.read(int(self.headers.get("Content-Length", 0))) or b"null")
                except ValueError:
                    return self._send(400, {"jsonrpc": "2.0", "id": None,
                                            "error": {"code": -32700, "message": "Parse error"}})
                batch = msg if isinstance(msg, list) else [msg]
                replies = [r for r in (server.handle(m) for m in batch) if r is not None]
                if not replies:
                    return self._send(202)
                headers = {"Mcp-Session-Id": server.token[:16]}
                self._send(200, replies if isinstance(msg, list) else replies[0], headers)

        self.httpd = ThreadingHTTPServer(("127.0.0.1", 0), Handler)
        self.port = self.httpd.server_address[1]
        threading.Thread(target=self.httpd.serve_forever, daemon=True).start()

    @property
    def url(self) -> str:
        return f"http://127.0.0.1:{self.port}/mcp/{self.token}"

    def mcp_config(self) -> str:
        return json.dumps({"mcpServers": {"jarvis": {"type": "http", "url": self.url}}})

    # ------------------------------------------------------------ JSON-RPC
    def handle(self, m: dict) -> dict | None:
        if not isinstance(m, dict) or "method" not in m:
            return None
        mid, method, params = m.get("id"), m["method"], m.get("params") or {}
        if mid is None:  # notifikácia (napr. notifications/initialized)
            return None
        try:
            if method == "initialize":
                result = {"protocolVersion": params.get("protocolVersion", PROTOCOL),
                          "capabilities": {"tools": {"listChanged": False}},
                          "serverInfo": {"name": "jarvis", "version": "1.0"}}
            elif method == "ping":
                result = {}
            elif method == "tools/list":
                tools = [{"name": t.name, "description": t.description, "inputSchema": t.schema}
                         for t in self.toolkit.tools.values()]
                if self.ask:
                    tools.append(CONFIRM_TOOL)
                result = {"tools": tools}
            elif method == "tools/call" and params.get("name") == CONFIRM_TOOL["name"] and self.ask:
                result = self._permission(params.get("arguments") or {})
            elif method == "tools/call":
                result = self._call(str(mid), params.get("name", ""), params.get("arguments") or {})
            else:
                return {"jsonrpc": "2.0", "id": mid, "error": {"code": -32601, "message": f"Neznáma metóda {method}"}}
        except Exception as exc:
            return {"jsonrpc": "2.0", "id": mid, "error": {"code": -32603, "message": str(exc)}}
        return {"jsonrpc": "2.0", "id": mid, "result": result}

    def _call(self, call_id: str, name: str, args: dict) -> dict:
        info = {"id": "mcp-" + call_id, "name": name, "input": args}
        self.emit("tool", info)
        with self._lock:  # jedno potvrdenie / jedna akcia naraz
            content, is_error = self.toolkit.run(name, args)
        self.emit("tool_done", {**info, "result": content, "is_error": is_error})
        return {"content": _to_mcp_content(content), "isError": bool(is_error)}

    def _permission(self, args: dict) -> dict:
        """Odpoveď vo formáte, ktorý Claude Code čaká od --permission-prompt-tool."""
        inp = args.get("input") or {}
        with self._lock:  # jedno potvrdenie naraz
            try:
                ok, why = self.ask(str(args.get("tool_name", "")), inp)
            except Exception as exc:
                ok, why = False, f"Potvrdenie zlyhalo: {exc}"
        decision = {"behavior": "allow", "updatedInput": inp} if ok else \
            {"behavior": "deny", "message": why or "Používateľ to nepovolil."}
        return {"content": [{"type": "text", "text": json.dumps(decision, ensure_ascii=False)}]}

    def close(self) -> None:
        self.httpd.shutdown()
