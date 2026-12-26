<?php
declare(strict_types=1);
// Orbita CMS – témy: vzhľad webu sa dá vymeniť bez zásahu do jadra.
// Téma je priečinok `themes/<slug>/` s `theme.json` a šablónami (PHP súbory).
// Keď téma šablónu nemá, vykreslí sa vstavaný vzhľad Orbity.

function themes_available(): array {
    $out = [];
    foreach (glob(ORBITA_ROOT . '/themes/*/theme.json') ?: [] as $f) {
        $slug = basename(dirname($f));
        if (!preg_match('/^[a-z0-9_-]+$/', $slug)) continue;
        $m = json_decode((string)file_get_contents($f), true);
        if (is_array($m)) $out[$slug] = $m + ['name' => $slug, 'version' => '?', 'description' => '', 'author' => ''];
    }
    ksort($out);
    return $out;
}

function active_theme(): string {
    $s = setting('theme');
    return ($s !== '' && isset(themes_available()[$s])) ? $s : '';
}

function theme_dir(?string $slug = null): string { return ORBITA_ROOT . '/themes/' . ($slug ?? active_theme()); }
function theme_url(string $path = ''): string { return url('themes/' . active_theme() . '/' . ltrim($path, '/')); }

// Nastavenia témy sú bežné nastavenia Orbity s predponou `theme_<slug>_`.
function theme_setting(string $k, string $def = ''): string { return setting('theme_' . active_theme() . '_' . $k, $def); }
function set_theme_setting(string $k, string $v): void { set_setting('theme_' . active_theme() . '_' . $k, $v); }

/** Načíta funkcie aktívnej témy (voliteľný `functions.php`). Volá sa raz za požiadavku. */
function theme_boot(): void {
    add_admin_page('temy', 'Témy', 'theme_admin_page');
    if (($t = active_theme()) === '') return;
    $GLOBALS['orbita_theme'] = $t;
    foreach (['functions.php', 'admin.php'] as $file)
        if (is_file($f = theme_dir($t) . '/' . $file)) require_once $f;
}

/** Cesta k šablóne témy, alebo null, keď téma šablónu nemá. */
function theme_file(string $name): ?string {
    if (active_theme() === '') return null;
    $f = theme_dir() . '/' . preg_replace('/[^a-z0-9_-]/', '', $name) . '.php';
    return is_file($f) ? $f : null;
}

/**
 * Vykreslí šablónu témy. Premenné z $data sú v šablóne dostupné pod svojimi názvami.
 * Vracia false, keď téma takú šablónu nemá – vtedy pokračuje vstavaný vzhľad.
 */
function theme_render(string $name, array $data = []): bool {
    if (!$f = theme_file($name)) return false;
    extract($data, EXTR_SKIP);
    require $f;
    return true;
}

// ---- inštalácia tém priamo z administrácie ----
const THEME_MAX_FILES = 800;                  // poistka proti nafúknutým archívom
const THEME_MAX_BYTES = 25 * 1024 * 1024;     // 25 MB po rozbalení
const THEME_EXT = ['php', 'css', 'js', 'json', 'svg', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'avif', 'ico', 'woff', 'woff2', 'ttf', 'md', 'txt', 'html', 'htm'];

