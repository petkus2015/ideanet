<?php
/** Úvodná stránka: bloky v poradí, v akom sú uložené v administrácii. */
$pocty = [];
$stavitel = ak_je_stavitel();
$typy = $stavitel ? ak_block_types() : [];
foreach (ak_blocks() as $b) {
    if (empty($b['on']) && !$stavitel) continue;
    $typ = preg_replace('/[^a-z0-9-]/', '', (string)($b['typ'] ?? ''));
    $f = __DIR__ . '/blocks/' . $typ . '.php';
    if ($typ === '' || !is_file($f)) continue;
    $pocty[$typ] = ($pocty[$typ] ?? 0) + 1;
    $b['poradie'] = $pocty[$typ];
    if ($stavitel) {
        echo '<div class="ak-bb' . (empty($b['on']) ? ' ak-bb--off' : '') . '" data-ak-blok="' . e((string)$b['id'])
            . '" data-ak-nazov="' . e((string)($typy[$typ]['nazov'] ?? $typ)) . '">';
    }
    include $f;
    if ($stavitel) echo '</div>';
}
