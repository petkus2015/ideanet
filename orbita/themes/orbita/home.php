<?php /** @var array $posts @var int $pg @var int $pages @var string $base */
$heading = $heading ?? '';
$search  = $search ?? null;
?>
<?php if ( '' === $heading ) : ?>
<section class="hero"><h1><?= e( $site ) ?></h1><p><?= e( Settings::get( 'tagline' ) ) ?></p></section>
<?php else : ?>
<section class="hero hero--small"><h1><?= e( $heading ) ?></h1>
<?php if ( null !== $search ) : ?><form class="find find--big" role="search" method="get" action="<?= e( url( 'hladat' ) ) ?>"><input type="search" name="q" value="<?= e( $search ) ?>" placeholder="Hľadať v článkoch" aria-label="Hľadať" maxlength="80" autofocus></form><?php endif; ?></section>
<?php endif; ?>
<?php if ( ! $posts ) : ?><p class="muted empty"><?= null !== $search && '' !== $search ? 'Nič sme nenašli.' : ( null !== $search ? '' : 'Zatiaľ tu nie sú žiadne články.' ) ?></p><?php endif; ?>
<div class="cards">
<?php foreach ( $posts as $p ) :
	$sum = '' !== $p['answer'] ? $p['answer'] : Markdown::plain( (string) $p['body'], 150 );
	?>
	<article class="card">
		<?php if ( ! empty( $p['img'] ) ) : $w = Media::webp( $p['img'] ); ?>
			<a class="card__img" href="<?= e( url( $p['slug'] ) ) ?>" tabindex="-1" aria-hidden="true"><picture><?php if ( $w ) : ?><source srcset="<?= e( url( $w ) ) ?>" type="image/webp"><?php endif; ?><img src="<?= e( url( $p['img'] ) ) ?>" alt="<?= e( $p['img_alt'] ?? '' ) ?>" loading="lazy" decoding="async"></picture></a>
		<?php endif; ?>
		<div class="card__body">
			<?php if ( $p['cat_name'] ) : ?><a class="kicker" href="<?= e( url( 'kategoria/' . $p['cat_slug'] ) ) ?>"><?= e( $p['cat_name'] ) ?></a><?php endif; ?>
			<h2><a href="<?= e( url( $p['slug'] ) ) ?>"><?= e( $p['title'] ) ?></a></h2>
			<p><?= e( $sum ) ?></p>
			<small class="muted"><?= e( fmt_date( $p['published_at'] ) ) ?><?= $p['author_name'] ? ' · ' . e( $p['author_name'] ) : '' ?></small>
		</div>
	</article>
<?php endforeach; ?>
</div>
<?php if ( $pages > 1 ) :
	$sep = str_contains( $base, '?' ) ? '&' : '?'; ?>
	<nav class="pager" aria-label="Stránkovanie">
		<?php if ( $pg > 1 ) : ?><a href="<?= e( $base . ( $pg - 1 > 1 ? $sep . 'strana=' . ( $pg - 1 ) : '' ) ) ?>">‹ Novšie</a><?php endif; ?>
		<span><?= (int) $pg ?> / <?= (int) $pages ?></span>
		<?php if ( $pg < $pages ) : ?><a href="<?= e( $base . $sep . 'strana=' . ( $pg + 1 ) ) ?>">Staršie ›</a><?php endif; ?>
	</nav>
<?php endif; ?>
