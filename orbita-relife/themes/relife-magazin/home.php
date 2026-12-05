<?php /** @var array $posts @var int $pg @var int $pages @var string $base @var string $site */
$heading = $heading ?? '';
$search  = $search ?? null;
if ( '' !== $heading || null !== $search ) : // rubrika / hľadanie
	?>
<section class="rl-wrap rl-hero"><div class="rl-kicker"><?= null !== $search ? 'HĽADANIE' : 'RUBRIKA' ?></div><h1 class="rl-pagetitle"><?= e( $heading ) ?></h1>
<?php if ( null !== $search ) : ?><form class="rl-searchbox" role="search" method="get" action="<?= e( url( 'hladat' ) ) ?>"><input type="search" name="q" value="<?= e( $search ) ?>" placeholder="Hľadať v článkoch" aria-label="Hľadať" maxlength="80" autofocus><button type="submit">Hľadať</button></form><?php endif; ?></section>
<div class="rl-wrap">
<?php if ( ! $posts ) : ?><p class="rl-muted"><?= null !== $search && '' !== $search ? 'Nič sme nenašli.' : ( null !== $search ? '' : 'Zatiaľ tu nie sú žiadne články.' ) ?></p><?php endif; ?>
<div class="rl-grid rl-grid--4"><?php foreach ( $posts as $p ) { echo RelifeTheme::card( $p ); } ?></div>
<?php if ( $pages > 1 ) : $sep = str_contains( $base, '?' ) ? '&' : '?'; ?>
	<nav class="rl-pager" aria-label="Stránkovanie">
		<?php if ( $pg > 1 ) : ?><a class="rl-pill rl-pill--outline" href="<?= e( $base . ( $pg - 1 > 1 ? $sep . 'strana=' . ( $pg - 1 ) : '' ) ) ?>">‹ Novšie</a><?php endif; ?>
		<span class="rl-muted"><?= (int) $pg ?> / <?= (int) $pages ?></span>
		<?php if ( $pg < $pages ) : ?><a class="rl-pill rl-pill--outline" href="<?= e( $base . $sep . 'strana=' . ( $pg + 1 ) ) ?>">Staršie ›</a><?php endif; ?>
	</nav>
<?php endif; ?></div>
<?php
	return;
endif;

// ----- Úvodná stránka -----
$all   = Posts::published( 24, 0 );
if ( ! $all ) : ?>
<section class="rl-wrap rl-hero"><div class="rl-kicker">VITAJ</div><h1 class="rl-pagetitle"><?= e( $site ) ?></h1><p class="rl-muted">Zatiaľ tu nie sú žiadne články.</p></section>
<?php return; endif;
$hero  = array_shift( $all );
$quick = array_splice( $all, 0, 4 );
$today = array_splice( $all, 0, 8 );
$hcol  = RelifeTheme::color( $hero['cat_slug'] ?? null );
$cats  = array_values( array_filter( Categories::all(), static fn( $c ) => (int) $c['n'] > 0 ) );
$pil   = array();
foreach ( RelifeTheme::pillars() as $s ) {
	$c = Categories::by_slug( $s );
	if ( $c ) {
		$pil[] = $c;
	}
}
$guides = Db::all( "SELECT p.*, c.slug AS cat_slug, c.name AS cat_name FROM posts p LEFT JOIN categories c ON c.id = p.category_id WHERE p.type = 'post' AND p.status = 'published' ORDER BY p.views DESC, p.id DESC LIMIT 4" );
?>
<section class="rl-hero">
	<div class="rl-wrap rl-hero__grid">
		<a class="rl-herocard" href="<?= e( url( $hero['slug'] ) ) ?>">
			<span class="rl-herocard__bg" style="background:<?= e( $hcol ) ?>">
				<?php if ( ! empty( $hero['img'] ) ) : $hw = Media::webp( $hero['img'] ); ?><picture><?php if ( $hw ) : ?><source srcset="<?= e( url( $hw ) ) ?>" type="image/webp"><?php endif; ?><img src="<?= e( url( $hero['img'] ) ) ?>" alt="" fetchpriority="high" decoding="async"></picture><?php else : ?><span class="rl-herocard__big" aria-hidden="true"><?= e( mb_strtoupper( mb_substr( (string) ( $hero['cat_name'] ?? $site ), 0, 2 ) ) ) ?></span><?php endif; ?>
				<span class="rl-badge"><?= e( RelifeTheme::t( 'hero_badge' ) ) ?></span>
			</span>
			<span class="rl-herocard__body">
				<h1 class="rl-herocard__title"><?= e( $hero['title'] ) ?></h1>
				<span class="rl-herocard__meta"><?php if ( $hero['cat_name'] ) : ?><b style="color:<?= e( $hcol ) ?>"><?= e( $hero['cat_name'] ) ?></b><?php endif; ?><span><?= (int) Posts::reading_minutes( (string) $hero["body"] ) ?> min čítania</span></span>
				<span class="rl-herocard__dek"><?= e( '' !== (string) $hero['answer'] ? (string) $hero['answer'] : Markdown::plain( (string) $hero['body'], 170 ) ) ?></span>
			</span>
		</a>
		<?= RelifeTheme::sidecard() // phpcs:ignore ?>
	</div>
