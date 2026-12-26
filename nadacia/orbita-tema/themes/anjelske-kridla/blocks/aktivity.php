<?php
/** @var array $b  Aktivity: karty sa berú z článkov, chýbajúce doplnia vzorové karty z bloku. */
$pocet = max(1, (int)ak_f($b, 'pocet', '6'));
$kat = trim(ak_f($b, 'kategoria'));
$kde = "p.status='published' AND (p.published_at IS NULL OR p.published_at <= '" . now() . "') AND p.type='article'";
$args = [];
if ($kat !== '') { $kde .= ' AND c.slug=?'; $args[] = $kat; }
$vyber = fn(string $kde, array $args): array => rows("SELECT p.*, (SELECT t.tag FROM tags t WHERE t.post_id=p.id ORDER BY t.id LIMIT 1) AS stitok
    FROM posts p LEFT JOIN categories c ON c.id=p.category_id WHERE $kde ORDER BY p.published_at DESC, p.id DESC LIMIT $pocet", $args);
$clanky = $vyber($kde, $args);
if (!$clanky && $kat !== '') $clanky = $vyber(str_replace(' AND c.slug=?', '', $kde), []);   // v kategórii nič nie je, vezmem najnovšie články

$nahradne = ['card-1.svg', 'card-2.svg', 'card-3.svg', 'gal-02.svg', 'gal-05.svg', 'gal-08.svg'];   // kým články nemajú vlastnú fotku
$karty = [];
foreach ($clanky as $poradie => $c) {
    $karty[] = [
        'obr' => !empty($c['cover']) ? url('uploads/' . $c['cover']) : theme_url('assets/img/' . $nahradne[$poradie % count($nahradne)]),
        'stitok' => (string)($c['stitok'] ?? ''),   // štítok článku; bez štítku je karta bez príznaku
        'nadpis' => (string)$c['title'],
        'text' => (string)($c['excerpt'] ?: mb_substr(trim(strip_tags((string)$c['body'])), 0, 150)),
        'odkaz' => url('clanok/' . $c['slug']),
        'datum' => !empty($c['published_at']) ? ak_datum((string)$c['published_at']) : '',
    ];
}
foreach (ak_f($b, 'zaloha') === '1' ? ak_rows($b, 'vzorove') : [] as $v) {   // doplnenie, len keď je zapnuté
    if (count($karty) >= $pocet) break;
    $karty[] = ['obr' => ak_img(ak_col($v, 0)), 'stitok' => ak_col($v, 1), 'nadpis' => ak_col($v, 2), 'text' => ak_col($v, 3), 'odkaz' => '', 'datum' => ''];
}
if (!$karty) {                                     // v Článkoch zatiaľ nič nie je
    if (!ak_je_stavitel()) return;                 // na webe sa prázdna sekcia nezobrazí
    echo '<section class="sec aktivity ' . e(ak_section_class($b)) . '" id="' . e(ak_anchor($b)) . '"><div class="wrap">' . ak_head($b)
        . '<p class="mut" style="text-align:center">Karty sa berú z Článkov. Zatiaľ tu nie je čo zobraziť — vytvorte článok alebo použite '
        . '<b>Pripravený obsah → Vytvoriť vzorové články</b>.</p></div></section>';
    return;
}
?>
<section class="sec aktivity <?= e(ak_section_class($b)) ?>" id="<?= e(ak_anchor($b)) ?>">
  <div class="wrap">
    <?= ak_head($b) ?>
    <div class="projects">
      <?php foreach ($karty as $k): ?>
        <article class="proj reveal">
          <?php if ($k['obr'] !== ''): ?>
            <div class="proj__media">
              <img src="<?= e($k['obr']) ?>" alt="" loading="lazy" decoding="async">
              <?php if ($k['stitok'] !== ''): ?><span class="tag"><?= e($k['stitok']) ?></span><?php endif; ?>
            </div>
          <?php endif; ?>
          <div class="proj__body">
            <?php if ($k['datum'] !== ''): ?><p class="aktivity__meta"><?= e($k['datum']) ?></p><?php endif; ?>
            <h3><?= $k['odkaz'] !== '' ? '<a href="' . e($k['odkaz']) . '">' . e($k['nadpis']) . '</a>' : e($k['nadpis']) ?></h3>
            <p><?= e($k['text']) ?></p>
            <?php if ($k['odkaz'] !== ''): ?>
              <a class="link" href="<?= e($k['odkaz']) ?>">Čítať ďalej<span aria-hidden="true">→</span></a>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <?php if (ak_f($b, 'tlacidlo') !== ''): ?>
      <div class="aktivity__viac"><a class="btn btn--ghost" href="<?= e(ak_link(ak_f($b, 'odkaz', '/'))) ?>"><?= e(ak_f($b, 'tlacidlo')) ?></a></div>
    <?php endif; ?>
  </div>
</section>
