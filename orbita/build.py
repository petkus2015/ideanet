import os, re, zipfile

root = os.path.dirname(os.path.abspath(__file__))
ver = re.search(r"ORBITA_VERSION = '([^']+)'", open(os.path.join(root, 'app/bootstrap.php'), encoding='utf-8').read()).group(1)
outdir = os.path.dirname(root)

SKIP_FILES = {'build.sh', 'build.py', 'storage/config.php', 'storage/installed.lock'}
SKIP_PREFIX = ('storage/db/', 'storage/cache/', 'storage/sessions/', 'storage/logs/', '.git')
STUB = '<?php\n// Ticho je zlato.\n'

def skip(rel):
    if rel in SKIP_FILES or rel.startswith(SKIP_PREFIX):
        return True
    if rel.startswith('uploads/') and re.match(r'uploads/20\d\d', rel):
        return True
    return False


def build(out, extra=None):
    if os.path.exists(out):
        os.remove(out)
    n = 0
    with zipfile.ZipFile(out, 'w', zipfile.ZIP_DEFLATED) as z:
        for dp, dirs, files in os.walk(root):
            dirs.sort()
            for f in sorted(files):
                full = os.path.join(dp, f)
                rel = os.path.relpath(full, root).replace(os.sep, '/')
                if skip(rel) or rel == 'themes/default.txt':
                    continue
                z.write(full, rel)
                n += 1
        for d in ('db', 'cache', 'sessions', 'logs'):
            z.writestr('storage/%s/index.php' % d, STUB)
            n += 1
        for name, data in (extra or {}).items():
            z.writestr(name, data)
            n += 1
    print('Balík: %s (%d súborov, %.0f kB)' % (out, n, os.path.getsize(out) / 1024))

# 1) Orbita so základnou témou, 2) Orbita s predvolenou témou RELIFE.
build(os.path.join(outdir, 'orbita-%s.zip' % ver))
build(os.path.join(outdir, 'orbita-relife-%s.zip' % ver), {'themes/default.txt': 'relife\n'})

# 3) Samotná téma na doinštalovanie do existujúcej Orbity (rozbaliť do priečinka themes/).
tver = re.search(r'"version":\s*"([^"]+)"', open(os.path.join(root, 'themes/relife/theme.json'), encoding='utf-8').read()).group(1)
tout = os.path.join(outdir, 'orbita-tema-relife-%s.zip' % tver)
if os.path.exists(tout):
    os.remove(tout)
with zipfile.ZipFile(tout, 'w', zipfile.ZIP_DEFLATED) as z:
    for dp, dirs, files in os.walk(os.path.join(root, 'themes/relife')):
        for f in sorted(files):
            full = os.path.join(dp, f)
            z.write(full, os.path.relpath(full, root).replace(os.sep, '/'))
    z.writestr('themes/relife/INSTALACIA.txt', 'Rozbaľte do priečinka themes/ vo vašej Orbite (vznikne themes/relife/). Potom v administrácii: Nastavenia -> Vzhľad (téma) -> RELIFE -> Uložiť.\n')
print('Téma: %s (%.0f kB)' % (tout, os.path.getsize(tout) / 1024))
