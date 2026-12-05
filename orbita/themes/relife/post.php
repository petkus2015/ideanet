<?php /** @var array $p @var string $html @var ?array $img */
$w = $img ? Media::webp( $img['path'] ) : '';
?>
<article class="rl-article">
	<header class="rl-article__head">
		<?php if ( $p['cat_name'] ) : ?><a class="rl-tag" href="<?= e( url( 'kategoria/' . $p['cat_slug'] ) ) ?>"><?= e( $p['cat_name'] ) ?></a><?php endif; ?>
		<h1 class="rl-article__title"><?= e( $p['title'] ) ?></h1>
		<p class="rl-muted rl-article__meta"><?= e( fmt_date( $p['published_at'] ?? $p['created_at'] ) ) ?><?= $p['author_name'] ? ' · ' . e( $p['author_name'] ) : '' ?><?= Hooks::output( 'post_meta', $p ) ?></p>
	</header>
	<?php if ( $img ) : ?><figure class="rl-article__hero"><picture><?php if ( $w ) : ?><source srcset="<?= e( url( $w ) ) ?>" type="image/webp"><?php endif; ?><img src="<?= e( url( $img['path'] ) ) ?>" alt="<?= e( $img['alt'] ) ?>" width="<?= (int) $img['width'] ?>" height="<?= (int) $img['height'] ?>" fetchpriority="high" decoding="async"></picture></figure><?php endif; ?>
	<div class="rl-article__main">
		<?php if ( '' !== $p['answer'] ) : ?><aside class="rl-answer"><div class="rl-kicker">ODPOVEĎ V SKRATKE</div><p><?= e( $p['answer'] ) ?></p></aside><?php endif; ?>
		<div class="rl-prose"><?= $html // phpcs:ignore ?></div>
	</div>
</article>
