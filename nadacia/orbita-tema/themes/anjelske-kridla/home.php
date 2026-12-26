<?php
/** Úvodná stránka: bloky v poradí, v akom sú uložené v administrácii. */
$pocty = [];
foreach (ak_blocks() as $b) {
    if (empty($b['on'])) continue;
    $typ = preg_replace('/[^a-z0-9-]/', '', (string)($b['typ'] ?? ''));
    $f = __DIR__ . '/blocks/' . $typ . '.php';
    if ($typ === '' || !is_file($f)) continue;
    $pocty[$typ] = ($pocty[$typ] ?? 0) + 1;
    $b['poradie'] = $pocty[$typ];
    include $f;
}
