# Doplnenie Orbity o podporu tém

Päť úprav v štyroch súboroch a jeden nový súbor. Bez zapnutej témy sa Orbita
správa presne ako doteraz.

## 1. Nový súbor `orbita/src/theme.php`

Skopírujte sem súbor `src-theme.php` z tohto priečinka (premenujte na `theme.php`).
Obsahuje funkcie `themes_available()`, `active_theme()`, `theme_dir()`, `theme_url()`,
`theme_setting()`, `set_theme_setting()`, `theme_boot()`, `theme_file()`,
`theme_render()` a `theme_options_html()`.

## 2. `orbita/src/lib.php`

Nad komentár `// ---- pluginy a hooky ----` pridajte:

```php
require_once __DIR__ . '/theme.php';
```

## 3. `orbita/index.php`

```diff
-security_headers(); load_plugins();
+security_headers(); load_plugins(); theme_boot();
```

## 4. `orbita/src/ui.php` — funkcia `front_layout()`

Hneď za riadok `$site = setting('site_name', 'Orbita');` pridajte:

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

## 6. `orbita/src/admin.php` — funkcia `admin_settings()`

Do spracovania formulára za `set_setting('cache', …)`:

```php
$th = (string)($_POST['theme'] ?? '');
set_setting('theme', isset(themes_available()[$th]) ? $th : '');
```

a do formulára pred tlačidlo *Uložiť*:

```php
. '<div class="f"><label for="th">Vzhľad (téma)</label><select id="th" name="theme">'
. theme_options_html() . '</select><div class="mut" style="font-size:12px;margin-top:6px">'
. 'Témy sú priečinky v <code>themes/</code>. Bez témy sa použije vstavaný vzhľad Orbity.</div></div>'
```

---

## Ako téma funguje

* Téma je priečinok `themes/<slug>/` so súborom `theme.json`.
* Voliteľný `functions.php` sa načíta na každej požiadavke, voliteľný `admin.php`
  si môže cez `add_admin_page()` pridať vlastnú stránku do administrácie.
* Šablóny (voliteľné, čo chýba, dokreslí Orbita sama):
  `layout.php`, `home.php`, `category.php`, `article.php`, `page.php`, `404.php`.
* Nastavenia témy sú bežné nastavenia s predponou `theme_<slug>_`, takže nepribúda
  žiadna tabuľka ani migrácia.
