<?php /** @var array $b */ $kroky = ak_rows($b, 'kroky'); $subory = ak_rows($b, 'subory'); ?>
<section class="sec ziadost <?= e(ak_section_class($b)) ?>" id="<?= e(ak_anchor($b)) ?>">
  <div class="wrap ziadost__grid">
    <div class="ziadost__copy reveal">
      <?php if (ak_f($b, 'nadpisik') !== ''): ?><p class="eyebrow"><?= e(ak_f($b, 'nadpisik')) ?></p><?php endif; ?>
      <?php if (ak_f($b, 'nadpis') !== ''): ?><h2><?= e(ak_f($b, 'nadpis')) ?></h2><?php endif; ?>
      <div class="lead"><?= ak_para(ak_f($b, 'text')) ?></div>
      <?php if ($kroky): ?>
        <ol class="steps">
          <?php foreach ($kroky as $k): ?><li><b><?= e(ak_col($k, 0)) ?></b><span><?= e(ak_col($k, 1)) ?></span></li><?php endforeach; ?>
        </ol>
      <?php endif; ?>
    </div>
    <?php if ($subory || ak_f($b, 'poznamka') !== ''): ?>
      <div class="ziadost__box reveal">
        <?php if (ak_f($b, 'karta_nadpis') !== ''): ?><h3><?= e(ak_f($b, 'karta_nadpis')) ?></h3><?php endif; ?>
        <?php if ($subory): ?>
          <ul class="docs">
            <?php foreach ($subory as $s): $odkaz = ak_col($s, 2); ?>
              <li>
                <span class="docs__ico" aria-hidden="true"><?= ak_icon('dokument') ?></span>
                <div class="docs__txt"><b><?= e(ak_col($s, 0)) ?></b><span><?= e(ak_col($s, 1)) ?></span></div>
                <a class="btn btn--primary btn--file" href="<?= e($odkaz !== '' ? ak_link($odkaz) : '#') ?>"<?= $odkaz !== '' ? ' download' : '' ?> data-doc="<?= e(ak_col($s, 0)) ?>"><?= ak_icon('stiahnut') ?>Stiahnuť</a>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
        <?php if (ak_f($b, 'poznamka') !== ''): ?><p class="fine"><?= ak_f($b, 'poznamka') ?></p><?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
