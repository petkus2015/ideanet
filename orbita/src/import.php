<?php
declare(strict_types=1);
// Import z WordPressu: súbor WXR (Nástroje → Exportovať → Všetok obsah).
// Prenesie články, stránky, médiá (stiahne obrázky), kategórie, štítky, titulné obrázky a alt texty.

function wp_safe_download(string $url, int $max = 15_000_000, bool $httpsOnly = false): ?string {
    for ($hop = 0; $hop < 4; $hop++) {
        $p = parse_url($url);
        if (!$p || !in_array($p['scheme'] ?? '', $httpsOnly ? ['https'] : ['http', 'https'], true) || empty($p['host'])) return null;
        $ip = gethostbyname($p['host']);
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return null; // ochrana pred SSRF
        $port = $p['port'] ?? (($p['scheme'] === 'https') ? 443 : 80);
        $buf = ''; $loc = null;
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RESOLVE => ["{$p['host']}:$port:$ip"], CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 30,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS, CURLOPT_USERAGENT => 'OrbitaCMS-Import/' . ORBITA_VERSION,
            CURLOPT_HEADERFUNCTION => function ($c, $h) use (&$loc) { if (stripos($h, 'location:') === 0) $loc = trim(substr($h, 9)); return strlen($h); },
            CURLOPT_WRITEFUNCTION => function ($c, $d) use (&$buf, $max) { $buf .= $d; return strlen($buf) > $max ? 0 : strlen($d); },
        ]);
        curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
        if ($code >= 300 && $code < 400 && $loc) {
            $url = preg_match('~^https?://~i', $loc) ? $loc : ($p['scheme'] . '://' . $p['host'] . '/' . ltrim($loc, '/'));
            continue;
        }
        return $code === 200 && $buf !== '' ? $buf : null;
    }
    return null;
}

function wp_store_image(string $bytes, string $origName): ?string { return store_image($bytes, $origName); }

function wp_autop(string $h): string {
    $h = preg_replace('~<!--.*?-->~s', '', $h);
    $h = preg_replace('~\[/?(caption|gallery|embed|video|audio)[^\]]*\]~i', '', $h);
    if (stripos($h, '<p') === false && trim($h) !== '') {
        $parts = preg_split('~\n\s*\n~', trim($h));
        $h = implode("\n", array_map(fn($p) => preg_match('~^\s*<(h\d|ul|ol|table|blockquote|figure|pre|hr)~i', $p) ? $p : '<p>' . nl2br(trim($p)) . '</p>', $parts));
    }
    return $h;
}

/** Prečíta export a spočíta, čo sa dá importovať (bez zápisu do databázy). */
function wp_scan(string $file): ?array {
    $prev = libxml_use_internal_errors(true);
    $xml = simplexml_load_file($file, 'SimpleXMLElement', LIBXML_NONET | LIBXML_COMPACT);
    libxml_use_internal_errors($prev);
    if (!$xml || !isset($xml->channel)) return null;
    $c = ['articles' => 0, 'pages' => 0, 'media' => 0, 'drafts' => 0, 'title' => (string)$xml->channel->title];
    foreach ($xml->channel->item as $it) {
        $wp = $it->children('http://wordpress.org/export/1.2/'); $t = (string)$wp->post_type; $stt = (string)$wp->status;
        if ($t === 'attachment') { if ((string)$wp->attachment_url !== '') $c['media']++; continue; }
        if (!in_array($t, ['post', 'page'], true) || !in_array($stt, ['publish', 'future', 'draft', 'pending', 'private'], true) || trim((string)$it->title) === '') continue;
        $c[$t === 'page' ? 'pages' : 'articles']++; if ($stt !== 'publish' && $stt !== 'future') $c['drafts']++;
    }
    return $c;
}

