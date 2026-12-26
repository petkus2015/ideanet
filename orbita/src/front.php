<?php
declare(strict_types=1);
require_once __DIR__ . '/ui.php';

function front_route(array $seg): void {
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $cache = setting('cache') === '1' && empty($_SESSION['uid']) && $_SERVER['REQUEST_METHOD'] === 'GET' && !isset($_GET['s']);
    $cf = ORBITA_STORAGE . '/cache/' . md5($uri) . '.html';
    if ($cache && is_file($cf)) { header('Content-Type: text/html; charset=utf-8'); header('X-Orbita-Cache: hit'); readfile($cf); return; }
    if ($cache) ob_start();
    $ok = front_render($seg);
    if ($cache) {
        $html = ob_get_clean(); echo $html;
        if ($ok && http_response_code() === 200) { if (!is_dir(dirname($cf))) mkdir(dirname($cf), 0755, true); @file_put_contents($cf, $html); }
    }
}


function front_render(array $seg): bool {
    $first = $seg[0] ?? '';
    if ($first === 'robots.txt') {
        header('Content-Type: text/plain; charset=utf-8'); $host = (!empty($_SERVER['HTTPS']) ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost'); $ap = config()['admin_path'] ?? 'admin';
        echo setting('noindex') === '1' ? "User-agent: *\nDisallow: /\n" : "User-agent: *\nAllow: /\nDisallow: /" . $ap . "/\nDisallow: /mcp\n\nSitemap: " . $host . url('sitemap.xml') . "\n";
        return false;
    }
    if ($first === 'sitemap.xml') {
        header('Content-Type: application/xml; charset=utf-8');
        $host = (!empty($_SERVER['HTTPS']) ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost');
        echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>' . e($host . url('')) . '</loc></url>';
        foreach (setting('noindex') === '1' ? [] : rows('SELECT type, slug, category_id, published_at, created_at, updated_at FROM posts WHERE noindex=0 AND ' . published_where()) as $p) if (post_path($p) !== '') echo '<url><loc>' . e($host . post_url($p)) . '</loc><lastmod>' . e(substr($p['updated_at'], 0, 10)) . '</lastmod></url>';
        echo '</urlset>'; return false;
    }
    $fp = front_page_slug();
    if (($first === '' && $fp === '') || $first === 'kategoria' || ($first === 'clanky' && $fp !== '' && count($seg) === 1)) {
        $where = published_where() . " AND type='article'"; $args = []; $h = setting('site_name', 'Orbita'); $title = $h;
        if ($first === 'kategoria') {
            $c = row('SELECT * FROM categories WHERE slug=?', [$seg[1] ?? '']);
            if (!$c) return not_found();
            $where .= ' AND category_id=?'; $args[] = $c['id']; $h = $title = $c['name'];
        }
        $page = max(1, (int)($_GET['p'] ?? 1)); $per = 12;
        $total = (int)val("SELECT COUNT(*) FROM posts WHERE $where", $args);
        $list = rows("SELECT p.*, c.name AS cn FROM posts p LEFT JOIN categories c ON c.id=p.category_id WHERE $where ORDER BY published_at DESC LIMIT $per OFFSET " . (($page - 1) * $per), $args);
        $o = '<main class="pub"><h1>' . e($h) . '</h1>' . ($first !== 'kategoria' ? '<p class="mut">' . e(setting('tagline')) . '</p>' : '');
        foreach ($list as $p) $o .= '<article style="padding:22px 0;border-top:1px solid var(--line)"><div class="mono">' . e($p['cn'] ?? '') . ' · ' . e(substr((string)$p['published_at'], 0, 10)) . '</div><h2 style="font-size:28px;margin:6px 0"><a href="' . e(post_url($p + ['type' => 'article'])) . '">' . e($p['title']) . '</a></h2><p class="mut">' . e($p['excerpt']) . '</p></article>';
        if (!$list) $o .= '<p class="mut">Zatiaľ tu nie je žiadny článok.</p>';
        if ($total > $page * $per) $o .= '<p><a class="btn" href="?p=' . ($page + 1) . '">Staršie články →</a></p>';
        front_layout($title, $o . '</main>', setting('tagline')); return true;
    }
    $pw = str_replace('status', 'p.status', str_replace('published_at', 'p.published_at', published_where())); $p = null;
    if ($first === '' && $fp !== '') { $p = row("SELECT p.*, NULL AS cn, NULL AS cs, u.name AS an FROM posts p LEFT JOIN users u ON u.id=p.author_id WHERE p.slug=? AND p.type='page' AND " . $pw, [$fp]); }
    $sl = $p ? null : permalink_match('article', $seg) ?? (($seg[0] ?? '') === 'clanok' && count($seg) === 2 ? $seg[1] : null);
    if ($sl !== null) $p = row('SELECT p.*, c.name AS cn, c.slug AS cs, u.name AS an FROM posts p LEFT JOIN categories c ON c.id=p.category_id LEFT JOIN users u ON u.id=p.author_id WHERE p.slug=? AND p.type=\'article\' AND ' . $pw, [$sl]);
    if (empty($p)) { $sl = permalink_match('page', $seg) ?? (count($seg) === 1 ? $seg[0] : null); if ($sl !== null) $p = row("SELECT p.*, NULL AS cn, NULL AS cs, u.name AS an FROM posts p LEFT JOIN users u ON u.id=p.author_id WHERE p.slug=? AND p.type='page' AND " . $pw, [$sl]); }
    if (empty($p)) return not_found();
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && implode('/', $seg) !== post_path($p)) { header('Location: ' . post_url($p) . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''), true, 301); exit; } // starý alebo nesprávny tvar adresy → kanonická
    $GLOBALS['orbita_current'] = $p;
    $o = '<main class="pub"><article>' . ($p['cn'] ? '<div class="mono"><a href="' . e(url('kategoria/' . $p['cs'])) . '" style="color:var(--acc)">' . e($p['cn']) . '</a></div>' : '') . '<h1 style="margin:10px 0">' . e($p['title']) . '</h1>';
    if ($p['type'] === 'article') $o .= '<div class="mut">' . e($p['an'] ?? '') . ' · ' . e(substr((string)$p['published_at'], 0, 10)) . '</div>' . (($p['excerpt'] && show_answer($p)) ? '<div class="answer"><div class="mono" style="color:var(--acc)">Odpoveď v skratke</div><p style="margin:6px 0 0">' . e($p['excerpt']) . '</p></div>' : '');
    if ($p['cover']) $o .= '<img src="' . e(url('uploads/' . $p['cover'])) . '" alt="" style="max-width:100%;border-radius:14px;margin:18px 0">';
    $o .= '<div class="body">' . $p['body'] . '</div>';
    if ($p['type'] === 'article') { $t = array_column(rows('SELECT tag FROM tags WHERE post_id=?', [$p['id']]), 'tag'); foreach ($t as $x) $o .= '<span class="tag" style="margin-right:6px">' . e($x) . '</span>'; }
    $faq = json_decode((string)($p['faq'] ?? ''), true) ?: [];
    if ($faq) { $o .= '<section class="faq"><h2>Časté otázky</h2>'; foreach ($faq as $x) $o .= '<details><summary>' . e($x['q'] ?? '') . '</summary><p>' . e($x['a'] ?? '') . '</p></details>'; $o .= '</section>'; }
    front_layout($p['seo_title'] ?: $p['title'], $o . '</article></main>', $p['seo_desc'] ?: ($p['excerpt'] ?: mb_substr(trim(strip_tags($p['body'])), 0, 155))); return true;
}
function not_found(): bool { http_response_code(404); front_layout('Nenájdené', '<main class="pub"><h1>404</h1><p class="mut">Táto stránka neexistuje.</p></main>'); return false; }
