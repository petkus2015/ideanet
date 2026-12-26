<?php
/** @var array $b */
$pocet = max(1, min(24, (int)ak_f($b, 'pocet', '8')));
$kat = ak_f($b, 'kategoria');
$sql = "SELECT p.title, p.slug, p.excerpt, p.cover, p.published_at, c.name AS kat
        FROM posts p LEFT JOIN categories c ON c.id = p.category_id
        WHERE p.type='article' AND p.status='published' AND (p.published_at IS NULL OR p.published_at <= ?)";
$args = [now()];
if ($kat !== '') { $sql .= ' AND c.slug = ?'; $args[] = $kat; }
$clanky = rows($sql . ' ORDER BY p.published_at DESC, p.id DESC LIMIT ' . $pocet, $args);
if (!$clanky) return;
?>
<section class="sec clanky <?= e(ak_section_class($b)) ?>" id="<?= e(ak_anchor($b)) ?>">
  <div class="wrap">
    <header class="sec__head sec__head--row reveal">
      <div>
        <?php if (ak_f($b, 'nadpisik') !== ''): ?><p class="eyebrow"><?= e(ak_f($b, 'nadpisik')) ?></p><?php endif; ?>
        <?php if (ak_f($b, 'nadpis') !== ''): ?><h2><?= e(ak_f($b, 'nadpis')) ?></h2><?php endif; ?>
        <?php if (ak_f($b, 'podnadpis') !== ''): ?><p class="sec__sub"><?= e(ak_f($b, 'podnadpis')) ?></p><?php endif; ?>
      </div>
      <div class="slider__ui">
        <button class="slider__arrow" data-posts="prev" aria-label="Predchádzajúce články"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg></button>
        <button class="slider__arrow" data-posts="next" aria-label="Ďalšie články"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5l7 7-7 7"/></svg></button>
      </div>
    </header>

    <div class="posts reveal">
      <ul class="posts__track" data-posts-track tabindex="0" aria-label="Náhľad článkov">
        <?php foreach ($clanky as $c): $meta = trim(($c['kat'] ?? '') . (!empty($c['kat']) && !empty($c['published_at']) ? ' · ' : '') . (!empty($c['published_at']) ? ak_datum((string)$c['published_at']) : '')); ?>
          <li class="post">
            <a class="post__link" href="<?= e(url('clanok/' . $c['slug'])) ?>" aria-label="<?= e($c['title']) ?>">
              <span class="post__media">
                <?php if (!empty($c['cover'])): ?>
                  <img src="<?= e(url('uploads/' . $c['cover'])) ?>" alt="" loading="lazy" decoding="async">
                <?php else: ?>
                  <img src="<?= e(theme_url('assets/img/card-1.svg')) ?>" alt="" loading="lazy" decoding="async">
                <?php endif; ?>
              </span>
              <span class="post__meta"><?= e($meta) ?></span>
              <span class="post__title"><?= e($c['title']) ?></span>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>

    <div class="slider__dots" data-posts-dots role="tablist" aria-label="Posun článkov"></div>
  </div>
</section>
