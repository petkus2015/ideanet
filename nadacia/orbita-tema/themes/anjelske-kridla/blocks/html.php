<?php /** @var array $b */ if (ak_f($b, 'obsah') === '' && ak_f($b, 'nadpis') === '') return; ?>
<section class="sec <?= e(ak_section_class($b, ak_f($b, 'pozadie') === '1' ? 'sek--svetle' : '')) ?>" id="<?= e(ak_anchor($b)) ?>">
  <div class="wrap">
    <?= ak_head($b) ?>
    <div class="volny reveal"><?= ak_para(ak_f($b, 'obsah')) ?></div>
  </div>
</section>
