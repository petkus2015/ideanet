<?php
/**
 * Úvodná stránka. Mnohé hostingy pri otvorení priečinka hľadajú len index.php,
 * preto tento súbor zobrazí aplikáciu (index.html) – netreba písať /index.html.
 */
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache');
readfile(__DIR__ . '/index.html');
