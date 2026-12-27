# Orbita CMS

Malé CMS v PHP 8.1+ (bez frameworku, bez build kroku). Návrh: artefakt „RELIFE Orbita CMS“.

## Inštalácia
1. Nahrajte obsah priečinka `orbita/` na hosting (Apache s `mod_rewrite`; PHP 8.1+, rozšírenia pdo, mbstring, intl, dom, curl).
2. Otvorte `https://vasa-domena/install.php` a prejdite 4 krokmi (požiadavky → databáza → správca → hotovo).
   Inštalátor vytvorí databázu a tabuľky, účet správcu a `storage/config.php`, potom sa zamkne.
3. Lokálne vyskúšanie: `php -S localhost:8080 -t orbita orbita/router.php`.

Databáza: SQLite (predvolená, jeden súbor), MariaDB/MySQL alebo PostgreSQL.
Priečinky `storage/` a `src/` majú zákaz prístupu cez web (`.htaccess`). Na nginx ich zakážte v konfigurácii.

## Import z WordPressu
Administrácia → **Import z WordPressu**. Nahrajte export z WordPressu (Nástroje → Exportovať → Všetok obsah, `.xml`).
Prenesie články, stránky, médiá (stiahnu sa z pôvodného webu), kategórie, štítky, titulné obrázky a alt texty;
obrázky v texte prepíše na nové adresy. Opakovaný import duplicity nevytvorí. Pri veľkom exporte zvýšte `upload_max_filesize` a `post_max_size`.

## Roly
Správca, Editor, Autor, Prispievateľ (nemôže publikovať, len posielať na schválenie).

## Pluginy
Priečinok `plugins/<názov>/` s `plugin.json` a `plugin.php`; hooky cez `add_hook()`. Príklad: `plugins/seo`.

## Pripojenie ku Claude (plugin „Claude konektor (MCP)“)
Plugin je po inštalácii zapnutý. V Claude: **Nastavenia → Konektory → Pridať vlastný konektor**, adresa `https://vasa-domena/mcp`.
Claude vás presmeruje na prihlásenie do Orbity (OAuth 2.1 + PKCE), kde pripojenie povolíte (voliteľne aj právo publikovať).
Potom Claude vie: zobraziť, vytvoriť, upraviť a publikovať články, spravovať kategórie a nahrávať obrázky.
Pripojenia sa spravujú v administrácii → Claude (MCP). Pre Claude Code/API je k dispozícii aj ručný token.
Podmienky: verejná doména s platným HTTPS; Orbita v koreni domény (discovery adresy `/.well-known/…`); `Authorization` hlavička musí prejsť na PHP.

## Obrázky
JPG/JPEG/PNG sa pri každom nahratí (médiá, import z WordPressu, MCP) automaticky prevedú na WebP (kvalita 82, max. 2560 px, bez EXIF, priehľadnosť zachovaná).
Ak by bol WebP väčší než pôvodný súbor, ostane originál. GIF, WebP a AVIF sa ukladajú bez zmeny.

## Aktualizácia na novú verziu
1. Urobte zálohu priečinkov `storage/` (konfigurácia a SQLite databáza) a `uploads/`.
2. Rozbaľte `orbita-update-X.Y.Z.zip` a nahrajte jeho obsah na hosting **cez existujúce súbory** (prepíšte všetko, ktoré sa pýta).
   Balík neobsahuje `storage/` ani `uploads/`, takže vaše dáta, konfigurácia ani obrázky sa neprepíšu.
3. Otvorte web alebo administráciu. Pri prvej návšteve sa databáza sama aktualizuje (migrácie) a zmaže sa cache.
   Aktuálnu verziu vidno v administrácii (Prehľad → Systém).
4. Ak máte vlastné pluginy, ostanú nedotknuté (prepíšu sa len `plugins/seo` a `plugins/mcp`).
Pri MariaDB/MySQL/PostgreSQL urobte pred aktualizáciou export databázy.

