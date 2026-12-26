<?php
/** @var array $b */
$fotky = [];
foreach (ak_rows($b, 'vlastne') as $r) if (ak_col($r, 0) !== '') $fotky[] = [ak_col($r, 0), ak_col($r, 1)];
if (!$fotky) {
    $pocet = max(1, min(48, (int)ak_f($b, 'pocet', '10')));
    foreach (rows("SELECT filename, alt, original FROM media WHERE mime LIKE 'image/%' ORDER BY id DESC LIMIT " . $pocet) as $m)
        $fotky[] = [$m['filename'], $m['alt'] !== '' ? $m['alt'] : pathinfo((string)$m['original'], PATHINFO_FILENAME)];
}
if (!$fotky) return;
$span = [0 => 'w2', 3 => 'h2', 6 => 'w2'];
?>
<section class="sec galeria <?= e(ak_section_class($b)) ?>" id="<?= e(ak_anchor($b)) ?>">
  <div class="wrap">
    <?= ak_head($b) ?>
    <div class="gal" data-gal>
      <?php foreach ($fotky as $i => [$src, $popis]): ?>
        <figure class="gal__item<?= isset($span[$i]) ? ' gal__item--' . $span[$i] : '' ?>" data-i="<?= $i ?>" tabindex="0" role="button" aria-label="Zväčšiť: <?= e($popis) ?>">
          <img src="<?= e(ak_img($src)) ?>" alt="<?= e($popis) ?>" loading="lazy" decoding="async">
          <figcaption><?= e($popis) ?></figcaption>
        </figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>