</section>

<?php if ( $quick ) : ?>
<section class="rl-wrap rl-block">
	<div class="rl-sechead"><h2 class="rl-sechead__title rl-accent"><?= e( RelifeTheme::t( 'quick_title' ) ) ?></h2><span class="rl-muted"><?= e( RelifeTheme::t( 'quick_note' ) ) ?></span></div>
	<div class="rl-grid rl-grid--4"><?php foreach ( $quick as $p ) { echo RelifeTheme::card( $p ); } ?></div>
</section>
<?php endif; ?>

<?php if ( $today ) : ?>
<section class="rl-wrap rl-block" id="dnes">
	<div class="rl-sechead"><h2 class="rl-sechead__title js-today-title" data-default="<?= e( RelifeTheme::t( 'today_title' ) ) ?>" data-mood="Pre tvoju náladu"><?= e( RelifeTheme::t( 'today_title' ) ) ?></h2><a class="rl-link" href="<?= e( url( 'hladat?q=' ) ) ?>"><?= e( RelifeTheme::t( 'today_link' ) ) ?></a></div>
	<div class="rl-moodstatus js-mood-status" hidden><span class="js-mood-text"></span><button type="button" class="rl-pill rl-pill--outline js-mood-clear">Zrušiť výber</button></div>
	<div class="rl-grid rl-grid--4 js-today"><?php foreach ( $today as $p ) { echo RelifeTheme::card( $p ); } ?></div>
</section>
<?php endif; ?>

<?php if ( $pil ) : ?>
<section class="rl-wrap rl-block">
	<div class="rl-sechead"><h2 class="rl-sechead__title"><?= e( RelifeTheme::t( 'pillars_title' ) ) ?></h2><span class="rl-muted"><?= e( RelifeTheme::t( 'pillars_note' ) ) ?></span></div>
	<div class="rl-grid rl-grid--3">
		<?php foreach ( $pil as $c ) : $col = RelifeTheme::color( $c['slug'] ); $ps = Posts::published( 3, 0, (int) $c['id'] ); ?>
			<div class="rl-pillar">
				<div class="rl-pillar__bar" style="background:<?= e( $col ) ?>"></div>
				<div class="rl-pillar__head"><h3><?= e( $c['name'] ) ?></h3><a class="rl-link" href="<?= e( url( 'kategoria/' . $c['slug'] ) ) ?>">Všetko →</a></div>
				<?php if ( '' !== (string) $c['description'] ) : ?><p class="rl-muted"><?= e( $c['description'] ) ?></p><?php endif; ?>
				<?php foreach ( array_slice( $ps, 0, 1 ) as $p ) { echo RelifeTheme::card( $p ); } ?>
				<div class="rl-list"><?php foreach ( array_slice( $ps, 1 ) as $p ) { echo RelifeTheme::item( $p ); } ?></div>
			</div>
		<?php endforeach; ?>
	</div>
</section>
<?php endif; ?>

