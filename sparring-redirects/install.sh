#!/usr/bin/env bash
# Inštalácia presmerovaní Sparring na server nového rozcestníka (nginx).
#
#   bash install.sh test                               overí pravidlá na dočasnom nginx (živý web sa nemení)
#   sudo bash install.sh install --gateway-conf SÚBOR  nainštaluje presmerovania (pred aj po prepnutí DNS)
#   sudo bash install.sh certs --email E-MAIL          po prepnutí DNS: SSL pre www/cs/playbook/us
#   bash install.sh check                              po prepnutí DNS: overí všetky URL naživo
#   sudo bash install.sh rollback                      vráti nginx do stavu pred inštaláciou
#
# SÚBOR = konfigurácia nginx, v ktorej je server blok rozcestníka (server_name sparring.io),
#         napr. /etc/nginx/sites-available/sparring.io
set -euo pipefail

DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
SRC="$DIR/nginx-redirects.conf"
CHECKS="$DIR/check-redirects.sh"
CONF_D="/etc/nginx/conf.d"
OUT="$CONF_D/sparring-redirects.conf"
BACKUP_ROOT="/var/backups/sparring-redirects"
ACME="/var/www/sparring-acme"
CERT_NAME="sparring-old-hosts"
CERT_DIR="/etc/letsencrypt/live/$CERT_NAME"
OLD_HOSTS="www.sparring.io cs.sparring.io playbook.sparring.io us.sparring.io sk.sparring.io"
MARK_BEGIN="# sparring-redirects:begin"
MARK_END="# sparring-redirects:end"

say()  { printf '\n\033[1m%s\033[0m\n' "$*"; }
ok()   { printf '  \033[32mOK\033[0m  %s\n' "$*"; }
die()  { printf '\n\033[31mCHYBA:\033[0m %s\n' "$*" >&2; exit 1; }
need_root() { [ "$(id -u)" = 0 ] || die "spusti cez sudo"; }
need() { command -v "$1" >/dev/null 2>&1 || die "chýba program: $1"; }

# blok map z nginx-redirects.conf (od riadku "map" po prvý riadok "}")
map_block() { sed -n '/^map /,/^}/p' "$SRC"; }

