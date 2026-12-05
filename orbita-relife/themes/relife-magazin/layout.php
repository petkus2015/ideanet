<?php /** @var string $content @var array $meta @var string $site @var array $pages @var array $cats @var string $head @var string $footer */
$tag     = strtoupper( Settings::get( 'tagline' ) ?: 'Culture. Future. Better Living.' );
$na      = Settings::get( 'rl_news_action' );
$nav     = array_slice( $cats, 0, 6 );
?><!doctype html>
<html lang="sk">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="color-scheme" content="dark">
<meta name="theme-color" content="#131313">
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
<link rel="stylesheet" href="<?= e( Theme::asset( 'fonts/fonts.css' ) ) ?>">
<link rel="stylesheet" href="<?= e( Theme::asset( 'base.css' ) ) ?>">
<link rel="stylesheet" href="<?= e( Theme::asset( 'theme.css' ) ) ?>">
<?php if ( $meta['jsonld'] ) : ?><script type="application/ld+json"><?= str_replace( '</', '<\/', $meta['jsonld'] ) ?></script><?php endif; ?>
<?= $head // phpcs:ignore ?>
</head>
<body>
<?= $body_open ?? '' // phpcs:ignore ?>
<a class="screen-reader-text rl-skip" href="#content">Preskočiť na obsah</a>
<header class="rl-header">
	<div class="rl-wrap rl-header__row">
		<a class="rl-brand" href="<?= e( url( '' ) ) ?>" aria-label="<?= e( $site ) ?>"><span class="rl-brand__mark"><?= e( $site ) ?></span><span class="rl-brand__tag"><?= e( $tag ) ?></span></a>
		<nav class="rl-nav" aria-label="Hlavná navigácia"><?php foreach ( $nav as $c ) : ?><a href="<?= e( url( 'kategoria/' . $c['slug'] ) ) ?>"><?= e( $c['name'] ) ?></a><?php endforeach; ?></nav>
		<div class="rl-header__tools">
			<a class="rl-pill rl-pill--outline rl-hide-sm" href="<?= e( url( 'ulozene' ) ) ?>"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h12v18l-6-4-6 4z"/></svg> Uložené <span class="rl-count js-saved-count">0</span></a>
			<button type="button" class="rl-iconbtn js-search-toggle" aria-expanded="false" aria-controls="rl-search" aria-label="Hľadať"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg></button>
		</div>
	</div>
	<div id="rl-search" class="rl-search" hidden><div class="rl-wrap"><form class="rl-searchform" role="search" method="get" action="<?= e( url( 'hladat' ) ) ?>"><label class="screen-reader-text" for="rl-q">Hľadať</label><input id="rl-q" type="search" name="q" placeholder="Hľadať v článkoch" maxlength="80"><button type="submit">Hľadať</button></form></div></div>
</header>
<main id="content" class="rl-main"><?= $content // phpcs:ignore ?></main>
<footer class="rl-footer">
	<div class="rl-wrap">
		<div class="rl-footer__grid">
			<div>
				<div class="rl-footer__mark"><?= e( $site ) ?></div>
				<div class="rl-brand__tag"><?= e( $tag ) ?></div>
				<p class="rl-footer__text"><?= e( RelifeTheme::t( 'footer_text' ) ) ?></p>
			</div>
			<div id="newsletter" class="rl-newsletter">
				<h2 class="rl-newsletter__title"><?= e( RelifeTheme::t( 'news_title' ) ) ?></h2>
				<p><?= e( RelifeTheme::t( 'news_text' ) ) ?></p>
				<form class="rl-newsletter__form" method="post" action="<?= e( '' !== $na ? $na : '#newsletter' ) ?>">
					<label class="screen-reader-text" for="rl-email">E-mail</label>
					<input id="rl-email" type="email" name="email" required placeholder="Tvoja e-mailová adresa" autocomplete="email">
					<button type="submit">Odoberať</button>
				</form>
			</div>
			<nav aria-label="Pätička">
				<h2 class="rl-footer__h">Rubriky</h2>
				<ul class="rl-footer__list"><?php foreach ( $cats as $c ) : ?><li><a href="<?= e( url( 'kategoria/' . $c['slug'] ) ) ?>"><?= e( $c['name'] ) ?></a></li><?php endforeach; ?></ul>
				<?php if ( $pages ) : ?><h2 class="rl-footer__h rl-footer__h--2">Informácie</h2><ul class="rl-footer__list"><?php foreach ( $pages as $pg ) : ?><li><a href="<?= e( url( $pg['slug'] ) ) ?>"><?= e( $pg['title'] ) ?></a></li><?php endforeach; ?></ul><?php endif; ?>
			</nav>
		</div>
		<div class="rl-footer__legal"><span>© <?= e( gmdate( 'Y' ) ) ?> <?= e( $site ) ?></span><span><a href="<?= e( url( 'rss.xml' ) ) ?>">RSS</a> · Beží na Orbite</span></div>
	</div>
</footer>
<nav class="rl-bottomnav" aria-label="Rýchla navigácia">
	<a href="<?= e( url( '' ) ) ?>">Domov</a><a href="<?= e( url( 'hladat' ) ) ?>">Hľadať</a><a href="<?= e( url( 'ulozene' ) ) ?>">Uložené <span class="rl-count js-saved-count">0</span></a><a href="#newsletter">Newsletter</a>
</nav>
<script src="<?= e( Theme::asset( 'theme.js' ) ) ?>" defer></script>
<?= $footer // phpcs:ignore ?>
</body>
</html>
