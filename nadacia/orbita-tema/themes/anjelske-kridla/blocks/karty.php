<?php /** @var array $b */ $polozky = ak_rows($b, 'polozky'); ?>
<section class="sec pomoc <?= e(ak_section_class($b)) ?>" id="<?= e(ak_anchor($b)) ?>">
  <div class="wrap">
    <?= ak_head($b) ?>
    <?php if ($polozky): ?>
      <div class="cards">
        <?php foreach ($polozky as $p): ?>
          <article class="card reveal">
            <?php if (ak_col($p, 0) !== ''): ?><span class="card__ico" aria-hidden="true"><?= ak_icon(ak_col($p, 0)) ?></span><?php endif; ?>
            <h3><?= e(ak_col($p, 1)) ?></h3>
            <p><?= e(ak_col($p, 2)) ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
