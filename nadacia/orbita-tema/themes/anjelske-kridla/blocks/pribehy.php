<?php /** @var array $b */ $polozky = ak_rows($b, 'polozky'); if (!$polozky) return; ?>
<section class="sec pribehy <?= e(ak_section_class($b)) ?>" id="<?= e(ak_anchor($b)) ?>" aria-label="Ohlasy">
  <div class="wrap">
    <?= ak_head($b) ?>
    <div class="quotes">
      <?php foreach ($polozky as $p): ?>
        <figure class="qcard reveal"><blockquote>„<?= e(ak_col($p, 0)) ?>“</blockquote><figcaption><?= e(ak_col($p, 1)) ?></figcaption></figure>
      <?php endforeach; ?>
    </div>
    <?php if (ak_f($b, 'poznamka') !== ''): ?><p class="note reveal"><?= e(ak_f($b, 'poznamka')) ?></p><?php endif; ?>
  </div>
</section>