write_conf() {   # zapíše /etc/nginx/conf.d/sparring-redirects.conf
  local tmp v6_80="" v6_443=""; tmp="$(mktemp)"
  if nginx -T 2>/dev/null | grep -qE '^[[:space:]]*listen[[:space:]]+\[::\]'; then   # IPv6 len ak ho server už používa
    v6_80="listen [::]:80;"; v6_443="listen [::]:443 ssl;"
  fi
  {
    echo "# Vygenerované cez install.sh $(date -u +%FT%TZ). Neupravuj ručne, zmeň nginx-redirects.conf a spusti install znova."
    map_block
    cat <<EOF

# Staré subdomény, HTTP: overenie Let's Encrypt, inak hneď na HTTPS
server {
    listen 80;
    $v6_80
    server_name $OLD_HOSTS;
    location /.well-known/acme-challenge/ { root $ACME; }
    location / { return 301 https://\$host\$request_uri; }
}
EOF
    if [ -f "$CERT_DIR/fullchain.pem" ]; then
      cat <<EOF

# Staré subdomény, HTTPS (certifikát $CERT_NAME). DNS a certifikát drž aspoň 12 mesiacov.
server {
    listen 443 ssl;
    $v6_443
    server_name www.sparring.io;
    ssl_certificate     $CERT_DIR/fullchain.pem;
    ssl_certificate_key $CERT_DIR/privkey.pem;
    return 301 https://sparring.io\$request_uri;
}
server {
    listen 443 ssl;
    $v6_443
    server_name cs.sparring.io playbook.sparring.io us.sparring.io sk.sparring.io;
    ssl_certificate     $CERT_DIR/fullchain.pem;
    ssl_certificate_key $CERT_DIR/privkey.pem;
    if (\$sp_redirect = "410") { return 410; }
    if (\$sp_redirect != "")   { return 301 \$sp_redirect; }
    return 410;
}
EOF
    else
      echo
      echo "# HTTPS bloky pre staré subdomény sa doplnia po: sudo bash install.sh certs --email ..."
    fi
  } > "$tmp"
  install -m 0644 "$tmp" "$OUT"; rm -f "$tmp"
}

patch_gateway() {   # vloží 2 riadky za každý "server_name ... sparring.io ...;" v konfigurácii rozcestníka
  local f="$1"
  if grep -qF "$MARK_BEGIN" "$f"; then ok "rozcestník už je upravený ($f)"; return; fi
  local n; n=$(grep -cE '^[[:space:]]*server_name([[:space:]][^;]*)?[[:space:]]sparring\.io([[:space:]]|;)' "$f" || true)
  [ "$n" -ge 1 ] || die "v $f som nenašiel riadok 'server_name ... sparring.io;'"
  local tmp; tmp="$(mktemp)"
  awk -v b="$MARK_BEGIN" -v e="$MARK_END" '
    { print }
    /^[ \t]*server_name([ \t][^;]*)?[ \t]sparring\.io([ \t]|;)/ {
      print "    " b
      print "    if ($sp_redirect = \"410\") { return 410; }"
      print "    if ($sp_redirect != \"\")   { return 301 $sp_redirect; }"
      print "    " e
    }' "$f" > "$tmp"
  cat "$tmp" > "$f"; rm -f "$tmp"
  ok "rozcestník upravený na $n mieste(ach) v $f"
}

unpatch_gateway() {
  local f="$1"
  [ -f "$f" ] || return 0
  sed -i "/$MARK_BEGIN/,/$MARK_END/d" "$f"
}

reload_or_rollback() {
  if nginx -t 2>&1 | sed 's/^/  /'; then
    systemctl reload nginx 2>/dev/null || nginx -s reload
    ok "nginx znovu načítaný"
  else
    say "nginx -t zlyhal, vraciam zmeny"
    do_rollback quiet
    die "inštalácia neprebehla, nginx beží v pôvodnom stave"
  fi
}

do_test() {
  need nginx; need curl
  [ -f "$SRC" ] && [ -f "$CHECKS" ] || die "spusti z priečinka, kde je nginx-redirects.conf a check-redirects.sh"
  local t port=18099; t="$(mktemp -d)"
  mkdir -p "$t/logs"
  cat > "$t/nginx.conf" <<EOF
pid $t/nginx.pid;
error_log $t/logs/error.log;
events {}
http {
    access_log off;
    client_body_temp_path $t; proxy_temp_path $t; fastcgi_temp_path $t; uwsgi_temp_path $t; scgi_temp_path $t;
$(map_block)
    server {
        listen 127.0.0.1:$port;
        server_name _;
        if (\$sp_redirect = "410") { return 410; }
        if (\$sp_redirect != "")   { return 301 \$sp_redirect; }
        return 200 "gateway";
    }
}
EOF
  say "Test pravidiel na dočasnom nginx (127.0.0.1:$port)"
  nginx -p "$t" -c "$t/nginx.conf" -e "$t/logs/error.log" -t -q || { rm -rf "$t"; die "konfigurácia nie je platná"; }
  nginx -p "$t" -c "$t/nginx.conf" -e "$t/logs/error.log"
  trap 'nginx -p "'"$t"'" -c "'"$t"'/nginx.conf" -e "'"$t"'/logs/error.log" -s stop 2>/dev/null; rm -rf "'"$t"'"' EXIT
  sleep 1
  local pass=0 fail=0 skip=0 url code tgt host rest got loc
  while IFS=$'\t' read -r url code tgt; do
    case "$url" in http://*|https://www.*) skip=$((skip+1)); continue;; esac   # rieši server blok, nie mapa
    rest="${url#https://}"; host="${rest%%/*}"; rest="/${rest#*/}"; [ "$rest" = "/$host" ] && rest="/"
    read -r got loc < <(curl -s -o /dev/null -H "Host: $host" -w '%{http_code} %{redirect_url}\n' "http://127.0.0.1:$port$rest")
    if [ "$got" = "$code" ] && { [ "$code" = 410 ] || [ "$loc" = "$tgt" ]; }; then pass=$((pass+1))
    else fail=$((fail+1)); echo "  ZLE  $url  čakal $code $tgt, dostal $got $loc"; fi
  done < <(grep "^check '" "$CHECKS" | sed "s/^check '\([^']*\)' \([0-9]*\) '\([^']*\)'\$/\1\t\2\t\3/")
  echo
  echo "  správne: $pass   zle: $fail   (http/www rieši server blok, preskočené: $skip)"
  [ "$fail" = 0 ] && ok "pravidlá fungujú" || die "niektoré pravidlá nefungujú"
}

make_backup() {   # záloha konfigurácie rozcestníka a pravidiel pred každou zmenou
  local gw="$1" b; b="$BACKUP_ROOT/$(date +%Y%m%d-%H%M%S)-$$"
  mkdir -p "$b"
  cp -a "$gw" "$b/gateway.conf"; echo "$gw" > "$b/gateway.path"
  if [ -f "$OUT" ]; then cp -a "$OUT" "$b/sparring-redirects.conf"; fi
  ok "záloha: $b"
}

last_gateway() { local b; b="$(ls -1d "$BACKUP_ROOT"/*/ 2>/dev/null | tail -1)"; [ -n "$b" ] && cat "$b/gateway.path"; }

do_install() {
  need_root; need nginx
  local gw=""
  while [ $# -gt 0 ]; do case "$1" in --gateway-conf) gw="${2:-}"; shift 2;; *) die "neznámy parameter $1";; esac; done
  [ -n "$gw" ] || die "zadaj --gateway-conf /cesta/ku/konfiguracii/rozcestnika"
  [ -f "$gw" ] || die "súbor $gw neexistuje"
  [ -f "$SRC" ] || die "chýba $SRC"
  nginx -t 2>/dev/null || die "aktuálna konfigurácia nginx má chybu už pred inštaláciou (pozri: nginx -t), oprav ju najprv"
  nginx -T 2>/dev/null | grep -qE "include[[:space:]]+$CONF_D/\*\.conf" \
    || die "nginx nenačítava $CONF_D/*.conf; pridaj 'include $CONF_D/*.conf;' do http {} v nginx.conf"

  say "1/4 Záloha"
  make_backup "$gw"

  say "2/4 Pravidlá presmerovaní"
  mkdir -p "$ACME"
  write_conf
  ok "$OUT ($(grep -c '" "' "$OUT") pravidiel)"

  say "3/4 Rozcestník"
  patch_gateway "$gw"

  say "4/4 Kontrola a spustenie"
  reload_or_rollback

  say "Hotovo."
  if [ -f "$CERT_DIR/fullchain.pem" ]; then
    echo "  Po prepnutí DNS spusti: bash install.sh check"
  else
    echo "  Ďalší krok: prepni DNS (www, cs, playbook, us, sk -> tento server), potom:"
    echo "    sudo bash install.sh certs --email tvoj@email"
  fi
}

do_certs() {
  need_root; need certbot
  local email=""
  while [ $# -gt 0 ]; do case "$1" in --email) email="${2:-}"; shift 2;; *) die "neznámy parameter $1";; esac; done
  [ -n "$email" ] || die "zadaj --email (Let's Encrypt naň posiela upozornenia o expirácii)"
  [ -f "$OUT" ] || die "najprv spusti install"
  local args=() h
  for h in $OLD_HOSTS; do args+=(-d "$h"); done
  say "Certifikát pre: $OLD_HOSTS"
  echo "  (DNS týchto mien už musí ukazovať na tento server)"
  local gw; gw="$(last_gateway)" || die "nenašiel som zálohu z inštalácie, spusti najprv install"
  make_backup "$gw"
  mkdir -p "$ACME"
  certbot certonly --webroot -w "$ACME" --cert-name "$CERT_NAME" "${args[@]}" \
    --email "$email" --agree-tos -n --deploy-hook "systemctl reload nginx"
  write_conf
  reload_or_rollback
  ok "HTTPS pre staré subdomény zapnuté. Teraz spusti: bash install.sh check"
}

do_rollback() {   # "quiet" = vráti len posledný krok (po chybe); inak = stav pred prvou inštaláciou
  [ "${1:-}" = quiet ] || need_root
  local b="" d
  if [ "${1:-}" = quiet ]; then
    b="$(ls -1d "$BACKUP_ROOT"/*/ 2>/dev/null | tail -1)"
  else
    for d in $(ls -1d "$BACKUP_ROOT"/*/ 2>/dev/null | sort -r); do
      if ! grep -qF "$MARK_BEGIN" "$d/gateway.conf"; then b="$d"; break; fi
    done
  fi
  [ -n "$b" ] || die "nenašiel som zálohu v $BACKUP_ROOT"
  local gw; gw="$(cat "$b/gateway.path")"
  cp -a "$b/gateway.conf" "$gw"
  if [ -f "$b/sparring-redirects.conf" ]; then cp -a "$b/sparring-redirects.conf" "$OUT"; else rm -f "$OUT"; fi
  if [ "${1:-}" != quiet ]; then
    nginx -t && { systemctl reload nginx 2>/dev/null || nginx -s reload; }
    ok "vrátené do stavu pred inštaláciou (záloha $b)"
  fi
}

do_check() {
  need curl
  say "Kontrola všetkých URL naživo (trvá pár minút)"
  bash "$CHECKS" "$DIR/redirect-check-report.csv"
  echo "  Riadky s FAIL nájdeš v $DIR/redirect-check-report.csv"
}

cmd="${1:-}"; [ $# -gt 0 ] && shift
case "$cmd" in
  test)     do_test ;;
  install)  do_install "$@" ;;
  certs)    do_certs "$@" ;;
  check)    do_check ;;
  rollback) do_rollback ;;
  *) sed -n '2,11p' "$0" | sed 's/^# \{0,1\}//'; exit 1 ;;
esac
