<?php
declare(strict_types=1);
// Štruktúra adries článkov a stránok (ako trvalé odkazy vo WordPresse). Nastavenia: permalink_article, permalink_page.
const PERMALINK_TOKENS = ['%postname%', '%category%', '%year%', '%month%', '%day%'];

function permalink_presets(string $type): array {
    return $type === 'page'
        ? ['%postname%' => 'Len názov', 'stranka/%postname%' => 'S predponou /stranka/']
        : ['clanok/%postname%' => 'Predvolené', '%postname%' => 'Len názov', '%category%/%postname%' => 'Kategória a názov', '%year%/%month%/%postname%' => 'Rok, mesiac a názov', '%year%/%month%/%day%/%postname%' => 'Dátum a názov', 'blog/%postname%' => 'Predpona /blog/'];
}
function permalink_default(string $type): string { return $type === 'page' ? '%postname%' : 'clanok/%postname%'; }
function permalink_structure(string $type): string {
    $s = permalink_clean(setting($type === 'page' ? 'permalink_page' : 'permalink_article', ''), $type);
    return $s !== '' ? $s : permalink_default($type);
}
/** Vráti platnú štruktúru alebo ''. */
function permalink_clean(string $s, string $type): string {
    $s = trim(strtolower(trim($s)), '/ ');
    if ($s === '' || !preg_match('~^[a-z0-9_%/-]+$~', $s) || str_contains($s, '//')) return '';
    if (substr_count($s, '%postname%') !== 1) return '';
    if (preg_match_all('~%[a-z_]*%~', $s, $m) && array_diff($m[0], $type === 'page' ? ['%postname%'] : PERMALINK_TOKENS)) return '';
    if (str_contains(preg_replace('~%[a-z_]+%~', '', $s), '%')) return '';
    $first = explode('/', $s)[0]; $ap = (string)(config()['admin_path'] ?? 'admin');
    if (!str_contains($first, '%') && in_array($first, ['admin', $ap, 'kategoria', 'uploads', 'themes', 'plugins', 'src', 'storage', 'mcp', 'o-hit', 'clanky', 'sitemap.xml', 'robots.txt', 'rewrite-check', 'install.php'], true)) return '';
    return $s;
}
function permalink_cat_slug($id): string {
    static $m = null; if ($m === null) $m = array_column(rows('SELECT id, slug FROM categories'), 'slug', 'id');
    return $id ? ($m[$id] ?? 'bez-kategorie') : 'bez-kategorie';
}
/** Cesta príspevku bez úvodného lomítka a bez index.php. */
function front_page_slug(): string { static $s = null; if ($s === null) { $s = (string)setting('front_page', ''); if ($s !== '' && !val("SELECT COUNT(*) FROM posts WHERE type='page' AND slug=? AND " . published_where(), [$s])) $s = ''; } return $s; }
function post_path(array $p): string {
    if (($p['type'] ?? '') === 'page' && !empty($p['slug']) && front_page_slug() === $p['slug']) return ''; // úvodná stránka
    $type = ($p['type'] ?? 'article') === 'page' ? 'page' : 'article'; $st = permalink_structure($type);
    if (preg_match('~%(category|year|month|day)%~', $st) && (!array_key_exists('published_at', $p) || !array_key_exists('category_id', $p)) && !empty($p['slug'])) {
        $r = row('SELECT category_id, published_at, created_at FROM posts WHERE type=? AND slug=?', [$type, $p['slug']]); if ($r) $p += $r;
    }
    $t = strtotime((string)($p['published_at'] ?? '') ?: (string)($p['created_at'] ?? '') ?: 'now') ?: time();
    return strtr($st, ['%postname%' => (string)($p['slug'] ?? ''), '%category%' => permalink_cat_slug($p['category_id'] ?? null), '%year%' => date('Y', $t), '%month%' => date('m', $t), '%day%' => date('d', $t)]);
}
/** Kanonická cesta: vždy bez index.php (aj keď odkazy na webe ho používajú). */
function post_canonical_path(array $p): string { return base_path() . '/' . post_path($p); }
/** Predvolená kanonická adresa (celá, bez index.php) – to, čo sa použije, keď pole kanonickej adresy nie je prepísané. */
function canon_default(array $p): string { return (!empty($_SERVER['HTTPS']) ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost') . post_canonical_path($p); }
function post_url(array $p): string { return url(post_path($p)); }
/** Cesta pred názvom (na náhľad adresy v editore). */
function permalink_prefix(string $type, array $p = []): string { $r = post_path(['type' => $type, 'slug' => '%postname%'] + $p); return substr($r, 0, (int)strpos($r, '%postname%')); }
/** Zistí slug zo segmentov podľa štruktúry, inak null. */
function permalink_match(string $type, array $seg): ?string {
    $st = explode('/', permalink_structure($type)); if (count($st) !== count($seg)) return null; $slug = null;
    foreach ($st as $i => $part) {
        $v = (string)$seg[$i];
        switch ($part) {
            case '%postname%': $slug = $v; break;
            case '%year%': if (!preg_match('~^\d{4}$~', $v)) return null; break;
            case '%month%': case '%day%': if (!preg_match('~^\d{2}$~', $v)) return null; break;
            case '%category%': if (!preg_match('~^[a-z0-9_-]+$~', $v)) return null; break;
            default: if ($part !== $v) return null;
        }
    }
    return $slug;
}
function permalink_example(string $st, string $type = 'article'): string { return strtr($st, ['%postname%' => $type === 'page' ? 'nazov-stranky' : 'nazov-clanku', '%category%' => 'novinky', '%year%' => date('Y'), '%month%' => date('m'), '%day%' => date('d')]); }