## Adresa /admin
Administrácia je na `https://vasa-domena/admin`. Vstup `admin/index.php` funguje na každom hostingu.
Podstránky (`/admin/articles`, `/admin/media` …) potrebujú prepisovanie adries:
- **Apache:** zapnuté `mod_rewrite` a `AllowOverride All` (súbor `.htaccess` je priložený).
- **nginx:** pridajte do `server { … }`:
```
location / { try_files $uri $uri/ /index.php?$query_string; }
location ~ ^/(src|storage)/ { deny all; }
location ~ ^/uploads/.*\.php$ { deny all; }
```

## Hosting bez prepisovania adries (napr. nginx bez `try_files`)
Inštalátor to zistí sám a Orbita potom používa adresy `/index.php/…` (administrácia napr. `/index.php/sprava`).
Ak hosting blokuje adresu `/admin`, inštalátor ponúkne inú (`sprava`); názov možno zadať pri inštalácii.
Obmedzenie: pripojenie ku Claude (OAuth) potrebuje adresy `/.well-known/…`, tie fungujú len s prepisovaním adries (nginx `try_files`).
Zaseknutý inštalátor: otvorte `/install.php?reset=1`.

## Pluginy a témy (inštalácia zo ZIP)
Administrácia → **Pluginy** / **Témy** → „Nainštalovať“ → nahrať `.zip`.
- **Plugin** (`plugin.json` + `plugin.php`): po nahratí ho treba zapnúť. Odstrániť ide aj so súbormi (dodávané `seo` a `mcp` len vypnúť).
- **Téma** (`theme.json` + `style.css` a/alebo `layout.php`): aktivuje sa tlačidlom Aktivovať, mení len verejný web.
  `style.css` môže prepísať farby cez premenné (`--bg`, `--fg`, `--acc` …). `layout.php` dostane premenné
  `$title $pageTitle $content $desc $head $css $themeCss $site $tagline` a vypíše celú stránku.
- Archív sa overí pred inštaláciou: bezpečné cesty (bez `..`), povolené len webové typy súborov, kontrola syntaxe PHP, limity veľkosti.
  Plugin aj téma s PHP sú kód, ktorý beží s plnými právami aplikácie, inštalujte len dôveryhodné balíky.
- Bez rozšírenia zip na serveri nahrajte súbory ručne do `plugins/<názov>/` alebo `themes/<názov>/`.

## Vstavané pluginy StarCache a Code Injector (od 1.4.0)
Pri novej inštalácii sú zapnuté. Pri aktualizácii existujúceho webu ich zapnite v Administrácia → Pluginy.

**StarCache** (Systém → StarCache) – rýchlejší web zadarmo:
- statická cache verejných stránok (`storage/starcache`), gzip kópia, ETag a odpoveď 304; prihlásení a stránky s parametrami (okrem `utm_*`, `gclid`, `fbclid`) sa nekešujú, cache sa maže pri každej zmene obsahu,
- minifikácia HTML a inline CSS, lazy load obrázkov a iframe, preload prvého obrázka (LCP), `defer` pre bezpečné externé skripty,
- oneskorenie analytiky, reklám a chatu do prvej interakcie (zoznam sa dá upraviť), rýchle YouTube (náhľad, prehrávač až po kliknutí),
- okamžité načítanie stránok (Speculation Rules), lokálne Google Fonts (`uploads/starcache/fonts`), CDN adresa pre `/uploads`,
- pravidlá cache prehliadača do `.htaccess` (Apache/LiteSpeed), pravidlo pre Nginx v administrácii,
- Core Web Vitals z reálnych návštev (LCP, INP, CLS, FCP, TTFB, 75. percentil, mobil a počítač, bez cookies a IP adries, uchovanie 90 dní),
- preload cache, čistenie databázy (ručne alebo raz týždenne).

