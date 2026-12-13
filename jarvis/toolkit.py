"""Register nástrojov pre Clauda + kontrola vstupov podľa JSON schémy."""
from __future__ import annotations

import json
import traceback
from dataclasses import dataclass
from typing import Any, Callable

_TYPES = {
    "string": str,
    "integer": int,
    "number": (int, float),
    "boolean": bool,
    "object": dict,
    "array": list,
}


@dataclass
class Tool:
    name: str
    description: str
    schema: dict
    fn: Callable[..., Any]


class Toolkit:
    def __init__(self) -> None:
        self.tools: dict[str, Tool] = {}

    def add(self, name: str, description: str, properties: dict, required: list[str] | None = None):
        def deco(fn):
            schema = {
                "type": "object",
                "properties": properties,
                "required": required or [],
                "additionalProperties": False,
            }
            self.tools[name] = Tool(name, description, schema, fn)
            return fn
        return deco

    def definitions(self) -> list[dict]:
        return [
            {
                "name": t.name,
                "description": t.description,
                "input_schema": t.schema,
                # Vstup sa streamuje hneď; preto ho nižšie overujeme sami.
                "eager_input_streaming": True,
            }
            for t in self.tools.values()
        ]

    @staticmethod
    def validate(schema: dict, data: Any) -> str | None:
        """Vráti popis chyby, alebo None ak vstup sedí so schémou."""
        if not isinstance(data, dict):
            return "vstup nie je objekt"
        props = schema.get("properties", {})
        for key in schema.get("required", []):
            if key not in data:
                return f"chýba povinné pole '{key}'"
        for key, value in data.items():
            if key not in props:
                return f"neznáme pole '{key}'"
            spec = props[key]
            want = _TYPES.get(spec.get("type", ""))
            if want and (not isinstance(value, want) or (spec.get("type") in ("integer", "number") and isinstance(value, bool))):
                return f"pole '{key}' má mať typ {spec['type']}"
            if "enum" in spec and value not in spec["enum"]:
                return f"pole '{key}' musí byť jedno z {spec['enum']}"
        return None

    def run(self, name: str, data: Any) -> tuple[Any, bool]:
        """Spustí nástroj. Vracia (obsah pre tool_result, is_error)."""
        tool = self.tools.get(name)
        if tool is None:
            return f"Neznámy nástroj: {name}", True
        problem = self.validate(tool.schema, data)
        if problem:
            return f"INVALID_INPUT: {problem}. Pošli volanie znova so správnymi poľami.", True
        try:
            result = tool.fn(**data)
        except (PermissionError, FileNotFoundError, ValueError) as exc:
            return f"Chyba: {exc}", True
        except Exception as exc:  # chyba nástroja ide späť Claudovi, nie do pádu aplikácie
            traceback.print_exc()
            return f"Chyba: {exc}", True
        if isinstance(result, (dict, list)) and not _is_content_blocks(result):
            result = json.dumps(result, ensure_ascii=False, default=str)
        return result, False


def _is_content_blocks(value: Any) -> bool:
    return isinstance(value, list) and all(isinstance(v, dict) and "type" in v for v in value) and bool(value)
