<?php
/** @var string $title @var string $active @var array $u @var string $content @var array $flash */
$nav = array(
	array( 'OBSAH', array(
		array( 'overview', 'Prehľad', 'admin', 'M3 12 L12 4 L21 12 M5 10 V20 H19 V10', '' ),
		array( 'posts', 'Články', 'admin/posts', 'M6 3 H15 L19 7 V21 H6 Z M14 3 V8 H19 M9 13 H16 M9 17 H16', 'content' ),
		array( 'pages', 'Stránky', 'admin/posts?type=page', 'M4 5 H20 V19 H4 Z M4 9 H20 M8 13 H12', 'content' ),
		array( 'media', 'Médiá', 'admin/media', 'M3 5 H21 V19 H3 Z M3 16 L9 10 L14 15 L17 12 L21 16', 'media' ),
		array( 'categories', 'Kategórie', 'admin/categories', 'M4 4 H11 V11 H4 Z M13 4 H20 V11 H13 Z M4 13 H11 V20 H4 Z M13 13 H20 V20 H13 Z', 'categories' ),
	) ),
	array( 'SYSTÉM', array(
		array( 'themes', 'Témy', 'admin/themes', 'M12 3 A9 9 0 1 0 12 21 C13.5 21 14 20 13.5 19 C13 18 13.5 17 15 17 H17 A4 4 0 0 0 21 13 C21 7.5 17 3 12 3 Z M7.5 12 H7.6 M10 8 H10.1 M14 8 H14.1', 'settings' ),
		array( 'plugins', 'Pluginy', 'admin/plugins', 'M9 3 V7 M15 3 V7 M6 7 H18 V12 A6 6 0 0 1 6 12 Z M12 18 V21', 'plugins' ),
		array( 'users', 'Používatelia', 'admin/users', 'M9 11 A4 4 0 1 0 9 3 A4 4 0 0 0 9 11 Z M2 21 C2 16.5 5 14 9 14 C13 14 16 16.5 16 21', 'users' ),
		array( 'settings', 'Nastavenia', 'admin/settings', 'M12 15 A3 3 0 1 0 12 9 A3 3 0 0 0 12 15 Z M19 12 L21 11 L19 7 L17 8 L15 7 L14.5 5 H9.5 L9 7 L7 8 L5 7 L3 11 L5 12 L3 14 L5 18 L7 17 L9 18 L9.5 20 H14.5 L15 18 L17 17 L19 18 L21 14 Z', 'settings' ),
	) ),
);
foreach ( Admin::pages() as $pslug => $pg ) {
	if ( empty( $nav[2] ) ) {
		$nav[2] = array( 'ROZŠÍRENIA', array() );
	}
	$nav[2][1][] = array( 'p-' . $pslug, $pg[0], 'admin/p/' . $pslug, 'M12 3 V15 M7 10 L12 15 L17 10 M5 20 H19', 'plugins' );
}
$ini = mb_strtoupper( mb_substr( (string) $u['name'], 0, 1 ) . ( mb_substr( (string) strstr( (string) $u['name'], ' ' ), 1, 1 ) ?: '' ) );
?><!doctype html>
<html lang="sk">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?= e( $title ) ?> – Orbita</title>
<link rel="stylesheet" href="<?= e( url( 'assets/admin.css' ) ) ?>?v=<?= e( ORBITA_VERSION ) ?>">
</head>
<body class="admin">
<div class="shell">
	<nav class="side" aria-label="Hlavné menu">
		<a class="brand" href="<?= e( url( 'admin' ) ) ?>"><svg width="34" height="34" viewBox="0 0 34 34" fill="none" aria-hidden="true"><circle cx="17" cy="17" r="5" fill="currentColor"/><ellipse cx="17" cy="17" rx="15" ry="6" transform="rotate(-28 17 17)" stroke="currentColor" stroke-opacity=".55"/><circle cx="29" cy="10" r="2" fill="#3CFFD0"/></svg><div><b>ORBITA</b><small>CMS</small></div></a>
		<?php foreach ( $nav as $group ) : ?>
			<div class="side__label"><?= e( $group[0] ) ?></div>
			<?php foreach ( $group[1] as $it ) : if ( $it[4] && ! Auth::can( $it[4] ) ) { continue; } ?>
				<a class="side__item<?= $active === $it[0] ? ' is-active' : '' ?>" href="<?= e( url( $it[2] ) ) ?>"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= e( $it[3] ) ?>"/></svg><?= e( $it[1] ) ?></a>
			<?php endforeach; ?>
		<?php endforeach; ?>
		<div class="side__foot">
			<div class="kicker">VERZIA</div>
			<div>Orbita <?= e( ORBITA_VERSION ) ?> · PHP <?= e( PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION ) ?></div>
			<div class="muted small">Databáza: <?= 'mysql' === Db::$driver ? 'MariaDB / MySQL' : 'SQLite' ?></div>
		</div>
	</nav>
	<div class="main">
		<header class="top">
			<a class="top__site" href="<?= e( url( '' ) ) ?>" target="_blank" rel="noopener">Zobraziť web ↗</a>
			<span class="spacer"></span>
			<?= Hooks::output( 'admin_top' ) // phpcs:ignore ?>
			<?php if ( Auth::can( 'content' ) ) : ?><a class="btn btn--solid btn--sm" href="<?= e( url( 'admin/posts/new' ) ) ?>">Nový článok +</a><?php endif; ?>
			<a class="avatar" href="<?= e( url( 'admin/profile' ) ) ?>" title="Profil: <?= e( $u['name'] ) ?>"><?= e( $ini ) ?></a>
			<form method="post" action="<?= e( url( 'admin/logout' ) ) ?>"><?= Csrf::field() ?><button class="btn btn--sm" type="submit">Odhlásiť</button></form>
		</header>
		<div class="page">
			<?php foreach ( $flash as $f ) : ?><div class="alert alert--<?= 'ok' === $f[0] ? 'ok' : 'bad' ?>" role="status"><?= e( $f[1] ) ?></div><?php endforeach; ?>
			<?= $content // phpcs:ignore ?>
		</div>
	</div>
</div>
<script src="<?= e( url( 'assets/pw.js' ) ) ?>?v=<?= e( ORBITA_VERSION ) ?>" defer></script>
<script src="<?= e( url( 'assets/admin.js' ) ) ?>?v=<?= e( ORBITA_VERSION ) ?>" defer></script>
</body>
</html>
