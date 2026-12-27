<?php
declare(strict_types=1);
// Exporter pre Orbitu: ZIP s article.json + media/ (len obrázky, ktoré sa v obsahu naozaj použili).
// Import: Systém → Import (nahrajte .zip). Formát: orbita-export v1.

/** Všetky cesty uploads/RRRR/MM/súbor, ktoré sa vyskytujú v texte. */
function ex_used_files(string ...$texts): array {
    $out = [];
    foreach ($texts as $t) if ($t !== '' && preg_match_all('~uploads/(\d{4}/\d{2}/[A-Za-z0-9._-]+)~', $t, $m)) foreach ($m[1] as $f) $out[$f] = true;
    return array_keys($out);
}

function ex_build(array $o): ?string {
    if (!class_exists('ZipArchive')) return null;
    $where = ['1=1']; $args = [];
    $types = []; if (!empty($o['articles'])) $types[] = 'article'; if (!empty($o['pages'])) $types[] = 'page';
    if (!$types) return null;
    $where[] = 'type IN (' . implode(',', array_fill(0, count($types), '?')) . ')'; $args = array_merge($args, $types);
    if (($o['status'] ?? 'published') === 'published') $where[] = "status='published'";
    if (!empty($o['category'])) { $where[] = 'category_id=?'; $args[] = (int)$o['category']; }
    $posts = rows('SELECT * FROM posts WHERE ' . implode(' AND ', $where) . ' ORDER BY id', $args);
    $cats = []; foreach (rows('SELECT * FROM categories') as $c) $cats[(int)$c['id']] = $c;
    $items = []; $files = [];
    foreach ($posts as $p) {
        $tags = array_column(rows('SELECT tag FROM tags WHERE post_id=? ORDER BY id', [$p['id']]), 'tag');
        $cat = $cats[(int)$p['category_id']] ?? null;
        $item = [
            'type' => $p['type'], 'title' => $p['title'], 'slug' => $p['slug'], 'excerpt' => (string)$p['excerpt'], 'body' => (string)$p['body'],
            'status' => $p['status'], 'category' => $cat ? ['name' => $cat['name'], 'slug' => $cat['slug']] : null, 'tags' => $tags,
            'cover' => $p['cover'], 'published_at' => $p['published_at'], 'created_at' => $p['created_at'],
            'noindex' => (int)($p['noindex'] ?? 0), 'show_answer' => $p['show_answer'] ?? null, 'faq' => $p['faq'] ?? null,
            'seo_title' => $p['seo_title'] ?? null, 'seo_desc' => $p['seo_desc'] ?? null, 'seo_focus' => $p['seo_focus'] ?? null,
            'seo_canonical' => $p['seo_canonical'] ?? null, 'seo_image' => $p['seo_image'] ?? null,
        ];
        $items[] = $item;
        foreach (ex_used_files((string)$p['body'], (string)$p['excerpt'], (string)($p['faq'] ?? '')) as $f) $files[$f] = true;
        foreach ([$p['cover'] ?? '', $p['seo_image'] ?? ''] as $c) if ($c && preg_match('~^(?:uploads/)?(\d{4}/\d{2}/[A-Za-z0-9._-]+)$~', (string)$c, $m)) $files[$m[1]] = true;
    }
    $dir = ORBITA_STORAGE . '/tmp'; if (!is_dir($dir)) @mkdir($dir, 0750, true);
    foreach (glob($dir . '/export-*.zip') ?: [] as $old) if (filemtime($old) < time() - 3600) @unlink($old);
    $zipPath = $dir . '/export-' . bin2hex(random_bytes(6)) . '.zip';
    $z = new ZipArchive(); if ($z->open($zipPath, ZipArchive::CREATE) !== true) return null;
    $media = []; $n = 0; $miss = 0;
    foreach (array_keys($files) as $f) {
        $abs = ORBITA_ROOT . '/uploads/' . $f;
        if (!is_file($abs)) { $miss++; continue; }
        $meta = row('SELECT * FROM media WHERE filename=?', [$f]);
        $zipName = 'media/' . (++$n) . '-' . basename($f);
        $z->addFile($abs, $zipName);
        $media[] = ['path' => $f, 'file' => $zipName, 'original' => $meta['original'] ?? basename($f), 'alt' => $meta['alt'] ?? '', 'mime' => $meta['mime'] ?? (getimagesize($abs)['mime'] ?? 'image/webp'), 'size' => (int)filesize($abs)];
    }
    $z->addFromString('article.json', json_encode([
        'format' => 'orbita-export', 'version' => 1, 'site' => setting('site_name', 'Orbita'), 'exported_at' => now(), 'orbita' => ORBITA_VERSION,
        'items' => $items, 'media' => $media,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE));
    $z->close();
    $GLOBALS['ex_stats'] = ['items' => count($items), 'media' => count($media), 'missing' => $miss];
    return $zipPath;
}

add_admin_page('exporter', 'Export článkov', function () {
    require_perm('system');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $zip = ex_build(['articles' => !empty($_POST['articles']), 'pages' => !empty($_POST['pages']), 'status' => ($_POST['status'] ?? '') === 'all' ? 'all' : 'published', 'category' => (int)($_POST['category'] ?? 0)]);
        if (!$zip) flash(class_exists('ZipArchive') ? 'Vyberte články alebo stránky.' : 'Na serveri chýba PHP rozšírenie zip.', 'err');
        elseif (($GLOBALS['ex_stats']['items'] ?? 0) === 0) { @unlink($zip); flash('Podľa výberu sa nenašiel žiadny obsah.', 'err'); }
        else {
            $name = 'orbita-export-' . slugify(setting('site_name', 'orbita')) . '-' . date('Y-m-d') . '.zip';
            header('Content-Type: application/zip'); header('Content-Disposition: attachment; filename="' . $name . '"'); header('Content-Length: ' . filesize($zip)); header('Cache-Control: no-store');
            readfile($zip); @unlink($zip); exit;
        }
        redirect('admin/exporter');
    }
    $cnt = fn($t) => (int)val("SELECT COUNT(*) FROM posts WHERE type=?", [$t]);
    $catOpts = '<option value="0">Všetky kategórie</option>'; foreach (rows('SELECT id, name FROM categories ORDER BY name') as $c) $catOpts .= '<option value="' . (int)$c['id'] . '">' . e($c['name']) . '</option>';
    $o = '<div class="top"><div><div class="mono">Nástroje</div><h1>Export článkov</h1></div></div>'
        . '<form class="card" method="post" style="max-width:640px">' . csrf_field()
        . '<p class="mut" style="margin-top:0">Vytvorí jeden ZIP s článkami a <b>všetkými obrázkami použitými v obsahu</b> (titulný obrázok, obrázky v texte, SEO obrázok). Importujete ho v inej Orbite cez <b>Systém → Import</b>.</p>'
        . '<label class="row" style="gap:10px;margin:0 0 10px"><input type="checkbox" name="articles" value="1" checked> <span><b>Články</b> (' . $cnt('article') . ')</span></label>'
        . '<label class="row" style="gap:10px;margin:0 0 16px"><input type="checkbox" name="pages" value="1" checked> <span><b>Stránky</b> (' . $cnt('page') . ')</span></label>'
        . '<div class="f"><label for="st">Stav</label><select id="st" name="status"><option value="published">Len publikované</option><option value="all">Aj koncepty a čakajúce</option></select></div>'
        . '<div class="f"><label for="ct">Kategória</label><select id="ct" name="category">' . $catOpts . '</select></div>'
        . '<button class="btn p">Stiahnuť export →</button></form>';
    admin_layout('Export článkov', 'exporter', $o);
}, ['parent' => 'import']);
