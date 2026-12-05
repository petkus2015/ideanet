<?php /** @var array $u @var array $stats @var array $recent @var int $dbsize @var ?array $world */
$h    = (int) fmt_date( now(), 'G' );
$greet = $h < 5 || $h >= 22 ? 'Dobrú noc' : ( $h < 11 ? 'Dobré ráno' : ( $h < 18 ? 'Dobrý deň' : 'Dobrý večer' ) );
$first = explode( ' ', (string) $u['name'] )[0];
?>
<section class="hero">
	<div class="kicker">RIADIACE CENTRUM</div>
	<h1><?= e( $greet ) ?>, <?= e( $first ) ?>.</h1>
	<p class="muted"><?= $stats['review'] ? 'Na schválenie čaká ' . (int) $stats['review'] . ' ' . ( 1 === $stats['review'] ? 'článok' : 'článkov' ) . '.' : 'Všetko je pripravené na písanie.' ?></p>
	<svg class="hero__orbit" width="520" height="190" viewBox="0 0 520 190" fill="none" aria-hidden="true"><ellipse cx="320" cy="95" rx="240" ry="58" transform="rotate(-14 320 95)" stroke="#fff" stroke-opacity=".16"/><ellipse cx="320" cy="95" rx="180" ry="40" transform="rotate(-14 320 95)" stroke="#fff" stroke-opacity=".1"/><circle cx="320" cy="95" r="44" fill="#0d141c" stroke="#fff" stroke-opacity=".28"/><circle cx="110" cy="140" r="4" fill="#fff"/><circle cx="500" cy="55" r="3" fill="#3CFFD0"/></svg>
</section>

<section class="cards">
	<div class="card"><div class="kicker">PUBLIKOVANÉ ČLÁNKY</div><div class="num"><?= (int) $stats['posts'] ?></div></div>
	<div class="card"><div class="kicker">KONCEPTY</div><div class="num"><?= (int) $stats['drafts'] ?></div></div>
	<div class="card"><div class="kicker">NA SCHVÁLENIE</div><div class="num <?= $stats['review'] ? 'warn' : '' ?>"><?= (int) $stats['review'] ?></div></div>
	<div class="card"><div class="kicker">MÉDIÁ · POUŽÍVATELIA</div><div class="num"><?= (int) $stats['media'] ?> <small>/ <?= (int) $stats['users'] ?></small></div></div>
</section>

<?php if ( null !== ( $world ?? null ) ) : ?>
<section class="cards">
	<div class="card" style="grid-column:1/-1"><div class="kicker">INŠTALÁCIE ORBITY NA SVETE</div>
	<?php if ( isset( $world['error'] ) ) : ?><p class="muted"><?= e( $world['error'] ) ?></p>
	<?php else : ?><div class="num"><?= (int) $world['total'] ?> <small>spolu · <?= (int) ( $world['active_30d'] ?? 0 ) ?> aktívnych za 30 dní · <?= (int) ( $world['new_7d'] ?? 0 ) ?> nových za 7 dní</small></div>
	<?php if ( ! empty( $world['versions'] ) ) : ?><p class="muted small">Verzie: <?php foreach ( $world['versions'] as $v => $n ) : ?><span class="tag"><?= e( (string) $v ) ?> × <?= (int) $n ?></span> <?php endforeach; ?></p><?php endif; ?>
	<?php endif; ?></div>
</section>
<?php endif; ?>

<section class="two">
	<div class="panel">
		<div class="panel__head"><h2>Nedávne články</h2><a href="<?= e( url( 'admin/posts' ) ) ?>">Všetky →</a></div>
		<?php if ( ! $recent ) : ?><p class="muted">Zatiaľ nič. <a href="<?= e( url( 'admin/posts/new' ) ) ?>">Napíšte prvý článok</a>.</p><?php endif; ?>
		<?php foreach ( $recent as $r ) : ?>
			<a class="row-link" href="<?= e( url( 'admin/posts/' . (int) $r['id'] . '/edit' ) ) ?>"><span><b><?= e( $r['title'] ) ?></b><small><?= e( $r['author_name'] ?? '' ) ?> · <?= e( fmt_date( $r['updated_at'], 'j. n. Y H:i' ) ) ?></small></span><em class="pill pill--<?= e( $r['status'] ) ?>"><?= e( Posts::STATUSES[ $r['status'] ] ?? $r['status'] ) ?></em></a>
		<?php endforeach; ?>
	</div>
	<div class="panel">
		<div class="panel__head"><h2>Systém</h2></div>
		<ul class="facts">
			<li><span>Orbita</span><b><?= e( ORBITA_VERSION ) ?></b></li>
			<li><span>PHP</span><b><?= e( PHP_VERSION ) ?></b></li>
			<li><span>Databáza</span><b><?= 'mysql' === Db::$driver ? 'MariaDB / MySQL' : 'SQLite' . ( $dbsize ? ' · ' . e( number_format( $dbsize / 1048576, 1, ',', ' ' ) ) . ' MB' : '' ) ?></b></li>
			<li><span>Cache stránok</span><b class="<?= Cache::enabled() ? 'ok' : 'warn' ?>"><?= Cache::enabled() ? 'zapnutá' : 'vypnutá' ?></b></li>
			<li><span>Zapisovateľné uploads/</span><b class="<?= is_writable( ORBITA_ROOT . '/uploads' ) ? 'ok' : 'warn' ?>"><?= is_writable( ORBITA_ROOT . '/uploads' ) ? 'áno' : 'nie' ?></b></li>
			<li><span>Dvojfázové overenie (vy)</span><b class="<?= $u['totp_secret'] ? 'ok' : 'warn' ?>"><?= $u['totp_secret'] ? 'zapnuté' : 'vypnuté' ?></b></li>
		</ul>
		<?php if ( ! $u['totp_secret'] ) : ?><a class="btn btn--block" href="<?= e( url( 'admin/profile' ) ) ?>">Zapnúť dvojfázové overenie</a><?php endif; ?>
	</div>
</section>
