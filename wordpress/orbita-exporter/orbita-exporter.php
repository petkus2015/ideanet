<?php
/**
 * Plugin Name: Orbita Exporter
 * Description: Exportuje články a stránky aj s použitými obrázkami do ZIP balíka, ktorý sa importuje do CMS Orbita (Systém → Import).
 * Version: 1.0.0
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 * Text Domain: orbita-exporter
 */
if (!defined('ABSPATH')) exit;

const ORBEX_IMG_EXT = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif'];

/** Zozbiera lokálne obrázky z HTML, pridá ich do $ctx a vráti HTML s adresami `/uploads/RRRR/MM/súbor`. */
function orbex_rewrite_html(string $html, array &$ctx): string {
    if ($html === '') return $html;
    $up = $ctx['up'];
    $base = preg_replace('~^https?:~i', '', $up['baseurl']); // porovnáva sa bez schémy (http/https)
    return preg_replace_callback('~(?<![A-Za-z0-9])(?:https?:)?' . preg_quote($base, '~') . '/([^"\'\s<>)?#]+)~i', function ($m) use (&$ctx) {
        $key = orbex_register($m[1], $ctx);
        if ($key && $ctx['files'][$key]['alt'] === '') orbex_attachment_alt((strpos($m[0], '//') === 0 ? 'https:' : '') . $m[0], $ctx, $key);
        return $key ? '/uploads/' . $key : $m[0];
    }, $html);
}

/** Zaregistruje súbor z uploads (relatívna cesta) a vráti kľúč RRRR/MM/súbor, alebo null. */
function orbex_register(string $rel, array &$ctx): ?string {
    $rel = rawurldecode(ltrim($rel, '/'));
    if (strpos($rel, '..') !== false) return null;
    $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
    if (!in_array($ext, ORBEX_IMG_EXT, true)) { if (!isset($ctx['skipped'][$rel])) $ctx['skipped'][$rel] = 1; return null; }
    // pôvodný súbor namiesto zmenšeniny (-300x200, -scaled)
    $orig = preg_replace('~-(?:\d+x\d+|scaled)(\.[A-Za-z0-9]+)$~', '$1', $rel);
    $use = ($orig !== $rel && is_file($ctx['up']['basedir'] . '/' . $orig)) ? $orig : $rel;
    $abs = $ctx['up']['basedir'] . '/' . $use;
    if (!is_file($abs)) { $ctx['missing'][$use] = 1; return null; }
    if (isset($ctx['map'][$use])) return $ctx['map'][$use];
    $key = preg_match('~^(\d{4}/\d{2})/([A-Za-z0-9._-]+)$~', $use, $m) ? $use : '2000/01/' . (count($ctx['map']) + 1) . '-' . preg_replace('~[^A-Za-z0-9._-]+~', '-', basename($use));
    $ctx['map'][$use] = $key;
    $ctx['files'][$key] = ['abs' => $abs, 'original' => basename($use), 'alt' => '', 'size' => (int)filesize($abs)];
    return $key;
}

function orbex_attachment_alt(string $url, array &$ctx, ?string $key): void {
    if (!$key || !function_exists('attachment_url_to_postid')) return;
    $id = (int)attachment_url_to_postid($url);
    if ($id) $ctx['files'][$key]['alt'] = (string)get_post_meta($id, '_wp_attachment_image_alt', true);
}

function orbex_clean_content(string $c): string {
    $c = preg_replace('~<!--\s*/?wp:.*?-->\s*~s', '', $c);     // komentáre Gutenbergu
    if (function_exists('do_shortcode')) $c = do_shortcode($c);
    if (function_exists('do_blocks')) $c = do_blocks($c);
    return trim(wpautop($c));
}

function orbex_meta(int $id, array $keys): string {
    foreach ($keys as $k) { $v = (string)get_post_meta($id, $k, true); if ($v !== '' && strpos($v, '%%') === false) return $v; } // šablóny Yoastu (%%title%%) sa nenesú
    return '';
}

