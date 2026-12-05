"""Balíky RELIFE pre Orbitu (samostatný projekt, oddelený od jadra):
 1) orbita-relife-magazin-<ver>.zip : téma + moduly na rozbalenie do koreňa existujúcej Orbity (1.5.1+),
 2) orbita-relife-plny-<ver>.zip    : čerstvá Orbita (jadro) + RELIFE Magazín ako predvolená téma (nová inštalácia).
"""
import os, re, zipfile, subprocess, sys

here = os.path.dirname(os.path.abspath(__file__))
repo = os.path.dirname(here)
core = os.path.join(repo, 'orbita')
ver = re.search(r'"version":\s*"([^"]+)"', open(os.path.join(here, 'themes/relife-magazin/theme.json'), encoding='utf-8').read()).group(1)

def pack_files():
    for dp, dirs, files in os.walk(here):
        dirs.sort()
        for f in sorted(files):
            full = os.path.join(dp, f)
            rel = os.path.relpath(full, here).replace(os.sep, '/')
            if rel in ('build.py',) or rel.startswith('.git') or rel.endswith('.zip') or not rel.startswith(('themes/', 'plugins/')):
                continue
            yield full, rel

# 1) samotný balík
out1 = os.path.join(repo, 'orbita-relife-magazin-%s.zip' % ver)
if os.path.exists(out1):
    os.remove(out1)
with zipfile.ZipFile(out1, 'w', zipfile.ZIP_DEFLATED) as z:
    n = 0
    for full, rel in pack_files():
        z.write(full, rel); n += 1
    z.writestr('PRECITAJ.txt', open(os.path.join(here, 'README.txt'), encoding='utf-8').read())
print('Balík: %s (%d súborov, %.0f kB)' % (out1, n, os.path.getsize(out1) / 1024))

# 2) plná inštalácia: jadro (bez základnej témy relife) + RELIFE Magazín ako predvolená
subprocess.check_call([sys.executable, os.path.join(core, 'build.py')], stdout=subprocess.DEVNULL)
cver = re.search(r"ORBITA_VERSION = '([^']+)'", open(os.path.join(core, 'app/bootstrap.php'), encoding='utf-8').read()).group(1)
src = os.path.join(repo, 'orbita-%s.zip' % cver)
out2 = os.path.join(repo, 'orbita-relife-plny-%s.zip' % ver)
if os.path.exists(out2):
    os.remove(out2)
with zipfile.ZipFile(src) as zi, zipfile.ZipFile(out2, 'w', zipfile.ZIP_DEFLATED) as zo:
    for i in zi.infolist():
        if i.filename.startswith('themes/relife/'):
            continue
        zo.writestr(i, zi.read(i.filename))
    for full, rel in pack_files():
        zo.write(full, rel)
    zo.writestr('themes/default.txt', 'relife-magazin\n')
print('Plná inštalácia: %s (%.0f kB, jadro Orbita %s)' % (out2, os.path.getsize(out2) / 1024, cver))
