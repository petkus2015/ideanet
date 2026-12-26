<?php
declare(strict_types=1);
require_once __DIR__ . '/ui.php';
require_once __DIR__ . '/import.php';
require_once __DIR__ . '/packages.php';
require_once __DIR__ . '/updater.php';

function admin_route(array $seg): void {
    $a = $seg[1] ?? 'overview'; $post = $_SERVER['REQUEST_METHOD'] === 'POST';
    if ($a === 'login') { admin_login($post); return; }
    if (!user()) redirect('admin/login');
    if ($post) check_csrf();
    switch ($a) {
        case 'overview': if (can('system') && upd_due()) upd_check(); admin_dashboard(); break;
        case 'logout': session_destroy(); redirect('admin/login');
        case 'articles': case 'pages': admin_posts($a === 'pages' ? 'page' : 'article', $seg, $post); break;
        case 'media': require_perm('media'); admin_media($post); break;
        case 'categories': require_perm('media'); admin_categories($post); break;
        case 'plugins': require_perm('system'); admin_plugins($post); break;
        case 'update': require_perm('system'); admin_update($post); break;
        case 'themes': require_perm('system'); admin_themes($post); break;
        case 'import': require_perm('system'); admin_import($post); break;
        case 'users': require_perm('system'); admin_users($post); break;
        case 'settings': require_perm('system'); admin_settings($post); break;
        case 'profile': admin_profile($post); break;
        default:
            if (isset($GLOBALS['orbita_admin_pages'][$a])) { require_perm('system'); $GLOBALS['orbita_admin_pages'][$a][1](); break; }
            http_response_code(404); admin_layout('Nenájdené', '', '<h1>Stránka neexistuje</h1>');
    }
}

function admin_login(bool $post): void {
    $err = '';
    if ($post) {
        check_csrf();
        $ip = $_SERVER['REMOTE_ADDR'] ?? '?'; $email = mb_strtolower(trim((string)($_POST['email'] ?? '')));
        q('DELETE FROM login_attempts WHERE ts < ?', [time() - 900]);
        if (val("SELECT COUNT(*) FROM login_attempts WHERE (ip=? OR email=?) AND email<>'[mcp]'", [$ip, $email]) >= 5) $err = 'Príliš veľa pokusov. Skúste to znova o 15 minút.';
        else {
            $u = row('SELECT * FROM users WHERE email=?', [$email]);
            $good = $u && password_verify((string)($_POST['password'] ?? ''), $u['password']) && (!$u['totp_secret'] || totp_ok($u['totp_secret'], (string)($_POST['code'] ?? '')));
            if ($good) {
                session_regenerate_id(true); $_SESSION['uid'] = (int)$u['id'];
                q("DELETE FROM login_attempts WHERE (ip=? OR email=?) AND email<>'[mcp]'", [$ip, $email]);
                update('users', (int)$u['id'], ['last_login' => now()]);
                $n = $_SESSION['next'] ?? null; unset($_SESSION['next']);
                redirect(is_string($n) && str_starts_with($n, 'mcp-oauth/authorize?') ? $n : 'admin'); // návrat do OAuth autorizácie konektora
            }
            insert('login_attempts', ['ip' => $ip, 'email' => $email, 'ts' => time()]);
            $err = 'Nesprávny e-mail, heslo alebo overovací kód.';
        }
    }
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="sk"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Prihlásenie – Orbita</title><style>' . css() . '</style></head><body><main style="max-width:420px;margin:12vh auto;padding:0 20px"><div class="mono">Orbita CMS</div><h1 style="margin:10px 0 28px">Prihlásenie</h1>'
        . ($err ? '<div class="flash err" role="alert">' . e($err) . '</div>' : '')
        . '<form method="post">' . csrf_field() . '<div class="f"><label for="email">E-mail</label><input id="email" type="email" name="email" required autofocus autocomplete="username"></div><div class="f"><label for="pw">Heslo</label><input id="pw" type="password" name="password" required autocomplete="current-password"></div><div class="f"><label for="code">Overovací kód (ak máte zapnutý)</label><input id="code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6"></div><button class="btn p">Prihlásiť sa →</button></form></main></body></html>';
}

function dashboard_cache_card(): string {
    if (!can('system')) return '';
    if (function_exists('sc_status')) {
        $st = sc_status(); $c = sc_cfg(); $feat = count(array_filter(array_intersect_key($c, array_flip(['gzip', 'minify', 'lazy', 'lcp', 'defer', 'delay', 'yt', 'speculation', 'fonts', 'vitals']))));
        return '<div class="card" style="margin:16px 0;display:flex;gap:28px;align-items:center;flex-wrap:wrap"><div style="min-width:170px"><div class="mono">StarCache</div><h3 class="' . ($st['on'] ? 'ok' : 'mut') . '" style="margin:4px 0 0">' . ($st['on'] ? '● Cache zapnutá' : 'Cache vypnutá') . '</h3></div>'
            . '<div><div class="mono">Stránok v cache</div><div style="font-size:22px">' . $st['pages'] . '</div></div><div><div class="mono">Veľkosť</div><div style="font-size:22px">' . e($st['size_h']) . '</div></div><div><div class="mono">Optimalizácie</div><div style="font-size:22px">' . $feat . ' z 10</div></div>'
            . '<form method="post" action="' . e(url('admin/starcache')) . '" class="row" style="gap:8px;margin-left:auto">' . csrf_field() . '<input type="hidden" name="back" value="' . e(url('admin')) . '"><button class="btn" name="do" value="preload">Predhriať</button><button class="btn p" name="do" value="purge">Vymazať cache</button><a class="btn s" href="' . e(url('admin/starcache')) . '">Nastavenia</a></form></div>';
    }
    if (isset(plugins_available()['starcache']))
        return '<div class="card" style="margin:16px 0;display:flex;gap:16px;align-items:center;flex-wrap:wrap"><div><div class="mono">StarCache</div><h3 class="wr" style="margin:4px 0 0">Plugin je nainštalovaný, ale vypnutý</h3><p class="mut" style="margin:4px 0 0;font-size:14px">Zapnite ho a web bude rýchlejší.</p></div><form method="post" action="' . e(url('admin/plugins')) . '" style="margin-left:auto">' . csrf_field() . '<input type="hidden" name="slug" value="starcache"><button class="btn p" name="on" value="1">Zapnúť StarCache</button></form></div>';
    return '';
}

