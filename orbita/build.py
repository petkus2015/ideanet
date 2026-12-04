import os, re, zipfile

root = os.path.dirname(os.path.abspath(__file__))
ver = re.search(r"ORBITA_VERSION = '([^']+)'", open(os.path.join(root, 'app/bootstrap.php'), encoding='utf-8').read()).group(1)
out = os.path.join(os.path.dirname(root), 'orbita-%s.zip' % ver)

SKIP_FILES = {'build.sh', 'build.py', 'storage/config.php', 'storage/installed.lock'}
SKIP_PREFIX = ('storage/db/', 'storage/cache/', 'storage/sessions/', 'storage/logs/', '.git')
STUB = '<?php\n// Ticho je zlato.\n'

def skip(rel):
    if rel in SKIP_FILES or rel.startswith(SKIP_PREFIX):
        return True
    if rel.startswith('uploads/') and re.match(r'uploads/20\d\d', rel):
        return True
    return False

if os.path.exists(out):
    os.remove(out)
n = 0
with zipfile.ZipFile(out, 'w', zipfile.ZIP_DEFLATED) as z:
    for dp, dirs, files in os.walk(root):
        dirs.sort()
        for f in sorted(files):
            full = os.path.join(dp, f)
            rel = os.path.relpath(full, root).replace(os.sep, '/')
            if skip(rel):
                continue
            z.write(full, rel)
            n += 1
    for d in ('db', 'cache', 'sessions', 'logs'):
        z.writestr('storage/%s/index.php' % d, STUB)
        n += 1
print('Balík: %s (%d súborov, %.0f kB)' % (out, n, os.path.getsize(out) / 1024))
