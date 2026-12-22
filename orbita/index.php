<?php
declare(strict_types=1);
require __DIR__ . '/src/lib.php';
date_default_timezone_set('Europe/Bratislava');
if (!installed()) { header('Location: ' . (base_path() ?: '') . '/install.php'); exit; }
if (function_exists('maybe_upgrade')) maybe_upgrade(); // pri nahrávaní súborov môže opcache chvíľu držať starý lib.php
security_headers(); load_plugins();
$path = trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
$bp = trim(base_path(), '/');
if ($bp !== '' && str_starts_with($path, $bp)) $path = trim(substr($path, strlen($bp)), '/');
if (isset($GLOBALS['orbita_routes'][$path])) { $GLOBALS['orbita_routes'][$path](); exit; } // trasy pluginov bežia bez relácie
start_session();
$seg = $path === '' ? [] : array_map('rawurldecode', explode('/', $path));
if (($seg[0] ?? '') === 'admin') { require __DIR__ . '/src/admin.php'; admin_route($seg); }
else { require __DIR__ . '/src/front.php'; front_route($seg); }
