# Téma „Anjelské krídla" pre Orbita CMS

Dizajn webu nadácie prerobený na tému pre **Orbita CMS 1.1.2** (PHP 8.1+, bez frameworku).
Úvodná stránka sa skladá z **blokov**, ktoré sa v administrácii pridávajú, upravujú,
presúvajú myšou, duplikujú, skrývajú aj mažú — podobne ako v stavačoch stránok.

```
orbita-tema/
├── themes/anjelske-kridla/    téma (skopíruje sa do orbita/themes/)
├── jadro/                     drobné doplnenie jadra Orbity o podporu tém
│   ├── orbita-temy.patch      hotová záplata (git apply)
│   ├── orbita-bez-prepisu-adries.patch  pre hosting bez mod_rewrite
│   ├── src-theme.php          nový súbor orbita/src/theme.php
│   └── ZMENY-V-JADRE.md       tie isté úpravy na ručné vloženie
├── nastroje/diagnostika.php   kontrola servera a adresy administrácie
└── anjelske-kridla-1.1.0.zip  téma na nahratie cez administráciu (Témy → Nahrať tému)
```

---

## 1. Inštalácia

### a) Raz: doplniť Orbitu o podporu tém

Orbita 1.1.2 systém tém zatiaľ nemá, preto sa raz doplní jadro:

```bash
git apply orbita-tema/jadro/orbita-temy.patch
```

Bez gitu (napríklad priamo na hostingu) postupujte podľa
[`jadro/ZMENY-V-JADRE.md`](jadro/ZMENY-V-JADRE.md) — štyri krátke úpravy,
jeden riadok v `.htaccess` a nový súbor `src/theme.php`. Alebo použite rovno
hotový balík `orbita-cms-1.1.2-s-podporou-tem.zip`.

Zmena je spätne kompatibilná: bez zapnutej témy vykresľuje Orbita svoj pôvodný
vzhľad a pluginy (SEO, MCP) bežia ďalej bez úpravy.

### b) Odvtedy: témy sa inštalujú priamo v administrácii

**Administrácia → Témy → Nahrať tému** a vyberiete ZIP
`anjelske-kridla-1.1.0.zip`. Téma sa rozbalí, zapne a web sa hneď prekreslí.
Žiadne FTP.

Na tej istej stránke sa téma vypína, maže a **aktualizuje** — stačí nahrať
novší ZIP s rovnakým názvom priečinka; nastavenia a bloky v databáze ostanú.

Inštalátor prijme len archív, v ktorom je `theme.json`, a odmietne cesty mimo
priečinka témy aj iné než povolené typy súborov.

### c) Kde je administrácia

```
https://vasa-domena.sk/admin          prihlásenie: /admin/login
```

Od Orbity 1.1.2 funguje vstup `/admin/` na každom hostingu (priečinok
`admin/index.php`). Podstránky (`/admin/articles`, `/admin/temy` …) potrebujú
prepisovanie adries — na Apache `mod_rewrite` a `AllowOverride All`, na nginxe
`try_files $uri $uri/ /index.php?$query_string;`.

Keď hosting prepisovanie nevie vôbec, priložená záplata
[`jadro/orbita-bez-prepisu-adries.patch`](jadro/orbita-bez-prepisu-adries.patch)
sprístupní celý web aj administráciu cez `https://vasa-domena.sk/index.php/admin`;
odkazy vnútri sa tomuto tvaru prispôsobia samy a súbory idú naďalej priamo.

Keď si nie ste istí, čo na serveri nehrá, nahrajte vedľa `index.php` súbor
[`nastroje/diagnostika.php`](nastroje/diagnostika.php) a otvorte ho v prehliadači.
Vypíše PHP, rozšírenia, práva na zápis, stav prepisovania adries aj tému a dá
funkčný odkaz do administrácie. Potom ho zo servera zmažte.

---

## 2. Ako sa skladá úvodná stránka

**Administrácia → Vzhľad webu**

| Čo chcete | Ako na to |
|---|---|
| zmeniť obsah bloku | **Upraviť** → záložka *Obsah* |
| zmeniť pozadie, výšku sekcie alebo zarovnanie nadpisu | **Upraviť** → záložka *Štýl* |
| presunúť blok | chytiť za ⠿ a potiahnuť, alebo šípky ↑ ↓ |
| zdvojiť blok | ikona ⧉ |
| dočasne skryť blok | ikona ● (blok ostane uložený) |
| zmazať blok | ikona ✕ |
| pridať blok | karty v časti **Pridať blok** |
| vrátiť pôvodnú stránku | **Obnoviť pôvodné bloky** |