/** Rozbalí nahratý ZIP do themes/. Vracia [úspech, správa, slug]. */
function theme_install_zip(string $tmp): array {
    if (!class_exists('ZipArchive')) return [false, 'PHP na tomto serveri nemá rozšírenie ZipArchive. Tému nahrajte cez FTP do priečinka themes/.', ''];
    $zip = new ZipArchive();
    if ($zip->open($tmp) !== true) return [false, 'Súbor sa nedá otvoriť — je to naozaj ZIP?', ''];

    // kde v archíve leží theme.json
    $prefix = null;
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $n = str_replace('\\', '/', (string)$zip->getNameIndex($i));
        if (basename($n) !== 'theme.json') continue;
        $p = trim(dirname($n), '.');
        $p = $p === '/' ? '' : trim($p, '/');
        if (substr_count($p, '/') > 0) continue;              // hlbšie zanorenie ignorujeme
        if ($prefix === null || strlen($p) < strlen($prefix)) $prefix = $p;
    }
    if ($prefix === null) { $zip->close(); return [false, 'V archíve chýba súbor theme.json — to nie je téma pre Orbitu.', '']; }

    $meta = json_decode((string)$zip->getFromName(($prefix === '' ? '' : $prefix . '/') . 'theme.json'), true);
    if (!is_array($meta) || empty($meta['name'])) { $zip->close(); return [false, 'Súbor theme.json je poškodený alebo nemá názov témy.', '']; }

    $slug = strtolower((string)($meta['slug'] ?? ($prefix !== '' ? basename($prefix) : $meta['name'])));
    $slug = trim(preg_replace('/[^a-z0-9_-]+/', '-', iconv('UTF-8', 'ASCII//TRANSLIT', $slug) ?: $slug), '-');
    if ($slug === '') { $zip->close(); return [false, 'Z názvu témy sa nedá odvodiť priečinok.', '']; }

    // kontrola obsahu pred rozbalením
    $subory = []; $bajtov = 0;
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $st = $zip->statIndex($i);
        $n = str_replace('\\', '/', (string)$st['name']);
        if ($prefix !== '' && !str_starts_with($n, $prefix . '/')) continue;
        $rel = $prefix === '' ? $n : substr($n, strlen($prefix) + 1);
        if ($rel === '' || str_ends_with($rel, '/')) continue;
        if (str_contains($rel, '..') || str_starts_with($rel, '/') || preg_match('~(^|/)\.~', $rel)) { $zip->close(); return [false, 'Archív obsahuje nepovolenú cestu: ' . $rel, '']; }
        $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
        if (!in_array($ext, THEME_EXT, true)) { $zip->close(); return [false, 'Archív obsahuje nepovolený typ súboru: ' . $rel, '']; }
        $bajtov += (int)$st['size'];
        if (count($subory) > THEME_MAX_FILES || $bajtov > THEME_MAX_BYTES) { $zip->close(); return [false, 'Archív je príliš veľký (limit je ' . (THEME_MAX_BYTES >> 20) . ' MB a ' . THEME_MAX_FILES . ' súborov).', '']; }
        $subory[$i] = $rel;
    }
    if (!$subory) { $zip->close(); return [false, 'Archív je prázdny.', '']; }

    // rozbaliť najprv nabok, potom nasadiť
    $temp = ORBITA_STORAGE . '/tema-' . bin2hex(random_bytes(4));
    foreach ($subory as $i => $rel) {
        $ciel = $temp . '/' . $rel;
        if (!is_dir(dirname($ciel)) && !mkdir(dirname($ciel), 0755, true)) { $zip->close(); theme_rmdir($temp); return [false, 'Nedá sa zapisovať do priečinka storage/.', '']; }
        if (file_put_contents($ciel, (string)$zip->getFromIndex($i)) === false) { $zip->close(); theme_rmdir($temp); return [false, 'Súbor sa nepodarilo uložiť: ' . $rel, '']; }
    }
    $zip->close();

    if (!is_dir(ORBITA_ROOT . '/themes') && !mkdir(ORBITA_ROOT . '/themes', 0755, true)) { theme_rmdir($temp); return [false, 'Priečinok themes/ sa nedá vytvoriť — skontrolujte práva na zápis.', '']; }
    $ciel = ORBITA_ROOT . '/themes/' . $slug;
    $nahradene = is_dir($ciel);
    if ($nahradene) theme_rmdir($ciel);
    if (!rename($temp, $ciel)) { theme_rmdir($temp); return [false, 'Tému sa nepodarilo presunúť do themes/ — skontrolujte práva na zápis.', '']; }

    cache_purge();
    return [true, ($nahradene ? 'Téma „' : 'Nainštalovaná téma „') . $meta['name'] . '“ ' . ($nahradene ? 'aktualizovaná na verziu ' . ($meta['version'] ?? '?') . '.' : 'verzia ' . ($meta['version'] ?? '?') . '.'), $slug];
}

/** Zmaže priečinok témy aj s obsahom. Pracuje len vnútri themes/. */
function theme_remove(string $slug): array {
    if (!preg_match('/^[a-z0-9_-]+$/', $slug) || !isset(themes_available()[$slug])) return [false, 'Taká téma tu nie je.'];
    if (active_theme() === $slug) return [false, 'Najprv tému vypnite, až potom ju môžete zmazať.'];
    theme_rmdir(ORBITA_ROOT . '/themes/' . $slug);
    cache_purge();
    return [true, 'Téma zmazaná.'];
}

function theme_rmdir(string $dir): void {
    if (!is_dir($dir)) return;
    foreach (scandir($dir) ?: [] as $f) {
        if ($f === '.' || $f === '..') continue;
        $c = $dir . '/' . $f;
        is_dir($c) && !is_link($c) ? theme_rmdir($c) : @unlink($c);
    }
    @rmdir($dir);
}

