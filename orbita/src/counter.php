<?php
declare(strict_types=1);
// Globálne počítadlo inštalácií Orbita CMS. Posiela sa len náhodné ID inštalácie a verzia (žiadna adresa webu ani osobné údaje).
const COUNTER_DEFAULT_URL = 'https://ideanet.sk/orbita/count.php';
function counter_url(): string { return (string)(config()['counter_url'] ?? COUNTER_DEFAULT_URL); }
function counter_enabled(): bool { return setting('counter', '0') === '1'; }

function counter_request(array $post = []): ?array {
    $u = counter_url(); $h = (string)parse_url($u, PHP_URL_HOST);
    if (!str_starts_with($u, 'https://') && !in_array($h, ['127.0.0.1', 'localhost'], true)) return null;
    if (!function_exists('curl_init')) return null;
    $ch = curl_init($u);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 2, CURLOPT_TIMEOUT => 4, CURLOPT_FOLLOWLOCATION => false, CURLOPT_USERAGENT => 'OrbitaCMS/' . ORBITA_VERSION, CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS]);
    if ($post) { curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post)); }
    $raw = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    $d = $code === 200 && is_string($raw) ? json_decode($raw, true) : null;
    return is_array($d) && isset($d['installs']) ? $d : null;
}
function counter_id(): string { $id = setting('install_id'); if (!preg_match('/^[a-f0-9]{32}$/', $id)) { $id = bin2hex(random_bytes(16)); set_setting('install_id', $id); } return $id; }
/** Započíta túto inštaláciu (idempotentné). */
function counter_register(): bool {
    $d = counter_request(['id' => counter_id(), 'v' => ORBITA_VERSION]);
    if ($d) { set_setting('counter_sent', '1'); set_setting('counter_total', json_encode(['n' => (int)$d['installs'], 'at' => time()])); return true; }
    return false;
}
/** Odstráni túto inštaláciu z počítadla. */
function counter_forget(): bool { $d = counter_request(['id' => counter_id(), 'forget' => '1']); set_setting('counter_sent', '0'); return (bool)$d; }
/** Celkový počet inštalácií (cache 12 h). */
function counter_total(bool $force = false): ?int {
    $c = json_decode(setting('counter_total', ''), true);
    if (!$force && is_array($c) && time() - (int)($c['at'] ?? 0) < 43200) return (int)$c['n'];
    $d = counter_request();
    if ($d) { set_setting('counter_total', json_encode(['n' => (int)$d['installs'], 'at' => time()])); return (int)$d['installs']; }
    return is_array($c) ? (int)$c['n'] : null;
}