function wp_import(string $file, int $authorId, bool $downloadMedia, array $types = ['articles' => true, 'pages' => true]): array {
    @set_time_limit(0);
    $st = ['articles' => 0, 'pages' => 0, 'media' => 0, 'media_failed' => 0, 'skipped' => 0, 'categories' => 0, 'errors' => []];
    $prev = libxml_use_internal_errors(true);
    $xml = simplexml_load_file($file, 'SimpleXMLElement', LIBXML_NONET | LIBXML_COMPACT); // bez LIBXML_NOENT: ochrana pred XXE
    libxml_use_internal_errors($prev);
    if (!$xml || !isset($xml->channel)) { $st['errors'][] = 'Súbor nie je platný export WordPressu (WXR).'; return $st; }
    $items = [];
    foreach ($xml->channel->item as $it) {
        $wp = $it->children('http://wordpress.org/export/1.2/');
        $type = (string)$wp->post_type;
        $meta = [];
        foreach ($wp->postmeta as $m) $meta[(string)$m->meta_key] = (string)$m->meta_value;
        $cats = []; $tags = [];
        foreach ($it->category as $c) {
            $d = (string)$c['domain'];
            if ($d === 'category') $cats[] = ['name' => (string)$c, 'slug' => (string)$c['nicename']];
            elseif ($d === 'post_tag') $tags[] = (string)$c;
        }
        $items[] = [
            'id' => (int)$wp->post_id, 'type' => $type, 'status' => (string)$wp->status, 'title' => trim((string)$it->title),
            'slug' => (string)$wp->post_name, 'body' => (string)$it->children('http://purl.org/rss/1.0/modules/content/')->encoded,
            'excerpt' => trim(strip_tags((string)$it->children('http://wordpress.org/excerpt/1.2/')->encoded)),
            'date' => (string)$wp->post_date, 'att' => (string)$wp->attachment_url, 'meta' => $meta, 'cats' => $cats, 'tags' => $tags,
        ];
    }
    // 1) médiá
    $urlMap = []; $idMap = [];
    foreach ($items as $i) {
        if ($i['type'] !== 'attachment' || $i['att'] === '') continue;
        if (!$downloadMedia) continue;
        if (val('SELECT COUNT(*) FROM media WHERE original=?', [basename($i['att'])])) { $st['skipped']++; continue; } // médium už je v knižnici
        $stored = null;
        if ($downloadMedia && ($bytes = wp_safe_download($i['att']))) $stored = wp_store_image($bytes, basename(parse_url($i['att'], PHP_URL_PATH) ?: 'obrazok'));
        if (!$stored) { $st['media_failed']++; continue; }
        $mime = (string)(getimagesize(ORBITA_ROOT . '/uploads/' . $stored)['mime'] ?? 'image/jpeg');
        insert('media', ['filename' => $stored, 'original' => basename($i['att']), 'mime' => $mime, 'size' => (int)filesize(ORBITA_ROOT . '/uploads/' . $stored), 'alt' => mb_substr($i['meta']['_wp_attachment_image_alt'] ?? '', 0, 250), 'created_at' => now()]);
        $urlMap[preg_replace('~-\d+x\d+(?=\.\w+$)~', '', $i['att'])] = $stored;
        $idMap[$i['id']] = $stored; $st['media']++;
    }
    $rewrite = function (string $h) use ($urlMap): string {
        return preg_replace_callback('~(src|href)="(https?://[^"]+)"~i', function ($m) use ($urlMap) {
            $k = preg_replace('~-\d+x\d+(?=\.\w+$)~', '', html_entity_decode($m[2]));
            return isset($urlMap[$k]) ? $m[1] . '="' . e(url('uploads/' . $urlMap[$k])) . '"' : $m[0];
        }, $h);
    };
    // 2) články a stránky
    $statusMap = ['publish' => 'published', 'future' => 'published', 'draft' => 'draft', 'pending' => 'review', 'private' => 'draft'];
    foreach ($items as $i) {
        if (!in_array($i['type'], ['post', 'page'], true) || !isset($statusMap[$i['status']]) || $i['title'] === '') continue;
        $type = $i['type'] === 'page' ? 'page' : 'article';
        if (empty($types[$type === 'page' ? 'pages' : 'articles'])) continue;
        $slug = slugify($i['slug'] !== '' ? $i['slug'] : $i['title']);
        if (val('SELECT COUNT(*) FROM posts WHERE slug=? AND title=?', [$slug, $i['title']])) { $st['skipped']++; continue; } // opakovaný import
        $catId = null;
        if ($type === 'article' && $i['cats']) {
            $c = $i['cats'][0]; $cs = slugify($c['slug'] ?: $c['name']);
            $catId = val('SELECT id FROM categories WHERE slug=?', [$cs]);
            if (!$catId) { $catId = insert('categories', ['name' => $c['name'], 'slug' => $cs]); $st['categories']++; }
        }
        try {
            $date = preg_match('~^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$~', $i['date']) && $i['date'] > '1971' ? $i['date'] : now();
            $pid = insert('posts', [
                'type' => $type, 'title' => mb_substr($i['title'], 0, 250), 'slug' => unique_slug('posts', $slug),
                'excerpt' => $i['excerpt'], 'body' => clean_html($rewrite(wp_autop($i['body']))), 'category_id' => $catId,
                'status' => $statusMap[$i['status']], 'author_id' => $authorId,
                'cover' => $idMap[(int)($i['meta']['_thumbnail_id'] ?? 0)] ?? null,
                'published_at' => $statusMap[$i['status']] === 'published' ? $date : null, 'created_at' => $date, 'updated_at' => now(),
            ]);
            foreach (array_slice(array_unique($i['tags']), 0, 20) as $t) insert('tags', ['post_id' => $pid, 'tag' => mb_substr($t, 0, 60)]);
            $st[$type === 'page' ? 'pages' : 'articles']++;
        } catch (Throwable $ex) { $st['errors'][] = $i['title'] . ': ' . $ex->getMessage(); }
    }
    cache_purge();
    return $st;
}

