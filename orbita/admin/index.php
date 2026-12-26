<?php
// Vstup do administrácie: /admin/ funguje aj na hostingu bez prepisovania adries (mod_rewrite).
// Podstránky (/admin/articles …) vyžadujú prepisovanie podľa .htaccess (Apache) alebo konfigurácie nginx z README.
$_SERVER['SCRIPT_NAME'] = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/admin/index.php'))), '/') . '/index.php';
require dirname(__DIR__) . '/index.php';