**Code Injector** (Systém → Code Injector) – vlastný kód do `<head>`, začiatku `<body>` alebo konca stránky:
- podmienky: celý web, úvodná stránka, články, stránky, vybrané adresy (`clanok/moj-clanok`, `kategoria/*`),
- šablóny Google Analytics 4, Tag Manager, Meta Pixel, CSS a vlastný skript,
- externé domény zo `src` sa automaticky povolia v CSP; zoznam sa dá upraviť ručne (platí len pre verejný web),
- PHP kód sa odmieta, spravuje ho len správca. Prihlásenému používateľovi sa kód nevkladá (voliteľné).

Pre témy s vlastným `layout.php` pribudli premenné `$bodyStart` a `$bodyEnd` (vypíšte ich hneď po `<body>` a pred `</body>`).

## Aktualizácia z administrácie (od 1.5.0)
Administrácia → **Aktualizácie**. Orbita si raz za 12 hodín (pri otvorení prehľadu) stiahne malý manifest z `https://ideanet.sk/orbita/update.json` (adresu možno zmeniť) a ak je novšia verzia, ukáže upozornenie a tlačidlo **Aktualizovať**.
- Manifest: `{"version":"1.5.0","zip":"https://…/orbita-update-1.5.0.zip","sha256":"…","notes":"…"}`. Balík sa nainštaluje len pri zhode sha256 a len cez https.
- Pred výmenou sa overí syntax všetkých PHP súborov a vytvorí sa záloha kódu v `storage/backup` (3 posledné). Pri chybe zápisu sa obnoví záloha.
- `storage/` a `uploads/` sa nikdy neprepisujú, vaše vlastné pluginy a témy ostávajú. Databáza sa doplní pri ďalšom načítaní.
- Ručne: v tej istej sekcii nahrajte `orbita-update-X.Y.Z.zip` (len novšia verzia).
- Vydanie: nahrajte `orbita-update-X.Y.Z.zip` a `update.json` (súbor v `orbita-dist/`) na server aktualizácií.

## Import z WordPressu: výber obsahu (od 1.7.0)
Po nahratí exportu Orbita ukáže, koľko článkov, stránok a médií súbor obsahuje, a môžete zvoliť, čo sa importuje (články, stránky, médiá). Už importované položky sa preskočia, médiá s rovnakým názvom súboru tiež.

## Indexovanie vyhľadávačmi (od 1.8.0)
Nastavenia → **Indexovanie vyhľadávačmi**: „Indexovať web“ alebo „Neindexovať web“ (meta robots, hlavička `X-Robots-Tag`, `robots.txt` s `Disallow: /`, prázdna sitemap). V editore každého článku a stránky je navyše voľba **Neindexovať túto stránku** (vylúči ju aj zo sitemap). Pri aktualizácii sa databáza doplní sama.

## Dvojfázové overenie cez QR kód (od 1.9.0)
Môj účet → Dvojfázové overenie: naskenujte QR kód v overovacej aplikácii (Google Authenticator, Aegis, Microsoft Authenticator, 1Password…) a potvrďte šesťmiestnym kódom. Kľúč sa dá zadať aj ručne. QR kód sa vytvára priamo v prehliadači (knižnica `src/qrcode.js`, MIT), žiadne dáta sa neposielajú tretím stranám.

## Zoznamy a editor (od 1.10.0)
Články a stránky: ikony Upraviť / Zobraziť / Duplikovať / Zmazať pri každom riadku, označovanie a hromadné akcie (publikovať, koncept, duplikovať, zmazať). Editor textu: späť/znova, štýl odstavca (nadpisy 2–4, citát, kód), tučné, kurzíva, podčiarknuté, preškrtnuté, horný/dolný index, zoznamy, odsadenie, zarovnanie, odkaz (Ctrl+K), obrázok z médií, tabuľka, oddeľovač, vyčistenie formátovania a úprava HTML kódu. Výstup sa pri uložení vždy čistí (povolené len bezpečné značky).

## Odpoveď v skratke (od 1.11.0)
V editore článku: „Odpoveď v skratke na webe“ = Podľa nastavení webu / Zobraziť / Skryť. Predvolené správanie pre všetky články sa nastavuje v Nastaveniach. Text odpovede sa používa ako popis pre vyhľadávače aj keď sa box na webe skryje.