function admin_dashboard(): void {
    $n = fn(string $w) => (int)val("SELECT COUNT(*) FROM posts WHERE $w");
    $h = (int)date('G'); $greet = $h < 11 ? 'Dobré ráno' : ($h < 18 ? 'Dobrý deň' : 'Dobrý večer');
    $review = $n("type='article' AND status='review'");
    $recent = rows("SELECT id,title,status,updated_at FROM posts WHERE type='article' ORDER BY updated_at DESC LIMIT 6");
    $cards = [['Články', $n("type='article'"), 'publikovaných ' . $n("type='article' AND status='published'")], ['Stránky', $n("type='page'"), ''], ['Médiá', (int)val('SELECT COUNT(*) FROM media'), ''], ['Používatelia', (int)val('SELECT COUNT(*) FROM users'), '']];
    $o = '<div class="top"><div><div class="mono">Riadiace centrum · ' . e(setting('site_name')) . '</div><h1 style="margin-top:12px">' . $greet . ', ' . e(explode(' ', user()['name'])[0]) . '.</h1><p class="mut">' . ($review ? "$review čl. čaká na schválenie." : 'Nič nečaká na schválenie.') . '</p></div><a class="btn p" href="' . e(url('admin/articles/new')) . '">Nový článok +</a></div><div class="grid g4" style="margin-bottom:16px">';
    foreach ($cards as $c) $o .= '<div class="card"><div class="mono">' . e($c[0]) . '</div><div class="big">' . $c[1] . '</div><div class="mut" style="font-size:13px">' . e($c[2]) . '</div></div>';
    $o .= '</div>' . dashboard_cache_card() . '<div class="grid g2"><div class="card"><h3 style="margin-bottom:10px">Nedávne články</h3><table>';
    foreach ($recent as $r) $o .= '<tr><td><a href="' . e(url('admin/articles/' . $r['id'])) . '">' . e($r['title']) . '</a><div class="mut" style="font-size:12px">' . e($r['updated_at']) . '</div></td><td style="text-align:right">' . status_tag($r['status']) . '</td></tr>';
    $o .= $recent ? '' : '<tr><td class="mut">Zatiaľ žiadne články. Napíšte prvý alebo importujte z WordPressu.</td></tr>';
    $cacheOn = function_exists('sc_status') ? sc_status()['on'] : setting('cache') === '1';
    $dbsize = '';
    if (config()['db']['driver'] === 'sqlite' && is_file(config()['db']['path'])) $dbsize = ' · ' . round(filesize(config()['db']['path']) / 1048576, 1) . ' MB';
    $o .= '</table></div><div class="card"><h3 style="margin-bottom:10px">Systém</h3><p>PHP ' . PHP_VERSION . '<br>Databáza: ' . e(config()['db']['driver']) . $dbsize . '<br>Cache stránok: <span class="' . ($cacheOn ? 'ok' : 'wr') . '">' . ($cacheOn ? 'zapnutá' : 'vypnutá') . '</span><br>Orbita ' . ORBITA_VERSION . '<br>Indexovanie: ' . (setting('noindex') === '1' ? '<span class="wr">vypnuté (web je skrytý)</span>' : '<span class="ok">zapnuté</span>') . '</p>';
    if (can('system')) $o .= '<a class="btn" href="' . e(url('admin/import')) . '">Import z WordPressu</a>';
    admin_layout('Prehľad', 'overview', $o . '</div></div>');
}

function admin_posts(string $type, array $seg, bool $post): void {
    $base = $type === 'page' ? 'pages' : 'articles'; $lbl = $type === 'page' ? 'Stránky' : 'Články';
    $arg = $seg[2] ?? null;
    if ($post && $arg === 'save') { save_post($type); return; }
    if ($post && $arg === 'delete') {
        $p = row('SELECT * FROM posts WHERE id=?', [(int)($_POST['id'] ?? 0)]);
        if ($p && ($p['author_id'] == user()['id'] || can('others'))) { q('DELETE FROM tags WHERE post_id=?', [$p['id']]); q('DELETE FROM post_versions WHERE post_id=?', [$p['id']]); q('DELETE FROM posts WHERE id=?', [$p['id']]); cache_purge(); flash('Zmazané.'); }
        redirect("admin/$base");
    }
    if ($arg !== null) { edit_post($type, $arg === 'new' ? 0 : (int)$arg); return; }
    require_perm('write');
    $f = $_GET['status'] ?? ''; $w = 'type=?'; $a = [$type];
    if (in_array($f, ['draft', 'review', 'published'], true)) { $w .= ' AND status=?'; $a[] = $f; }
    if (!can('others')) { $w .= ' AND author_id=?'; $a[] = user()['id']; }
    $rs = rows("SELECT p.*, u.name AS an, c.name AS cn FROM posts p LEFT JOIN users u ON u.id=p.author_id LEFT JOIN categories c ON c.id=p.category_id WHERE $w ORDER BY p.updated_at DESC LIMIT 300", $a);
    $o = '<div class="top"><div><div class="mono">Obsah</div><h1>' . $lbl . '</h1></div><a class="btn p" href="' . e(url("admin/$base/new")) . '">' . ($type === 'page' ? 'Nová stránka' : 'Nový článok') . ' +</a></div><div class="row" style="margin-bottom:16px">';
    foreach (['' => 'Všetky', 'published' => 'Publikované', 'review' => 'Na schválenie', 'draft' => 'Koncepty'] as $k => $l) $o .= '<a class="btn s' . ($f === $k ? ' p' : '') . '" href="?status=' . $k . '">' . $l . '</a>';
    $o .= '</div><div class="card"><table><tr><th>Názov</th><th>' . ($type === 'article' ? 'Kategória' : 'Adresa') . '</th><th>Autor</th><th>Zmenené</th><th>Stav</th></tr>';
    foreach ($rs as $r) $o .= '<tr><td><a href="' . e(url("admin/$base/" . $r['id'])) . '"><b>' . e($r['title']) . '</b></a></td><td class="mut">' . e($type === 'article' ? ($r['cn'] ?? '—') : '/' . $r['slug']) . '</td><td class="mut">' . e($r['an'] ?? '') . '</td><td class="mut">' . e(substr($r['updated_at'], 0, 16)) . '</td><td>' . status_tag($r['status']) . '</td></tr>';
    if (!$rs) $o .= '<tr><td colspan="5" class="mut">Nič tu zatiaľ nie je.</td></tr>';
    admin_layout($lbl, $base, $o . '</table></div>');
}

