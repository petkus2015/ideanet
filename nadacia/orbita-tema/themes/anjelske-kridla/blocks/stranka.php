<?php
/** @var array $b  Obsah stránky z redakčného systému (upravuje sa v Stránkach). */
$id = (int)ak_f($b, 'stranka');
$p  = $id ? row("SELECT * FROM posts WHERE id=? AND type='page' AND status='published'", [$id]) : null;
if (!$p) return;
$nadpis = ak_f($b, 'nadpis') !== '' ? ak_f($b, 'nadpis') : (string)$p['title'];
$hlava = ak_f($b, 'skryt_nadpis') === '1' ? [] : ['nadpisik' => ak_f($b, 'nadpisik'), 'nadpis' => $nadpis];
?>
<section class="sec <?= e(ak_section_class($b)) ?>" id="<?= e(ak_anchor($b)) ?>">
  <div class="wrap">
    <?= $hlava ? ak_head(['typ' => 'stranka', 'data' => $hlava]) : '' ?>
    <div class="volny reveal"><?= $p['body'] ?></div>
  </div>
</section>
