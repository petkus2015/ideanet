# Sparring: presmerovania po vypnutí starého webu

| Súbor | Na čo slúži |
|---|---|
| `zoznam-presmerovani.csv` | Zoznam všetkých starých URL: čo sa s každou stane a kam povedie (otvorí sa v Exceli). |
| `.htaccess` | Presmerovania pre bežný webhosting (Apache). Nahrá sa cez FTP, nič sa nespúšťa. Otestované: 464 URL, 0 chýb. |
| `install.sh` | Inštalácia presmerovaní na server rozcestníka (nginx), vrátane testu, SSL, kontroly a vrátenia späť. |
| `nginx-redirects.conf` | Samotné pravidlá (458 URL + záchranné pravidlá). Z neho čerpá `install.sh`. |
| `check-redirects.sh` | Kontrola všetkých URL naživo po prepnutí DNS, výsledok v CSV. |
| `cloudflare-bulk-redirects.csv` | Rovnaké 301 presmerovania na import do Cloudflare (Bulk Redirects), ak sa nepoužije nginx. |
| `cloudflare-410-paths.txt` | URL, ktoré musia vrátiť 410. Cloudflare Redirects to nevie, rieši to server alebo Worker. |
| `Sparring_SEO_redirect_mapping_v2.xlsx` | Pracovná tabuľka s dátami zo Search Console. **Nie je v repozitári** (klientske dáta). |

## Dôležité: presmerovania nepatria na starý web

Presmerovanie spraví vždy ten server, na ktorý ukazuje DNS danej domény.
Keď sa `sparring.io` prepne na nový rozcestník, starý WordPress už žiadne požiadavky
nedostane. Preto sa všetko inštaluje na **server nového rozcestníka**.

Platí to aj pre staré subdomény `www.`, `cs.`, `playbook.` a `us.`: ich DNS musí ukazovať
na nový server, inak Google dostane chybu namiesto 301/410.
**DNS aj SSL certifikáty pre ne nechaj aspoň 12 mesiacov.**

**SK web sa sťahuje na `sparringlegal.sk`.** Každá adresa `sk.sparring.io/<cesta>` pôjde 301
na `https://sparringlegal.sk/<cesta>` (rovnaká cesta), okrem `/krypto/` (410).
Preto **nový SK web musí zachovať rovnaké URL** ako dnes (napr. `/o-nas/`, `/ceny/`, `/team-member/<meno>/`).
Ak sa URL zmenia, pošli zoznam nových adries a pravidlá sa upravia.
`sk.sparring.io` beží na tom istom WordPresse ako starý web: WordPress vypni až keď beží `sparringlegal.sk`.
V Google Search Console použi pri SK webe nástroj „Zmena adresy“ (sk.sparring.io -> sparringlegal.sk).

## Inštalácia na bežnom webhostingu (FTP, Apache)

1. V administrácii hostingu pridaj k webu rozcestníka subdomény `www`, `cs`, `playbook`, `us`, `sk`
   ako aliasy (musia ukazovať na ten istý priečinok) a zapni SSL pre všetky.
2. Zapni „Vynútiť HTTPS“ (presmerovanie http na https), ak ho hosting ponúka.
3. Cez FTP nahraj `.htaccess` do priečinka, kde je `index.html` / `index.php` rozcestníka.
   Ak tam už `.htaccess` je, vlož tento obsah na jeho začiatok.
   Ak je rozcestník na WordPresse, vymaž v súbore blok „Staré WordPress cesty“.
4. Prepni DNS (`sparring.io`, `www`, `cs`, `playbook`, `us`, `sk`) na tento hosting. `sk` až keď beží `sparringlegal.sk`.
5. Skontroluj: `bash check-redirects.sh` (na počítači s bashom), alebo pár adries v prehliadači.

Súbor sa v počítači nemusí zobraziť, lebo začína bodkou (skrytý súbor). Vo FTP programe
zapni zobrazovanie skrytých súborov.

## Inštalácia (server rozcestníka s nginx)

Skopíruj celý priečinok `sparring-redirects` na server (napr. do `/root/sparring-redirects`)
a spúšťaj príkazy v ňom.

**1. Test pravidiel** (nič nemení, spustí dočasný nginx na 127.0.0.1:18099):

```
bash install.sh test
```

Musí skončiť `pravidlá fungujú` a `zle: 0`.

**2. Inštalácia** (dá sa spraviť ešte pred prepnutím DNS):

```
sudo bash install.sh install --gateway-conf /etc/nginx/sites-available/sparring.io
```

`--gateway-conf` je súbor, v ktorom je server blok rozcestníka (`server_name sparring.io;`).
Skript:
- zálohuje konfiguráciu do `/var/backups/sparring-redirects/`;
- zapíše pravidlá do `/etc/nginx/conf.d/sparring-redirects.conf`;
- do rozcestníka vloží 2 riadky, ktoré presmerovania spúšťajú;
- spustí `nginx -t` a reload. **Ak test zlyhá, sám všetko vráti** a web beží ďalej bez zmeny.

Spustiť ho znova je bezpečné (napr. po zmene pravidiel).

**3. Prepnutie DNS:** `sparring.io`, `www`, `cs`, `playbook`, `us`, `sk` → IP nového servera.
`sk` prepni až keď beží `sparringlegal.sk`. Počkaj, kým sa DNS rozšíri (`dig +short cs.sparring.io` ukáže novú IP).

**4. SSL pre staré subdomény** (až po prepnutí DNS, potrebuje `certbot`):

```
sudo bash install.sh certs --email tvoj@email
```

Certifikát sa obnovuje automaticky.
SSL pre samotný `sparring.io` patrí k rozcestníku a rieši ho jeho správca.

**5. Kontrola naživo:**

```
bash install.sh check
```

Všetky riadky v `redirect-check-report.csv` musia byť `OK`.
Potom v Google Search Console odošli sitemapu rozcestníka a `sparringlegal.sk`.

**Vrátenie späť** (do stavu pred prvou inštaláciou):

```
sudo bash install.sh rollback
```

## Pred spustením treba ešte

- doriešiť modré riadky v tabuľke (hárok „Na rozhodnutie“)
- vytvoriť cieľové stránky „treba vytvoriť“ (stĺpec „Kam to vedie“ v zozname): SK landing Playbooku,
  20 stránok Playbooku, profily tímu, 2 SK články, privacy policy na rozcestníku
- overiť, že ciele na `sparring.legal` existujú

## Po spustení: 4–8 týždňov sledovať

- Search Console: Stránky, Indexovanie, Výkon
- 404 v logu servera (`/var/log/nginx/access.log`)

Ak rozcestník nebeží na nginx (Apache/.htaccess, Vercel, Netlify, Webflow),
pravidlá sa dajú vygenerovať aj v tom formáte.