## SEO a GEO pri článkoch a stránkach (od 1.12.0)
V editore: adresa (slug), SEO titulok, meta popis, hlavné kľúčové slovo, kanonická adresa, obrázok pre sociálne siete a časté otázky (FAQ). Náhľad vo výsledkoch vyhľadávania sa aktualizuje počas písania, SEO skóre berie nové polia do úvahy. Na webe sa FAQ zobrazí pod textom a pridá sa ako JSON-LD `FAQPage`; ďalej Open Graph, Twitter card a `dateModified`.

## Svetlý a tmavý režim adminu (od 1.13.0)
Tlačidlo so slnkom/mesiacom v hornej lište prepína administráciu medzi tmavým a svetlým (teplá béžovo-hnedá) paletou. Voľba sa pamätá v prehliadači. Farby sú CSS premenné v `src/ui.php` (`:root` a `html.lt`).

## Návštevnosť v prehľade (od 1.14.0)
Prehľad ukazuje dnešné a súhrnné zobrazenia a návštevníkov (7/30/90 dní, porovnanie s predchádzajúcim obdobím), graf, najnavštevovanejšie stránky a zdroje návštev. Meria sa malým skriptom bez cookies, IP adresa sa neukladá (návštevník = denný hash), roboty, prihlásení autori a prehliadače s Do Not Track sa nepočítajú. Vypnúť sa dá v Nastaveniach.

## Globálne počítadlo inštalácií (od 1.14.0)
Inštalátor ponúka (predvolene zapnutú) voľbu započítať inštaláciu; odošle sa len náhodné ID a verzia. Nastavenia ukazujú celkový počet inštalácií na svete a dajú sa z počítadla odhlásiť. Serverovú časť (`orbita-counter/count.php`) nahrajte na `https://ideanet.sk/orbita/count.php` alebo zmeňte `counter_url` v `storage/config.php`.

## Správa médií (od 1.15.0)
Každý obrázok má tlačidlá Kopírovať (adresa do schránky), Upraviť a Zmazať. V úprave: alt text, zmenšenie rozlíšenia (640 až 2560 px) a prevod JPG/PNG na WebP; odkazy v článkoch, titulné obrázky a SEO obrázky sa pri zmene prípony upravia samy. Zoznam ukazuje rozlíšenie, veľkosť a chýbajúci alt text. Tlačidlo „Optimalizovať JPG/PNG na WebP“ prevedie naraz všetky staršie obrázky (po dávkach, ponechá tie, ktoré by vo WebP neboli menšie).

## Menu webu (od 1.16.0)
Obsah → Menu: horné menu (s podpoložkami), pätička, mobilné menu (tlačidlo s výsuvným panelom) a spodná lišta pre mobil ako v aplikáciách (ikona + text, max. 5 položiek, pevne dole). Položky: Domov, stránky, kategórie, články a vlastné odkazy; poradie sa mení šípkami. Vlastná téma s `layout.php` dostane premenné `$menuHeader`, `$menuFooter`, `$menuMobile` a `$menuTabbar` (hotové HTML), alebo môže volať `menu_items('header')`.

Editor menu (od 1.17.0): položky sa dajú ťahať myšou (uchopiť ⋮⋮, pustením doprava vznikne podpoložka), presúvať šípkami, odstrániť, pridať vlastný odkaz s vlastnou adresou a pridať **rozbaľovaciu položku** bez odkazu. Položke s podpoložkami možno odškrtnúť „klikateľné“ – potom sa len rozbalí.

Kotvy (od 1.18.0): v editore článku/stránky tlačidlo s kotvou vloží cieľ odkazu (`<a id="cennik"></a>`); kotvou môže byť aj `id` nadpisu H2–H4. V Obsah → Menu je panel „Kotva na stránke“: vyberiete stránku alebo článok, kotvu (ponúkne tie, ktoré v texte nájde) a pridá sa položka s adresou `/stranka#kotva`. Kotvu na aktuálnej stránke možno pridať aj ako vlastný odkaz `#kotva`.

