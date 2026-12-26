<?php
/** Úvodná stránka: vykreslí bloky v poradí, v akom sú uložené. */
$pocty = []; $out = '';
foreach (ak_blocks() as $b) {
    if (empty($b['on'])) continue;
    $typ = preg_replace('/[^a-z0-9-]/', '', (string)($b['typ'] ?? ''));
    $f = theme_dir() . '/blocks/' . $typ . '.php';
    if ($typ === '' || !is_file($f)) continue;
    $pocty[$typ] = ($pocty[$typ] ?? 0) + 1;
    $b['poradie'] = $pocty[$typ];
    ob_start(); include $f; $out .= ob_get_clean();
}
front_layout(setting('site_name', 'Orbita'), $out, setting('tagline'));
