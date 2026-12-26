<?php /** @var array $b */ $polozky = ak_rows($b, 'polozky'); if (!$polozky) return; ?>
<section class="sec partneri <?= e(ak_section_class($b)) ?>" id="<?= e(ak_anchor($b)) ?>">
  <div class="wrap">
    <?= ak_head($b) ?>
    <ul class="partneri__grid reveal">
      <?php foreach ($polozky as $p): $nazov = ak_col($p, 0); $logo = ak_col($p, 1); $odkaz = ak_col($p, 2);
        $obsah = $logo !== ''
          ? '<img src="' . e(ak_img($logo)) . '" alt="' . e($nazov) . '" loading="lazy" decoding="async">'
          : '<span class="partner__nazov">' . e($nazov) . '</span>';
      ?>
        <li class="partner"><?= $odkaz !== ''
          ? '<a href="' . e(ak_link($odkaz)) . '" target="_blank" rel="noopener" aria-label="' . e($nazov) . '">' . $obsah . '</a>'
          : $obsah ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
