<?php
declare(strict_types=1);
// Sprístupní administrácii súbory aktívnej témy: functions.php (funkcie šablón)
// a admin.php (stránka „Vzhľad webu“ so skladaním blokov).
// Jadro Orbity načítava z témy len layout.php, preto to robí tento plugin.
// Pozor: pluginy sa načítavajú skôr než src/packages.php, preto sa aktívna téma
// číta priamo z nastavení, nie cez active_theme().

$akTema = (string)setting('theme', '');
if (preg_match('/^[a-z0-9][a-z0-9_-]{1,40}$/', $akTema)) {
    foreach (['functions.php', 'admin.php'] as $akSubor) {
        $akCesta = ORBITA_ROOT . '/themes/' . $akTema . '/' . $akSubor;
        if (is_file($akCesta)) require_once $akCesta;
    }
}
unset($akTema, $akSubor, $akCesta);
