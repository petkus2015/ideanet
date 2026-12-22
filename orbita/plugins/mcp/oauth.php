<?php
declare(strict_types=1);
require_once ORBITA_ROOT . '/src/ui.php';
// OAuth 2.1 pre MCP: objavovanie (RFC 9728 / 8414), dynamická registrácia klienta (RFC 7591), autorizačný kód + PKCE S256, obnovovacie tokeny.
// Vďaka tomu stačí v Claude pridať vlastný konektor s adresou /mcp a prihlásiť sa účtom v Orbite.

function oauth_issuer(): string { return mcp_origin() . base_path(); }
function oauth_json(int $code, array $d, array $h = []): never {
    mcp_json($code, $d, array_merge(['Cache-Control: no-store', 'Access-Control-Allow-Origin: *'], $h));
}
function oauth_b64url(string $b): string { return rtrim(strtr(base64_encode($b), '+/', '-_'), '='); }

function oauth_meta_routes(): void {
    $bp = trim(base_path(), '/'); $suffix = $bp !== '' ? "/$bp" : '';
    $prm = function () { oauth_json(200, ['resource' => oauth_issuer() . '/mcp', 'authorization_servers' => [oauth_issuer()], 'bearer_methods_supported' => ['header'], 'scopes_supported' => ['mcp']]); };
    $asm = function () {
        $i = oauth_issuer();
        oauth_json(200, ['issuer' => $i, 'authorization_endpoint' => "$i/mcp-oauth/authorize", 'token_endpoint' => "$i/mcp-oauth/token", 'registration_endpoint' => "$i/mcp-oauth/register",
            'response_types_supported' => ['code'], 'grant_types_supported' => ['authorization_code', 'refresh_token'], 'code_challenge_methods_supported' => ['S256'],
            'token_endpoint_auth_methods_supported' => ['none'], 'scopes_supported' => ['mcp']]);
    };
    foreach (['.well-known/oauth-protected-resource', ".well-known/oauth-protected-resource$suffix/mcp", ".well-known/oauth-protected-resource/mcp"] as $r) add_route($r, $prm);
    foreach (['.well-known/oauth-authorization-server', ".well-known/oauth-authorization-server$suffix", ".well-known/openid-configuration"] as $r) add_route($r, $asm);
}
oauth_meta_routes();

function oauth_redirect_ok(string $u): bool {
    $p = parse_url($u);
    if (!$p || empty($p['host']) || isset($p['fragment']) || strlen($u) > 500) return false;
    return ($p['scheme'] ?? '') === 'https' || (($p['scheme'] ?? '') === 'http' && in_array($p['host'], ['localhost', '127.0.0.1', '[::1]'], true));
}

add_route('mcp-oauth/register', function () {
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') oauth_json(204, [], ['Access-Control-Allow-Methods: POST', 'Access-Control-Allow-Headers: Content-Type']);
    mcp_table();
    $in = json_decode((string)file_get_contents('php://input', false, null, 0, 20000), true);
    $uris = is_array($in) ? ($in['redirect_uris'] ?? null) : null;
    if (!is_array($uris) || !$uris || count($uris) > 10 || array_filter($uris, fn($u) => !is_string($u) || !oauth_redirect_ok($u))) oauth_json(400, ['error' => 'invalid_redirect_uri', 'error_description' => 'Povolené sú len adresy https (alebo http://localhost).']);
    q('DELETE FROM mcp_codes WHERE expires_at < ?', [time()]);
    q('DELETE FROM mcp_clients WHERE created_at < ? AND client_id NOT IN (SELECT client_id FROM mcp_tokens WHERE client_id IS NOT NULL)', [date('Y-m-d H:i:s', time() - 86400)]);
    if ((int)val('SELECT COUNT(*) FROM mcp_clients') > 300) oauth_json(429, ['error' => 'temporarily_unavailable']);
    $id = 'cl_' . bin2hex(random_bytes(12)); $name = mb_substr(strip_tags((string)($in['client_name'] ?? 'Aplikácia')), 0, 100) ?: 'Aplikácia';
    q('INSERT INTO mcp_clients (client_id, name, redirect_uris, created_at) VALUES (?,?,?,?)', [$id, $name, json_encode(array_values($uris)), now()]);
    oauth_json(201, ['client_id' => $id, 'client_name' => $name, 'redirect_uris' => array_values($uris), 'grant_types' => ['authorization_code', 'refresh_token'], 'response_types' => ['code'], 'token_endpoint_auth_method' => 'none']);
});

