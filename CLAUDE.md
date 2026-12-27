# Pokyny pre Claude

Odpovedaj po slovensky, stručne. Po dokončení úlohy vždy na konci daj krátke zhrnutie (2–4 vety: čo je hotové, čo sa overilo, čo musí používateľ urobiť). Používateľ píše krátko a s preklepmi, pýtaj sa len ak je to naozaj nejasné.

## Repozitár

- `index.html`, `app.js`, `styles.css`, `assets/` — statický web IDEANET (portfólio reels), bez build kroku.
- `bratislava/` — samostatná statická stránka.
- `vlaky/` — **zdroj** aplikácie Meškanie vlakov (tabuľa odchodov/príchodov, mapa, KPI). Upravuje sa tu.
- `wordpress/meskanie-vlakov/` — WordPress plugin (shortcode `[meskanie_vlakov]`). PHP sa upravuje priamo tu;
  `assets/meskanie-vlakov.js`, `assets/app.css`, `templates/app.html` sú **generované** — needitovať.
- `scripts/build_wp_plugin.py` — zostaví plugin z `vlaky/` + `wordpress/src/boot.js` a vytvorí `wordpress/meskanie-vlakov.zip`.
- `scripts/fetch_zsr.py` — Python verzia sťahovania dát (GitHub Actions `.github/workflows/vlaky.yml`).

## Plugin Meškanie vlakov

Nasadený na https://relife.sk/meskanie-vlakov/ (téma „relife“, cache StarCache, časová zóna Europe/Bratislava).

- **Živé dáta:** mapa.zsr.sk (`gtall`). Poloha vlaku = súradnice stanice posledného hlásenia, nie GPS
  (preto `estPos()` v `vlaky/app.js` odhaduje polohu podľa cestovného poriadku a meškania).
- **Cestovný poriadok:** GTFS ŽSR z data.slovensko.sk (dataset data.gov.sk `ebeeedf1-aca2-451a-bdc0-35d536714888`).
  Pribalené `data/gtfs-zsr.zip` (do 12. 12. 2026) a `data/gtfs-zsr-next.zip` (od 13. 12. 2026).
  Používa sa najnovšia platná verzia (feed_version). Súbory bez vlakov (route_type 2, 100–117) sa odmietnu —
  raz sa na web dostal GTFS MHD Bratislava a nefungovali kliky na stanice.
- **Server:** WP-Cron `mv_2min` → `MV_Fetcher::cron_trains` → `trains.json`, `history.json`; `timetable.json` (v3)
  sa stavia lokálne max. raz za 10 min, sťahovanie GTFS na pozadí každých 6 h (`DL_EVERY`). Súbory v `wp-content/uploads/meskanie-vlakov/`.
- **Tabuľa:** nevyrazené vlaky (bez živých dát) sa ukážu až `PLAN_SOON` (10) min pred časom.
- **Front-end:** Shadow DOM (`CFG.root`), dáta prednačítané inline skriptom (`window.__mvPre`), opakovanie pri HTTP 429
  (hosting má limit požiadaviek na IP).

## Postup pri zmene pluginu

1. Uprav `vlaky/*` alebo PHP v `wordpress/meskanie-vlakov/`.
2. Zvýš verziu: hlavička `Version:` aj `MV_VERSION` v `meskanie-vlakov.php`, `Stable tag` + changelog v `readme.txt`.
3. `python3 scripts/build_wp_plugin.py`, kontrola `node --check vlaky/app.js`, `php -l` na zmenených PHP.
4. Commit, push, zip `wordpress/meskanie-vlakov.zip` pošli používateľovi. Pripomeň vymazať cache StarCache.

## Ladenie

- Pri hlásení chyby **najprv over živý web** (relife.sk je povolený v sieti prostredia): obsah
  `uploads/meskanie-vlakov/*.json`, verziu JS na stránke, `get_php_error_log_tail` cez Relife MCP. Až potom opravuj.
- Playwright: Chromium je predinštalovaný; s proxy `proxy: { server: process.env.HTTPS_PROXY }`,
  `NODE_EXTRA_CA_CERTS=/root/.ccr/ca-bundle.crt`, Google reklamy/analytiku blokovať.
- Opakované testy na relife.sk rýchlo narazia na limit hostingu (429) — merania výkonu rob lokálne
  (stránku a dáta podávaj cez `route` s umelým oneskorením).

## Git

- Pracovná vetva: `claude/reels-creator-portfolio-iga5iw`, `git push -u origin <vetva>`. PR len na požiadanie.
- Do repozitára nepíš identifikátory modelov ani osobné údaje používateľa.
- Nenapodobňuj ZSSK/ŽSR (žiadne ich logá ani vydávanie sa za oficiálnu službu).
