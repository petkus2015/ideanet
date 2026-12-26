<?php /** @var array $b */
$odznak = array_map('trim', explode('|', ak_f($b, 'odznak')));
?>
<section class="sec about <?= e(ak_section_class($b)) ?>" id="<?= e(ak_anchor($b)) ?>">
  <div class="wrap about__grid">
    <?php if (ak_f($b, 'obrazok') !== ''): ?>
      <div class="about__media reveal">
        <img src="<?= e(ak_img(ak_f($b, 'obrazok'))) ?>" alt="" loading="lazy" decoding="async">
        <?php if (($odznak[0] ?? '') !== ''): ?>
          <div class="about__badge"><b><?= e($odznak[0]) ?></b><span><?= e($odznak[1] ?? '') ?></span></div>
        <?php endif; ?>
      </div>
    <?php endif; ?>
    <div class="about__copy reveal">
      <?php if (ak_f($b, 'nadpisik') !== ''): ?><p class="eyebrow"><?= e(ak_f($b, 'nadpisik')) ?></p><?php endif; ?>
      <?php if (ak_f($b, 'nadpis') !== ''): ?><h2><?= e(ak_f($b, 'nadpis')) ?></h2><?php endif; ?>
      <div class="lead"><?= ak_para(ak_f($b, 'text')) ?></div>
      <?php if ($o = ak_rows($b, 'odrazky')): ?>
        <ul class="ticks"><?php foreach ($o as $r): ?><li><?= e(ak_col($r, 0)) ?></li><?php endforeach; ?></ul>
      <?php endif; ?>
      <?php if (ak_f($b, 'citat') !== ''): ?>
        <blockquote class="quote">„<?= e(ak_f($b, 'citat')) ?>“<?php if (ak_f($b, 'citat_autor') !== ''): ?><cite><?= e(ak_f($b, 'citat_autor')) ?></cite><?php endif; ?></blockquote>
      <?php endif; ?>
      <?php if ($t = ak_rows($b, 'tlacidla')): ?>
        <div class="row">
          <?php foreach ($t as $x): ?>
            <a class="btn btn--<?= ak_col($x, 2) === 'obrys' ? 'ghost' : 'primary' ?>" href="<?= e(ak_link(ak_col($x, 1, '#'))) ?>"><?= e(ak_col($x, 0)) ?></a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>
