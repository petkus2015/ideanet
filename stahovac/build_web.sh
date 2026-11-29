#!/usr/bin/env bash
# Zostaví verziu pre PHP webhosting (nahratie cez FTP) do dist/stahovac/ a dist/stahovac-web.zip
set -euo pipefail
cd "$(dirname "$0")"
OUT=dist/stahovac
rm -rf dist && mkdir -p "$OUT"
cp static/styles.css static/app.js static/manifest.webmanifest static/icon.svg static/sw.js "$OUT/"
cp -r static/vendor "$OUT/vendor"
cp php/api.php php/common.php php/setup.php php/index.php "$OUT/"
cp php/NAVOD.txt "$OUT/NAVOD.txt"
# index.html: rozhranie volá api.php namiesto /api/…
sed 's#<script src="app.js"></script>#<script>window.STAHOVAC_API = "api.php";</script>\n  <script src="app.js"></script>#' \
  static/index.html > "$OUT/index.html"
grep -q 'STAHOVAC_API = "api.php"' "$OUT/index.html"
cat > "$OUT/.htaccess" <<'HT'
# úvodná stránka: index.php (funguje aj tam, kde hosting hľadá len index.php)
DirectoryIndex index.php index.html
<IfModule mod_autoindex.c>
  Options -Indexes
</IfModule>
<FilesMatch "^(common\.php|NAVOD\.txt)$">
  <IfModule mod_authz_core.c>
    Require all denied
  </IfModule>
  <IfModule !mod_authz_core.c>
    Order allow,deny
    Deny from all
  </IfModule>
</FilesMatch>
HT
mkdir -p "$OUT/data" "$OUT/bin"
for d in data bin; do cat > "$OUT/$d/.htaccess" <<'HT'
<IfModule mod_authz_core.c>
  Require all denied
</IfModule>
<IfModule !mod_authz_core.c>
  Order allow,deny
  Deny from all
</IfModule>
HT
done
(cd dist && zip -qr stahovac-web.zip stahovac)
echo "Hotovo: $(pwd)/dist/stahovac-web.zip"
