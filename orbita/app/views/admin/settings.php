<?php /** @var array $s @var bool $cache_on @var array $themes @var string $theme @var bool $sqlite @var int $free */ ?>
<div class="head"><div><div class="kicker">SYSTÉM</div><h1>Nastavenia</h1></div></div>
<div class="two">
	<form method="post" class="panel" autocomplete="off"><?= Csrf::field() ?>
		<div class="panel__head"><h2>Web</h2></div>
		<label>Názov webu<input name="site_name" value="<?= e( $s['site_name'] ?? '' ) ?>" required maxlength="120"></label>
		<label>Slogan<input name="tagline" value="<?= e( $s['tagline'] ?? '' ) ?>" maxlength="200"></label>
		<div class="row"><label>Časová zóna<input name="timezone" list="tzs" value="<?= e( $s['timezone'] ?? 'Europe/Bratislava' ) ?>"><datalist id="tzs"><?php foreach ( array( 'Europe/Bratislava', 'Europe/Prague', 'Europe/Vienna', 'Europe/Budapest', 'Europe/Warsaw', 'Europe/London', 'UTC' ) as $tz ) : ?><option value="<?= e( $tz ) ?>"><?php endforeach; ?></datalist></label>
		<label>Článkov na stranu<input type="number" name="per_page" min="1" max="50" value="<?= e( $s['per_page'] ?? '10' ) ?>"></label></div>
		<label>Vzhľad (téma)<select name="theme"><?php foreach ( $themes as $t ) : ?><option value="<?= e( $t['slug'] ) ?>" <?= $t['slug'] === $theme ? 'selected' : '' ?>><?= e( $t['name'] ) ?><?= $t['description'] ? ' – ' . e( $t['description'] ) : '' ?></option><?php endforeach; ?></select></label>
		<label class="check"><input type="checkbox" name="cache_on" value="1" <?= $cache_on ? 'checked' : '' ?>> Statická cache stránok (výrazne zrýchli web pre návštevníkov)</label>
		<fieldset class="panel__sub"><legend>Štatistika inštalácií</legend>
			<label class="check"><input type="checkbox" name="telemetry" value="1" <?= '0' !== ( $s['telemetry'] ?? '1' ) ? 'checked' : '' ?>> Odosielať anonymnú štatistiku (náhodné ID, verzia Orbity a PHP, typ databázy; raz denne)</label>
			<label>Adresa servera štatistík<input name="stats_url" value="<?= e( $s['stats_url'] ?? '' ) ?>" placeholder="https://stats.example.com/orbita-stats" maxlength="200"></label>
			<div class="row"><label>E-mail, ktorý vidí celkový počet inštalácií<input type="email" name="stats_viewer" value="<?= e( $s['stats_viewer'] ?? '' ) ?>" maxlength="190"></label>
			<label>Kľúč servera <small class="muted">(len pre zobrazenie počtu)</small><input type="password" name="stats_key" autocomplete="new-password" placeholder="<?= ! empty( $s['stats_key'] ) ? '•••••• uložený' : '' ?>"></label></div>
		</fieldset>
		<label>Kód do hlavičky <small class="muted">(napr. meranie návštevnosti; vkladá sa bez úprav)</small><textarea name="head_code" rows="4" class="mono"><?= e( $s['head_code'] ?? '' ) ?></textarea></label>
		<label>Kód pred koniec stránky<textarea name="footer_code" rows="3" class="mono"><?= e( $s['footer_code'] ?? '' ) ?></textarea></label>
		<button class="btn btn--solid" type="submit">Uložiť nastavenia</button>
	</form>
	<div class="stack">
		<div class="panel"><div class="panel__head"><h2>Cache</h2></div>
			<p class="muted">Cache sa vyčistí sama pri uložení obsahu. Ručne ju vyčistíte tu.</p>
			<form method="post"><?= Csrf::field() ?><input type="hidden" name="flush_cache" value="1"><button class="btn" type="submit">Vyčistiť cache</button></form></div>
		<div class="panel"><div class="panel__head"><h2>Záloha a údržba</h2></div>
			<?php if ( $sqlite ) : ?>
				<p class="muted">Databáza je jeden súbor. Stiahnite si zálohu a nahrávky z priečinka <code>uploads/</code> cez FTP.</p>
				<a class="btn" href="<?= e( url( 'admin/backup?t=' . rawurlencode( Csrf::token() ) ) ) ?>">Stiahnuť zálohu databázy</a>
			<?php else : ?>
				<p class="muted">Databázu zálohujte nástrojmi hostingu (export MariaDB). Nahrávky sú v priečinku <code>uploads/</code>.</p>
			<?php endif; ?>
			<?php if ( $free ) : ?><p class="muted small">Voľné miesto na disku: <?= e( number_format( $free / 1073741824, 1, ',', ' ' ) ) ?> GB</p><?php endif; ?>
		</div>
		<div class="panel"><div class="panel__head"><h2>Bezpečnosť</h2></div>
			<ul class="checks"><li class="ok">Heslá: <?= defined( 'PASSWORD_ARGON2ID' ) ? 'Argon2id' : 'bcrypt (Argon2id nie je dostupné)' ?></li><li class="ok">Ochrana formulárov (CSRF) a obmedzenie pokusov o prihlásenie</li><li class="ok">Databázové dotazy len pripravené (PDO)</li><li class="<?= is_https() ? 'ok' : 'warn' ?>">Spojenie: <?= is_https() ? 'HTTPS' : 'HTTP (zapnite HTTPS na hostingu)' ?></li></ul></div>
	</div>
</div>