Položky v zoznamoch (snímky, karty, partneri, účty…) sa upravujú po riadkoch —
každá položka má vlastné polia, tlačidlá na presun a odobranie a tlačidlo
**+ Pridať položku**.

### Typy blokov

| Blok | Čo robí |
|---|---|
| Úvodný panel (hero) | vľavo meniaci sa text s tlačidlami, vpravo posuvač fotiek 4:5 |
| Čísla v páse | štyri údaje cez celú šírku, čísla sa narátajú |
| Text s obrázkom | fotka, text, odrážky, citát a tlačidlá |
| Karty s ikonou | mriežka kariet (spôsoby pomoci) |
| Kroky a dokumenty | číslovaný postup a karta so súbormi na stiahnutie |
| Projekty | tri karty s fotkou, štítkom a odkazom |
| Články z redakčného systému | posuvač posledných článkov priamo z Orbity |
| Galéria | mriežka fotiek so zväčšovaním; berie fotky z **Médií** |
| Dve percentá z dane | kroky, údaje na kopírovanie, tlačidlo na vyhlásenie |
| Podporte nás | karta s účtami (IBAN na kopírovanie, transparentný účet) a dve karty vedľa |
| Príbehy a ohlasy | tri citáty vedľa seba |
| Partneri | logá partnerov; firma bez loga sa vypíše názvom |
| Kontakt | kontaktné údaje, siete a formulár s prílohou |
| Vlastný obsah (HTML) | ľubovoľný text alebo HTML |

### Obrázky v blokoch

Do polí s obrázkom patrí:

* názov súboru z **Médií** (napríklad `2026-01-foto.webp`) — ponuka sa objaví pri písaní,
* celá adresa (`https://…`),
* obrázok dodaný s témou v tvare `theme:hero-1.svg`.

---

## 3. Čo sa berie priamo z Orbity

* **Články** — blok *Články z redakčného systému* vypíše posledné publikované články
  (dá sa obmedziť počtom aj kategóriou). Detail článku, výpis kategórie aj stránka
  typu *Stránka* majú vlastné šablóny v dizajne témy.
* **Médiá** — blok *Galéria* bez vlastného výberu zoberie posledné nahraté fotky.
  Popis pod fotkou je *alt text* z Médií.
* **Názov webu a podtitul** — Nastavenia Orbity; používa ich hlavička, pätička a titulok stránky.
* **Statická cache** — pri každej zmene bloku sa cache sama vymaže.

---

## 4. Nastavenia témy

V dolnej časti stránky *Vzhľad webu*: logo v hlavičke a jeho výška, položky menu,
tlačidlo v menu, text a odkazy v pätičke, údaje pod čiarou.

---

## 5. Technické poznámky

* Žiadny build krok, žiadne závislosti — čisté PHP, CSS a JavaScript.
* Všetky súbory sú lokálne (žiadne externé fonty ani CDN), takže téma vyhovuje
  prísnej Content-Security-Policy, ktorú Orbita posiela.
* Bez JavaScriptu stránka funguje ďalej: hero ukáže prvú snímku, galéria je mriežka
  obrázkov, formulár si pýta prílohu podľa témy správy.
* Zohľadňuje `prefers-reduced-motion`, ovládanie z klávesnice a popisy pre čítačky.
* Dáta blokov sa ukladajú ako JSON do tabuľky `settings`
  (kľúč `theme_anjelske-kridla_blocks`), takže fungujú na SQLite, MariaDB aj PostgreSQL
  a neprinášajú žiadnu migráciu schémy.

## 6. Čo ešte treba doplniť

* PDF tlačivá (žiadosť, súhlas, vyhlásenie k 2 %) — nahrať do Médií a vložiť odkaz
  v blokoch *Kroky a dokumenty* a *Dve percentá z dane*.
* Skutočné fotografie namiesto dodaných ilustrácií.
* Skutočné ohlasy v bloku *Príbehy a ohlasy*.
* Adresa výpisu transparentného účtu (zatiaľ `https://www.fio.sk/`).
