<?php /** @var array $s @var bool $on @var array $ttls @var int $ttl @var string $ex @var int $browser @var bool $minify @var string $csrf */ ?>
<div class="head"><div><div class="kicker">ROZŠÍRENIA</div><h1>Starcache</h1><p class="muted">Rýchla statická cache: návštevníkom sa servíruje hotové HTML bez dotazov do databázy. Pri uložení obsahu sa cache vyčistí sama.</p></div></div>
<section class="cards">
	<div class="card"><div class="kicker">STAV</div><div class="num <?= $on ? '' : 'warn' ?>" style="font-size:28px"><?= $on ? 'Zapnutá' : 'Vypnutá' ?></div></div>
	<div class="card"><div class="kicker">ULOŽENÉ STRÁNKY</div><div class="num"><?= (int) $s['files'] ?></div></div>
	<div class="card"><div class="kicker">VEĽKOSŤ</div><div class="num" style="font-size:28px"><?= e( number_format( $s['size'] / 1024, 0, ',', ' ' ) ) ?> <small>kB</small></div></div>
	<div class="card"><div class="kicker">NAJSTARŠIA</div><div class="num" style="font-size:22px"><?= $s['oldest'] ? e( fmt_date( gmdate( 'Y-m-d H:i:s', $s['oldest'] ), 'j. n. H:i' ) ) : '–' ?></div></div>
</section>
<div class="two">
	<form method="post" class="panel" autocomplete="off"><?= $csrf // phpcs:ignore ?><input type="hidden" name="do" value="save">
		<div class="panel__head"><h2>Nastavenia</h2></div>
		<label class="check"><input type="checkbox" name="on" value="1" <?= $on ? 'checked' : '' ?>> Statická cache zapnutá</label>
		<label>Platnosť stránky v cache<select name="ttl"><?php foreach ( $ttls as $k => $n ) : ?><option value="<?= (int) $k ?>" <?= (int) $k === (int) $ttl ? 'selected' : '' ?>><?= e( $n ) ?></option><?php endforeach; ?></select></label>
		<label>Vylúčiť z cache <small class="muted">(jedna adresa na riadok; predpona alebo s hviezdičkou, napr. /ulozene alebo /anketa*)</small><textarea name="exclude" rows="4" class="mono"><?= e( $ex ) ?></textarea></label>
		<label>Cache v prehliadači (sekundy) <small class="muted">(0 = nenastavovať; napr. 300 zrýchli opakované návštevy)</small><input type="number" name="browser" min="0" max="86400" value="<?= (int) $browser ?>"></label>
		<label class="check"><input type="checkbox" name="minify" value="1" <?= $minify ? 'checked' : '' ?>> Zmenšiť HTML pri ukladaní do cache (odstráni komentáre a medzery medzi značkami)</label>
		<button class="btn btn--solid" type="submit">Uložiť a vyčistiť cache</button>
	</form>
	<div class="stack">
		<div class="panel"><div class="panel__head"><h2>Akcie</h2></div>
			<form method="post"><?= $csrf // phpcs:ignore ?><input type="hidden" name="do" value="purge"><button class="btn btn--solid" type="submit">Vyčistiť celú cache</button></form>
			<p class="muted small">Zahriatie načíta úvod, rubriky a posledných 60 článkov, aby boli hneď v cache.</p>
			<form method="post"><?= $csrf // phpcs:ignore ?><input type="hidden" name="do" value="warm"><button class="btn" type="submit">Zahriať cache</button></form>
			<hr style="border:0;border-top:1px solid rgba(255,255,255,.1);margin:16px 0">
			<form method="post"><?= $csrf // phpcs:ignore ?><input type="hidden" name="do" value="purge_url"><label>Vyčistiť jednu stránku (adresa)<input name="path" placeholder="/nazov-clanku"></label><button class="btn" type="submit">Odstrániť z cache</button></form>
		</div>
		<div class="panel"><div class="panel__head"><h2>Poznámky</h2></div>
			<p class="muted small">Cache sa nepoužije pre prihlásených správcov, požiadavky POST ani vylúčené adresy. Ak hosting používa vlastnú vrstvu cache (napr. Starcache na WordPresse alebo CDN), vyčistite ju zvlášť po väčšej zmene.</p></div>
	</div>
</div>
