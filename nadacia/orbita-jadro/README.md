# Úpravy jadra Orbity 1.5.0

Záplata `admin-menu-a-import.patch` mení tri súbory: `src/ui.php`, `src/lib.php`
a `src/import.php`.

```bash
git apply nadacia/orbita-jadro/admin-menu-a-import.patch
```

Alebo nahrajte priložené súbory z `src/` do inštalácie Orbity — sú to celé
súbory z 1.5.0 aj s úpravami.

## 1. Menu administrácie

* **Ikony** pri každej položke (čiarové SVG priamo v HTML, farbu dedia z textu).
* **Jemná čiara** medzi časťami Obsah a Systém; nad prvým nadpisom nie je.
* **Podmenu**: stránka pluginu alebo témy sa dá zaradiť pod konkrétnu položku,
  alebo do časti Obsah na presné miesto.

`add_admin_page()` prijíma voliteľné nastavenia:

```php
add_admin_page('vzhlad', 'Úvodná stránka', 'ak_admin_page',
    ['parent' => 'pages', 'icon' => 'home']);                  // podmenu pod Stránkami

add_admin_page('vzhlad-nastavenia', 'Nastavenia témy', 'ak_admin_nastavenia',
    ['parent' => 'themes', 'icon' => 'settings']);             // podmenu pod Témami
```

| Kľúč | Význam |
|---|---|
| `parent` | identifikátor položky, pod ktorú sa zaradí ako podmenu (`pages`, `themes`, `articles`, `media`, …) |
| `group` | bez `parent`: `content` (časť Obsah) alebo `system` (predvolené) |
| `after` | bez `parent`: identifikátor položky, za ktorú sa zaradí |
| `icon` | `overview`, `articles`, `pages`, `media`, `categories`, `home`, `plugins`, `themes`, `update`, `import`, `users`, `settings`, `profile`, `blok` |

## 2. Import z WordPressu: opakovaný import nepridá médiá dvakrát

Pri opakovanom importe toho istého exportu sa článok ani stránka nevytvorili
znova, ale **obrázok pribudol v Médiách druhý raz**. Médium sa teraz vyhľadá
podľa pôvodného názvu súboru a veľkosti; ak už je v knižnici, nový súbor sa
zmaže a použije sa ten existujúci (aj ako titulný obrázok a v texte).

Overené dvojitým importom v administrácii: druhý raz 0 nových médií, jeden súbor
v `uploads/`, obrázok v texte ukazuje na existujúci súbor.

## Spätná kompatibilita

* Pluginy, ktoré volajú `add_admin_page()` s tromi argumentmi (SEO, MCP,
  StarCache, Code Injector), fungujú bez zmeny — ostanú v časti Systém.
* Téma, ktorá posiela štvrtý argument, funguje aj na **neupravenom** jadre 1.5.0:
  PHP nadbytočný argument ignoruje, stránka sa len zobrazí v Systéme a bez ikony.
