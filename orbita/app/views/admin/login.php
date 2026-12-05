<?php /** @var string $err @var string $stage @var string $site */ ?><!doctype html>
<html lang="sk">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Prihlásenie – Orbita</title>
<link rel="stylesheet" href="<?= e( url( 'assets/admin.css' ) ) ?>?v=<?= e( ORBITA_VERSION ) ?>">
</head>
<body class="login">
<main class="login__box">
	<div class="brand"><svg width="40" height="40" viewBox="0 0 34 34" fill="none" aria-hidden="true"><circle cx="17" cy="17" r="5" fill="currentColor"/><ellipse cx="17" cy="17" rx="15" ry="6" transform="rotate(-28 17 17)" stroke="currentColor" stroke-opacity=".55"/><circle cx="29" cy="10" r="2" fill="#3CFFD0"/></svg><div><b>ORBITA</b><small>CMS</small></div></div>
	<h1><?= 'code' === $stage ? 'Overenie' : 'Prihlásenie' ?></h1>
	<p class="muted"><?= 'code' === $stage ? 'Zadajte 6-ciferný kód z overovacej aplikácie.' : 'Administrácia webu ' . e( $site ) ?></p>
	<?php if ( $err ) : ?><div class="alert alert--bad" role="alert"><?= e( $err ) ?></div><?php endif; ?>
	<form method="post" action="<?= e( url( 'admin/login' ) ) ?>" autocomplete="on">
		<?= Csrf::field() ?>
		<?php if ( 'code' === $stage ) : ?>
			<label>Kód<input name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" maxlength="7" autofocus required></label>
			<button class="btn btn--solid btn--block" type="submit">Overiť</button>
		<?php else : ?>
			<label>E-mail<input type="email" name="email" autocomplete="username" autofocus required></label>
			<label>Heslo<input type="password" name="pass" autocomplete="current-password" required></label>
			<button class="btn btn--solid btn--block" type="submit">Prihlásiť sa</button>
		<?php endif; ?>
	</form>
	<p class="muted small"><a href="<?= e( url( '' ) ) ?>">← Späť na web</a></p>
</main>
<script src="<?= e( url( 'assets/pw.js' ) ) ?>?v=<?= e( ORBITA_VERSION ) ?>" defer></script>
</body>
</html>
