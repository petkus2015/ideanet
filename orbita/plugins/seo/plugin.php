<?php
add_hook('head', function () {
    $p = $GLOBALS['orbita_current'] ?? null;
    if (!$p) return '';
    $host = (!empty($_SERVER['HTTPS']) ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $u = $host . url(($p['type'] === 'page' ? '' : 'clanok/') . $p['slug']);
    $canon = !empty($p['seo_canonical']) ? $p['seo_canonical'] : $u;
    $desc = !empty($p['seo_desc']) ? $p['seo_desc'] : ($p['excerpt'] ?: mb_substr(trim(strip_tags($p['body'])), 0, 155));
    $ttl = !empty($p['seo_title']) ? $p['seo_title'] : $p['title'];
    $img = !empty($p['seo_image']) ? $p['seo_image'] : ($p['cover'] ?? '');
    $ld = ['@context' => 'https://schema.org', '@type' => $p['type'] === 'page' ? 'WebPage' : 'Article', 'headline' => $ttl, 'description' => $desc, 'datePublished' => str_replace(' ', 'T', (string)$p['published_at']), 'mainEntityOfPage' => $u];
    if (!empty($p['updated_at'])) $ld['dateModified'] = str_replace(' ', 'T', (string)$p['updated_at']);
    if (!empty($p['seo_focus'])) $ld['keywords'] = $p['seo_focus'];
    if (!empty($p['an'])) $ld['author'] = ['@type' => 'Person', 'name' => $p['an']];
    if ($img) $ld['image'] = $host . url('uploads/' . $img);
    $faq = json_decode((string)($p['faq'] ?? ''), true) ?: [];
    $faqLd = $faq ? ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn($x) => ['@type' => 'Question', 'name' => $x['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $x['a']]], $faq)] : null;
    return '<link rel="canonical" href="' . e($canon) . '"><meta property="og:title" content="' . e($ttl) . '"><meta property="og:description" content="' . e($desc) . '"><meta property="og:type" content="article"><meta property="og:url" content="' . e($canon) . '">'
        . ($img ? '<meta property="og:image" content="' . e($host . url('uploads/' . $img)) . '"><meta name="twitter:card" content="summary_large_image">' : '<meta name="twitter:card" content="summary">')
        . '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>'
        . ($faqLd ? '<script type="application/ld+json">' . json_encode($faqLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>' : '');
});