<section class="rl-wrap rl-block">
	<div class="rl-versus rl-versus--solo">
		<div class="rl-versus__cards">
			<?php foreach ( array( 'a', 'b' ) as $w ) : $v = RelifeTheme::versus( $w ); $tg = '' !== $v['url'] ? 'a' : 'div'; ?>
				<<?= $tg // phpcs:ignore ?> class="rl-vs rl-vs--<?= e( $w ) ?>"<?= '' !== $v['url'] ? ' href="' . e( $v['url'] ) . '"' : '' // phpcs:ignore ?>>
					<div class="rl-vs__head"><h3><?= e( $v['title'] ) ?></h3><span class="rl-vs__ic" aria-hidden="true"><?= RelifeTheme::icon( $v['icon'] ) // phpcs:ignore ?></span></div>
					<dl><?php foreach ( $v['rows'] as $r ) : ?><dt><?= e( $r[0] ) ?></dt><dd><?= e( $r[1] ) ?></dd><?php endforeach; ?></dl>
					<?php if ( '' !== $v['url'] ) : ?><span class="rl-vs__go">Otvoriť →</span><?php endif; ?>
				</<?= $tg // phpcs:ignore ?>>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<?php if ( $cats ) : ?>
<section class="rl-wrap rl-block" id="sekcie">
	<h2 class="rl-sechead__title"><?= e( RelifeTheme::t( 'tiles_title' ) ) ?></h2>
	<div class="rl-tiles">
		<?php foreach ( $cats as $c ) : $col = RelifeTheme::color( $c['slug'] ); ?>
			<a class="rl-tile" style="background:<?= e( $col ) ?>;color:<?= e( RelifeTheme::ink( $col ) ) ?>" href="<?= e( url( 'kategoria/' . $c['slug'] ) ) ?>">
				<span class="rl-tile__initial" aria-hidden="true"><?= e( mb_strtoupper( mb_substr( (string) $c['name'], 0, 1 ) ) ) ?></span>
				<span class="rl-tile__name"><?= e( $c['name'] ) ?></span>
				<span class="rl-tile__line"><?= e( '' !== (string) $c['description'] ? (string) $c['description'] : ( (int) $c['n'] . ' ' . ( 1 === (int) $c['n'] ? 'článok' : 'článkov' ) ) ) ?></span>
			</a>
		<?php endforeach; ?>
	</div>
</section>
<?php endif; ?>

<?php if ( count( $cats ) >= 2 ) : ?>
<section class="rl-band rl-band--surface">
	<div class="rl-wrap">
		<h2 class="rl-sechead__title"><?= e( RelifeTheme::t( 'around_title' ) ) ?></h2>
		<div class="rl-grid rl-grid--4">
			<?php foreach ( array_slice( $cats, 0, 4 ) as $c ) : $col = RelifeTheme::color( $c['slug'] ); ?>
				<div class="rl-col">
					<div class="rl-col__head"><span class="rl-dot" style="background:<?= e( $col ) ?>"></span><h3><?= e( $c['name'] ) ?></h3></div>
					<div class="rl-list"><?php foreach ( Posts::published( 3, 0, (int) $c['id'] ) as $p ) { echo RelifeTheme::item( $p ); } ?></div>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
<?php endif; ?>

<section class="rl-band rl-band--black">
	<div class="rl-wrap">
		<h2 class="rl-sechead__title"><?= e( RelifeTheme::t( 'formats_title' ) ) ?></h2>
		<div class="rl-grid rl-grid--3 rl-formats">
			<?php $n = 0; foreach ( RelifeTheme::FORMATS as $f ) : ++$n; ?>
				<div class="rl-format">
					<span class="rl-format__top"><span class="rl-badge rl-badge--accent"><?= e( $f[0] ) ?></span><span class="rl-format__no"><?= e( sprintf( '%02d', $n ) ) ?></span></span>
					<h3><?= e( $f[1] ) ?></h3>
					<p><?= e( $f[2] ) ?></p>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<?php if ( $guides ) : ?>
<section class="rl-wrap rl-block">
	<h2 class="rl-sechead__title"><?= e( RelifeTheme::t( 'guides_title' ) ) ?></h2>
	<div class="rl-grid rl-grid--4">
		<?php foreach ( $guides as $g ) : $col = RelifeTheme::color( $g['cat_slug'] ?? null ); ?>
			<a class="rl-guide" style="background:<?= e( $col ) ?>;color:<?= e( RelifeTheme::ink( $col ) ) ?>" href="<?= e( url( $g['slug'] ) ) ?>">
				<span class="rl-tag rl-tag--dark"><?= e( (string) ( $g['cat_name'] ?? '' ) ) ?></span>
				<span><span class="rl-guide__title"><?= e( $g['title'] ) ?></span><span class="rl-guide__meta"><?= (int) $g['views'] ?> čítaní →</span></span>
			</a>
		<?php endforeach; ?>
	</div>
</section>
<?php endif; ?>
