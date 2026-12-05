<?php /** @var string $content @var array $meta @var string $site @var array $pages @var array $cats @var string $head @var string $footer */ ?><!doctype html>
<html lang="sk">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e( $meta['title'] ) ?></title>
<meta name="description" content="<?= e( $meta['desc'] ) ?>">
<link rel="canonical" href="<?= e( $meta['canonical'] ) ?>">
<link rel="alternate" type="application/rss+xml" title="<?= e( $site ) ?>" href="<?= e( url( 'rss.xml' ) ) ?>">
<meta property="og:title" content="<?= e( $meta['title'] ) ?>">
<meta property="og:description" content="<?= e( $meta['desc'] ) ?>">
<meta property="og:type" content="<?= e( $meta['type'] ) ?>">
<meta property="og:url" content="<?= e( $meta['canonical'] ) ?>">
<meta property="og:site_name" content="<?= e( $site ) ?>">
<?php if ( $meta['image'] ) : ?><meta property="og:image" content="<?= e( $meta['image'] ) ?>"><meta name="twitter:card" content="summary_large_image"><?php endif; ?>
<link rel="stylesheet" href="<?= e( Theme::asset( 'theme.css' ) ) ?>">
<?php if ( $meta['jsonld'] ) : ?><script type="application/ld+json"><?= str_replace( '</', '<\/', $meta['jsonld'] ) ?></script><?php endif; ?>
<?= $head // phpcs:ignore ?>
</head>
<body>
<?= $body_open ?? '' // phpcs:ignore ?>
<header class="site-head">
	<div class="wrap bar">
		<a class="logo" href="<?= e( url( '' ) ) ?>"><?= e( $site ) ?></a>
		<nav aria-label="Menu"><?php foreach ( array_slice( $pages, 0, 6 ) as $pg ) : ?><a href="<?= e( url( $pg['slug'] ) ) ?>"><?= e( $pg['title'] ) ?></a><?php endforeach; ?></nav>
		<form class="find" role="search" method="get" action="<?= e( url( 'hladat' ) ) ?>"><input type="search" name="q" placeholder="Hľadať" aria-label="Hľadať" maxlength="80"></form>
	</div>
</header>
<main class="wrap"><?= $content // phpcs:ignore ?></main>
<footer class="site-foot">
	<div class="wrap">
		<?php if ( $cats ) : ?><nav class="cats" aria-label="Kategórie"><?php foreach ( $cats as $c ) : ?><a href="<?= e( url( 'kategoria/' . $c['slug'] ) ) ?>"><?= e( $c['name'] ) ?></a><?php endforeach; ?></nav><?php endif; ?>
		<p>© <?= e( gmdate( 'Y' ) ) ?> <?= e( $site ) ?> · <a href="<?= e( url( 'rss.xml' ) ) ?>">RSS</a> · Beží na Orbite</p>
	</div>
</footer>
<?= $footer // phpcs:ignore ?>
</body>
</html>
