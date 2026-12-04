<?php /** @var array $target @var bool $self @var bool $isme @var string $secret @var string $uri @var array $u */
$act = $self ? 'admin/profile' : 'admin/users/' . (int) $target['id'];
?>
<div class="head"><div><div class="kicker"><?= $self ? 'VÁŠ ÚČET' : 'POUŽÍVATEĽ' ?></div><h1><?= $self ? 'Profil' : e( $target['name'] ) ?></h1></div></div>
<div class="two">
	<div class="panel">
		<div class="panel__head"><h2>Údaje</h2></div>
		<form method="post" action="<?= e( url( $act ) ) ?>" autocomplete="off"><?= Csrf::field() ?><input type="hidden" name="action" value="save">
			<label>Meno<input name="name" value="<?= e( $target['name'] ) ?>" required></label>
			<?php if ( Auth::can( 'users' ) ) : ?>
				<label>E-mail<input type="email" name="email" value="<?= e( $target['email'] ) ?>" required></label>
				<label>Rola<select name="role" <?= $isme ? 'disabled' : '' ?>><?php foreach ( array( 'admin' => 'Správca', 'editor' => 'Editor', 'author' => 'Autor' ) as $k => $l ) : ?><option value="<?= e( $k ) ?>" <?= $target['role'] === $k ? 'selected' : '' ?>><?= e( $l ) ?></option><?php endforeach; ?></select></label>
			<?php else : ?>
				<p class="muted">E-mail: <?= e( $target['email'] ) ?></p>
			<?php endif; ?>
			<label>Nové heslo <small class="muted">(nechajte prázdne, ak ho nemeníte; min. 10 znakov)</small><input type="password" name="pass" minlength="10" autocomplete="new-password"></label>
			<button class="btn btn--solid" type="submit">Uložiť</button>
		</form>
		<?php if ( Auth::can( 'users' ) && ! $isme ) : ?>
		<form method="post" action="<?= e( url( $act ) ) ?>" class="danger" data-confirm="Naozaj zmazať používateľa? Jeho obsah prejde na vás."><?= Csrf::field() ?><input type="hidden" name="action" value="delete"><button class="btn btn--danger btn--sm" type="submit">Zmazať používateľa</button></form>
		<?php endif; ?>
	</div>
	<div class="panel">
		<div class="panel__head"><h2>Dvojfázové overenie (TOTP)</h2></div>
		<?php if ( $target['totp_secret'] ) : ?>
			<p class="ok">● Zapnuté. Pri prihlásení sa vyžaduje kód z aplikácie.</p>
			<form method="post" action="<?= e( url( $act ) ) ?>" data-confirm="Vypnúť dvojfázové overenie?"><?= Csrf::field() ?><input type="hidden" name="action" value="totp_off"><button class="btn btn--sm" type="submit">Vypnúť</button></form>
		<?php elseif ( $isme && $secret ) : ?>
			<p>1. V aplikácii (Google Authenticator, Aegis, 1Password…) pridajte účet ručne a zadajte tento kľúč:</p>
			<p><code class="secret"><?= e( chunk_split( $secret, 4, ' ' ) ) ?></code></p>
			<p class="muted small">Typ: založený na čase (TOTP), 6 číslic, 30 s. Adresa pre aplikácie, ktoré ju vedia otvoriť: <code><?= e( $uri ) ?></code></p>
			<p>2. Zadajte kód z aplikácie na potvrdenie:</p>
			<form method="post" action="<?= e( url( $act ) ) ?>"><?= Csrf::field() ?><input type="hidden" name="action" value="totp_confirm"><label>Kód<input name="code" inputmode="numeric" maxlength="7" required autocomplete="off"></label><button class="btn btn--solid" type="submit">Zapnúť overenie</button></form>
		<?php elseif ( $isme ) : ?>
			<p class="warn">○ Vypnuté. Odporúčame zapnúť, hlavne pre správcov.</p>
			<form method="post" action="<?= e( url( $act ) ) ?>"><?= Csrf::field() ?><input type="hidden" name="action" value="totp_start"><button class="btn btn--solid" type="submit">Nastaviť overenie</button></form>
		<?php else : ?>
			<p class="warn">○ Vypnuté. Overenie si zapína každý používateľ vo svojom profile.</p>
		<?php endif; ?>
	</div>
</div>
