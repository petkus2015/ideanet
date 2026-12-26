# Téma „Anjelské krídla" pre Orbita CMS

Dizajn webu nadácie ako téma pre **Orbita CMS 1.3.0 a novšiu** (overené na 1.5.0).
Úvodná stránka sa skladá z **blokov**, ktoré sa v administrácii pridávajú, upravujú,
presúvajú myšou, duplikujú, skrývajú aj mažú — podobne ako v stavačoch stránok.

```
orbita-tema/
├── themes/anjelske-kridla/          téma (vzhľad webu)
├── plugins/anjelske-kridla-bloky/   plugin (stránka „Vzhľad webu" v administrácii)
├── anjelske-kridla-tema-1.4.0.zip   téma na nahratie cez Administrácia → Témy
└── anjelske-kridla-bloky-1.3.0.zip  plugin na nahratie cez Administrácia → Pluginy
```

---

## 1. Inštalácia (bez FTP, všetko z administrácie)

1. **Administrácia → Témy → Nahrať** a vyberte `anjelske-kridla-tema-1.4.0.zip`,
   potom pri téme kliknite **Aktivovať**.
2. **Administrácia → Pluginy → Nahrať** a vyberte `anjelske-kridla-bloky-1.3.0.zip`,
   potom plugin **Zapnite**.
3. V ľavom menu pribudnú dve položky: **Stránky → Úvodná stránka** (skladanie úvodu z blokov)
   a **Témy → Nastavenia témy** (logo, menu, pätička).

> Zobrazenie ako podmenu vyžaduje Orbitu s podporou kľúča `parent` v `add_admin_page()`
> (úprava jadra, ktorá patrí do repozitára Orbity, nie sem). Na jadre bez nej téma
> funguje rovnako, len sú obe položky dole v časti Systém a bez ikon.

Prečo dve časti: jadro Orbity načítava z témy iba `layout.php`, takže téma sama si
stránku do administrácie pridať nevie. Plugin je krátky — načíta `functions.php`
a `admin.php` aktívnej témy a tým sprístupní správu blokov. Bez neho web funguje,
len sa bloky nedajú upravovať.

### Aktualizácia

Nahrajte novší ZIP na tom istom mieste — priečinok sa nahradí, nastavenia a bloky
sú v databáze, takže ostanú.

---

## 2. Ako sa skladá úvodná stránka

**Vzhľad webu** má dve časti:

Úvodnú stránku neskladá redakčný systém, ale téma, preto nie je v zozname stránok.
Upravuje sa v **Stránky → Úvodná stránka**; logo, menu a pätička v **Témy → Nastavenia témy**.

* **Bloky** — zoznam sekcií úvodnej stránky. Pri každej je úprava, duplikovanie,
  skrytie, presun (šípky alebo ťahanie myšou) a mazanie. Tlačidlo **Pridať blok**
  otvorí panel so 14 typmi.
* **Nastavenia témy** — logo, výška loga, položky menu, tlačidlo v menu a pätička.

Úprava bloku má záložky **Obsah** a **Štýl** (pozadie sekcie, odsadenie, zarovnanie,
kotva pre odkaz z menu).

### Typy blokov

| Typ | Na čo je |
|---|---|
| Úvodný panel (hero) | vľavo meniaci sa text a tlačidlá, vpravo posuvač fotiek 4:5 |
| Čísla v páse | štyri údaje cez celú šírku |
| Text s obrázkom | fotka a vedľa text, odrážky, citát, tlačidlá |
| Karty s ikonou | mriežka kariet — napríklad spôsoby pomoci |
| Kroky a dokumenty | číslovaný postup a karta so súbormi na stiahnutie |
| Projekty | väčšie karty s fotkou a štítkom |
| Články | posuvač článkov z redakčného systému (4,5 karty na počítači, 1,5 na mobile) |
| Galéria | mriežka fotiek s lightboxom |
| 2 % z dane | dva stĺpce: postup a údaje na vyplnenie, s kopírovaním |
| Podpora | darcovský a transparentný účet, IBAN s kopírovaním |
| Príbehy a ohlasy | citáty |
| Partneri | logá partnerov (PNG/JPG/SVG), firma bez loga sa zobrazí názvom |
| Kontakt | kontaktné údaje, siete a formulár s prílohou |
| Obsah zo Stránok | vloží text stránky z redakčného systému — píše sa v Stránkach |
| Vlastný obsah (HTML) | ľubovoľný kód |

Obrázky sa vyberajú z **Médií** (nahrané cez administráciu) alebo z obrázkov témy
(`theme:nazov.svg`).

---

## 3. Ostatné stránky

* **Článok a stránka** — vlastná šablóna témy (`article.php`, `page.php`).
* **Výpis kategórie** — `category.php`.
* **404** — `404.php`.
* Hlavičku, pätičku, lightbox a hlásenia drží `layout.php`.

Téma nepoužíva žiadne externé knižnice ani písma z internetu, takže vyhovuje
prísnej bezpečnostnej politike Orbity (CSP). Všetko je v `style.css`
a `assets/js/theme.js`.

---

## 4. Čo ešte treba doplniť

* skutočné fotky namiesto ilustračných (Médiá → nahrať → vybrať v bloku),
* PDF tlačivá (žiadosť o príspevok, súhlas so spracovaním údajov, vyhlásenie o 2 %),
* skutočné ohlasy a mená v blokoch Príbehy a Partneri,
* adresu výpisu transparentného účtu.
