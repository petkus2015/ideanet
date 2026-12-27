<?php
declare(strict_types=1);
// Orbita CMS – jadro: konfigurácia, DB, relácia, bezpečnosť, pomocné funkcie.
const ORBITA_VERSION = '1.27.1';
define('ORBITA_ROOT', dirname(__DIR__));
define('ORBITA_STORAGE', getenv('ORBITA_STORAGE') ?: ORBITA_ROOT . '/storage');

function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function base_path(): string { return rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/'); }
function url(string $p = ''): string {
    $p = ltrim($p, '/');
    $c = config(); $ap = $c['admin_path'] ?? 'admin';
    if ($ap !== 'admin' && ($p === 'admin' || str_starts_with($p, 'admin/') || str_starts_with($p, 'admin?'))) $p = $ap . substr($p, 5); // vlastný názov cesty správy
    $plain = $p === '' || str_starts_with($p, 'uploads/') || str_starts_with($p, 'themes/') || preg_match('~\.php(\?|$)~', $p);
    if (!empty($c['index_urls']) && !$plain) $p = 'index.php/' . $p; // hosting bez prepisovania adries
    return base_path() . '/' . $p;
}
function redirect(string $p): never { header('Location: ' . (str_starts_with($p, 'http') ? $p : url($p))); exit; }

function config(): array {
    static $c = null;
    if ($c === null) { $f = ORBITA_STORAGE . '/config.php'; $c = is_file($f) ? (require $f) : []; }
    return $c;
}
function installed(): bool { return !empty(config()['installed']); }

function pdo_connect(array $c): PDO {
    $o = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];
    switch ($c['driver']) {
        case 'sqlite':
            $p = new PDO('sqlite:' . $c['path'], null, null, $o);
            $p->exec('PRAGMA foreign_keys=ON; PRAGMA journal_mode=WAL;');
            return $p;
        case 'mysql':
            return new PDO("mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass'], $o);
        case 'pgsql':
            return new PDO("pgsql:host={$c['host']};port={$c['port']};dbname={$c['name']}", $c['user'], $c['pass'], $o);
    }
    throw new RuntimeException('Neznámy typ databázy');
}
function db(): PDO { static $p = null; return $p ??= pdo_connect(config()['db']); }
function q(string $sql, array $a = []): PDOStatement { $s = db()->prepare($sql); $s->execute($a); return $s; }
function row(string $sql, array $a = []): ?array { return q($sql, $a)->fetch() ?: null; }
function rows(string $sql, array $a = []): array { return q($sql, $a)->fetchAll(); }
function val(string $sql, array $a = []): mixed { $r = q($sql, $a)->fetch(PDO::FETCH_NUM); return $r ? $r[0] : null; }
function insert(string $t, array $d, ?PDO $pdo = null): int {
    $pdo ??= db();
    $s = $pdo->prepare("INSERT INTO $t (" . implode(',', array_keys($d)) . ') VALUES (' . implode(',', array_fill(0, count($d), '?')) . ')');
    $s->execute(array_values($d));
    return (int)$pdo->lastInsertId($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'pgsql' ? $t . '_id_seq' : null);
}
function update(string $t, int $id, array $d): void {
    q("UPDATE $t SET " . implode(',', array_map(fn($k) => "$k=?", array_keys($d))) . ' WHERE id=?', [...array_values($d), $id]);
}
function setting(string $k, string $def = ''): string {
    static $all = null;
    $all ??= array_column(rows('SELECT k, v FROM settings'), 'v', 'k');
    return $all[$k] ?? $def;
}
function set_setting(string $k, string $v): void {
    q('DELETE FROM settings WHERE k=?', [$k]);
    q('INSERT INTO settings (k, v) VALUES (?, ?)', [$k, $v]);
}
function now(): string { return date('Y-m-d H:i:s'); }
function published_where(): string { return "status='published' AND (published_at IS NULL OR published_at <= '" . now() . "')"; }

// ---- relácia, CSRF, hlavičky ----
function start_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_name('orbita');
    ini_set('session.use_strict_mode', '1'); ini_set('session.use_only_cookies', '1');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS']), 'path' => base_path() . '/']);
    session_start();
    // relácia správcu vyprší po 4 hodinách nečinnosti
    if (!empty($_SESSION['uid'])) {
        if (time() - (int)($_SESSION['seen'] ?? time()) > 14400) { $_SESSION = []; session_regenerate_id(true); }
        else $_SESSION['seen'] = time();
    }
}
function csp_hosts(): array { if (!installed()) return []; // povolené externé domény pre verejný web (nastavuje plugin Code Injector)
    $out = [];
    foreach (preg_split('/\s+/', trim(setting('csp_hosts', ''))) ?: [] as $h) {
        if (preg_match('~^(https://)?((\*\.)?[a-z0-9-]+(\.[a-z0-9-]+)*\.[a-z]{2,})(:\d{1,5})?$~i', $h, $m)) $out[] = 'https://' . strtolower($m[2]) . ($m[5] ?? '');
    }
    return array_values(array_unique($out));
}
function security_headers(): void {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    $path = (string)($GLOBALS['orbita_path'] ?? '');
    $front = !($path === 'admin' || str_starts_with($path, 'admin/') || str_starts_with($path, 'mcp-oauth'));
    if ($front && installed() && setting('noindex') === '1') header('X-Robots-Tag: noindex, nofollow');
    $x = $front ? ' ' . implode(' ', csp_hosts()) : '';
    $frames = $front ? "frame-src 'self' https://www.youtube.com https://www.youtube-nocookie.com https://player.vimeo.com$x; " : '';
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https:; style-src 'self' 'unsafe-inline'$x; font-src 'self' data:$x; script-src 'self' 'unsafe-inline'" . ($front ? " 'inline-speculation-rules'" : '') . "$x; connect-src 'self'$x; {$frames}frame-ancestors 'none'; form-action 'self'");
}
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(24)); }
function csrf_field(): string { return '<input type="hidden" name="_t" value="' . e(csrf()) . '">'; }
function check_csrf(): void {
    if (!hash_equals(csrf(), (string)($_POST['_t'] ?? ''))) { http_response_code(419); exit('Neplatný token formulára. Obnovte stránku a skúste znova.'); }
}
function flash(?string $m = null, string $type = 'ok'): ?array {
    if ($m !== null) { $_SESSION['flash'] = [$m, $type]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}

// ---- používatelia a oprávnenia ----
const ROLES = ['admin' => 'Správca', 'editor' => 'Editor', 'author' => 'Autor', 'contributor' => 'Prispievateľ'];
const PERMS = [
    'write'   => ['admin', 'editor', 'author', 'contributor'],
    'publish' => ['admin', 'editor', 'author'],
    'others'  => ['admin', 'editor'],
    'media'   => ['admin', 'editor', 'author'],
    'system'  => ['admin'],
];
function user(): ?array {
    static $u = false;
    if ($u === false) $u = isset($_SESSION['uid']) ? row('SELECT * FROM users WHERE id=?', [$_SESSION['uid']]) : null;
    return $u;
}
function can(string $p): bool { $u = user(); return $u && in_array($u['role'], PERMS[$p] ?? [], true); }
function require_perm(string $p): void { if (!can($p)) { http_response_code(403); exit('Na túto akciu nemáte oprávnenie.'); } }
function hash_pw(string $p): string { return password_hash($p, defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT); }

// ---- TOTP (RFC 6238) ----
const B32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
function b32_encode(string $b): string {
    $bits = ''; foreach (str_split($b) as $c) $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
    $o = ''; foreach (str_split($bits, 5) as $ch) $o .= B32[bindec(str_pad($ch, 5, '0'))];
    return $o;
}
function b32_decode(string $s): string {
    $bits = ''; foreach (str_split(strtoupper($s)) as $c) { $i = strpos(B32, $c); if ($i !== false) $bits .= str_pad(decbin($i), 5, '0', STR_PAD_LEFT); }
    $o = ''; foreach (str_split($bits, 8) as $b) if (strlen($b) === 8) $o .= chr(bindec($b));
    return $o;
}
function totp_code(string $secret, int $step): string {
    $h = hash_hmac('sha1', pack('J', $step), b32_decode($secret), true);
    $o = ord($h[19]) & 15;
    $n = ((ord($h[$o]) & 0x7f) << 24) | (ord($h[$o + 1]) << 16) | (ord($h[$o + 2]) << 8) | ord($h[$o + 3]);
    return str_pad((string)($n % 1000000), 6, '0', STR_PAD_LEFT);
}
function totp_ok(string $secret, string $code, ?string $replayKey = null): bool {
    $t = intdiv(time(), 30); $last = $replayKey ? (int)val("SELECT v FROM settings WHERE k=?", [$replayKey]) : 0;
    foreach ([-1, 0, 1] as $d) if (hash_equals(totp_code($secret, $t + $d), trim($code))) {
        if ($replayKey) { if ($t + $d <= $last) return false; set_setting($replayKey, (string)($t + $d)); } // kód sa nedá použiť dvakrát
        return true;
    }
    return false;
}

// ---- obsah ----
function slugify(string $s): string {
    $s = transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $s) ?: $s;
    $s = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($s)), '-');
    return $s !== '' ? mb_substr($s, 0, 120) : 'bez-nazvu';
}
// Box „Odpoveď v skratke“: NULL = podľa nastavenia webu, 1 = zobraziť, 0 = skryť.
function show_answer(array $p): bool {
    $v = $p['show_answer'] ?? null;
    return $v === null || $v === '' ? setting('answer_default', '1') !== '0' : (int)$v === 1;
}
function unique_slug(string $table, string $base, int $skip = 0): string {
    $s = $base; $i = 2;
    while (val("SELECT COUNT(*) FROM $table WHERE slug=? AND id<>?", [$s, $skip])) $s = $base . '-' . $i++;
    return $s;
}
function clean_html(string $h): string {
    $h = str_replace("\u{200B}", '', $h);
    if (trim($h) === '') return '';
    $ok = ['p','h2','h3','h4','strong','b','em','i','a','ul','ol','li','blockquote','br','img','table','thead','tbody','tr','th','td','code','pre','hr','figure','figcaption','u','s','strike','del','sub','sup'];
    $drop = ['script','style','iframe','object','embed','form','input','button','svg','math','link','meta','textarea','select'];
    $d = new DOMDocument();
    libxml_use_internal_errors(true);
    $d->loadHTML('<?xml encoding="utf-8"?><div>' . $h . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    $root = $d->getElementsByTagName('div')->item(0);
    $nodes = iterator_to_array($root->getElementsByTagName('*'));
    foreach (array_reverse($nodes) as $n) {
        $t = strtolower($n->nodeName);
        if (in_array($t, $drop, true)) { $n->parentNode->removeChild($n); continue; }
        if (!in_array($t, $ok, true)) {
            while ($n->firstChild) $n->parentNode->insertBefore($n->firstChild, $n);
            $n->parentNode->removeChild($n); continue;
        }
        $keep = $t === 'a' ? ['href', 'title', 'id'] : ($t === 'img' ? ['src', 'alt'] : (in_array($t, ['p','h2','h3','h4','li','blockquote','td','th'], true) ? (in_array($t, ['h2','h3','h4'], true) ? ['style', 'id'] : ['style']) : []));
        foreach (iterator_to_array($n->attributes) as $a) {
            $name = strtolower($a->name);
            if ($name === 'style') { $m = preg_match('~(?:^|;)\s*text-align\s*:\s*(left|center|right|justify)\s*(?:;|$)~i', $a->value, $mm) ? strtolower($mm[1]) : ''; if ($m) $n->setAttribute('style', 'text-align:' . $m); else $n->removeAttribute('style'); continue; }
            if ($name === 'id' && in_array($name, $keep, true) && !preg_match('~^[A-Za-z][A-Za-z0-9_-]{0,59}$~', $a->value)) { $n->removeAttribute($a->name); continue; }
            if (!in_array($name, $keep, true) || (in_array($name, ['href', 'src'], true) && !preg_match('~^(https?:|mailto:|/|#)~i', trim($a->value)))) $n->removeAttribute($a->name);
        }
        if ($t === 'a' && $n->hasAttribute('href') && preg_match('~^https?:~i', $n->getAttribute('href'))) $n->setAttribute('rel', 'noopener nofollow');
    }
    $o = ''; foreach ($root->childNodes as $c) $o .= $d->saveHTML($c);
    return $o;
}
function seo_score(array $p): array {
    $checks = []; $plain = trim(strip_tags($p['body'] ?? ''));
    $checks[] = [!empty(trim($p['excerpt'] ?? '')), 'Odpoveď v skratke'];
    $checks[] = [mb_strlen($plain) >= 600, 'Dostatočná dĺžka textu (600+ znakov)'];
    $checks[] = [!empty($p['cover']), 'Titulný obrázok'];
    $checks[] = [mb_strlen($p['title'] ?? '') >= 20 && mb_strlen($p['title'] ?? '') <= 70, 'Nadpis 20 až 70 znakov'];
    $noalt = preg_match('~<img(?![^>]*\balt="[^"]+")[^>]*>~i', $p['body'] ?? '');
    $checks[] = [!$noalt, 'Všetky obrázky v texte majú alt text'];
    $checks[] = [stripos($p['body'] ?? '', '<h2') !== false, 'Aspoň jeden medzinadpis'];
    $st = trim((string)($p['seo_title'] ?? '')) ?: (string)($p['title'] ?? ''); $sd = trim((string)($p['seo_desc'] ?? '')) ?: trim((string)($p['excerpt'] ?? ''));
    $checks[] = [mb_strlen($st) >= 20 && mb_strlen($st) <= 60, 'SEO titulok 20 až 60 znakov'];
    $checks[] = [mb_strlen($sd) >= 70 && mb_strlen($sd) <= 160, 'Meta popis 70 až 160 znakov'];
    $kw = mb_strtolower(trim((string)($p['seo_focus'] ?? '')));
    if ($kw !== '') $checks[] = [str_contains(mb_strtolower($st . ' ' . ($p['title'] ?? '')), $kw) && str_contains(mb_strtolower($sd . ' ' . $plain), $kw), 'Kľúčové slovo je v titulku aj v texte'];
    $checks[] = [!empty(json_decode((string)($p['faq'] ?? ''), true)), 'GEO: sú pridané časté otázky (FAQ)'];
    $ok = count(array_filter($checks, fn($c) => $c[0]));
    return [(int)round($ok / count($checks) * 100), $checks];
}

// ---- pluginy a hooky ----
$GLOBALS['orbita_hooks'] = [];
function add_hook(string $n, callable $f): void { $GLOBALS['orbita_hooks'][$n][] = $f; }
function run_hook(string $n, ...$a): string { $o = ''; foreach ($GLOBALS['orbita_hooks'][$n] ?? [] as $f) $o .= (string)$f(...$a); return $o; }
function plugins_available(): array {
    $out = [];
    foreach (glob(ORBITA_ROOT . '/plugins/*/plugin.json') ?: [] as $f) {
        $slug = basename(dirname($f));
        if (!preg_match('/^[a-z0-9_-]+$/', $slug)) continue;
        $m = json_decode((string)file_get_contents($f), true);
        if (is_array($m)) $out[$slug] = $m + ['name' => $slug, 'version' => '?', 'description' => '', 'permissions' => []];
    }
    return $out;
}
function load_plugins(): void {
    $on = array_column(rows('SELECT slug FROM plugins WHERE enabled=1'), 'slug');
    foreach (plugins_available() as $slug => $_) if (in_array($slug, $on, true) && is_file($f = ORBITA_ROOT . "/plugins/$slug/plugin.php")) require_once $f;
}

// ---- rozšírenia pre pluginy: vlastné trasy a stránky v administrácii ----
$GLOBALS['orbita_routes'] = []; $GLOBALS['orbita_admin_pages'] = [];
function add_route(string $path, callable $f): void { $GLOBALS['orbita_routes'][trim($path, '/')] = $f; }
function add_admin_page(string $slug, string $label, callable $f, array $opts = []): void { $GLOBALS['orbita_admin_pages'][$slug] = [$label, $f, $opts]; } // $opts: parent '<slug položky menu>', icon '<názov ikony>'

// ---- cache stránok ----
function cache_purge(): void { foreach (glob(ORBITA_STORAGE . '/cache/*.html') ?: [] as $f) @unlink($f); run_hook('cache_purge'); }

// ---- obrázky: JPG/JPEG/PNG sa pred uložením vždy prevedú na WebP ----
const IMG_MAX_SIDE = 2560;   // dlhšia strana sa zmenší na tento rozmer
const IMG_WEBP_QUALITY = 82;

/** Uloží obrázok do uploads/RRRR/MM/ a vráti relatívnu cestu (alebo null, ak nejde o podporovaný obrázok). */
function store_image(string $bytes, string $origName): ?string {
    $tmp = tempnam(sys_get_temp_dir(), 'orb'); file_put_contents($tmp, $bytes);
    try {
        $info = @getimagesize($tmp);
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp', 'image/avif' => 'avif'][$info['mime'] ?? ''] ?? null;
        if (!$ext) return null;
        if (in_array($info['mime'], ['image/jpeg', 'image/png'], true)) {
            $webp = to_webp($tmp, $info);
            $oversize = $info[0] > IMG_MAX_SIDE || $info[1] > IMG_MAX_SIDE;
            if ($webp !== null && ($oversize || strlen($webp) < strlen($bytes))) { $bytes = $webp; $ext = 'webp'; } // WebP, ak je menší (alebo sa obrázok zmenšil)
        }
    } finally { @unlink($tmp); }
    $dir = ORBITA_ROOT . '/uploads/' . date('Y/m');
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = slugify(pathinfo($origName, PATHINFO_FILENAME)) . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
    file_put_contents("$dir/$name", $bytes);
    return date('Y/m') . '/' . $name;
}

/** Prevedie JPEG/PNG na WebP: zachová priehľadnosť, opraví orientáciu z EXIF, odstráni metadáta, zmenší nad IMG_MAX_SIDE. */
function to_webp(string $file, array $info): ?string {
    if (!function_exists('imagewebp')) return null;
    [$w, $h] = $info;
    if ($w < 1 || $h < 1 || $w * $h > 60_000_000) return null; // ochrana pred vyčerpaním pamäte
    $lim = ini_get('memory_limit'); $lim = $lim === '-1' ? PHP_INT_MAX : (int)$lim * (str_ends_with(strtolower($lim), 'g') ? 1073741824 : (str_ends_with(strtolower($lim), 'm') ? 1048576 : (str_ends_with(strtolower($lim), 'k') ? 1024 : 1)));
    if ($w * $h * 6 > $lim - memory_get_usage()) return null;
    $im = $info['mime'] === 'image/png' ? @imagecreatefrompng($file) : @imagecreatefromjpeg($file);
    if (!$im) return null;
    if ($info['mime'] === 'image/jpeg' && function_exists('exif_read_data')) {
        $o = (int)(@exif_read_data($file)['Orientation'] ?? 1);
        $rot = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
        if ($rot && ($r = imagerotate($im, $rot, 0))) { $im = $r; }
    }
    $w = imagesx($im); $h = imagesy($im);
    if (max($w, $h) > IMG_MAX_SIDE) {
        $k = IMG_MAX_SIDE / max($w, $h);
        if ($s = imagescale($im, max(1, (int)round($w * $k)), max(1, (int)round($h * $k)), IMG_BICUBIC)) $im = $s;
    }
    imagepalettetotruecolor($im); imagealphablending($im, false); imagesavealpha($im, true);
    ob_start(); $ok = imagewebp($im, null, IMG_WEBP_QUALITY); $out = (string)ob_get_clean();
    return $ok && $out !== '' ? $out : null;
}

// ---- aktualizácia: po nahratí nových súborov sa pri prvej návšteve sama upraví databáza ----
function maybe_upgrade(): void {
    $c = config();
    if (($c['version'] ?? '') === ORBITA_VERSION) return;
    $lock = @fopen(ORBITA_STORAGE . '/upgrade.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) return; // iný proces už aktualizuje
    try {
        require_once __DIR__ . '/schema.php';
        run_migrations(db());
        $c['version'] = ORBITA_VERSION; $c['upgraded_at'] = date('Y-m-d H:i:s');
        $f = ORBITA_STORAGE . '/config.php';
        write_php_config($f, $c);
        cache_purge();
    } catch (Throwable $e) { error_log('orbita upgrade: ' . $e->getMessage()); }
    finally { flock($lock, LOCK_UN); fclose($lock); }
}

/** Zapíše konfiguráciu atomicky (tmp + rename). Bez LOCK_EX, ktorý na sieťových diskoch (NFS) zlyháva. */
function write_php_config(string $file, array $cfg): void {
    $code = "<?php\nreturn " . var_export($cfg, true) . ";\n"; $tmp = $file . '.tmp';
    $ok = @file_put_contents($tmp, $code) !== false && @rename($tmp, $file);
    if (!$ok) { @unlink($tmp); $ok = @file_put_contents($file, $code) !== false; }
    if (!$ok) { $e = error_get_last(); throw new RuntimeException('Konfiguráciu sa nepodarilo zapísať do ' . $file . ' (' . ($e['message'] ?? 'neznáma chyba') . '). Nastavte priečinku storage/ práva na zápis (chmod 775).'); }
    @chmod($file, 0600);
    if (function_exists('opcache_invalidate')) @opcache_invalidate($file, true);
    $chk = @include $file; if (!is_array($chk)) throw new RuntimeException('Konfigurácia sa zapísala, ale nedá sa načítať: ' . $file);
}

require_once __DIR__ . '/stats.php'; // návštevnosť (hook body_end, trasa o-hit, karta v prehľade)
require_once __DIR__ . '/counter.php'; // globálne počítadlo inštalácií
require_once __DIR__ . '/permalinks.php'; // štruktúra adries (trvalé odkazy)
require_once __DIR__ . '/menus.php'; // menu webu (horné, pätička, mobilné, spodná lišta)
