<?php
add_hook('head', function () {
    $p = $GLOBALS['orbita_current'] ?? null;
    if (!$p) return '';
    $host = (!empty($_SERVER['HTTPS']) ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $u = $host . url(($p['type'] === 'page' ? '' : 'clanok/') . $p['slug']);
    $desc = $p['excerpt'] ?: mb_substr(trim(strip_tags($p['body'])), 0, 155);
    $ld = ['@context' => 'https://schema.org', '@type' => $p['type'] === 'page' ? 'WebPage' : 'Article', 'headline' => $p['title'], 'description' => $desc, 'datePublished' => str_replace(' ', 'T', (string)$p['published_at']), 'mainEntityOfPage' => $u];
    if (!empty($p['an'])) $ld['author'] = ['@type' => 'Person', 'name' => $p['an']];
    if (!empty($p['cover'])) $ld['image'] = $host . url('uploads/' . $p['cover']);
    return '<link rel="canonical" href="' . e($u) . '"><meta property="og:title" content="' . e($p['title']) . '"><meta property="og:description" content="' . e($desc) . '"><meta property="og:type" content="article"><meta property="og:url" content="' . e($u) . '">'
        . '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';
});
