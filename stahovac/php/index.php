<?php
/**
 * Úvodná stránka. Mnohé hostingy pri otvorení priečinka hľadajú len index.php,
 * preto tento súbor zobrazí aplikáciu (app.html) s bezpečnostnými hlavičkami.
 */
declare(strict_types=1);
require __DIR__ . '/common.php';
security_headers();
header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data: blob:; "
    . "media-src 'self' blob:; connect-src 'self'; worker-src 'self' blob:; manifest-src 'self'; object-src 'none'; "
    . "base-uri 'none'; form-action 'none'; frame-ancestors 'none'");
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache');
readfile(__DIR__ . '/app.html');