Tvar adries (od 1.18.1): Nastavenia → Tvar adries prepína medzi pekným tvarom `/stranka` a `/index.php/stranka`; stránka sama overí, či hosting prepisovanie adries podporuje. Zmena sa prejaví aj v menu a odkazoch.

Pekné adresy (od 1.18.2): ak v priečinku Orbity chýba skrytý súbor `.htaccess` (pri nahrávaní sa často vynechá), Nastavenia ponúknu tlačidlo „Vytvoriť .htaccess“. Pre nginx je v Nastaveniach hotové pravidlo `try_files`.

## Štruktúra adries (od 1.19.0)
Nastavenia → Štruktúra adries: ako vo WordPresse sa dá zvoliť tvar adries článkov (`clanok/%postname%`, `%postname%`, `%category%/%postname%`, `%year%/%month%/%postname%`, dátum, predpona alebo vlastná štruktúra so značkami `%postname% %category% %year% %month% %day%`) a stránok (`%postname%` alebo predpona). Zmena sa premietne do menu, sitemap, canonical aj SEO. Staré adresy sa presmerujú (301) na nové.

Automatické pekné adresy (od 1.19.1): ak je v konfigurácii `index_urls`, no na web príde požiadavka bez `index.php` (prepisovanie adries teda funguje), Orbita sa sama prepne na pekné adresy a vymaže cache. Ak ste tvar adries nastavili ručne v Nastaveniach, automatika sa nepoužije.

Kotva na úvodnej stránke (od 1.19.4): v Menu → Kotva na stránke je cieľ „Úvodná stránka“ (`/#kotva`). Vlastný odkaz začínajúci `#` sa v menu berie ako kotva na úvodnej stránke, takže z podstránky vedie na `/#kotva`, nie na `/podstranka#kotva`.

## Úvodná stránka (od 1.20.0)
Nastavenia → Úvodná stránka: namiesto zoznamu najnovších článkov môže úvodná adresa `/` zobrazovať vybranú stránku (ako vo WordPresse). Zoznam článkov je potom na `/clanky`, pôvodná adresa stránky presmeruje na `/`. Kotvy z tejto stránky sa dajú pridať do menu (Menu → Kotva na stránke → Úvodná stránka).

Svetlý režim (od 1.21.0): teplá biela a hnedá paleta ako v moderných dashboardoch – biele karty so zaoblenými rohmi, jemné okraje, tmavé tlačidlá, nadpisy a štítky v bežnom písme (nie verzálky), ikony pri kartách v prehľade, jemný nádych v pozadí.

Menu v cudzích témach (od 1.22.0): ak téma s vlastným `layout.php` menu nevypíše (nepoužije `$menuHeader`, `$menuFooter`, `$menuMobile`, `$menuTabbar`), Orbita ho doplní sama: horné menu hneď za `<body>`, pätičku do `<footer>` a spodnú lištu pred `</body>`. Ak téma menu vypíše sama, nič sa nezdvojí.

Miesta pre menu v téme (od 1.22.1): ak má téma prázdne prvky `nav__skupina--pc`, `nav__skupina--mobil` alebo `foot__nav`, Orbita ich naplní menu v tvare, ktorý téma očakáva (`nav__sdeti` / `nav__sub` / `nav__pod`, aktívna položka má `is-active`). Až keď takéto miesta chýbajú, použije sa všeobecné doplnenie z 1.22.0.

Prihlásenie (od 1.24.0): sci-fi HUD v pozadí – veľká 3D guľa z ~460 svietiacich uzlov so spojnicami (canvas, pomaly rotuje a nakláňa sa podľa myši), kompasový prstenec so stupňami, živé hodiny, stavové údaje a panel zabezpečenia. Farby preberá z tmavého aj svetlého režimu, pri `prefers-reduced-motion` je statické.

