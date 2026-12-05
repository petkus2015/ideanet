<?php /** @var array $posts @var int $pg @var int $pages @var string $base */
$heading = $heading ?? '';
$search  = $search ?? null;
?>
<?php if ( '' === $heading ) : ?>
<section class="rl-hero"><div class="rl-kicker">NAJNOVŠIE</div><h1 class="rl-pagetitle"><?= e( Settings::get( 'tagline' ) ?: $site ) ?></h1></section>
<?php else : ?>
<section class="rl-hero"><div class="rl-kicker"><?= null !== $search ? 'HĽADANIE' : 'RUBRIKA' ?></div><h1 class="rl-pagetitle"><?= e( $heading ) ?></h1>
<?php if ( null !== $search ) : ?><form class="rl-searchbox" role="search" method="get" action="<?= e( url( 'hladat' ) ) ?>"><input type="search" name="q" value="<?= e( $search ) ?>" placeholder="Hľadať v článkoch" aria-label="Hľadať" maxlength="80" autofocus><button type="submit">Hľadať</button></form><?php endif; ?></section>
<?php endif; ?>
<?php if ( ! $posts ) : ?><p class="rl-muted"><?= null !== $search && '' !== $search ? 'Nič sme nenašli.' : ( null !== $search ? '' : 'Zatiaľ tu nie sú žiadne články.' ) ?></p><?php endif; ?>
<div class="rl-grid">
<?php foreach ( $posts as $p ) :
	$sum = '' !== $p['answer'] ? $p['answer'] : Markdown::plain( (string) $p['body'], 140 );
	$w   = ! empty( $p['img'] ) ? Media::webp( $p['img'] ) : '';
	?>
	<article class="rl-card">
		<a class="rl-card__media" href="<?= e( url( $p['slug'] ) ) ?>" tabindex="-1" aria-hidden="true">
			<?php if ( ! empty( $p['img'] ) ) : ?><picture><?php if ( $w ) : ?><source srcset="<?= e( url( $w ) ) ?>" type="image/webp"><?php endif; ?><img src="<?= e( url( $p['img'] ) ) ?>" alt="" loading="lazy" decoding="async"></picture>
			<?php else : ?><span class="rl-card__initial"><?= e( mb_strtoupper( mb_substr( (string) $p['title'], 0, 1 ) ) ) ?></span><?php endif; ?>
		</a>
		<?php if ( $p['cat_name'] ) : ?><a class="rl-tag" href="<?= e( url( 'kategoria/' . $p['cat_slug'] ) ) ?>"><?= e( $p['cat_name'] ) ?></a><?php endif; ?>
		<h2 class="rl-card__title"><a href="<?= e( url( $p['slug'] ) ) ?>"><?= e( $p['title'] ) ?></a></h2>
		<p class="rl-card__text"><?= e( $sum ) ?></p>
		<span class="rl-muted rl-card__meta"><?= e( fmt_date( $p['published_at'] ) ) ?><?= $p['author_name'] ? ' · ' . e( $p['author_name'] ) : '' ?></span>
	</article>
<?php endforeach; ?>
</div>
<?php if ( $pages > 1 ) :
	$sep = str_contains( $base, '?' ) ? '&' : '?'; ?>
	<nav class="rl-pager" aria-label="Stránkovanie">
		<?php if ( $pg > 1 ) : ?><a class="rl-pill" href="<?= e( $base . ( $pg - 1 > 1 ? $sep . 'strana=' . ( $pg - 1 ) : '' ) ) ?>">‹ Novšie</a><?php endif; ?>
		<span class="rl-muted"><?= (int) $pg ?> / <?= (int) $pages ?></span>
		<?php if ( $pg < $pages ) : ?><a class="rl-pill" href="<?= e( $base . $sep . 'strana=' . ( $pg + 1 ) ) ?>">Staršie ›</a><?php endif; ?>
	</nav>
<?php endif; ?>
