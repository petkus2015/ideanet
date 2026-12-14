"""Aby Jarvis.app bežal aj na macOS 13 Ventura.

pip na novom macOS (zostavovací stroj GitHubu) vyberá balíky zostavené pre macOS 14/15
(napr. numpy s Accelerate). Tie by na Ventura nespustili. Tento skript:

  python mac/ventura.py fix  [13.0]       vymení také balíky za verzie pre macOS ≤ 13
  python mac/ventura.py audit APP [13.0]  skontroluje každý binárny súbor v aplikácii
                                          (Mach-O „minos“) a skončí chybou, ak niektorý
                                          vyžaduje novší macOS
"""
from __future__ import annotations

import os
import re
import struct
import subprocess
import sys
import tempfile
from importlib import metadata
from pathlib import Path


def _ver(s: str) -> tuple[int, int]:
    major, _, minor = s.partition(".")
    return int(major), int(minor or 0)


# ------------------------------------------------------------------ fix
def _wheel_min_macos(dist) -> tuple[int, int] | None:
    """Najnižší macOS, pre ktorý je nainštalovaný wheel; None = čistý Python."""
    text = dist.read_text("WHEEL") or ""
    found = [tuple(map(int, m.groups())) for m in re.finditer(r"macosx_(\d+)_(\d+)_", text)]
    return min(found) if found else None


def fix(target: tuple[int, int]) -> None:
    plat = f"macosx_{target[0]}_{target[1]}_arm64"
    py = f"{sys.version_info.major}{sys.version_info.minor}"
    todo = []
    for dist in metadata.distributions():
        need = _wheel_min_macos(dist)
        if need and need > target:
            todo.append((dist.metadata["Name"], dist.version, need))
    if not todo:
        print(f"  ✓ všetky balíky bežia na macOS {target[0]}.{target[1]}")
        return
    with tempfile.TemporaryDirectory() as tmp:
        for name, version, need in todo:
            print(f"  ↺ {name} {version} (vyžaduje macOS {need[0]}.{need[1]}) → wheel pre {plat}")
            base = ["download", "-q", "--no-deps", "--only-binary=:all:", "--platform", plat,
                    "--python-version", py, "--implementation", "cp", "-d", tmp]
            ok = subprocess.run([sys.executable, "-m", "pip", *base, f"{name}=={version}"]).returncode == 0
            if not ok:  # táto verzia pre starší macOS neexistuje → najnovšia, ktorá áno
                print(f"    {name} {version} pre {plat} neexistuje, beriem najnovšiu kompatibilnú verziu")
                subprocess.run([sys.executable, "-m", "pip", *base, name], check=True)
        wheels = [str(p) for p in Path(tmp).glob("*.whl")]
        subprocess.run([sys.executable, "-m", "pip", "install", "-q", "--force-reinstall", "--no-deps", *wheels],
                       check=True)
    subprocess.run([sys.executable, "-m", "pip", "check"])  # len upozornenie, nezastaví zostavenie


# ------------------------------------------------------------------ audit
LC_BUILD_VERSION, LC_VERSION_MIN_MACOSX = 0x32, 0x24
PLATFORM_MACOS = 1


def _slices(data: bytes):
    magic = struct.unpack_from(">I", data)[0]
    if magic in (0xCAFEBABE, 0xCAFEBABF):  # univerzálny (fat) súbor
        n = struct.unpack_from(">I", data, 4)[0]
        wide = magic == 0xCAFEBABF
        for i in range(n):
            if wide:
                _, _, off, size, _, _ = struct.unpack_from(">iiQQII", data, 8 + i * 32)
            else:
                _, _, off, size, _ = struct.unpack_from(">iiIII", data, 8 + i * 20)
            yield data[off:off + size]
    else:
        yield data


def _minos(sl: bytes) -> tuple[int, int] | None:
    if len(sl) < 32:
        return None
    magic = struct.unpack_from("<I", sl)[0]
    if magic == 0xFEEDFACF:
        hdr = 32
    elif magic == 0xFEEDFACE:
        hdr = 28
    else:
        return None
    ncmds = struct.unpack_from("<I", sl, 16)[0]
    off, best = hdr, None
    for _ in range(ncmds):
        cmd, size = struct.unpack_from("<II", sl, off)
        if cmd == LC_BUILD_VERSION:
            platform, minos = struct.unpack_from("<II", sl, off + 8)
            if platform == PLATFORM_MACOS:
                best = (minos >> 16, (minos >> 8) & 0xFF)
        elif cmd == LC_VERSION_MIN_MACOSX:
            v = struct.unpack_from("<I", sl, off + 8)[0]
            best = (v >> 16, (v >> 8) & 0xFF)
        off += size or 8
    return best


def macho_minos(path: Path) -> tuple[int, int] | None:
    try:
        with open(path, "rb") as fh:
            head = fh.read(4)
            if head[:4] not in (b"\xcf\xfa\xed\xfe", b"\xce\xfa\xed\xfe", b"\xca\xfe\xba\xbe", b"\xca\xfe\xba\xbf"):
                return None
            data = head + fh.read()
    except OSError:
        return None
    found = [m for m in (_minos(s) for s in _slices(data)) if m]
    return min(found) if found else None


def audit(root: Path, target: tuple[int, int]) -> int:
    bad, count = [], 0
    for dirpath, _, files in os.walk(root):
        for f in files:
            p = Path(dirpath) / f
            if p.is_symlink():
                continue
            m = macho_minos(p)
            if m is None:
                continue
            count += 1
            if m > target:
                bad.append((m, p.relative_to(root)))
    print(f"  {count} binárnych súborov, najvyšší požadovaný macOS: "
          f"{max([m for m, _ in bad], default=target)[0]}.{max([m for m, _ in bad], default=target)[1]}"
          if bad else f"  ✓ {count} binárnych súborov, všetky bežia na macOS {target[0]}.{target[1]}")
    for m, p in sorted(bad)[:40]:
        print(f"  ✗ macOS {m[0]}.{m[1]}: {p}")
    return 1 if bad else 0


if __name__ == "__main__":
    if len(sys.argv) >= 2 and sys.argv[1] == "fix":
        fix(_ver(sys.argv[2] if len(sys.argv) > 2 else "13.0"))
    elif len(sys.argv) >= 3 and sys.argv[1] == "audit":
        sys.exit(audit(Path(sys.argv[2]), _ver(sys.argv[3] if len(sys.argv) > 3 else "13.0")))
    else:
        sys.exit(__doc__)
