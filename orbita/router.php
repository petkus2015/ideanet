<?php
// Pre vstavaný server PHP:  php -S localhost:8080 -t orbita orbita/router.php
$p = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($p !== '/' && is_file(__DIR__ . $p) && !preg_match('~^/(src|storage|plugins/[^/]+/plugin\.php)~', $p) && !str_ends_with($p, '.php')) return false;
if ($p === '/install.php') { require __DIR__ . '/install.php'; return true; }
$_SERVER['SCRIPT_NAME'] = '/index.php';
require __DIR__ . '/index.php';
