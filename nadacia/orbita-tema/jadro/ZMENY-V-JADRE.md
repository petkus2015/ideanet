# Doplnenie Orbity 1.1.2 o témy

Štyri krátke úpravy v existujúcich súboroch, jeden riadok v `.htaccess`
a jeden nový súbor. Bez zapnutej témy sa Orbita správa presne ako doteraz.

Hotová záplata: `git apply orbita-temy.patch`

## 1. Nový súbor `orbita/src/theme.php`

Skopírujte sem `src-theme.php` z tohto priečinka (premenujte na `theme.php`).
Obsahuje API tém (`themes_available()`, `active_theme()`, `theme_url()`,
`theme_setting()`, `theme_render()` …), **inštalátor tém zo ZIP-u**
(`theme_install_zip()`, `theme_remove()`) a stránku administrácie **Témy**
(`theme_admin_page()`).

## 2. `orbita/src/lib.php`

Nad komentár `// ---- pluginy a hooky ----`:

```php
require_once __DIR__ . '/theme.php';
```

## 3. `orbita/index.php`

```diff
-security_headers(); load_plugins();
+security_headers(); load_plugins(); theme_boot();
```

## 4. `orbita/src/ui.php` — funkcia `front_layout()`

Za riadok `$site = setting('site_name', 'Orbita');`:

```php
if (theme_render('layout', compact('title', 'content', 'desc', 'extraHead', 'site'))) return;
```

## 5. `orbita/src/front.php` — funkcia `front_render()`

Tri miesta, vždy tesne pred zostavovaním vstavaného HTML:

```php
// pred:  $o = '<main class="pub"><h1>' . e($h) . '</h1>' …   (výpis článkov)
if (theme_render($first === '' ? 'home' : 'category', ['list' => $list, 'title' => $title,
    'heading' => $h, 'page' => $page, 'per' => $per, 'total' => $total, 'category' => $c ?? null])) return true;

// pred:  $o = '<main class="pub"><article>' …                 (článok a stránka)
if (theme_render($p['type'] === 'page' ? 'page' : 'article', ['post' => $p])) return true;

// na začiatku not_found()
if (theme_render('404')) return false;
```

## 6. `orbita/.htaccess`

Šablóny tém sa nemajú spúšťať priamo z prehliadača:

```apache
RewriteRule ^themes/[^/]+/.*\.php$ - [F,L]
```

Na nginxe to isté:

```nginx
location ~ ^/themes/.*\.php$ { deny all; }
```

Stránka administrácie **Nastavenia** sa nemení — témy majú vlastnú položku
**Témy** v sekcii Systém, ktorú si `theme_boot()` zaregistruje sám.

---

## Ako to funguje

* Téma je priečinok `themes/<slug>/` so súborom `theme.json`
  (`name`, `slug`, `version`, `description`, `author`).
* Voliteľný `functions.php` sa načíta pri každej požiadavke, voliteľný
  `admin.php` si cez `add_admin_page()` pridá vlastnú stránku do administrácie.
* Šablóny (každá voliteľná, čo chýba, dokreslí Orbita sama):
  `layout.php`, `home.php`, `category.php`, `article.php`, `page.php`, `404.php`.
* Nastavenia témy sú bežné nastavenia s predponou `theme_<slug>_`, takže
  nepribúda žiadna tabuľka ani migrácia a pri preinštalovaní témy ostanú.
* Inštalátor prijme len ZIP, v ktorom je `theme.json`, odmietne cesty mimo
  priečinka témy aj iné typy súborov než šablóny, štýly, skripty a obrázky,
  a drží limit 25 MB / 800 súborov. Rozbaľuje najprv do `storage/`, až potom
  presúva do `themes/`.