Zabezpečenie prihlásenia (od 1.25.0): heslá Argon2id (bcrypt len ak ho PHP nemá) s automatickým prehashovaním, CSRF token vo všetkých formulároch, 5 chybných pokusov / 15 min (na IP aj e-mail), rovnaký čas odpovede pre neexistujúci účet, 2FA TOTP s ochranou proti opakovanému použitiu kódu, nová relácia po prihlásení (`use_strict_mode`, HttpOnly, SameSite=Lax, Secure pri HTTPS), odhlásenie po 4 h nečinnosti, `Cache-Control: no-store` na prihlásení.

Exporter článkov (od 1.26.0, plugin `exporter`, zapnite v Pluginy): Systém → Import → Export článkov. Vytvorí ZIP `article.json` + `media/` s článkami/stránkami (výber typu, stavu, kategórie) a len tými obrázkami, ktoré sa použili v texte, ako titulný alebo SEO obrázok. Import: Systém → Import, nahrajte `.zip` (rozpozná sa automaticky popri WordPress `.xml`). Obrázky sa uložia do knižnice, odkazy v texte a titulné obrázky sa prepíšu, existujúci obsah a médiá sa preskočia, kanonická adresa zo zdroja sa zámerne neprenáša.

Zoznam článkov a stránok (od 1.27.0): predvolene od najnovších (podľa dátumu publikovania, u konceptov podľa vytvorenia). Hľadanie v názve, adrese, výťahu a texte, filter kategórie (články) a zoradenie (najnovšie / najstaršie / naposledy upravené / názov). Filtre sa držia aj pri prepínaní stavu.

Výber z médií v poliach (od 1.28.0): každé textové pole v administrácii s `data-media` (alebo s „Médií“ v placeholderi, ako má plugin Anjelské krídla) dostane náhľad, tlačidlo „Vybrať z médií“ (okno s miniatúrami a hľadaním) a „Odstrániť“. Hodnota je názov súboru `RRRR/MM/súbor.webp`; `data-media="url"` vloží celú adresu. Ručné písanie adresy alebo `theme:nazov.svg` ostáva možné. Zoznam médií dodáva `admin/media-list`.

Prihlásenie – pohyb (od 1.28.1): guľa z uzlov rotuje rýchlejšie, cez ňu prechádza radarový lúč, uzlami putujú svetelné pakety, z jadra sa šíria pulzy, okolo kompasu krúžia satelity a protismerné prstence. Pri `prefers-reduced-motion` je všetko statické. Výber z médií (1.28.1) funguje aj pre `<select>`, ktorého možnosti sú obrázky.

Od 1.29.0: Nastavenia → „Riadok Úvod · dátum · autor nad nadpisom“ (predvolene skrytý na stránkach, na článkoch viditeľný); téma sa nemení, skrýva sa štýlom `.clanok__meta` a podobných tried. Prihlásenie: po zobrazení sa guľa po pár sekundách stlmí a pri písaní sa rozsvieti a zrýchli; po správnom hesle alebo 2FA kóde animácia zoomom zmizne a dashboard sa zobrazí zoomom. Chybné heslo sa ukáže bez obnovenia stránky.

Kanonická adresa v editore (od 1.29.1): pole je predvyplnené celou adresou stránky a dá sa upraviť (stačí zmeniť koniec). Kým ju neprepíšete, sleduje slug; ak sa pri uložení rovná predvolenej, uloží sa ako automatická. Odkaz „Vrátiť predvolenú“ ju obnoví.

Prihlásenie od 1.30.0: pozadie je žiariaca vlnitá guľa z bodiek v odtieňoch farby Orbity (teal → azúr → zlatá). Pri písaní sa „reže“: rovina rezu sa posúva podľa písaného textu, vykreslí sa jej obrys a od každého znaku sa šíri jemná vlna. Zosilnenie je len mierne. HUD kompas a družice sú preč. Po prihlásení zoom do dashboardu ostal.

Aktualizácie od 1.31.0: Orbita si manifest a balík berie priamo z GitHubu (`raw.githubusercontent.com/petkus2015/ideanet/<vetva>/orbita-dist/update.json`); starú adresu ideanet.sk/orbita/update.json automaticky nahradí. Vlastnú adresu stále možno nastaviť v Aktualizácie → Nastavenia.
