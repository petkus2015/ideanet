<?php
declare(strict_types=1);
require __DIR__ . '/src/lib.php';
date_default_timezone_set('Europe/Bratislava');
$path = trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
$bp = trim(base_path(), '/');
if ($bp !== '' && str_starts_with($path, $bp)) $path = trim(substr($path, strlen($bp)), '/');
$viaIndex = (bool)preg_match('~^index\.php(/|$)~', $path);
$path = trim((string)preg_replace('~^index\.php(/|$)~', '', $path), '/'); // adresy v tvare /index.php/cesta (hosting bez prepisovania)
if ($path === 'rewrite-check') { header('Content-Type: text/plain'); header('Cache-Control: no-store'); exit('orbita-ok'); } // inštalátor ním zisťuje, či fungujú pekné adresy
// Požiadavka na peknú adresu (bez index.php) prišla až sem → prepisovanie adries funguje; automaticky prepnúť odkazy, ak to správca nenastavil ručne.
if (installed() && !$viaIndex && $path !== '' && $path !== 'install.php' && !str_starts_with($path, 'admin') && !str_starts_with($path, (string)(config()['admin_path'] ?? 'admin')) && !empty(config()['index_urls']) && empty(config()['urls_manual']) && ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET') {
    try { $cf = config(); $cf['index_urls'] = false; write_php_config(ORBITA_STORAGE . '/config.php', $cf); foreach (glob(ORBITA_STORAGE . '/cache/*.html') ?: [] as $cf1) @unlink($cf1); foreach (glob(ORBITA_STORAGE . '/starcache/*') ?: [] as $cf2) if (is_file($cf2)) @unlink($cf2); } catch (Throwable $e) {}
}
if (!installed()) { header('Location: ' . (base_path() ?: '') . '/install.php'); exit; }
if (function_exists('maybe_upgrade')) maybe_upgrade(); // pri nahrávaní súborov môže opcache chvíľu držať starý lib.php
$ap = config()['admin_path'] ?? 'admin';
if ($path === $ap || str_starts_with($path, $ap . '/')) $path = 'admin' . substr($path, strlen($ap)); // vlastný názov cesty administrácie
elseif ($ap !== 'admin' && ($path === 'admin' || str_starts_with($path, 'admin/'))) $path = '404-' . $path;
$GLOBALS['orbita_path'] = $path;
security_headers(); load_plugins();
if (isset($GLOBALS['orbita_routes'][$path])) { $GLOBALS['orbita_routes'][$path](); exit; } // trasy pluginov bežia bez relácie
run_hook('boot'); // pluginy (napr. StarCache) sa môžu zachytiť pred spracovaním stránky
$isAdmin = $path === 'admin' || str_starts_with($path, 'admin/');
if ($isAdmin || isset($_COOKIE['orbita'])) start_session(); // anonymní návštevníci verejného webu relaciu (cookie) nedostanú
$seg = $path === '' ? [] : array_map('rawurldecode', explode('/', $path));
if (($seg[0] ?? '') === 'admin') { require __DIR__ . '/src/admin.php'; admin_route($seg); }
else { require __DIR__ . '/src/front.php'; front_route($seg); }