add_route('mcp-oauth/authorize', function () {
    mcp_table(); start_session();
    $g = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
    $client = row('SELECT * FROM mcp_clients WHERE client_id=?', [(string)($g['client_id'] ?? '')]);
    $ru = (string)($g['redirect_uri'] ?? '');
    $fail = function (string $m) { http_response_code(400); front_layout_min('Chyba pripojenia', '<p class="bad">' . e($m) . '</p>'); exit; };
    if (!$client || !in_array($ru, json_decode($client['redirect_uris'], true) ?: [], true)) $fail('Neznáma aplikácia alebo nepovolená návratová adresa.');
    $ch = (string)($g['code_challenge'] ?? '');
    $back = fn(array $p) => redirect($ru . (str_contains($ru, '?') ? '&' : '?') . http_build_query($p + (isset($g['state']) ? ['state' => (string)$g['state']] : [])));
    if (($g['response_type'] ?? '') !== 'code' || ($g['code_challenge_method'] ?? '') !== 'S256' || !preg_match('/^[A-Za-z0-9_-]{43,128}$/', $ch)) $back(['error' => 'invalid_request', 'error_description' => 'Vyžaduje sa PKCE S256']);
    if (!user()) { $_SESSION['next'] = 'mcp-oauth/authorize?' . http_build_query($_GET); redirect('admin/login'); }
    if (!mcp_can(['role' => user()['role']], 'write')) $fail('Váš účet nemá oprávnenie spravovať obsah.');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
        if (empty($_POST['allow'])) $back(['error' => 'access_denied']);
        $code = bin2hex(random_bytes(32));
        q('INSERT INTO mcp_codes (code_hash, client_id, user_id, redirect_uri, challenge, can_publish, expires_at) VALUES (?,?,?,?,?,?,?)',
            [hash('sha256', $code), $client['client_id'], user()['id'], $ru, $ch, (!empty($_POST['can_publish']) && mcp_can(['role' => user()['role']], 'publish')) ? 1 : 0, time() + 600]);
        $back(['code' => $code]);
    }
    $canPub = mcp_can(['role' => user()['role']], 'publish');
    $f = '<form method="post">' . csrf_field();
    foreach (['client_id', 'redirect_uri', 'response_type', 'code_challenge', 'code_challenge_method', 'state', 'scope', 'resource'] as $k) if (isset($g[$k])) $f .= '<input type="hidden" name="' . $k . '" value="' . e((string)$g[$k]) . '">';
    $f .= '<p>Aplikácia <b>' . e($client['name']) . '</b> sa chce pripojiť k webu <b>' . e(setting('site_name', 'Orbita')) . '</b> ako <b>' . e(user()['name']) . '</b> (' . e(ROLES[user()['role']]) . ').</p><p class="mut">Bude môcť čítať články, písať ich, upravovať a nahrávať obrázky.</p>'
        . ($canPub ? '<p><label style="text-transform:none;letter-spacing:0;font:14px Inter,sans-serif;color:var(--txt)"><input type="checkbox" name="can_publish" value="1" checked> Povoliť aj publikovanie (inak len koncepty a „na schválenie“)</label></p>' : '<p class="wr">Váš účet nemôže publikovať, články sa budú ukladať na schválenie.</p>')
        . '<div class="row"><button class="btn p" name="allow" value="1">Povoliť</button><button class="btn" name="deny" value="1">Zamietnuť</button></div></form>';
    front_layout_min('Pripojiť aplikáciu', $f);
});

