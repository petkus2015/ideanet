<?php
/** @var string|int $step */
$p     = $post ?? array();
$steps = array( 1 => 'Požiadavky', 2 => 'Databáza', 3 => 'Správca a web', 4 => 'Hotovo' );
$cur   = is_int( $step ) ? $step : 0;
$drv   = $p['driver'] ?? ( extension_loaded( 'pdo_sqlite' ) ? 'sqlite' : 'mysql' );
?><!doctype html>
<html lang="sk">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Orbita – inštalácia</title>
<link rel="stylesheet" href="<?= e( url( 'assets/admin.css' ) ) ?>?v=<?= e( ORBITA_VERSION ) ?>">
</head>
<body class="install">
<div class="inst">
	<aside class="inst__side">
		<div class="brand"><svg width="34" height="34" viewBox="0 0 34 34" fill="none" aria-hidden="true"><circle cx="17" cy="17" r="5" fill="currentColor"/><ellipse cx="17" cy="17" rx="15" ry="6" transform="rotate(-28 17 17)" stroke="currentColor" stroke-opacity=".55"/><circle cx="29" cy="10" r="2" fill="#3CFFD0"/></svg><div><b>ORBITA</b><small>CMS</small></div></div>
		<h1>Štart za<br>pár minút.</h1>
		<p>Orbita si pri inštalácii sama vytvorí databázu, tabuľky aj kľúče. Nepotrebujete phpMyAdmin.</p>
		<?php if ( $cur ) : ?>
		<ol class="steps">
			<?php foreach ( $steps as $n => $label ) : ?>
				<li class="<?= $n < $cur ? 'done' : ( $n === $cur ? 'cur' : '' ) ?>"><span><?= $n < $cur ? '✓' : (int) $n ?></span><?= e( $label ) ?></li>
			<?php endforeach; ?>
		</ol>
		<?php endif; ?>
		<svg class="orbits" width="560" height="560" viewBox="0 0 560 560" fill="none" aria-hidden="true"><ellipse cx="280" cy="280" rx="270" ry="96" transform="rotate(-24 280 280)" stroke="#fff" stroke-opacity=".14"/><ellipse cx="280" cy="280" rx="205" ry="70" transform="rotate(-24 280 280)" stroke="#fff" stroke-opacity=".10"/><ellipse cx="280" cy="280" rx="140" ry="46" transform="rotate(-24 280 280)" stroke="#fff" stroke-opacity=".07"/><circle cx="280" cy="280" r="64" fill="#0d141c" stroke="#fff" stroke-opacity=".26"/><circle cx="70" cy="350" r="5" fill="#fff"/><circle cx="470" cy="170" r="4" fill="#3CFFD0"/></svg>
	</aside>
	<main class="inst__main">
<?php if ( 'locked' === $step ) : ?>
		<h2>Inštalácia je zamknutá</h2>
		<p class="muted">Orbita je už nainštalovaná. Z bezpečnostných dôvodov sa inštalátor nedá spustiť znova. Ak chcete inštalovať odznova, zmažte súbor <code>storage/installed.lock</code> a <code>storage/config.php</code>.</p>
		<p><a class="btn btn--solid" href="<?= e( url( 'admin' ) ) ?>">Prejsť do administrácie</a></p>

<?php elseif ( 1 === $step ) : ?>
		<div class="kicker">KROK 1 Z 4</div>
		<h2>Požiadavky servera</h2>
		<ul class="reqs">
			<?php foreach ( $reqs as $r ) : ?>
				<li class="<?= $r[1] ? 'ok' : ( $r[2] ? 'bad' : 'warn' ) ?>"><span><?= $r[1] ? '✓' : ( $r[2] ? '✕' : '!' ) ?></span><?= e( $r[0] ) ?></li>
			<?php endforeach; ?>
		</ul>
		<ul class="reqs"><li class="warn" id="rewrite-test" data-url="<?= e( url( 'orbita-rewrite-test' ) ) ?>"><span>…</span>Presmerovanie adries sa overuje</li></ul>
		<p class="muted small" id="rewrite-help" hidden>Presmerovanie adries nefunguje. Na Apache zapnite <code>mod_rewrite</code> a povoľte <code>AllowOverride All</code> (alebo kontaktujte hosting). Skontrolujte, či sa nahral súbor <code>.htaccess</code>. Je skrytý a nahrať sa nemusel: na Macu ho vo Finderi zobrazíte skratkou Cmd+Shift+. a ak ho nemáte, premenujte <code>htaccess.txt</code> na <code>.htaccess</code>. Bez presmerovania nebudú fungovať adresy ako /admin. Pri nginx pozri README.txt.</p>
		<?php if ( ! $ok ) : ?>
			<p class="alert alert--bad">Niektoré povinné požiadavky nie sú splnené. Opravte ich (napr. práva zápisu na priečinky storage/ a uploads/ na 755) a obnovte stránku.</p>
		<?php endif; ?>
		<script src="<?= e( url( 'assets/install.js' ) ) ?>?v=<?= e( ORBITA_VERSION ) ?>"></script>
		<div class="actions"><span></span><a class="btn btn--solid<?= $ok ? '' : ' is-disabled' ?>" href="<?= $ok ? e( url( 'index.php/install?krok=2' ) ) : '#' ?>">Pokračovať →</a></div>

