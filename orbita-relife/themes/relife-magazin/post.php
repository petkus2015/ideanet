<?php /** @var array $p @var string $html @var ?array $img */
$w   = $img ? Media::webp( $img['path'] ) : '';
$col = RelifeTheme::color( $p['cat_slug'] ?? null );
$url = abs_url( $p['slug'] );
$tt  = rawurlencode( (string) $p['title'] );
$uu  = rawurlencode( $url );
?>
<article class="rl-article">
	<header class="rl-wrap rl-article__head">
		<?php if ( $p['cat_name'] ) : ?><a class="rl-tag" style="background:<?= e( $col ) ?>;color:<?= e( RelifeTheme::ink( $col ) ) ?>" href="<?= e( url( 'kategoria/' . $p['cat_slug'] ) ) ?>"><?= e( $p['cat_name'] ) ?></a><?php endif; ?>
		<h1 class="rl-article__title"><?= e( $p['title'] ) ?></h1>
		<?php if ( '' !== $p['answer'] ) : ?><?php endif; ?>
		<p class="rl-muted rl-article__meta"><?= e( fmt_date( $p['published_at'] ?? $p['created_at'] ) ) ?><?= $p['author_name'] ? ' · ' . e( $p['author_name'] ) : '' ?><?= Hooks::output( 'post_meta', $p ) ?></p>
	</header>
	<?php if ( $img ) : ?><figure class="rl-wrap rl-article__hero"><picture><?php if ( $w ) : ?><source srcset="<?= e( url( $w ) ) ?>" type="image/webp"><?php endif; ?><img src="<?= e( url( $img['path'] ) ) ?>" alt="<?= e( $img['alt'] ) ?>" width="<?= (int) $img['width'] ?>" height="<?= (int) $img['height'] ?>" fetchpriority="high" decoding="async"></picture></figure><?php endif; ?>
	<div class="rl-wrap rl-article__cols">
		<div class="rl-article__main">
			<?php if ( '' !== $p['answer'] ) : ?><aside class="rl-answer"><div class="rl-kicker">ODPOVEĎ V SKRATKE</div><p><?= e( $p['answer'] ) ?></p></aside><?php endif; ?>
			<div class="rl-content"><?= $html // phpcs:ignore ?></div>
			<?php
			$icons = array(
				'Facebook' => array( 'https://www.facebook.com/sharer/sharer.php?u=' . $uu, '<path d="M14 8h3V4h-3a4 4 0 0 0-4 4v3H7v4h3v6h4v-6h3l1-4h-4V8z"/>' ),
				'X'        => array( 'https://twitter.com/intent/tweet?url=' . $uu . '&text=' . $tt, '<path d="M4 4l16 16M20 4L4 20"/>' ),
				'WhatsApp' => array( 'https://wa.me/?text=' . $tt . '%20' . $uu, '<path d="M4 20l1.3-4.2A8 8 0 1 1 8.3 18.8L4 20z"/><path d="M9 9c0 3 3 6 6 6l1-1.5-2-1-1 .8c-.8-.4-1.5-1.1-1.9-1.9l.8-1-1-2L9 9z"/>' ),
				'LinkedIn' => array( 'https://www.linkedin.com/sharing/share-offsite/?url=' . $uu, '<rect x="4" y="9" width="3.5" height="11"/><circle cx="5.8" cy="5.5" r="1.8"/><path d="M11 20V9h3.4v1.6c.7-1.2 2-1.9 3.6-1.9 2.6 0 4 1.7 4 4.6V20h-3.5v-6c0-1.4-.6-2.2-1.8-2.2s-2.2.9-2.2 2.4V20H11z"/>' ),
				'E-mail'   => array( 'mailto:?subject=' . $tt . '&body=' . $uu, '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>' ),
			);
			?>
			<div class="rl-share js-sharebox" data-url="<?= e( $url ) ?>" data-title="<?= e( $p['title'] ) ?>">
				<span class="rl-share__label">Zdieľaj článok</span>
				<div class="rl-share__btns">
					<button type="button" class="rl-share__btn js-share-native" hidden><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 15V3M7.5 7.5L12 3l4.5 4.5"/><path d="M5 12v7a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-7"/></svg><span>Zdieľať</span></button>
					<?php foreach ( $icons as $name => $ic ) : ?>
						<a class="rl-share__btn" href="<?= e( $ic[0] ) ?>" <?= 'E-mail' === $name ? '' : 'target="_blank" rel="noopener noreferrer"' ?> aria-label="Zdieľať na <?= e( $name ) ?>"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $ic[1] // phpcs:ignore ?></svg><span><?= e( $name ) ?></span></a>
					<?php endforeach; ?>
					<button type="button" class="rl-share__btn js-share-copy" data-done="Skopírované"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/></svg><span class="js-share-copy-t">Kopírovať odkaz</span></button>
					<?= RelifeTheme::save_button( $p + array( 'img' => $img['path'] ?? '' ), 'rl-save--inline' ) // phpcs:ignore ?>
				</div>
			</div>
		</div>
		<?php
		$rel = array();
		if ( $p['category_id'] ) {
			foreach ( Posts::published( 5, 0, (int) $p['category_id'] ) as $r ) {
				if ( (int) $r['id'] !== (int) $p['id'] && count( $rel ) < 4 ) {
					$rel[] = $r;
				}
			}
		}
		if ( $rel ) : ?>
		<aside class="rl-article__side"><h2 class="rl-kicker">ĎALEJ V RUBRIKE</h2><div class="rl-list"><?php foreach ( $rel as $r ) { echo RelifeTheme::item( $r ); } ?></div></aside>
		<?php endif; ?>
	</div>
</article>
