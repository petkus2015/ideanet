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


def _dist_min_macos(dist) -> tuple[int, int] | None:
    """Najnovší macOS, ktorý vyžadujú binárne súbory balíka (štítok wheelu niekedy klame)."""
    found = []
    for f in dist.files or []:
        if f.suffix in (".so", ".dylib") or "dylibs" in str(f):
            m = macho_minos(Path(f.locate()))
            if m:
                found.append(m)
    return max(found) if found else None


def _wheel_ok(whl: Path, target: tuple[int, int]) -> bool:
    import zipfile

    with tempfile.TemporaryDirectory() as tmp, zipfile.ZipFile(whl) as z:
        names = [n for n in z.namelist() if n.endswith((".so", ".dylib"))]
        for n in names:
            z.extract(n, tmp)
        found = [m for m in (macho_minos(Path(tmp) / n) for n in names) if m]
    return not found or max(found) <= target


def _download(name: str, spec: str, plat: str, py: str, dest: str) -> Path | None:
    out = tempfile.mkdtemp(dir=dest)
    r = subprocess.run([sys.executable, "-m", "pip", "download", "-q", "--no-deps", "--only-binary=:all:",
                        "--platform", plat, "--python-version", py, "--implementation", "cp", "-d", out,
                        f"{name}{spec}"], capture_output=True, text=True)
    whl = next(Path(out).glob("*.whl"), None)
    return whl if r.returncode == 0 and whl else None


def _version_of(whl: Path) -> str:
    return whl.name.split("-")[1]


def fix(target: tuple[int, int]) -> None:
    plat = f"macosx_{target[0]}_{target[1]}_arm64"
    py = f"{sys.version_info.major}{sys.version_info.minor}"
    todo = []
    for dist in metadata.distributions():
        need = max(filter(None, [_wheel_min_macos(dist), _dist_min_macos(dist)]), default=None)
        if need and need > target:
            todo.append((dist.metadata["Name"], dist.version, need))
    if not todo:
        print(f"  ✓ všetky balíky bežia na macOS {target[0]}.{target[1]}")
        return
    wheels = []
    with tempfile.TemporaryDirectory() as tmp:
        for name, version, need in todo:
            print(f"  ↺ {name} {version} vyžaduje macOS {need[0]}.{need[1]}")
            # rovnaká verzia pre starší macOS, inak postupne staršie verzie, kým binárky nesedia
            whl = _download(name, f"=={version}", plat, py, tmp)
            for _ in range(12):
                if whl and _wheel_ok(whl, target):
                    break
                v = (_version_of(whl) if whl else version).split(".")
                below = ".".join(v[:2]) if len(v) > 2 else ".".join(v)  # 1.23.2 → <1.23 (o minor nižšie)
                whl = _download(name, f"<{below}", plat, py, tmp)
                if whl is None:
                    break
            if not whl or not _wheel_ok(whl, target):
                sys.exit(f"  ✗ {name}: žiadna verzia pre macOS {target[0]}.{target[1]}")
            print(f"    → {whl.name}")
            wheels.append(str(whl))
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