function save_post(string $type): void {
    require_perm('write');
    $id = (int)($_POST['id'] ?? 0); $ajax = !empty($_POST['ajax']);
    $old = $id ? row('SELECT * FROM posts WHERE id=? AND type=?', [$id, $type]) : null;
    if ($id && !$old) { http_response_code(404); exit; }
    if ($old && $old['author_id'] != user()['id'] && !can('others')) { http_response_code(403); exit('Cudzí obsah nemôžete upravovať.'); }
    $title = trim((string)($_POST['title'] ?? '')) ?: 'Bez názvu';
    $status = in_array($_POST['status'] ?? '', ['draft', 'review', 'published'], true) ? $_POST['status'] : 'draft';
    if ($status === 'published' && !can('publish')) $status = 'review';
    $pubAt = $status === 'published' ? (preg_match('~^\d{4}-\d\d-\d\dT\d\d:\d\d~', (string)($_POST['published_at'] ?? '')) ? str_replace('T', ' ', $_POST['published_at']) . ':00' : ($old['published_at'] ?? now())) : null;
    $slugIn = trim((string)($_POST['slug'] ?? ''));
    $slug = unique_slug('posts', slugify($slugIn !== '' ? $slugIn : $title), $id);
    $cover = (string)($_POST['cover'] ?? '');
    if ($cover !== '' && !val('SELECT COUNT(*) FROM media WHERE filename=?', [$cover])) $cover = '';
    $d = ['title' => mb_substr($title, 0, 250), 'slug' => $slug, 'excerpt' => trim((string)($_POST['excerpt'] ?? '')), 'body' => clean_html((string)($_POST['body'] ?? '')),
        'category_id' => $type === 'article' && (int)($_POST['category_id'] ?? 0) ? (int)$_POST['category_id'] : null, 'status' => $status, 'cover' => $cover ?: null, 'noindex' => empty($_POST['noindex']) ? 0 : 1, 'published_at' => $pubAt, 'updated_at' => now()];
    if ($old) { update('posts', $id, $d); if ($old['body'] !== $d['body']) { insert('post_versions', ['post_id' => $id, 'title' => $d['title'], 'body' => $old['body'], 'created_at' => now()]); q('DELETE FROM post_versions WHERE post_id=? AND id NOT IN (SELECT id FROM (SELECT id FROM post_versions WHERE post_id=? ORDER BY id DESC LIMIT 20) t)', [$id, $id]); } }
    else $id = insert('posts', $d + ['type' => $type, 'author_id' => user()['id'], 'created_at' => now()]);
    q('DELETE FROM tags WHERE post_id=?', [$id]);
    foreach (array_slice(array_unique(array_filter(array_map('trim', explode(',', (string)($_POST['tags'] ?? ''))))), 0, 20) as $t) insert('tags', ['post_id' => $id, 'tag' => mb_substr($t, 0, 60)]);
    cache_purge();
    if ($ajax) { header('Content-Type: application/json'); echo json_encode(['ok' => true, 'id' => $id, 'at' => date('H:i:s')]); return; }
    flash('Uložené.'); redirect('admin/' . ($type === 'page' ? 'pages' : 'articles') . '/' . $id);
}

