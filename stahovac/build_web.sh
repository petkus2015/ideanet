#!/usr/bin/env bash
# Zostaví verziu pre PHP webhosting (nahratie cez FTP) do dist/stahovac/ a dist/stahovac-web.zip
set -euo pipefail
cd "$(dirname "$0")"
OUT=dist/stahovac
rm -rf dist && mkdir -p "$OUT"
cp static/styles.css static/app.js static/i18n.js static/pow-worker.js static/manifest.webmanifest static/icon.svg static/apple-touch-icon.png static/icon-512.png static/sw.js "$OUT/"
cp -r static/vendor "$OUT/vendor"
cp -r static/fonts "$OUT/fonts"
cp php/api.php php/common.php php/setup.php php/index.php "$OUT/"
cp php/NAVOD.txt "$OUT/NAVOD.txt"
# app.html (zobrazí ho index.php s bezpečnostnými hlavičkami): rozhranie volá api.php namiesto /api/…
sed 's#<meta name="theme-color" content="\#05060A">#<meta name="theme-color" content="\#05060A">\n  <meta name="stahovac-api" content="api.php">#' \
  static/index.html > "$OUT/app.html"
grep -q 'name="stahovac-api" content="api.php"' "$OUT/app.html"
# cache-busting: ?v=<hash obsahu>, aby prehliadač po nasadení nebral starý CSS/JS z cache
for f in styles.css i18n.js app.js icon.svg apple-touch-icon.png; do
  h=$(sha1sum "$OUT/$f" | cut -c1-10)
  sed -i "s#\(href\|src\)=\"$f\"#\1=\"$f?v=$h\"#" "$OUT/app.html"
  grep -q "$f?v=$h" "$OUT/app.html"
done
! grep -q '<script>' "$OUT/app.html"   # žiadny inline skript (CSP)
cat > "$OUT/.htaccess" <<'HT'
# úvodná stránka: index.php (funguje aj tam, kde hosting hľadá len index.php)
DirectoryIndex index.php
<IfModule mod_autoindex.c>
  Options -Indexes
</IfModule>
<FilesMatch "^(common\.php|NAVOD\.txt|app\.html)$">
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
