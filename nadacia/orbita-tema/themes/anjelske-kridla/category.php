<?php
/** Výpis článkov v kategórii. Údaje si zistí z adresy, jadro ich šablóne neposiela. */
$seg  = explode('/', trim((string)($GLOBALS['orbita_path'] ?? ''), '/'));
$kat  = row('SELECT * FROM categories WHERE slug=?', [$seg[1] ?? '']);
$heading = $title = $kat['name'] ?? 'Články';
$page = max(1, (int)($_GET['p'] ?? $_GET['strana'] ?? 1));
$per  = 12;
$where = published_where() . " AND type='article'" . ($kat ? ' AND category_id=?' : '');
$args  = $kat ? [$kat['id']] : [];
$total = (int)val("SELECT COUNT(*) FROM posts WHERE $where", $args);
$list  = rows("SELECT p.*, c.name AS cn FROM posts p LEFT JOIN categories c ON c.id=p.category_id WHERE $where ORDER BY published_at DESC LIMIT $per OFFSET " . (($page - 1) * $per), $args);
?>
<section class="vypis">
  <div class="wrap">
    <header class="sec__head">
      <p class="eyebrow">Články</p>
      <h2><?= e($heading) ?></h2>
    </header>
    <?php if (!$list): ?>
      <p class="lead">Zatiaľ tu nie je žiadny článok.</p>
    <?php else: ?>
      <div class="vypis__mriezka">
        <?php foreach ($list as $c): ?>
          <article class="post">
            <a class="post__link" href="<?= e(url('clanok/' . $c['slug'])) ?>">
              <span class="post__media"><img src="<?= e(!empty($c['cover']) ? url('uploads/' . $c['cover']) : theme_url('assets/img/card-2.svg')) ?>" alt="" loading="lazy" decoding="async"></span>
              <span class="post__meta"><?= e(!empty($c['published_at']) ? ak_datum((string)$c['published_at']) : '') ?></span>
              <span class="post__title"><?= e($c['title']) ?></span>
            </a>
          </article>
        <?php endforeach; ?>
      </div>
      <?php $strany = (int)ceil($total / max(1, $per)); if ($strany > 1): ?>
        <nav class="strankovanie" aria-label="Stránkovanie">
          <?php if ($page > 1): ?><a class="btn btn--ghost" href="?p=<?= $page - 1 ?>">← Novšie</a><?php endif; ?>
          <span class="mono"><?= $page ?> / <?= $strany ?></span>
          <?php if ($page < $strany): ?><a class="btn btn--ghost" href="?p=<?= $page + 1 ?>">Staršie →</a><?php endif; ?>
        </nav>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</section>