add_route('mcp-oauth/token', function () {
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') oauth_json(204, [], ['Access-Control-Allow-Methods: POST', 'Access-Control-Allow-Headers: Content-Type']);
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') oauth_json(405, ['error' => 'invalid_request']);
    mcp_table();
    $ip = $_SERVER['REMOTE_ADDR'] ?? '?';
    q('DELETE FROM login_attempts WHERE ts < ?', [time() - 900]);
    if (val("SELECT COUNT(*) FROM login_attempts WHERE ip=? AND email='[mcp]'", [$ip]) >= 20) oauth_json(429, ['error' => 'slow_down']);
    $bad = function (string $e) use ($ip) { insert('login_attempts', ['ip' => $ip, 'email' => '[mcp]', 'ts' => time()]); oauth_json(400, ['error' => $e]); };
    $cid = (string)($_POST['client_id'] ?? '');
    $issue = function (array $grant, ?int $tokId) {
        $at = 'orb_' . bin2hex(random_bytes(24)); $rt = 'orr_' . bin2hex(random_bytes(24));
        $f = ['token_hash' => hash('sha256', $at), 'refresh_hash' => hash('sha256', $rt), 'expires_at' => time() + 3600, 'last_used' => now()];
        if ($tokId) update('mcp_tokens', $tokId, $f);
        else insert('mcp_tokens', $f + ['name' => $grant['name'], 'user_id' => (int)$grant['user_id'], 'can_publish' => (int)$grant['can_publish'], 'created_at' => now(), 'client_id' => $grant['client_id']]);
        oauth_json(200, ['access_token' => $at, 'token_type' => 'Bearer', 'expires_in' => 3600, 'refresh_token' => $rt, 'scope' => 'mcp']);
    };
    $gt = $_POST['grant_type'] ?? '';
    if ($gt === 'authorization_code') {
        $h = hash('sha256', (string)($_POST['code'] ?? ''));
        $c = row('SELECT * FROM mcp_codes WHERE code_hash=?', [$h]);
        if ($c) q('DELETE FROM mcp_codes WHERE code_hash=?', [$h]); // jednorazový
        $ver = (string)($_POST['code_verifier'] ?? '');
        if (!$c || $c['expires_at'] < time() || $c['client_id'] !== $cid || $c['redirect_uri'] !== (string)($_POST['redirect_uri'] ?? '') || !preg_match('/^[A-Za-z0-9._~-]{43,128}$/', $ver) || !hash_equals($c['challenge'], oauth_b64url(hash('sha256', $ver, true)))) $bad('invalid_grant');
        $cl = row('SELECT name FROM mcp_clients WHERE client_id=?', [$cid]); if (!$cl || !val('SELECT COUNT(*) FROM users WHERE id=?', [$c['user_id']])) $bad('invalid_client');
        $issue($c + ['name' => $cl['name']], null);
    }
    if ($gt === 'refresh_token') {
        $t = row('SELECT * FROM mcp_tokens WHERE refresh_hash=? AND client_id=?', [hash('sha256', (string)($_POST['refresh_token'] ?? '')), $cid]);
        if (!$t) $bad('invalid_grant');
        $issue($t, (int)$t['id']);
    }
    oauth_json(400, ['error' => 'unsupported_grant_type']);
});

function front_layout_min(string $title, string $inner): void {
    header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-store');
    echo '<!doctype html><html lang="sk"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>' . e($title) . '</title><style>' . css() . '</style></head><body><main style="max-width:480px;margin:12vh auto;padding:0 20px"><div class="mono">Orbita CMS</div><h1 style="margin:10px 0 24px;font-size:36px">' . e($title) . '</h1>' . $inner . '</main></body></html>';
}