/** Postaví ZIP a vráti jeho cestu, alebo reťazec chyby ('error:...'). */
function orbex_build(array $o) {
    if (!class_exists('ZipArchive')) return 'error:Na serveri chýba PHP rozšírenie zip.';
    $types = array_values(array_intersect((array)($o['types'] ?? []), ['post', 'page']));
    if (!$types) return 'error:Vyberte články alebo stránky.';
    $status = ($o['status'] ?? 'publish') === 'all' ? ['publish', 'future', 'draft', 'pending', 'private'] : ['publish'];
    $args = ['post_type' => $types, 'post_status' => $status, 'numberposts' => -1, 'orderby' => 'ID', 'order' => 'ASC', 'suppress_filters' => true];
    if (!empty($o['category'])) $args['category'] = (int)$o['category'];
    $posts = get_posts($args);
    if (!$posts) return 'error:Podľa výberu sa nenašiel žiadny obsah.';
    $ctx = ['up' => wp_upload_dir(), 'map' => [], 'files' => [], 'missing' => [], 'skipped' => []];
    $smap = ['publish' => 'published', 'future' => 'published', 'draft' => 'draft', 'pending' => 'review', 'private' => 'draft'];
    $items = [];
    foreach ($posts as $p) {
        $id = (int)$p->ID;
        $cat = null; $tags = [];
        if ($p->post_type === 'post') {
            $cs = get_the_category($id); if ($cs) $cat = ['name' => $cs[0]->name, 'slug' => $cs[0]->slug];
            $ts = get_the_tags($id); if ($ts) foreach ($ts as $t) $tags[] = $t->name;
        }
        $body = orbex_rewrite_html(orbex_clean_content((string)$p->post_content), $ctx);
        $excerpt = trim(wp_strip_all_tags((string)$p->post_excerpt));
        $cover = null; $tid = (int)get_post_thumbnail_id($id);
        if ($tid && ($f = get_attached_file($tid))) {
            $rel = ltrim(str_replace(wp_normalize_path($ctx['up']['basedir']), '', wp_normalize_path($f)), '/');
            $cover = orbex_register($rel, $ctx);
            if ($cover && empty($ctx['files'][$cover]['alt'])) $ctx['files'][$cover]['alt'] = (string)get_post_meta($tid, '_wp_attachment_image_alt', true);
        }
        $seoImg = orbex_meta($id, ['_yoast_wpseo_opengraph-image', 'rank_math_facebook_image']);
        if ($seoImg !== '') { $tmp = orbex_rewrite_html($seoImg, $ctx); $seoImg = strpos($tmp, '/uploads/') === 0 ? substr($tmp, 9) : null; } else $seoImg = null;
        $st = $p->post_status;
        $date = $p->post_date; // lokálny čas webu
        $items[] = [
            'type' => $p->post_type === 'page' ? 'page' : 'article', 'title' => html_entity_decode(get_the_title($p), ENT_QUOTES, 'UTF-8'), 'slug' => $p->post_name,
            'excerpt' => $excerpt, 'body' => $body, 'status' => $smap[$st] ?? 'draft', 'category' => $cat, 'tags' => $tags, 'cover' => $cover,
            'published_at' => ($smap[$st] ?? '') === 'published' ? $date : null, 'created_at' => $date,
            'noindex' => (int)(get_post_meta($id, '_yoast_wpseo_meta-robots-noindex', true) === '1' || (is_array($r = get_post_meta($id, 'rank_math_robots', true)) && in_array('noindex', $r, true))),
            'show_answer' => null, 'faq' => null,
            'seo_title' => orbex_meta($id, ['_yoast_wpseo_title', 'rank_math_title']) ?: null, 'seo_desc' => orbex_meta($id, ['_yoast_wpseo_metadesc', 'rank_math_description']) ?: null,
            'seo_focus' => orbex_meta($id, ['_yoast_wpseo_focuskw', 'rank_math_focus_keyword']) ?: null, 'seo_canonical' => null, 'seo_image' => $seoImg,
        ];
    }
    $dir = trailingslashit($ctx['up']['basedir']) . 'orbita-export-tmp'; wp_mkdir_p($dir);
    file_put_contents($dir . '/index.html', ''); file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n");
    foreach (glob($dir . '/export-*.zip') ?: [] as $old) if (filemtime($old) < time() - 3600) @unlink($old);
    $zipPath = $dir . '/export-' . bin2hex(random_bytes(6)) . '.zip';
    $z = new ZipArchive(); if ($z->open($zipPath, ZipArchive::CREATE) !== true) return 'error:ZIP sa nepodarilo vytvoriť.';
    $media = []; $n = 0;
    foreach ($ctx['files'] as $key => $f) {
        $zn = 'media/' . (++$n) . '-' . preg_replace('~[^A-Za-z0-9._-]+~', '-', basename($key));
        $z->addFile($f['abs'], $zn);
        $media[] = ['path' => $key, 'file' => $zn, 'original' => $f['original'], 'alt' => $f['alt'], 'mime' => (string)(function_exists('wp_get_image_mime') ? wp_get_image_mime($f['abs']) : ''), 'size' => $f['size']];
    }
    $z->addFromString('article.json', wp_json_encode([
        'format' => 'orbita-export', 'version' => 1, 'site' => get_bloginfo('name'), 'exported_at' => gmdate('Y-m-d H:i:s'), 'source' => 'wordpress ' . get_bloginfo('version'),
        'items' => $items, 'media' => $media,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE));
    $z->close();
    $GLOBALS['orbex_stats'] = ['items' => count($items), 'media' => count($media), 'missing' => count($ctx['missing']), 'skipped' => count($ctx['skipped'])];
    return $zipPath;
}

add_action('admin_menu', function () {
    add_management_page('Export do Orbity', 'Export do Orbity', 'export', 'orbita-exporter', 'orbex_page');
});

add_action('admin_init', function () {
    if (!isset($_POST['orbex_go']) || ($_GET['page'] ?? '') !== 'orbita-exporter') return;
    if (!current_user_can('export')) wp_die('Nemáte oprávnenie.');
    check_admin_referer('orbex_export');
    @set_time_limit(0); @ini_set('memory_limit', '512M');
    $r = orbex_build(['types' => array_map('sanitize_key', (array)($_POST['types'] ?? [])), 'status' => ($_POST['status'] ?? '') === 'all' ? 'all' : 'publish', 'category' => (int)($_POST['category'] ?? 0)]);
    if (strpos((string)$r, 'error:') === 0) { set_transient('orbex_err_' . get_current_user_id(), substr($r, 6), 60); wp_safe_redirect(admin_url('tools.php?page=orbita-exporter')); exit; }
    nocache_headers();
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="orbita-export-' . sanitize_title(get_bloginfo('name')) . '-' . gmdate('Y-m-d') . '.zip"');
    header('Content-Length: ' . filesize($r));
    readfile($r); @unlink($r); exit;
});

function orbex_page(): void {
    $err = get_transient('orbex_err_' . get_current_user_id()); if ($err) delete_transient('orbex_err_' . get_current_user_id());
    $cp = wp_count_posts('post'); $cg = wp_count_posts('page');
    echo '<div class="wrap"><h1>Export do Orbity</h1>';
    if ($err) echo '<div class="notice notice-error"><p>' . esc_html($err) . '</p></div>';
    echo '<p>Vytvorí jeden ZIP s článkami a <b>všetkými obrázkami použitými v obsahu</b> (v texte, titulný obrázok, SEO obrázok). V Orbite ho nahráte cez <b>Systém → Import</b>.</p>'
        . '<form method="post" action="' . esc_url(admin_url('tools.php?page=orbita-exporter')) . '">'; wp_nonce_field('orbex_export');
    echo '<table class="form-table"><tr><th>Obsah</th><td><label><input type="checkbox" name="types[]" value="post" checked> Články (' . (int)$cp->publish . ' publikovaných)</label><br><label><input type="checkbox" name="types[]" value="page" checked> Stránky (' . (int)$cg->publish . ' publikovaných)</label></td></tr>'
        . '<tr><th><label for="st">Stav</label></th><td><select id="st" name="status"><option value="publish">Len publikované</option><option value="all">Aj koncepty, čakajúce a súkromné</option></select></td></tr>'
        . '<tr><th><label for="ct">Kategória</label></th><td>' . wp_dropdown_categories(['show_option_all' => 'Všetky kategórie', 'name' => 'category', 'id' => 'ct', 'hide_empty' => false, 'echo' => false]) . '<p class="description">Platí len pre články.</p></td></tr></table>'
        . '<p><button class="button button-primary" name="orbex_go" value="1">Stiahnuť export pre Orbitu</button></p></form>'
        . '<p class="description">Veľa fotiek = väčší súbor. Import v Orbite je obmedzený PHP limitmi nahrávania, prípadne exportujte po kategóriách.</p></div>';
}
