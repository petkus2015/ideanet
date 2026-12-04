<?php /** @var array $p @var string $html @var ?array $img */
$w = $img ? Media::webp( $img['path'] ) : '';
?>
<article class="single">
	<header>
		<?php if ( $p['cat_name'] ) : ?><a class="kicker" href="<?= e( url( 'kategoria/' . $p['cat_slug'] ) ) ?>"><?= e( $p['cat_name'] ) ?></a><?php endif; ?>
		<h1><?= e( $p['title'] ) ?></h1>
		<p class="meta muted"><?= e( fmt_date( $p['published_at'] ?? $p['created_at'] ) ) ?><?= $p['author_name'] ? ' · ' . e( $p['author_name'] ) : '' ?><?= Hooks::output( 'post_meta', $p ) ?></p>
	</header>
	<?php if ( $img ) : ?><figure class="hero-img"><picture><?php if ( $w ) : ?><source srcset="<?= e( url( $w ) ) ?>" type="image/webp"><?php endif; ?><img src="<?= e( url( $img['path'] ) ) ?>" alt="<?= e( $img['alt'] ) ?>" width="<?= (int) $img['width'] ?>" height="<?= (int) $img['height'] ?>" fetchpriority="high" decoding="async"></picture></figure><?php endif; ?>
	<?php if ( '' !== $p['answer'] ) : ?><aside class="answer"><b>Odpoveď v skratke</b><p><?= e( $p['answer'] ) ?></p></aside><?php endif; ?>
	<div class="prose"><?= $html // phpcs:ignore ?></div>
</article>