// ---- balík „orbita-export“ (ZIP s article.json + media/), vytvára ho plugin Exporter ----
function pkg_manifest(string $zipFile): ?array {
    if (!class_exists('ZipArchive')) return null;
    $z = new ZipArchive(); if ($z->open($zipFile) !== true) return null;
    $st = $z->statName('article.json'); $json = ($st && $st['size'] <= 80_000_000) ? $z->getFromName('article.json') : false; $z->close();
    $d = is_string($json) ? json_decode($json, true) : null;
    return (is_array($d) && ($d['format'] ?? '') === 'orbita-export' && is_array($d['items'] ?? null)) ? $d : null;
}
function pkg_scan(string $zipFile): ?array {
    $d = pkg_manifest($zipFile); if (!$d) return null;
    $c = ['articles' => 0, 'pages' => 0, 'media' => count($d['media'] ?? []), 'drafts' => 0, 'title' => (string)($d['site'] ?? 'Orbita')];
    foreach ($d['items'] as $i) { $c[($i['type'] ?? '') === 'page' ? 'pages' : 'articles']++; if (($i['status'] ?? '') !== 'published') $c['drafts']++; }
    return $c;
}
function pkg_import(string $zipFile, int $authorId, bool $withMedia, array $types): array {
    @set_time_limit(0);
    $st = ['articles' => 0, 'pages' => 0, 'media' => 0, 'media_failed' => 0, 'skipped' => 0, 'categories' => 0, 'errors' => []];
    $d = pkg_manifest($zipFile); if (!$d) { $st['errors'][] = 'Súbor nie je platný balík Orbita export.'; return $st; }
    $z = new ZipArchive(); $z->open($zipFile);
    $map = []; // pôvodná cesta v uploads -> nová cesta
    if ($withMedia) foreach ($d['media'] ?? [] as $m) {
        $old = (string)($m['path'] ?? ''); $zn = (string)($m['file'] ?? '');
        if (!preg_match('~^\d{4}/\d{2}/[A-Za-z0-9._-]+$~', $old) || !preg_match('~^media/[A-Za-z0-9._-]+$~', $zn)) continue; // ochrana pred cestami mimo balíka
        $orig = mb_substr((string)($m['original'] ?? basename($old)), 0, 250); $size = (int)($m['size'] ?? 0);
        $have = $size > 0 ? row('SELECT filename FROM media WHERE original=? AND size=?', [$orig, $size]) : null;
        if ($have && is_file(ORBITA_ROOT . '/uploads/' . $have['filename'])) { $map[$old] = $have['filename']; $st['skipped']++; continue; }
        $stat = $z->statName($zn); $bytes = ($stat && $stat['size'] <= 15_000_000) ? $z->getFromName($zn) : false;
        $stored = is_string($bytes) ? store_image($bytes, $orig) : null;
        if (!$stored) { $st['media_failed']++; continue; }
        $f = ORBITA_ROOT . '/uploads/' . $stored;
        insert('media', ['filename' => $stored, 'original' => $orig, 'mime' => (string)(getimagesize($f)['mime'] ?? 'image/webp'), 'size' => (int)filesize($f), 'alt' => mb_substr((string)($m['alt'] ?? ''), 0, 250), 'created_at' => now()]);
        $map[$old] = $stored; $st['media']++;
    }
    $z->close();
    $fix = fn(?string $h) => $h === null ? null : preg_replace_callback('~[^"\'\s(=]*uploads/(\d{4}/\d{2}/[A-Za-z0-9._-]+)~', fn($m) => isset($map[$m[1]]) ? url('uploads/' . $map[$m[1]]) : $m[0], $h);
    $cov = function ($v) use ($map) { return ($v && preg_match('~^(?:uploads/)?(\d{4}/\d{2}/[A-Za-z0-9._-]+)$~', (string)$v, $m)) ? ($map[$m[1]] ?? null) : null; };
    $ok = ['published', 'draft', 'review'];
    foreach ($d['items'] as $i) {
        $type = ($i['type'] ?? '') === 'page' ? 'page' : 'article'; $title = trim((string)($i['title'] ?? ''));
        if ($title === '' || empty($types[$type === 'page' ? 'pages' : 'articles'])) continue;
        $slug = slugify((string)($i['slug'] ?? '') !== '' ? (string)$i['slug'] : $title);
        if (val('SELECT COUNT(*) FROM posts WHERE slug=? AND title=?', [$slug, $title])) { $st['skipped']++; continue; }
        $catId = null;
        if ($type === 'article' && !empty($i['category']['name'])) {
            $cs = slugify((string)($i['category']['slug'] ?? '') ?: (string)$i['category']['name']);
            $catId = val('SELECT id FROM categories WHERE slug=?', [$cs]);
            if (!$catId) { $catId = insert('categories', ['name' => mb_substr((string)$i['category']['name'], 0, 120), 'slug' => $cs]); $st['categories']++; }
        }
        $status = in_array($i['status'] ?? '', $ok, true) ? $i['status'] : 'draft';
        $dt = fn($v) => (is_string($v) && preg_match('~^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$~', $v)) ? $v : null;
        try {
            $row = [
                'type' => $type, 'title' => mb_substr($title, 0, 250), 'slug' => unique_slug('posts', $slug), 'excerpt' => (string)$fix((string)($i['excerpt'] ?? '')),
                'body' => clean_html((string)$fix((string)($i['body'] ?? ''))), 'category_id' => $catId, 'status' => $status, 'author_id' => $authorId,
                'cover' => $cov($i['cover'] ?? null), 'published_at' => $status === 'published' ? ($dt($i['published_at'] ?? null) ?? now()) : null,
                'created_at' => $dt($i['created_at'] ?? null) ?? now(), 'updated_at' => now(),
                'noindex' => (int)!empty($i['noindex']), 'show_answer' => isset($i['show_answer']) ? (int)$i['show_answer'] : null, 'faq' => $fix($i['faq'] ?? null),
                'seo_title' => isset($i['seo_title']) ? mb_substr((string)$i['seo_title'], 0, 250) : null, 'seo_desc' => isset($i['seo_desc']) ? mb_substr((string)$i['seo_desc'], 0, 400) : null,
                'seo_focus' => isset($i['seo_focus']) ? mb_substr((string)$i['seo_focus'], 0, 120) : null, 'seo_canonical' => null, 'seo_image' => $cov($i['seo_image'] ?? null),
            ];
            $pid = insert('posts', $row);
            foreach (array_slice(array_unique(array_map('strval', $i['tags'] ?? [])), 0, 20) as $t) insert('tags', ['post_id' => $pid, 'tag' => mb_substr($t, 0, 60)]);
            $st[$type === 'page' ? 'pages' : 'articles']++;
        } catch (Throwable $ex) { $st['errors'][] = $title . ': ' . $ex->getMessage(); }
    }
    cache_purge();
    return $st;
}
