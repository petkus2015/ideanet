<?php /** @var array $b */ $polozky = ak_rows($b, 'polozky'); ?>
<section class="sec projekty <?= e(ak_section_class($b)) ?>" id="<?= e(ak_anchor($b)) ?>">
  <div class="wrap">
    <?= ak_head($b) ?>
    <?php if ($polozky): ?>
      <div class="projects">
        <?php foreach ($polozky as $p): ?>
          <article class="proj reveal">
            <?php if (ak_col($p, 0) !== ''): ?>
              <div class="proj__media">
                <img src="<?= e(ak_img(ak_col($p, 0))) ?>" alt="" loading="lazy" decoding="async">
                <?php if (ak_col($p, 1) !== ''): ?><span class="tag"><?= e(ak_col($p, 1)) ?></span><?php endif; ?>
              </div>
            <?php endif; ?>
            <div class="proj__body">
              <h3><?= e(ak_col($p, 2)) ?></h3>
              <p><?= e(ak_col($p, 3)) ?></p>
              <?php if (ak_col($p, 4) !== ''): ?>
                <a class="link" href="<?= e(ak_link(ak_col($p, 5, '#'))) ?>"><?= e(ak_col($p, 4)) ?><span aria-hidden="true">→</span></a>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
