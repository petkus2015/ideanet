<?php
/** @var array $post */
$p = $post;
$kat = !empty($p['category_id']) ? row('SELECT name, slug FROM categories WHERE id=?', [$p['category_id']]) : null;
$stitky = array_column(rows('SELECT tag FROM tags WHERE post_id=? ORDER BY tag', [$p['id']]), 'tag');
ob_start(); ?>
<article class="clanok">
  <div class="wrap">
    <header class="clanok__hlavicka">
      <p class="clanok__meta">
        <a href="<?= e(url('')) ?>">Úvod</a>
        <?php if ($kat): ?><span aria-hidden="true">·</span><a href="<?= e(url('kategoria/' . $kat['slug'])) ?>"><?= e($kat['name']) ?></a><?php endif; ?>
        <?php if (!empty($p['published_at'])): ?><span aria-hidden="true">·</span><time datetime="<?= e(substr((string)$p['published_at'], 0, 10)) ?>"><?= e(ak_datum((string)$p['published_at'])) ?></time><?php endif; ?>
        <?php if (!empty($p['an'])): ?><span aria-hidden="true">·</span><span><?= e($p['an']) ?></span><?php endif; ?>
      </p>
      <h1><?= e($p['title']) ?></h1>
    </header>

    <?php if (!empty($p['cover'])): ?>
      <figure class="clanok__cover"><img src="<?= e(url('uploads/' . $p['cover'])) ?>" alt="" decoding="async"></figure>
    <?php endif; ?>

    <div class="clanok__telo">
      <?php if (!empty($p['excerpt'])): ?><p class="clanok__perex"><?= e($p['excerpt']) ?></p><?php endif; ?>
      <?= $p['body'] ?>
    </div>

    <?php if ($stitky): ?>
      <div class="clanok__stitky"><?php foreach ($stitky as $t): ?><span class="stitok"><?= e($t) ?></span><?php endforeach; ?></div>
    <?php endif; ?>

    <p class="clanok__spat"><a class="btn btn--ghost" href="<?= e(url('')) ?>">← Späť na úvod</a></p>
  </div>
</article>
<?php
front_layout($p['title'], ob_get_clean(), (string)($p['excerpt'] ?: mb_substr(trim(strip_tags((string)$p['body'])), 0, 155)));
