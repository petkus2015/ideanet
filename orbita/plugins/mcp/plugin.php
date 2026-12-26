<?php
declare(strict_types=1);
// Orbita MCP konektor: Streamable HTTP (JSON-RPC 2.0), overenie tokenom v hlavičke Authorization: Bearer.
require_once ORBITA_ROOT . '/src/import.php';

require_once __DIR__ . '/oauth.php';
const MCP_PROTOCOLS = ['2025-06-18', '2025-03-26', '2024-11-05'];

function mcp_table(): void {
    static $done = false; if ($done) return; $done = true;
    try { db()->query('SELECT 1 FROM mcp_tokens LIMIT 1'); return; } catch (Throwable $e) {}
    $drv = db()->getAttribute(PDO::ATTR_DRIVER_NAME);
    $pk = ['sqlite' => 'INTEGER PRIMARY KEY AUTOINCREMENT', 'mysql' => 'INT AUTO_INCREMENT PRIMARY KEY', 'pgsql' => 'SERIAL PRIMARY KEY'][$drv];
    db()->exec("CREATE TABLE mcp_tokens (id $pk, name VARCHAR(100) NOT NULL, user_id INT NOT NULL, token_hash VARCHAR(64) NOT NULL UNIQUE, can_publish INT NOT NULL DEFAULT 0, created_at VARCHAR(19) NOT NULL, last_used VARCHAR(19) NULL, expires_at INT NULL, refresh_hash VARCHAR(64) NULL, client_id VARCHAR(64) NULL)" . ($drv === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : ''));
    db()->exec('CREATE TABLE mcp_clients (client_id VARCHAR(64) NOT NULL PRIMARY KEY, name VARCHAR(100) NOT NULL, redirect_uris TEXT NOT NULL, created_at VARCHAR(19) NOT NULL)' . ($drv === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : ''));
    db()->exec('CREATE TABLE mcp_codes (code_hash VARCHAR(64) NOT NULL PRIMARY KEY, client_id VARCHAR(64) NOT NULL, user_id INT NOT NULL, redirect_uri TEXT NOT NULL, challenge VARCHAR(128) NOT NULL, can_publish INT NOT NULL DEFAULT 0, expires_at INT NOT NULL)' . ($drv === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : ''));
}
function mcp_origin(): string { return (!empty($_SERVER['HTTPS']) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost'); }
function mcp_json(int $code, $data = null, array $headers = []): never {
    http_response_code($code); foreach ($headers as $h) header($h);
    if ($data !== null) { header('Content-Type: application/json'); echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); }
    exit;
}

add_route('mcp', function () {
    $h = $_SERVER['HTTP_HOST'] ?? '';
    if (!empty($_SERVER['HTTP_ORIGIN']) && parse_url($_SERVER['HTTP_ORIGIN'], PHP_URL_HOST) !== parse_url('//' . $h, PHP_URL_HOST)) mcp_json(403, ['error' => 'Zakázaný pôvod požiadavky']);
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') mcp_json(405, ['error' => 'Použite POST'], ['Allow: POST']);
    mcp_table();
    $ip = $_SERVER['REMOTE_ADDR'] ?? '?';
    q('DELETE FROM login_attempts WHERE ts < ?', [time() - 900]);
    if (val("SELECT COUNT(*) FROM login_attempts WHERE ip=? AND email='[mcp]'", [$ip]) >= 20) mcp_json(429, ['error' => 'Príliš veľa neplatných pokusov'], ['Retry-After: 900']);
    $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    $tok = preg_match('/^Bearer\s+(\S+)$/i', $auth, $m) ? row('SELECT t.*, u.role FROM mcp_tokens t JOIN users u ON u.id=t.user_id WHERE t.token_hash=? AND (t.expires_at IS NULL OR t.expires_at > ?)', [hash('sha256', $m[1]), time()]) : null;
    if (!$tok) { insert('login_attempts', ['ip' => $ip, 'email' => '[mcp]', 'ts' => time()]); mcp_json(401, ['error' => 'Neplatný alebo chýbajúci token'], ['WWW-Authenticate: Bearer realm="orbita", resource_metadata="' . mcp_origin() . '/.well-known/oauth-protected-resource' . (base_path() ? base_path() . '/mcp' : '') . '"']); }
    q('UPDATE mcp_tokens SET last_used=? WHERE id=?', [now(), $tok['id']]);
    $raw = file_get_contents('php://input', false, null, 0, 12_000_000);
    $msg = json_decode((string)$raw, true);
    if (!is_array($msg)) mcp_json(400, ['jsonrpc' => '2.0', 'id' => null, 'error' => ['code' => -32700, 'message' => 'Neplatný JSON']]);
    $batch = array_is_list($msg); $out = [];
    foreach ($batch ? $msg : [$msg] as $one) { $r = mcp_handle(is_array($one) ? $one : [], $tok); if ($r !== null) $out[] = $r; }
    if (!$out) mcp_json(202);
    mcp_json(200, $batch ? $out : $out[0]);
});

function mcp_handle(array $m, array $tok): ?array {
    $id = $m['id'] ?? null; $method = (string)($m['method'] ?? '');
    $ok = fn($r) => ['jsonrpc' => '2.0', 'id' => $id, 'result' => $r];
    $err = fn($c, $t) => ['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $c, 'message' => $t]];
    if (!array_key_exists('id', $m)) return null; // notifikácie (napr. notifications/initialized) nemajú odpoveď
    switch ($method) {
        case 'initialize':
            $want = (string)($m['params']['protocolVersion'] ?? '');
            return $ok(['protocolVersion' => in_array($want, MCP_PROTOCOLS, true) ? $want : MCP_PROTOCOLS[0], 'capabilities' => ['tools' => ['listChanged' => false]],
                'serverInfo' => ['name' => 'orbita-cms', 'title' => setting('site_name', 'Orbita'), 'version' => ORBITA_VERSION],
                'instructions' => 'Správa obsahu webu ' . setting('site_name', 'Orbita') . '. Text článku píšte ako HTML (h2, p, ul, strong, a, img). Pole excerpt je „Odpoveď v skratke“. Ak token nemá právo publikovať, článok sa uloží na schválenie.']);
        case 'ping': return $ok((object)[]);
        case 'tools/list': return $ok(['tools' => mcp_tools()]);
        case 'tools/call':
            $name = (string)($m['params']['name'] ?? ''); $args = $m['params']['arguments'] ?? [];
            if (!isset(mcp_tools_map()[$name])) return $err(-32602, "Neznámy nástroj: $name");
            try { $res = mcp_tools_map()[$name]((is_array($args) ? $args : []), $tok); return $ok(['content' => [['type' => 'text', 'text' => json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)]], 'isError' => false]); }
            catch (InvalidArgumentException $e) { return $ok(['content' => [['type' => 'text', 'text' => $e->getMessage()]], 'isError' => true]); }
            catch (Throwable $e) { error_log('orbita mcp: ' . $e); return $ok(['content' => [['type' => 'text', 'text' => 'Interná chyba servera.']], 'isError' => true]); }
        default: return $err(-32601, 'Neznáma metóda');
    }
}

function mcp_tools(): array {
    $s = fn($props, $req = []) => ['type' => 'object', 'properties' => $props, 'required' => $req];
    $str = fn($d) => ['type' => 'string', 'description' => $d];
    $post = ['title' => $str('Nadpis článku'), 'body' => $str('Text článku ako HTML (h2, h3, p, ul, ol, li, strong, em, a, img, blockquote, table). Nebezpečné značky sa odstránia.'),
        'excerpt' => $str('Odpoveď v skratke, 1 až 2 vety (max 400 znakov)'), 'category' => $str('Názov kategórie; ak neexistuje, vytvorí sa'),
        'tags' => ['type' => 'array', 'items' => ['type' => 'string'], 'description' => 'Štítky'], 'slug' => $str('Adresa článku (voliteľné)'),
        'cover' => $str('Titulný obrázok: pole filename z nástroja upload_image alebo list_media'),
        'status' => ['type' => 'string', 'enum' => ['draft', 'review', 'published'], 'description' => 'draft = koncept, review = na schválenie, published = publikovať'],
        'published_at' => $str('Termín publikovania, napr. 2026-12-25T08:00 (v budúcnosti = naplánované)')];
    return [
        ['name' => 'list_articles', 'description' => 'Zoznam článkov (najnovšie prvé).', 'inputSchema' => $s(['status' => ['type' => 'string', 'enum' => ['draft', 'review', 'published']], 'search' => $str('Hľadaný text v nadpise'), 'limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50]])],
        ['name' => 'get_article', 'description' => 'Načíta celý článok podľa id.', 'inputSchema' => $s(['id' => ['type' => 'integer']], ['id'])],
        ['name' => 'create_article', 'description' => 'Vytvorí článok. Predvolený stav je koncept (draft).', 'inputSchema' => $s($post, ['title', 'body'])],
        ['name' => 'update_article', 'description' => 'Upraví existujúci článok; zadajte len polia, ktoré sa majú zmeniť.', 'inputSchema' => $s(['id' => ['type' => 'integer']] + $post, ['id'])],
        ['name' => 'publish_article', 'description' => 'Publikuje článok (vyžaduje token s právom publikovať).', 'inputSchema' => $s(['id' => ['type' => 'integer'], 'published_at' => $str('Voliteľný termín (naplánovanie)')], ['id'])],
        ['name' => 'list_categories', 'description' => 'Zoznam kategórií.', 'inputSchema' => $s([])],
        ['name' => 'list_media', 'description' => 'Posledné nahrané obrázky.', 'inputSchema' => $s(['limit' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 50]])],
        ['name' => 'upload_image', 'description' => 'Nahrá obrázok z URL alebo z base64. JPG a PNG sa automaticky prevedú na WebP. Vráti url, ktorú možno vložiť do textu ako <img src>, a filename pre titulný obrázok.', 'inputSchema' => $s(['url' => $str('Verejná adresa obrázka (http/https)'), 'base64' => $str('Obsah obrázka v base64 (alternatíva k url, do 8 MB)'), 'filename' => $str('Názov súboru'), 'alt' => $str('Alternatívny text')])],
    ];
}

function mcp_can(array $tok, string $p): bool { return in_array($tok['role'], PERMS[$p] ?? [], true); }
function mcp_article(array $r, bool $full = false): array {
    $o = ['id' => (int)$r['id'], 'title' => $r['title'], 'slug' => $r['slug'], 'status' => $r['status'], 'category' => $r['cn'] ?? null, 'published_at' => $r['published_at'], 'updated_at' => $r['updated_at'], 'url' => mcp_origin() . post_url($r + ['type' => 'article'])];
    if ($full) $o += ['excerpt' => $r['excerpt'], 'body' => $r['body'], 'cover' => $r['cover'], 'tags' => array_column(rows('SELECT tag FROM tags WHERE post_id=?', [$r['id']]), 'tag')];
    return $o;
}
function mcp_load(int $id, array $tok): array {
    $r = row("SELECT p.*, c.name AS cn FROM posts p LEFT JOIN categories c ON c.id=p.category_id WHERE p.id=? AND p.type='article'", [$id]);
    if (!$r) throw new InvalidArgumentException("Článok $id neexistuje.");
    if ($r['author_id'] != $tok['user_id'] && !mcp_can($tok, 'others')) throw new InvalidArgumentException('Cudzí článok môže upravovať len editor alebo správca.');
    return $r;
}

function mcp_save(array $a, array $tok, ?array $old): array {
    $d = []; $note = null;
    if (isset($a['title'])) { $t = trim((string)$a['title']); if ($t === '' || mb_strlen($t) > 250) throw new InvalidArgumentException('Nadpis musí mať 1 až 250 znakov.'); $d['title'] = $t; }
    elseif (!$old) throw new InvalidArgumentException('Chýba nadpis.');
    if (isset($a['body'])) { if (strlen((string)$a['body']) > 500_000) throw new InvalidArgumentException('Text je príliš dlhý.'); $d['body'] = clean_html((string)$a['body']); } elseif (!$old) $d['body'] = '';
    if (isset($a['excerpt'])) $d['excerpt'] = mb_substr(trim(strip_tags((string)$a['excerpt'])), 0, 400);
    if (isset($a['category']) && trim((string)$a['category']) !== '') {
        $cn = mb_substr(trim((string)$a['category']), 0, 100); $cs = slugify($cn);
        $d['category_id'] = val('SELECT id FROM categories WHERE slug=?', [$cs]) ?: insert('categories', ['name' => $cn, 'slug' => $cs]);
    }
    if (isset($a['cover'])) { $c = (string)$a['cover']; if ($c !== '' && !val('SELECT COUNT(*) FROM media WHERE filename=?', [$c])) throw new InvalidArgumentException('Titulný obrázok neexistuje v médiách. Najprv použite upload_image.'); $d['cover'] = $c ?: null; }
    $status = $a['status'] ?? ($old['status'] ?? 'draft');
    if (!in_array($status, ['draft', 'review', 'published'], true)) throw new InvalidArgumentException('Neplatný stav.');
    if ($status === 'published' && !($tok['can_publish'] && mcp_can($tok, 'publish'))) { $status = 'review'; $note = 'Tento token nemá právo publikovať, článok je uložený na schválenie.'; }
    $d['status'] = $status;
    if ($status === 'published') {
        $when = isset($a['published_at']) ? strtotime((string)$a['published_at']) : false;
        if (isset($a['published_at']) && $when === false) throw new InvalidArgumentException('Neplatný termín publikovania.');
        $d['published_at'] = $when ? date('Y-m-d H:i:s', $when) : ($old['published_at'] ?? now());
    } else $d['published_at'] = null;
    $id = $old ? (int)$old['id'] : 0;
    $base = isset($a['slug']) && trim((string)$a['slug']) !== '' ? slugify((string)$a['slug']) : (isset($d['title']) ? slugify($d['title']) : null);
    if ($base !== null && (!$old || isset($a['slug']))) $d['slug'] = unique_slug('posts', $base, $id);
    $d['updated_at'] = now();
    if ($old) {
        if (isset($d['body']) && $old['body'] !== $d['body']) insert('post_versions', ['post_id' => $id, 'title' => $old['title'], 'body' => $old['body'], 'created_at' => now()]);
        update('posts', $id, $d);
    } else $id = insert('posts', $d + ['type' => 'article', 'author_id' => $tok['user_id'], 'created_at' => now()]);
    if (isset($a['tags']) && is_array($a['tags'])) {
        q('DELETE FROM tags WHERE post_id=?', [$id]);
        foreach (array_slice(array_unique(array_filter(array_map(fn($t) => mb_substr(trim((string)$t), 0, 60), $a['tags']))), 0, 20) as $t) insert('tags', ['post_id' => $id, 'tag' => $t]);
    }
    cache_purge();
    $r = mcp_article(row("SELECT p.*, c.name AS cn FROM posts p LEFT JOIN categories c ON c.id=p.category_id WHERE p.id=?", [$id]), true);
    unset($r['body']);
    return $r + ($note ? ['note' => $note] : []);
}

function mcp_tools_map(): array {
    return [
        'list_articles' => function ($a, $tok) {
            $w = "p.type='article'"; $args = [];
            if (!mcp_can($tok, 'others')) { $w .= ' AND p.author_id=?'; $args[] = $tok['user_id']; }
            if (in_array($a['status'] ?? '', ['draft', 'review', 'published'], true)) { $w .= ' AND p.status=?'; $args[] = $a['status']; }
            if (!empty($a['search'])) { $w .= ' AND p.title LIKE ?'; $args[] = '%' . str_replace(['%', '_'], ['\\%', '\\_'], (string)$a['search']) . '%'; }
            $lim = max(1, min(50, (int)($a['limit'] ?? 20)));
            return array_map('mcp_article', rows("SELECT p.*, c.name AS cn FROM posts p LEFT JOIN categories c ON c.id=p.category_id WHERE $w ORDER BY p.updated_at DESC LIMIT $lim", $args));
        },
        'get_article' => fn($a, $tok) => mcp_article(mcp_load((int)($a['id'] ?? 0), $tok), true),
        'create_article' => fn($a, $tok) => mcp_save($a, $tok, null),
        'update_article' => fn($a, $tok) => mcp_save($a, $tok, mcp_load((int)($a['id'] ?? 0), $tok)),
        'publish_article' => function ($a, $tok) {
            $old = mcp_load((int)($a['id'] ?? 0), $tok);
            return mcp_save(['status' => 'published'] + (isset($a['published_at']) ? ['published_at' => $a['published_at']] : []), $tok, $old);
        },
        'list_categories' => fn() => rows('SELECT id, name, slug FROM categories ORDER BY name'),
        'list_media' => fn($a) => array_map(fn($m) => ['filename' => $m['filename'], 'alt' => $m['alt'], 'url' => mcp_origin() . url('uploads/' . $m['filename'])], rows('SELECT * FROM media ORDER BY id DESC LIMIT ' . max(1, min(50, (int)($a['limit'] ?? 20))))),
        'upload_image' => function ($a, $tok) {
            if (!mcp_can($tok, 'media')) throw new InvalidArgumentException('Tento účet nemôže nahrávať médiá.');
            if (!empty($a['url'])) { $bytes = wp_safe_download((string)$a['url'], 8_000_000); if ($bytes === null) throw new InvalidArgumentException('Obrázok sa nepodarilo stiahnuť (neplatná alebo nedostupná adresa, alebo je väčší než 8 MB).'); $orig = basename((string)parse_url((string)$a['url'], PHP_URL_PATH)) ?: 'obrazok'; }
            elseif (!empty($a['base64'])) { $bytes = base64_decode((string)$a['base64'], true); if ($bytes === false || strlen($bytes) > 8_000_000) throw new InvalidArgumentException('Neplatné base64 alebo súbor väčší než 8 MB.'); $orig = (string)($a['filename'] ?? 'obrazok'); }
            else throw new InvalidArgumentException('Zadajte url alebo base64.');
            $f = store_image($bytes, !empty($a['filename']) ? (string)$a['filename'] : $orig);
            if (!$f) throw new InvalidArgumentException('Nepodporovaný formát. Povolené: JPG, PNG, GIF, WebP, AVIF.');
            $path = ORBITA_ROOT . '/uploads/' . $f;
            insert('media', ['filename' => $f, 'original' => mb_substr(basename(!empty($a['filename']) ? (string)$a['filename'] : $orig), 0, 250), 'mime' => (string)(getimagesize($path)['mime'] ?? 'image/webp'), 'size' => (int)filesize($path), 'alt' => mb_substr(trim((string)($a['alt'] ?? '')), 0, 250), 'created_at' => now()]);
            return ['filename' => $f, 'url' => mcp_origin() . url('uploads/' . $f), 'bytes' => (int)filesize($path)];
        },
    ];
}

add_admin_page('mcp', 'Claude (MCP)', function () {
    mcp_table(); $new = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!empty($_POST['revoke'])) { q('DELETE FROM mcp_tokens WHERE id=?', [(int)$_POST['revoke']]); flash('Pripojenie zrušené.'); redirect('admin/mcp'); }
        $new = 'orb_' . bin2hex(random_bytes(24));
        insert('mcp_tokens', ['name' => mb_substr(trim((string)($_POST['name'] ?? '')) ?: 'Ručný token', 0, 100), 'user_id' => (int)user()['id'], 'token_hash' => hash('sha256', $new), 'can_publish' => empty($_POST['can_publish']) ? 0 : 1, 'created_at' => now()]);
    }
    $ep = mcp_origin() . url('mcp'); $https = !empty($_SERVER['HTTPS']) || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    $o = '<div class="top"><div><div class="mono">Systém · plugin</div><h1>Claude konektor (MCP)</h1></div></div>';
    $o .= '<div class="card" style="margin-bottom:16px"><h3 style="margin-bottom:10px">Pripojenie k Claude</h3><ol class="mut" style="line-height:2;margin:0"><li>V Claude otvorte <b>Nastavenia → Konektory → Pridať vlastný konektor</b>.</li><li>Zadajte názov (napr. Orbita) a adresu: <code style="color:var(--fg)">' . e($ep) . '</code></li><li>Claude vás presmeruje sem. Prihláste sa a kliknite <b>Povoliť</b>.</li></ol><p style="margin-bottom:0">Potom v Claude stačí napísať napr. „Napíš článok o ETF a ulož ho ako koncept“ alebo „Publikuj ho“.</p>'
        . ($https ? '' : '<p class="wr">Web teraz beží bez HTTPS. Claude sa pripojí len k adrese s platným HTTPS certifikátom a verejne dostupnej z internetu.</p>') . '</div>';
    if ($new) $o .= '<div class="card" style="margin-bottom:16px;border-color:var(--acc)"><h3>Ručný token vytvorený</h3><p class="wr">Zobrazí sa len teraz.</p><p class="mono" style="font-size:14px;color:var(--fg);word-break:break-all;text-transform:none;letter-spacing:.04em">' . e($new) . '</p></div>';
    $o .= '<div class="card" style="margin-bottom:16px"><h3 style="margin-bottom:10px">Pripojené aplikácie</h3><table><tr><th>Aplikácia</th><th>Účet</th><th>Právo</th><th>Pripojené</th><th>Naposledy použité</th><th></th></tr>';
    $list = rows('SELECT t.*, u.name AS un FROM mcp_tokens t JOIN users u ON u.id=t.user_id ORDER BY t.id DESC');
    foreach ($list as $t)
        $o .= '<tr><td>' . e($t['name']) . ($t['client_id'] ? '' : ' <span class="tag">ručný token</span>') . '</td><td class="mut">' . e($t['un']) . '</td><td>' . ($t['can_publish'] ? '<span class="ok">publikovať</span>' : '<span class="mut">len koncepty</span>') . '</td><td class="mut">' . e($t['created_at']) . '</td><td class="mut">' . e($t['last_used'] ?? '—') . '</td><td style="text-align:right"><form method="post" onsubmit="return confirm(\'Zrušiť pripojenie? Aplikácia stratí prístup.\')">' . csrf_field() . '<button class="btn s d" name="revoke" value="' . $t['id'] . '">Odpojiť</button></form></td></tr>';
    if (!$list) $o .= '<tr><td colspan="6" class="mut">Zatiaľ nie je pripojená žiadna aplikácia.</td></tr>';
    $o .= '</table></div><details class="card"><summary style="cursor:pointer">Pokročilé: ručný token (Claude Code, API, vlastné nástroje)</summary><form class="row" method="post" style="margin-top:16px">' . csrf_field() . '<div style="flex:1;min-width:200px"><label for="tn">Názov</label><input id="tn" type="text" name="name"></div><label style="text-transform:none;letter-spacing:0;font:14px Inter,sans-serif;color:var(--txt);margin:0"><input type="checkbox" name="can_publish" value="1"> Smie publikovať</label><button class="btn">Vytvoriť token</button></form><pre style="background:var(--bg);border:1px solid var(--line);border-radius:12px;padding:14px;overflow:auto;font-size:13px">claude mcp add --transport http orbita ' . e($ep) . ' \
  --header "Authorization: Bearer VÁŠ_TOKEN"</pre></details>';
    admin_layout('Claude (MCP)', 'mcp', $o);
});