<?php elseif ( 2 === $step ) : ?>
		<div class="kicker">KROK 2 Z 4</div>
		<h2>Databáza</h2>
		<?php if ( $error ) : ?><p class="alert alert--bad"><?= e( $error ) ?></p><?php endif; ?>
		<form method="post" action="<?= e( url( 'index.php/install?krok=2' ) ) ?>" autocomplete="off">
			<?= Csrf::field() ?>
			<fieldset class="choices">
				<legend class="sr">Typ databázy</legend>
				<label class="choice"><input type="radio" name="driver" value="sqlite" <?= 'sqlite' === $drv ? 'checked' : '' ?> <?= extension_loaded( 'pdo_sqlite' ) ? '' : 'disabled' ?>><span><b>SQLite</b> <i class="tag">ODPORÚČANÉ</i><small>Jeden súbor, nulové nastavovanie. Orbita ho vytvorí automaticky v priečinku storage/db.</small></span></label>
				<label class="choice"><input type="radio" name="driver" value="mysql" <?= 'mysql' === $drv ? 'checked' : '' ?> <?= extension_loaded( 'pdo_mysql' ) ? '' : 'disabled' ?>><span><b>MariaDB / MySQL</b><small>Pre väčšie prevádzky. Zadajte údaje z hostingu.</small></span></label>
			</fieldset>
			<div class="mysql-fields" id="mysql-fields">
				<div class="row"><label>Server<input name="host" value="<?= e( $p['host'] ?? 'localhost' ) ?>"></label><label>Port<input name="port" value="<?= e( $p['port'] ?? '3306' ) ?>"></label></div>
				<div class="row"><label>Názov databázy<input name="name" value="<?= e( $p['name'] ?? 'orbita' ) ?>"></label><label>Používateľ<input name="user" value="<?= e( $p['user'] ?? '' ) ?>"></label></div>
				<label>Heslo<input type="password" name="pass" autocomplete="new-password"></label>
				<label class="check"><input type="checkbox" name="create_db" value="1" checked> Vytvoriť databázu, ak neexistuje (vyžaduje oprávnenie CREATE)</label>
			</div>
			<div class="actions"><a class="btn" href="<?= e( url( 'index.php/install' ) ) ?>">← Späť</a><button class="btn btn--solid" type="submit">Overiť a pokračovať →</button></div>
		</form>
		<script src="<?= e( url( 'assets/install.js' ) ) ?>?v=<?= e( ORBITA_VERSION ) ?>"></script>

<?php elseif ( 3 === $step ) : ?>
		<div class="kicker">KROK 3 Z 4</div>
		<h2>Správca a web</h2>
		<?php if ( $error ) : ?><p class="alert alert--bad"><?= e( $error ) ?></p><?php endif; ?>
		<form method="post" action="<?= e( url( 'index.php/install?krok=3' ) ) ?>" autocomplete="off">
			<?= Csrf::field() ?>
			<label>Názov webu<input name="site_name" value="<?= e( $p['site_name'] ?? '' ) ?>" required placeholder="napr. RELIFE"></label>
			<div class="row"><label>Vaše meno<input name="admin_name" value="<?= e( $p['admin_name'] ?? '' ) ?>" required></label><label>E-mail (prihlasovacie meno)<input type="email" name="admin_email" value="<?= e( $p['admin_email'] ?? '' ) ?>" required></label></div>
			<div class="row"><label>Heslo (min. 10 znakov)<input type="password" name="admin_pass" minlength="10" required autocomplete="new-password"></label><label>Heslo znova<input type="password" name="admin_pass2" minlength="10" required autocomplete="new-password"></label></div>
			<label class="check"><input type="checkbox" name="no_stats" value="1"> Neodosielať anonymnú štatistiku inštalácie <small class="muted">(inak sa raz denne odošle len náhodné ID, verzia Orbity a PHP; žiadna doména ani e-mail)</small></label>
			<p class="muted small">Orbita vytvorí tabuľky, ukážkový článok a stránku, zapíše konfiguráciu mimo verejných súborov a inštalátor zamkne.</p>
			<div class="actions"><a class="btn" href="<?= e( url( 'index.php/install?krok=2' ) ) ?>">← Späť</a><button class="btn btn--solid" type="submit">Nainštalovať Orbitu</button></div>
		</form>

<?php elseif ( 4 === $step ) : ?>
		<div class="kicker">KROK 4 Z 4</div>
		<h2>Orbita je nainštalovaná</h2>
		<ul class="reqs">
			<li class="ok"><span>✓</span>Databáza a tabuľky sú vytvorené</li>
			<li class="ok"><span>✓</span>Účet správcu je pripravený</li>
			<li class="ok"><span>✓</span>Konfigurácia je uložená mimo verejných súborov a inštalátor je zamknutý</li>
		</ul>
		<p class="muted">Odporúčame teraz v administrácii zapnúť dvojfázové overenie (Profil) a z FTP môžete zmazať súbor <code>README.txt</code>.</p>
		<div class="actions"><a class="btn" href="<?= e( url( '' ) ) ?>">Zobraziť web</a><a class="btn btn--solid" href="<?= e( url( 'admin' ) ) ?>">Prihlásiť sa do administrácie →</a></div>
<?php endif; ?>
	</main>
</div>
<script src="<?= e( url( 'assets/pw.js' ) ) ?>?v=<?= e( ORBITA_VERSION ) ?>" defer></script>
</body>
</html>
