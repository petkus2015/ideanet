# Sparring: presmerovania po vypnutí starého webu

| Súbor | Na čo slúži |
|---|---|
| `Sparring_SEO_redirect_mapping_v2.xlsx` | Vyplnená, opravená a označená tabuľka. Legenda a zoznam opráv sú na prvom hárku. |
| `nginx-redirects.conf` | Konfigurácia pre server nového rozcestníka (nginx). Otestovaná: 493 URL, 0 chýb. |
| `cloudflare-bulk-redirects.csv` | Rovnaké 301 presmerovania na import do Cloudflare (Bulk Redirects). |
| `cloudflare-410-paths.txt` | URL, ktoré musia vrátiť 410. Cloudflare Redirects to nevie, rieši to server alebo Worker. |
| `check-redirects.sh` | Kontrola po spustení: `bash check-redirects.sh`, výsledok je v CSV. |

## Dôležité: presmerovania nepatria na starý web

Presmerovanie spraví vždy ten server, na ktorý ukazuje DNS danej domény.
Keď sa `sparring.io` prepne na nový rozcestník, starý WordPress už žiadne požiadavky
na túto doménu nedostane, a presmerovania nastavené v ňom by sa nikdy nespustili.
Preto ich nastav na novom serveri (alebo v Cloudflare pred ním).

Platí to aj pre staré subdomény `cs.`, `playbook.`, `us.` a `www.`:
ich DNS musí po vypnutí WordPressu ukazovať na nový server (alebo Cloudflare),
inak Google dostane chybu DNS namiesto 301/410. **DNS aj SSL certifikáty nechaj aspoň 12 mesiacov.**

**Pozor na `sk.sparring.io`:** beží na tom istom WordPresse (Polylang). Ak sa WordPress vypne
skôr, ako bude SK web presunutý, zmizne aj SK web.

## Postup nasadenia

1. **Pred spustením:**
   - doriešiť modré riadky v tabuľke (rozhodnutia)
   - vytvoriť cieľové stránky, ktoré v tabuľke majú „To create“: SK landing Playbooku, 20 stránok Playbooku, profily tímu, 2 SK články, privacy policy na rozcestníku
   - overiť, že cieľy na `sparring.legal` existujú
2. **Server rozcestníka (nginx):**
   - vlož blok `map` z `nginx-redirects.conf` do `http {}`
   - pridaj server bloky pre `www.`, `cs.`, `playbook.`, `us.` (sú v súbore)
   - do server bloku rozcestníka (`sparring.io`) vlož pred obsluhu stránky dva riadky s `if ($sp_redirect ...)`
   - vydaj SSL certifikáty pre všetky hosty (napr. Let's Encrypt, jeden certifikát na všetky mená)
   - spusti `nginx -t` a potom `nginx -s reload`
3. **DNS:** nasmeruj `sparring.io`, `www`, `cs`, `playbook` a `us` na nový server.
   `sk` nechaj, kým nie je SK web presunutý.
4. **Hneď po prepnutí:**
   - `bash check-redirects.sh` (všetky riadky musia byť OK)
   - v Google Search Console odošli sitemapu rozcestníka a SK webu
5. **Monitoring 4–8 týždňov:**
   - Search Console: Stránky, Indexovanie a Výkon
   - 404 log servera

Ak rozcestník nebeží na nginx (Apache/.htaccess, Vercel, Netlify, Cloudflare Pages),
súbory sa dajú vygenerovať aj v tom formáte.