function edit_post(string $type, int $id): void {
    require_perm('write');
    $base = $type === 'page' ? 'pages' : 'articles';
    $p = $id ? row('SELECT * FROM posts WHERE id=? AND type=?', [$id, $type]) : ['id' => 0, 'title' => '', 'slug' => '', 'excerpt' => '', 'body' => '', 'category_id' => null, 'status' => 'draft', 'cover' => '', 'published_at' => null];
    if (!$p) { http_response_code(404); admin_layout('Nenájdené', $base, '<h1>Neexistuje</h1>'); return; }
    if ($id && $p['author_id'] != user()['id'] && !can('others')) { http_response_code(403); exit('Cudzí obsah nemôžete upravovať.'); }
    [$score, $checks] = seo_score($p);
    $tags = $id ? implode(', ', array_column(rows('SELECT tag FROM tags WHERE post_id=?', [$id]), 'tag')) : '';
    $opt = fn($v, $l, $cur) => '<option value="' . e((string)$v) . '"' . ((string)$v === (string)$cur ? ' selected' : '') . '>' . e($l) . '</option>';
    $o = '<form method="post" action="' . e(url("admin/$base/save")) . '" id="pf">' . csrf_field() . '<input type="hidden" name="id" id="pid" value="' . $id . '"><input type="hidden" name="body" id="body">'
        . '<div class="top"><div><div class="mono">' . ($type === 'page' ? 'Stránka' : 'Článok') . ' · ' . e($p['status']) . ' <span id="saved"></span></div></div><div class="row">';
    if ($id && $p['status'] === 'published') $o .= '<a class="btn" target="_blank" rel="noopener" href="' . e(url(($type === 'page' ? '' : 'clanok/') . $p['slug'])) . '">Zobraziť</a>';
    $o .= '<button class="btn p">Uložiť</button></div></div><div class="edit"><div>'
        . '<div class="f"><label for="title">Nadpis</label><input id="title" type="text" name="title" value="' . e($p['title']) . '" style="font:200 34px Outfit,sans-serif;min-height:64px"></div>';
    if ($type === 'article') $o .= '<div class="f"><label for="excerpt">Odpoveď v skratke</label><textarea id="excerpt" name="excerpt" maxlength="400">' . e($p['excerpt']) . '</textarea></div>';
    $o .= '<label>Text</label><div class="tb" role="toolbar" aria-label="Formátovanie"><button type="button" data-c="bold"><b>B</b></button><button type="button" data-c="italic"><i>I</i></button><button type="button" data-c="formatBlock" data-v="h2">H2</button><button type="button" data-c="formatBlock" data-v="p">¶</button><button type="button" data-c="insertUnorderedList">• Zoznam</button><button type="button" data-c="createLink">Odkaz</button><button type="button" data-c="removeFormat">Vyčistiť</button></div>'
        . '<div class="ed" id="ed" contenteditable="true" role="textbox" aria-multiline="true" aria-label="Text">' . $p['body'] . '</div></div>'
        . '<aside style="display:flex;flex-direction:column;gap:16px">';
    $o .= '<div class="card"><div class="f"><label for="status">Stav</label><select id="status" name="status">' . $opt('draft', 'Koncept', $p['status']) . $opt('review', 'Na schválenie', $p['status']) . (can('publish') ? $opt('published', 'Publikované', $p['status']) : '') . '</select></div>'
        . '<div class="f"><label for="pa">Termín publikovania</label><input id="pa" type="datetime-local" name="published_at" value="' . e($p['published_at'] ? str_replace(' ', 'T', substr($p['published_at'], 0, 16)) : date('Y-m-d\TH:i')) . '"></div>'
        . '<div class="f"><label for="slug">Adresa (slug)</label><input id="slug" type="text" name="slug" value="' . e($p['slug']) . '" placeholder="vygeneruje sa z nadpisu"></div>'
        . '<label class="row" style="gap:10px;margin:0 0 4px"><input type="checkbox" name="noindex" value="1"' . (!empty($p['noindex']) ? ' checked' : '') . '><span>Neindexovať túto stránku<br><span class="mut" style="font-size:12px">Vyhľadávače ju nebudú zobrazovať vo výsledkoch.</span></span></label>';
    if ($type === 'article') {
        $o .= '<div class="f"><label for="cat">Kategória</label><select id="cat" name="category_id">' . $opt('', '—', $p['category_id']);
        foreach (rows('SELECT * FROM categories ORDER BY name') as $c) $o .= $opt($c['id'], $c['name'], $p['category_id']);
        $o .= '</select></div><div class="f"><label for="tags">Štítky (čiarkou)</label><input id="tags" type="text" name="tags" value="' . e($tags) . '"></div>';
    }
    $o .= '<div class="f"><label for="cover">Titulný obrázok</label><select id="cover" name="cover">' . $opt('', '—', $p['cover']);
    foreach (rows('SELECT filename, original FROM media ORDER BY id DESC LIMIT 300') as $m) $o .= $opt($m['filename'], $m['original'], $p['cover']);
    $o .= '</select></div></div>';
    if ($type === 'article') {
        $o .= '<div class="card"><div class="row" style="justify-content:space-between"><span class="mono">SEO a AEO skóre</span><span class="big" style="font-size:30px">' . $score . '</span></div><div class="bar"><i style="width:' . $score . '%"></i></div><p style="font-size:13px">';
        foreach ($checks as $c) $o .= ($c[0] ? '<span class="ok">✓</span> ' : '<span class="wr">!</span> ') . e($c[1]) . '<br>';
        $o .= '</p></div>';
    }
    $o .= '</aside></div></form>';
    if ($id) {
        $o .= '<form method="post" action="' . e(url("admin/$base/delete")) . '" onsubmit="return confirm(\'Naozaj zmazať „\'+document.getElementById(\'title\').value+\'“? Verzie sa zmažú tiež.\')" style="margin-top:24px">' . csrf_field() . '<input type="hidden" name="id" value="' . $id . '"><button class="btn d">Zmazať</button></form>';
    }
    $o .= <<<'JS'
<script>
(function(){var ed=document.getElementById('ed'),f=document.getElementById('pf'),b=document.getElementById('body'),dirty=false;
document.querySelectorAll('.tb button').forEach(function(x){x.addEventListener('click',function(){ed.focus();var c=x.dataset.c,v=x.dataset.v||null;if(c==='createLink'){v=prompt('Adresa odkazu (https://…)');if(!v||!/^(https?:|mailto:|\/|#)/i.test(v))return;}document.execCommand(c,false,v);dirty=true;});});
ed.addEventListener('input',function(){dirty=true});f.addEventListener('input',function(){dirty=true});
f.addEventListener('submit',function(){b.value=ed.innerHTML;dirty=false});
setInterval(function(){if(!dirty)return;b.value=ed.innerHTML;var d=new FormData(f);d.append('ajax','1');
fetch(f.action,{method:'POST',body:d,credentials:'same-origin'}).then(function(r){return r.json()}).then(function(j){if(j.ok){document.getElementById('pid').value=j.id;dirty=false;document.getElementById('saved').textContent='· uložené '+j.at+' automaticky';}}).catch(function(){});},15000);})();
</script>
JS;
    admin_layout($id ? 'Úprava' : 'Nový', $base, $o);
}

function admin_media(bool $post): void {
    if ($post) {
        if (!empty($_POST['delete'])) {
            $m = row('SELECT * FROM media WHERE id=?', [(int)$_POST['delete']]);
            if ($m) { @unlink(ORBITA_ROOT . '/uploads/' . $m['filename']); q('DELETE FROM media WHERE id=?', [$m['id']]); flash('Médium zmazané.'); }
        } elseif (!empty($_FILES['files'])) {
            $ok = 0;
            foreach ((array)$_FILES['files']['tmp_name'] as $i => $tmp) {
                if (!is_uploaded_file($tmp) || $_FILES['files']['error'][$i] !== UPLOAD_ERR_OK) continue;
                $stored = wp_store_image((string)file_get_contents($tmp), (string)$_FILES['files']['name'][$i]);
                if (!$stored) continue;
                insert('media', ['filename' => $stored, 'original' => mb_substr(basename((string)$_FILES['files']['name'][$i]), 0, 250), 'mime' => (string)(getimagesize(ORBITA_ROOT . '/uploads/' . $stored)['mime'] ?? 'image/webp'), 'size' => filesize(ORBITA_ROOT . '/uploads/' . $stored), 'alt' => trim((string)($_POST['alt'] ?? '')), 'created_at' => now()]); $ok++;
            }
            flash($ok ? "Nahraných: $ok." : 'Nič sa nenahralo. Povolené sú obrázky JPG, PNG, GIF, WebP a AVIF (JPG a PNG sa automaticky prevedú na WebP).', $ok ? 'ok' : 'err');
        }
        redirect('admin/media');
    }
    $o = '<div class="top"><div><div class="mono">Obsah</div><h1>Médiá</h1></div></div><form class="card row" method="post" enctype="multipart/form-data" style="margin-bottom:16px">' . csrf_field() . '<div style="flex:1;min-width:220px"><label for="fl">Nahrať obrázky</label><input id="fl" type="file" name="files[]" multiple accept="image/*" required></div><div style="flex:1;min-width:220px"><label for="alt">Alt text (voliteľný)</label><input id="alt" type="text" name="alt"></div><button class="btn p">Nahrať</button></form><div class="thumbs">';
    foreach (rows('SELECT * FROM media ORDER BY id DESC LIMIT 300') as $m)
        $o .= '<div class="card" style="padding:10px"><img src="' . e(url('uploads/' . $m['filename'])) . '" alt="' . e($m['alt']) . '" loading="lazy"><div style="font-size:12px;margin:8px 0;word-break:break-all">' . e($m['original']) . '</div><form method="post" onsubmit="return confirm(\'Zmazať médium?\')">' . csrf_field() . '<button class="btn s d" name="delete" value="' . $m['id'] . '">Zmazať</button></form></div>';
    admin_layout('Médiá', 'media', $o . '</div>');
}

function admin_categories(bool $post): void {
    if ($post) {
        if (!empty($_POST['delete'])) { q('UPDATE posts SET category_id=NULL WHERE category_id=?', [(int)$_POST['delete']]); q('DELETE FROM categories WHERE id=?', [(int)$_POST['delete']]); flash('Kategória zmazaná.'); }
        elseif (trim((string)($_POST['name'] ?? '')) !== '') { $n = trim($_POST['name']); insert('categories', ['name' => mb_substr($n, 0, 100), 'slug' => unique_slug('categories', slugify($n))]); flash('Kategória pridaná.'); }
        cache_purge(); redirect('admin/categories');
    }
    $o = '<div class="top"><div><div class="mono">Obsah</div><h1>Kategórie</h1></div></div><form class="card row" method="post" style="margin-bottom:16px">' . csrf_field() . '<div style="flex:1"><label for="n">Nová kategória</label><input id="n" type="text" name="name" required></div><button class="btn p">Pridať</button></form><div class="card"><table><tr><th>Názov</th><th>Adresa</th><th>Články</th><th></th></tr>';
    foreach (rows('SELECT c.*, (SELECT COUNT(*) FROM posts p WHERE p.category_id=c.id) AS n FROM categories c ORDER BY name') as $c)
        $o .= '<tr><td>' . e($c['name']) . '</td><td class="mut">/kategoria/' . e($c['slug']) . '</td><td>' . $c['n'] . '</td><td style="text-align:right"><form method="post" onsubmit="return confirm(\'Zmazať kategóriu? Články ostanú bez kategórie.\')">' . csrf_field() . '<button class="btn s d" name="delete" value="' . $c['id'] . '">Zmazať</button></form></td></tr>';
    admin_layout('Kategórie', 'categories', $o . '</table></div>');
}

function admin_pkg_upload(string $kind): void {
    $f = $_FILES['pkg'] ?? null;
    if (!$f || $f['error'] !== UPLOAD_ERR_OK) { flash('Súbor sa nenahral' . ($f && $f['error'] === UPLOAD_ERR_INI_SIZE ? ': prekračuje limit upload_max_filesize (' . ini_get('upload_max_filesize') . ').' : '.'), 'err'); return; }
    try {
        $r = pkg_install($f['tmp_name'], $kind);
        flash(($kind === 'theme' ? 'Téma' : 'Plugin') . ' „' . $r['name'] . '“ ' . $r['version'] . ' nainštalovaný (' . $r['files'] . ' súborov).' . ($kind === 'plugin' ? ' Zapnite ho tlačidlom Zapnúť.' : ' Aktivujte ju tlačidlom Aktivovať.'));
        cache_purge();
    } catch (Throwable $e) { flash('Inštalácia zlyhala: ' . $e->getMessage(), 'err'); }
}
function pkg_upload_form(string $kind): string {
    $zip = class_exists('ZipArchive');
    return '<form class="card" method="post" enctype="multipart/form-data" style="margin-bottom:20px">' . csrf_field() . '<h3 style="margin-bottom:12px">' . ($kind === 'theme' ? 'Nainštalovať tému' : 'Nainštalovať plugin') . '</h3>'
        . ($zip ? '<div class="row"><div style="flex:1;min-width:240px"><label for="pk">Balík (.zip)</label><input id="pk" type="file" name="pkg" accept=".zip" required></div><button class="btn p" name="do" value="upload">Nahrať a nainštalovať</button></div>'
            : '<p class="bad">Na serveri chýba PHP rozšírenie zip, inštalácia z archívu nie je možná. Súbory môžete nahrať ručne cez FTP do priečinka <code>' . ($kind === 'theme' ? 'themes' : 'plugins') . '/</code>.</p>')
        . '<p class="wr" style="font-size:13px;margin:12px 0 0">Inštalujte len balíky od autorov, ktorým dôverujete: ' . ($kind === 'theme' ? 'téma môže obsahovať PHP kód (layout.php)' : 'plugin je PHP kód') . ' a beží s plnými právami aplikácie. Archív musí obsahovať <code>' . ($kind === 'theme' ? 'theme.json' : 'plugin.json') . '</code> a ' . ($kind === 'theme' ? '<code>style.css</code> alebo <code>layout.php</code>' : '<code>plugin.php</code>') . '. Limit nahrávania: ' . e(ini_get('upload_max_filesize')) . '.</p></form>';
}

function admin_plugins(bool $post): void {
    if ($post) {
        $do = $_POST['do'] ?? ''; $s = (string)($_POST['slug'] ?? '');
        if ($do === 'upload') admin_pkg_upload('plugin');
        elseif ($do === 'delete') { try { pkg_delete('plugin', $s); q('DELETE FROM plugins WHERE slug=?', [$s]); cache_purge(); flash('Plugin odstránený.'); } catch (Throwable $e) { flash($e->getMessage(), 'err'); } }
        elseif (isset(plugins_available()[$s])) { q('DELETE FROM plugins WHERE slug=?', [$s]); insert('plugins', ['slug' => $s, 'enabled' => empty($_POST['on']) ? 0 : 1]); cache_purge(); flash('Plugin ' . (empty($_POST['on']) ? 'vypnutý' : 'zapnutý') . '.'); }
        redirect('admin/plugins');
    }
    $en = array_column(rows('SELECT slug, enabled FROM plugins'), 'enabled', 'slug');
    $o = '<div class="top"><div><div class="mono">Systém</div><h1>Pluginy</h1></div></div>' . pkg_upload_form('plugin') . '<div class="grid" style="grid-template-columns:repeat(auto-fill,minmax(320px,1fr))">';
    foreach (plugins_available() as $s => $m) {
        $on = !empty($en[$s]); $core = in_array($s, PKG_CORE['plugin'], true);
        $o .= '<div class="card"><div class="row" style="justify-content:space-between"><h3>' . e($m['name']) . '</h3><span class="mono">' . e($m['version']) . '</span></div><p class="mut" style="font-size:14px">' . e($m['description']) . '</p><p>' . implode(' ', array_map(fn($t) => '<span class="tag">' . e($t) . '</span>', (array)$m['permissions'])) . '</p><form method="post" class="row" style="gap:8px">' . csrf_field() . '<input type="hidden" name="slug" value="' . e($s) . '"><button class="btn s ' . ($on ? '' : 'p') . '" name="on" value="' . ($on ? '' : '1') . '">' . ($on ? 'Vypnúť' : 'Zapnúť') . '</button> <span class="' . ($on ? 'ok' : 'mut') . '">' . ($on ? '● zapnuté' : 'vypnuté') . '</span>'
            . ($on && !empty($m['admin']) ? '<a class="btn s" href="' . e(url('admin/' . $m['admin'])) . '">Nastavenia</a>' : '')
            . ($core ? '<span class="mut" style="margin-left:auto;font-size:12px">súčasť systému</span>' : '<button class="btn s d" name="do" value="delete" style="margin-left:auto" onclick="return confirm(\'Odstrániť plugin „' . e($m['name']) . '“ aj so súbormi?\')">Odstrániť</button>') . '</form></div>';
    }
    admin_layout('Pluginy', 'plugins', $o . '</div>');
}

function admin_themes(bool $post): void {
    if ($post) {
        $do = $_POST['do'] ?? ''; $s = (string)($_POST['slug'] ?? '');
        if ($do === 'upload') admin_pkg_upload('theme');
        elseif ($do === 'activate' && isset(themes_available()[$s])) { set_setting('theme', $s); cache_purge(); flash('Téma „' . themes_available()[$s]['name'] . '“ je aktívna.'); }
        elseif ($do === 'delete') { try { if ($s === active_theme()) throw new RuntimeException('Aktívnu tému nemožno odstrániť. Najprv aktivujte inú.'); pkg_delete('theme', $s); flash('Téma odstránená.'); } catch (Throwable $e) { flash($e->getMessage(), 'err'); } }
        redirect('admin/themes');
    }
    $act = active_theme();
    $o = '<div class="top"><div><div class="mono">Systém</div><h1>Témy</h1><p class="mut">Téma mení vzhľad verejného webu. Administrácia ostáva rovnaká.</p></div><a class="btn" target="_blank" rel="noopener" href="' . e(url('')) . '">Zobraziť web ↗</a></div>' . pkg_upload_form('theme') . '<div class="grid" style="grid-template-columns:repeat(auto-fill,minmax(320px,1fr))">';
    foreach (themes_available() as $s => $m) {
        $on = $s === $act; $core = in_array($s, PKG_CORE['theme'], true);
        $o .= '<div class="card" style="' . ($on ? 'border-color:var(--acc)' : '') . '"><div class="row" style="justify-content:space-between"><h3>' . e($m['name']) . '</h3><span class="mono">' . e($m['version']) . '</span></div><p class="mut" style="font-size:14px">' . e($m['description']) . '</p><p class="mut" style="font-size:12px">' . ($m['author'] ? 'Autor: ' . e($m['author']) : '') . '</p>'
            . '<form method="post" class="row" style="gap:8px">' . csrf_field() . '<input type="hidden" name="slug" value="' . e($s) . '">' . ($on ? '<span class="ok">● aktívna</span>' : '<button class="btn s p" name="do" value="activate">Aktivovať</button>')
            . (($core || $on) ? '' : '<button class="btn s d" name="do" value="delete" style="margin-left:auto" onclick="return confirm(\'Odstrániť tému „' . e($m['name']) . '“?\')">Odstrániť</button>') . '</form></div>';
    }
    admin_layout('Témy', 'themes', $o . '</div>');
}

function admin_import(bool $post): void {
    $res = ''; $tmpDir = ORBITA_STORAGE . '/tmp'; $scan = null; $token = '';
    if ($post) {
        $step = (string)($_POST['step'] ?? 'scan');
        if ($step === 'run') {
            $token = (string)($_POST['token'] ?? ''); $f = $tmpDir . '/import-' . $token . '.xml';
            if (!preg_match('/^[a-f0-9]{16}$/', $token) || !is_file($f)) flash('Súbor importu vypršal. Nahrajte export znova.', 'err');
            else {
                $types = ['articles' => !empty($_POST['articles']), 'pages' => !empty($_POST['pages'])]; $media = !empty($_POST['media']);
                if (!$types['articles'] && !$types['pages'] && !$media) flash('Vyberte, čo chcete importovať.', 'err');
                else {
                    $s = wp_import($f, (int)user()['id'], $media, $types); @unlink($f); $token = '';
                    $res = '<div class="card" style="margin-bottom:16px;border-color:var(--acc)"><h3>Import dokončený</h3><p>Články: <b>' . $s['articles'] . '</b> · Stránky: <b>' . $s['pages'] . '</b> · Médiá: <b>' . $s['media'] . '</b>' . ($s['media_failed'] ? ' (nepodarilo sa: ' . $s['media_failed'] . ')' : '') . ' · Nové kategórie: <b>' . $s['categories'] . '</b> · Preskočené (už existujú): <b>' . $s['skipped'] . '</b></p>'
                        . ($s['errors'] ? '<p class="bad">' . implode('<br>', array_map('e', array_slice($s['errors'], 0, 8))) . '</p>' : '') . '</div>';
                }
            }
            if ($token !== '' && is_file($tmpDir . '/import-' . $token . '.xml')) $scan = wp_scan($tmpDir . '/import-' . $token . '.xml');
        } else {
            $f = $_FILES['wxr'] ?? null;
            if (!$f || $f['error'] !== UPLOAD_ERR_OK) flash('Súbor sa nenahral (' . ($f['error'] ?? '?') . '). Skontrolujte limit upload_max_filesize v PHP (teraz ' . ini_get('upload_max_filesize') . ').', 'err');
            else {
                if (!is_dir($tmpDir)) @mkdir($tmpDir, 0750, true);
                foreach (glob($tmpDir . '/import-*.xml') ?: [] as $old) if (filemtime($old) < time() - 7200) @unlink($old);
                $token = bin2hex(random_bytes(8)); $dest = $tmpDir . '/import-' . $token . '.xml';
                if (!@move_uploaded_file($f['tmp_name'], $dest)) { flash('Súbor sa nepodarilo uložiť do storage/tmp (práva).', 'err'); $token = ''; }
                elseif (!($scan = wp_scan($dest))) { @unlink($dest); $token = ''; flash('Súbor nie je platný export WordPressu (WXR/XML).', 'err'); }
            }
        }
    }
    $o = '<div class="top"><div><div class="mono">Systém</div><h1>Import z WordPressu</h1></div></div>' . $res;
    if ($scan && $token !== '') {
        $chk = fn($k, $n, $label, $hint) => '<label class="row" style="gap:10px;align-items:flex-start;margin:0 0 12px"><input type="checkbox" name="' . $k . '" value="1"' . ($n > 0 ? ' checked' : ' disabled') . ' style="margin-top:4px"><span><b>' . $label . ' (' . $n . ')</b><br><span class="mut" style="font-size:13px">' . $hint . '</span></span></label>';
        $o .= '<form class="card" method="post">' . csrf_field() . '<input type="hidden" name="step" value="run"><input type="hidden" name="token" value="' . e($token) . '"><h3 style="margin-bottom:4px">Čo importovať?</h3><p class="mut" style="margin-top:0">Export webu „' . e($scan['title']) . '“'. ($scan['drafts'] ? ', z toho ' . $scan['drafts'] . ' konceptov a čakajúcich' : '') . '.</p>'
            . $chk('articles', $scan['articles'], 'Články', 'Vrátane kategórií, štítkov a titulného obrázka.')
            . $chk('pages', $scan['pages'], 'Stránky', 'Statické stránky ako O nás alebo Kontakt.')
            . $chk('media', $scan['media'], 'Médiá', 'Obrázky sa stiahnu z pôvodného webu (musí byť dostupný), prevedú sa na WebP a odkazy v obsahu sa prepíšu. Médiá, ktoré už máte v knižnici, sa preskočia.')
            . '<p class="mut" style="font-size:13px">Už importovaný obsah sa preskočí. Veľký export môže trvať niekoľko minút, stránku nezatvárajte.</p><button class="btn p">Importovať vybrané →</button> <a class="btn s" href="' . e(url('admin/import')) . '">Zrušiť</a></form>';
    } else {
        $o .= '<div class="card"><ol class="mut" style="line-height:1.9;margin-top:0"><li>Vo WordPresse: <b>Nástroje → Exportovať → Všetok obsah</b> a stiahnite súbor <code>.xml</code>.</li><li>Nahrajte ho sem. Uvidíte, koľko článkov, stránok a médií obsahuje, a vyberiete, čo sa importuje.</li><li>Importované články sa uložia ako koncepty, ak boli koncepty aj vo WordPresse.</li></ol>'
            . '<form method="post" enctype="multipart/form-data">' . csrf_field() . '<input type="hidden" name="step" value="scan"><div class="f"><label for="x">Súbor exportu (WXR / XML)</label><input id="x" type="file" name="wxr" accept=".xml,text/xml" required></div><p class="mut" style="font-size:13px">Limit nahrávania v PHP teraz: ' . e(ini_get('upload_max_filesize')) . '.</p><button class="btn p">Nahrať a skontrolovať →</button></form></div>';
    }
    admin_layout('Import', 'import', $o);
}

function admin_users(bool $post): void {
    if ($post) {
        $id = (int)($_POST['id'] ?? 0);
        if (($_POST['do'] ?? '') === 'add') {
            $em = mb_strtolower(trim((string)$_POST['email'])); $pw = (string)$_POST['password'];
            if (!filter_var($em, FILTER_VALIDATE_EMAIL) || mb_strlen($pw) < 10 || !isset(ROLES[$_POST['role'] ?? ''])) flash('Neplatný e-mail, rola alebo heslo (aspoň 10 znakov).', 'err');
            elseif (val('SELECT COUNT(*) FROM users WHERE email=?', [$em])) flash('Tento e-mail už existuje.', 'err');
            else { insert('users', ['name' => mb_substr(trim((string)$_POST['name']), 0, 100) ?: $em, 'email' => $em, 'password' => hash_pw($pw), 'role' => $_POST['role'], 'created_at' => now()]); flash('Používateľ pridaný.'); }
        } elseif (($_POST['do'] ?? '') === 'role' && isset(ROLES[$_POST['role'] ?? '']) && $id !== (int)user()['id']) { update('users', $id, ['role' => $_POST['role']]); flash('Rola zmenená.'); }
        elseif (($_POST['do'] ?? '') === 'delete' && $id !== (int)user()['id']) { q('UPDATE posts SET author_id=? WHERE author_id=?', [user()['id'], $id]); q('DELETE FROM users WHERE id=?', [$id]); flash('Používateľ zmazaný, jeho obsah prevzali vy.'); }
        else flash('Seba samého nemožno meniť ani mazať.', 'err');
        redirect('admin/users');
    }
    $o = '<div class="top"><div><div class="mono">Systém</div><h1>Používatelia</h1></div></div><div class="card" style="margin-bottom:16px"><table><tr><th>Meno</th><th>E-mail</th><th>Rola</th><th>2FA</th><th>Posledné prihlásenie</th><th></th></tr>';
    foreach (rows('SELECT * FROM users ORDER BY id') as $u) {
        $self = $u['id'] == user()['id'];
        $sel = '<form method="post" class="row" style="gap:6px">' . csrf_field() . '<input type="hidden" name="id" value="' . $u['id'] . '"><input type="hidden" name="do" value="role"><select name="role" ' . ($self ? 'disabled' : 'onchange="this.form.submit()"') . ' style="min-height:34px;padding:2px 10px">';
        foreach (ROLES as $k => $l) $sel .= '<option value="' . $k . '"' . ($k === $u['role'] ? ' selected' : '') . '>' . $l . '</option>';
        $o .= '<tr><td>' . e($u['name']) . '</td><td class="mut">' . e($u['email']) . '</td><td>' . $sel . '</select></form></td><td class="' . ($u['totp_secret'] ? 'ok' : 'wr') . '">' . ($u['totp_secret'] ? '● zapnuté' : '○ bez 2FA') . '</td><td class="mut">' . e($u['last_login'] ?? '—') . '</td><td style="text-align:right">' . ($self ? '' : '<form method="post" onsubmit="return confirm(\'Zmazať používateľa?\')">' . csrf_field() . '<input type="hidden" name="id" value="' . $u['id'] . '"><button class="btn s d" name="do" value="delete">Zmazať</button></form>') . '</td></tr>';
    }
    $o .= '</table></div><form class="card" method="post"><h3 style="margin-bottom:14px">Pridať používateľa</h3>' . csrf_field() . '<input type="hidden" name="do" value="add"><div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(200px,1fr))"><div><label for="un">Meno</label><input id="un" type="text" name="name"></div><div><label for="ue">E-mail</label><input id="ue" type="email" name="email" required></div><div><label for="up">Heslo (min. 10 znakov)</label><input id="up" type="password" name="password" minlength="10" required autocomplete="new-password"></div><div><label for="ur">Rola</label><select id="ur" name="role">';
    foreach (ROLES as $k => $l) $o .= '<option value="' . $k . '"' . ($k === 'author' ? ' selected' : '') . '>' . $l . '</option>';
    $o .= '</select></div></div><br><button class="btn p">Pridať</button></form><div class="card" style="margin-top:16px"><h3 style="margin-bottom:10px">Oprávnenia rolí</h3><table><tr><th></th>';
    foreach (ROLES as $l) $o .= '<th>' . $l . '</th>';
    $o .= '</tr>';
    foreach (['write' => 'Písať vlastné články', 'publish' => 'Publikovať články', 'others' => 'Upravovať cudzie články', 'media' => 'Médiá a kategórie', 'system' => 'Pluginy, import, používatelia a nastavenia'] as $p => $l) {
        $o .= '<tr><td>' . $l . '</td>'; foreach (array_keys(ROLES) as $r) $o .= in_array($r, PERMS[$p], true) ? '<td class="ok">✓</td>' : '<td class="mut">–</td>'; $o .= '</tr>';
    }
    admin_layout('Používatelia', 'users', $o . '</table></div>');
}

function admin_settings(bool $post): void {
    if ($post) {
        set_setting('site_name', mb_substr(trim((string)$_POST['site_name']), 0, 80) ?: 'Orbita');
        set_setting('tagline', mb_substr(trim((string)$_POST['tagline']), 0, 160));
        set_setting('cache', empty($_POST['cache']) ? '0' : '1');
        set_setting('noindex', ($_POST['indexing'] ?? 'index') === 'noindex' ? '1' : '0');
        if (!empty($_POST['purge'])) cache_purge();
        cache_purge(); flash('Nastavenia uložené.'); redirect('admin/settings');
    }
    $o = '<div class="top"><div><div class="mono">Systém</div><h1>Nastavenia</h1></div></div><form method="post" class="card" style="max-width:640px">' . csrf_field()
        . '<div class="f"><label for="sn">Názov webu</label><input id="sn" type="text" name="site_name" value="' . e(setting('site_name', 'Orbita')) . '"></div><div class="f"><label for="tg">Podtitul</label><input id="tg" type="text" name="tagline" value="' . e(setting('tagline')) . '"></div>'
        . '<div class="f"><label style="text-transform:none;letter-spacing:0;font:14px Inter,sans-serif;color:var(--txt)"><input type="checkbox" name="cache" value="1"' . (setting('cache') === '1' ? ' checked' : '') . '> Statická cache stránok (hotové HTML pre návštevníkov bez dotazu na databázu)</label></div>'
        . '<div class="f"><label>Indexovanie vyhľadávačmi</label>'
        . '<label class="row" style="gap:10px;align-items:flex-start;margin:6px 0"><input type="radio" name="indexing" value="index"' . (setting('noindex') !== '1' ? ' checked' : '') . ' style="margin-top:4px"><span><b>Indexovať web</b><br><span class="mut" style="font-size:13px">Vyhľadávače môžu zobrazovať stránky vo výsledkoch. Jednotlivé stránky môžete vylúčiť v ich editore.</span></span></label>'
        . '<label class="row" style="gap:10px;align-items:flex-start;margin:6px 0"><input type="radio" name="indexing" value="noindex"' . (setting('noindex') === '1' ? ' checked' : '') . ' style="margin-top:4px"><span><b>Neindexovať web</b><br><span class="mut" style="font-size:13px">Celý web sa skryje pred vyhľadávačmi (meta robots, hlavička X-Robots-Tag a robots.txt). Hodí sa pri vývoji. Vyhľadávače sa tým riadia dobrovoľne, nie je to ochrana heslom.</span></span></label>'
        . (setting('noindex') === '1' ? '<p class="wr" style="font-size:13px">Web je teraz skrytý pre vyhľadávače.</p>' : '') . '</div>'
        . '<button class="btn p">Uložiť</button> <button class="btn" name="purge" value="1">Vymazať cache</button></form>'
        . '<div class="card" style="max-width:640px;margin-top:16px"><h3 style="margin-bottom:10px">Bezpečnosť</h3><p class="mut" style="line-height:1.9">✓ Heslá: ' . (defined('PASSWORD_ARGON2ID') ? 'Argon2id' : 'bcrypt') . '<br>✓ Ochrana formulárov CSRF, obmedzenie prihlasovania (5 pokusov / 15 min)<br>✓ Len pripravené SQL dotazy<br>✓ Obsah sa čistí od nebezpečného HTML, prísna Content-Security-Policy<br>' . (empty($_SERVER['HTTPS']) ? '<span class="wr">! Web beží bez HTTPS, zapnite ho na serveri.</span>' : '✓ HTTPS aktívne') . '</p></div>';
    admin_layout('Nastavenia', 'settings', $o);
}

function admin_profile(bool $post): void {
    $u = user();
    if ($post) {
        $do = $_POST['do'] ?? '';
        if ($do === 'pw') {
            if (!password_verify((string)$_POST['old'], $u['password']) || mb_strlen((string)$_POST['new']) < 10) flash('Staré heslo nesedí alebo nové má menej než 10 znakov.', 'err');
            else { update('users', (int)$u['id'], ['password' => hash_pw((string)$_POST['new'])]); flash('Heslo zmenené.'); }
        } elseif ($do === 'totp_on') {
            $sec = (string)($_SESSION['totp_pending'] ?? '');
            if ($sec && totp_ok($sec, (string)$_POST['code'])) { update('users', (int)$u['id'], ['totp_secret' => $sec]); unset($_SESSION['totp_pending']); flash('Dvojfázové overenie zapnuté.'); }
            else flash('Kód nesedí, skúste znova.', 'err');
        } elseif ($do === 'totp_off' && password_verify((string)$_POST['old'], $u['password'])) { update('users', (int)$u['id'], ['totp_secret' => null]); flash('Dvojfázové overenie vypnuté.'); }
        else flash('Akcia zlyhala.', 'err');
        redirect('admin/profile');
    }
    $o = '<div class="top"><div><div class="mono">Účet</div><h1>' . e($u['name']) . '</h1></div></div><div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(340px,1fr))"><form class="card" method="post"><h3 style="margin-bottom:14px">Zmena hesla</h3>' . csrf_field() . '<input type="hidden" name="do" value="pw"><div class="f"><label for="o">Súčasné heslo</label><input id="o" type="password" name="old" required autocomplete="current-password"></div><div class="f"><label for="n">Nové heslo (min. 10 znakov)</label><input id="n" type="password" name="new" minlength="10" required autocomplete="new-password"></div><button class="btn p">Zmeniť</button></form>';
    if ($u['totp_secret']) $o .= '<form class="card" method="post"><h3 style="margin-bottom:14px">Dvojfázové overenie</h3><p class="ok">● zapnuté</p>' . csrf_field() . '<input type="hidden" name="do" value="totp_off"><div class="f"><label for="o2">Heslo na potvrdenie</label><input id="o2" type="password" name="old" required></div><button class="btn d">Vypnúť</button></form>';
    else {
        $sec = $_SESSION['totp_pending'] ??= b32_encode(random_bytes(10));
        $issuer = setting('site_name', 'Orbita'); $uri = 'otpauth://totp/' . rawurlencode($issuer) . ':' . rawurlencode($u['email']) . '?secret=' . $sec . '&issuer=' . rawurlencode($issuer) . '&algorithm=SHA1&digits=6&period=30';
        $o .= '<form class="card" method="post"><h3 style="margin-bottom:14px">Dvojfázové overenie</h3><p class="mut">1. V overovacej aplikácii (Google Authenticator, Aegis, Microsoft Authenticator, 1Password…) zvoľte pridanie účtu a <b>naskenujte QR kód</b>:</p>'
            . '<div id="qr" role="img" aria-label="QR kód na nastavenie dvojfázového overenia" style="background:#fff;padding:14px;border-radius:14px;width:min(240px,100%);aspect-ratio:1;margin:8px 0 14px;display:grid;place-items:center"><span class="mut" style="color:#556;font-size:12px">QR kód sa načíta…</span></div>'
            . '<p class="mut" style="font-size:14px">Nejde skenovať? Zadajte kľúč ručne (typ „podľa času“):</p><p class="mono" style="font-size:16px;color:var(--fg);letter-spacing:.2em;word-break:break-all">' . e(implode(' ', str_split($sec, 4))) . '</p>'
            . '<script>' . file_get_contents(__DIR__ . '/qrcode.js') . '</script><script>(function(){try{var q=qrcode(0,"M");q.addData(' . json_encode($uri, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) . ');q.make();var el=document.getElementById("qr");el.innerHTML=q.createSvgTag({cellSize:6,margin:0,scalable:true});var sv=el.firstChild;sv.style.width="100%";sv.style.height="100%"}catch(e){}})();</script>'
            . '<p class="mut" style="font-size:14px">2. Potvrďte kódom, ktorý aplikácia zobrazí:</p>' . csrf_field() . '<input type="hidden" name="do" value="totp_on"><div class="f"><label for="c">Kód z aplikácie</label><input id="c" type="text" name="code" inputmode="numeric" maxlength="6" required></div><button class="btn p">Zapnúť</button></form>';
    }
    admin_layout('Môj účet', 'profile', $o . '</div>');
}
