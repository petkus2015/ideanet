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

/** Zoznam tém pre výber v nastaveniach. */
function theme_options_html(): string {
    $cur = setting('theme');
    $o = '<option value=""' . ($cur === '' ? ' selected' : '') . '>Vstavaný vzhľad Orbity</option>';
    foreach (themes_available() as $slug => $m)
        $o .= '<option value="' . e($slug) . '"' . ($cur === $slug ? ' selected' : '') . '>' . e($m['name']) . ' ' . e($m['version']) . '</option>';
    return $o;
}
