# Téma „Anjelské krídla" pre Orbita CMS

Dizajn webu nadácie prerobený na tému pre **Orbita CMS** (PHP 8.1+, bez frameworku).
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
└── anjelske-kridla-tema.zip   obe časti v jednom balíku na nahratie na server
```

---

## 1. Inštalácia

Orbita zatiaľ systém tém nemá, preto sa pridáva v dvoch krokoch.

### a) Doplnenie jadra (raz)

V repozitári Orbity:

```bash
git apply orbita-tema/jadro/orbita-temy.patch
```

Bez gitu (napríklad priamo na hostingu) postupujte podľa
[`jadro/ZMENY-V-JADRE.md`](jadro/ZMENY-V-JADRE.md) — ide o **päť riadkov**
v štyroch súboroch a jeden nový súbor `src/theme.php`.

Zmena je spätne kompatibilná: keď nie je zapnutá žiadna téma, Orbita vykresľuje
svoj pôvodný vzhľad. Pluginy (SEO, MCP) fungujú ďalej bez úpravy.

### b) Nahratie témy

```bash
cp -r orbita-tema/themes/anjelske-kridla  /cesta/k/orbite/themes/
```

Potom v administrácii **Nastavenia → Vzhľad (téma) → Anjelské krídla → Uložiť**.
V bočnom menu pribudne položka **Vzhľad webu**.

### c) Kde je administrácia

```
https://vasa-domena.sk/admin          prihlásenie: /admin/login
```

Keď táto adresa hlási **404**, hosting nemá zapnuté prepisovanie adries
(`mod_rewrite`, `AllowOverride All`; na nginxe `try_files $uri $uri/ /index.php?$query_string;`).
Pre taký hosting je v balíku druhá záplata
[`jadro/orbita-bez-prepisu-adries.patch`](jadro/orbita-bez-prepisu-adries.patch) — po nej
funguje web aj administrácia cez:

```
https://vasa-domena.sk/index.php/admin
```

Odkazy vnútri sa tomuto tvaru prispôsobia samy, súbory (fotky, štýly) idú naďalej priamo.

Keď si nie ste istí, čo na serveri nehrá, nahrajte vedľa `index.php` súbor
[`nastroje/diagnostika.php`](nastroje/diagnostika.php) a otvorte ho v prehliadači.
Skontroluje PHP, rozšírenia, práva na zápis, prepisovanie adries aj tému a vypíše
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