/** Administrácia → Témy: nahratie, zapnutie, vypnutie a mazanie tém. */
function theme_admin_page(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $akcia = (string)($_POST['akcia'] ?? '');
        if ($akcia === 'nahrat') {
            $f = $_FILES['tema'] ?? null;
            if (!$f || $f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name']))
                flash('Súbor sa nenahral (' . ($f['error'] ?? '?') . '). Skontrolujte limit upload_max_filesize v PHP.', 'err');
            else {
                [$ok, $sprava, $slug] = theme_install_zip($f['tmp_name']);
                flash($sprava, $ok ? 'ok' : 'err');
                if ($ok && !empty($_POST['zapnut'])) { set_setting('theme', $slug); cache_purge(); }
            }
        } elseif ($akcia === 'zapnut') {
            $s = (string)($_POST['slug'] ?? '');
            set_setting('theme', isset(themes_available()[$s]) ? $s : '');
            cache_purge();
            flash(setting('theme') === '' ? 'Téma vypnutá, web má vstavaný vzhľad Orbity.' : 'Téma zapnutá.');
        } elseif ($akcia === 'zmazat') {
            [$ok, $sprava] = theme_remove((string)($_POST['slug'] ?? ''));
            flash($sprava, $ok ? 'ok' : 'err');
        }
        redirect('admin/temy');
    }

    $temy = themes_available();
    $akt = active_theme();
    $o = '<div class="top"><div><div class="mono">Systém</div><h1>Témy</h1>'
        . '<p class="mut" style="margin:6px 0 0;max-width:62ch">Téma určuje vzhľad webu. Nahráte ju ako ZIP, zapnete jedným klikom a web sa hneď prekreslí. Bez zapnutej témy má web vstavaný vzhľad Orbity.</p></div>'
        . '<a class="btn" href="' . e(url('')) . '" target="_blank" rel="noopener">Zobraziť web ↗</a></div>';

    $o .= '<div class="grid" style="grid-template-columns:repeat(auto-fill,minmax(320px,1fr))">';
    $o .= '<div class="card"><div class="row" style="justify-content:space-between"><h3>Vstavaný vzhľad</h3><span class="mono">Orbita ' . e(ORBITA_VERSION) . '</span></div>'
        . '<p class="mut" style="font-size:14px">Striedmy tmavý vzhľad, ktorý je súčasťou systému.</p>'
        . ($akt === ''
            ? '<p><span class="ok">● zapnutý</span></p>'
            : '<form method="post">' . csrf_field() . '<input type="hidden" name="akcia" value="zapnut"><input type="hidden" name="slug" value=""><button class="btn s">Prepnúť naň</button></form>') . '</div>';

    foreach ($temy as $slug => $m) {
        $on = $akt === $slug;
        $o .= '<div class="card"><div class="row" style="justify-content:space-between"><h3>' . e($m['name']) . '</h3><span class="mono">' . e($m['version']) . '</span></div>'
            . '<p class="mut" style="font-size:14px">' . e($m['description']) . '</p>'
            . (!empty($m['author']) ? '<p class="mut" style="font-size:13px">Autor: ' . e($m['author']) . '</p>' : '')
            . '<form method="post" style="display:inline">' . csrf_field() . '<input type="hidden" name="akcia" value="zapnut"><input type="hidden" name="slug" value="' . e($on ? '' : $slug) . '">'
            . '<button class="btn s ' . ($on ? '' : 'p') . '">' . ($on ? 'Vypnúť' : 'Zapnúť') . '</button></form> '
            . ($on ? '<span class="ok">● zapnutá</span>'
                   : '<form method="post" style="display:inline">' . csrf_field() . '<input type="hidden" name="akcia" value="zmazat"><input type="hidden" name="slug" value="' . e($slug) . '">'
                     . '<button class="btn s d" onclick="return confirm(\'Naozaj zmazať tému ' . e($m['name']) . '?\')">Zmazať</button></form>')
            . '<p class="mono" style="font-size:12px;margin-top:10px;color:var(--mut)">themes/' . e($slug) . '</p></div>';
    }
    $o .= '</div>';

    $o .= '<form method="post" enctype="multipart/form-data" class="card" style="margin-top:16px;max-width:640px">' . csrf_field()
        . '<input type="hidden" name="akcia" value="nahrat"><h3 style="margin-bottom:10px">Nahrať tému</h3>'
        . '<p class="mut" style="font-size:14px;margin-top:0">ZIP s priečinkom témy, v ktorom je súbor <code>theme.json</code>. Keď téma s rovnakým názvom priečinka už existuje, nahradí sa — nastavenia v databáze ostanú.</p>'
        . '<div class="f"><label for="tz">Súbor témy (ZIP)</label><input id="tz" type="file" name="tema" accept=".zip,application/zip" required></div>'
        . '<label style="text-transform:none;letter-spacing:0;font:14px Inter,sans-serif;color:var(--txt)"><input type="checkbox" name="zapnut" value="1" checked> Hneď ju aj zapnúť</label>'
        . '<p class="mut" style="font-size:13px">Limit nahrávania v PHP teraz: ' . e(ini_get('upload_max_filesize')) . '.</p>'
        . '<button class="btn p">Nahrať tému →</button></form>'
        . '<p class="mut" style="margin-top:20px;max-width:70ch">Téma = priečinok <code>themes/&lt;názov&gt;/</code> so súborom <code>theme.json</code> a šablónami. Inštalujte len témy, ktorým dôverujete: rovnako ako pluginy bežia s plnými právami aplikácie.</p>';

    admin_layout('Témy', 'temy', $o);
}
