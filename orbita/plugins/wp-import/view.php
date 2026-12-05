<?php /** @var int $chunk @var array $ftp @var string $csrf @var string $api @var string $limit */ ?>
<div class="head"><div><div class="kicker">ROZŠÍRENIA</div><h1>Import z WordPressu</h1><p class="muted">Nahrajte ZIP, ktorý vytvoril WordPress plugin „Orbita Export“ (Nástroje → Export do Orbity). Naimportuje články, stránky, kategórie a náhľadové obrázky. Súbor sa nahráva po kúskoch, takže limit hostingu (<?= e( $limit ) ?>) nevadí.</p></div></div>
<div id="wpi" data-api="<?= e( $api ) ?>" data-csrf="<?= e( $csrf ) ?>" data-chunk="<?= (int) $chunk ?>">
	<form class="panel" id="wpi-form">
		<label>Súbor exportu (ZIP)<input type="file" id="wpi-file" accept=".zip,application/zip"></label>
		<?php if ( $ftp ) : ?>
			<label>…alebo súbor nahraný cez FTP do <code>storage/import/</code>
				<select id="wpi-ftp"><option value="">– nevybrané –</option><?php foreach ( $ftp as $f ) : ?><option value="<?= e( $f['name'] ) ?>"><?= e( $f['name'] ) ?> (<?= e( number_format( $f['size'] / 1048576, 1, ',', ' ' ) ) ?> MB)</option><?php endforeach; ?></select></label>
		<?php else : ?><p class="muted small">Veľký export môžete nahrať aj cez FTP do <code>storage/import/</code> a vybrať ho tu.</p><?php endif; ?>
		<fieldset class="choices">
			<legend>Stav importovaných článkov</legend>
			<label class="choice"><input type="radio" name="status" value="keep" checked><span><b>Ponechať ako vo WordPresse</b><small>Publikované ostanú publikované, ostatné sa uložia ako koncept.</small></span></label>
			<label class="choice"><input type="radio" name="status" value="draft"><span><b>Všetko ako koncept</b><small>Najprv skontrolujete, potom publikujete.</small></span></label>
		</fieldset>
		<fieldset class="choices">
			<legend>Ak článok s rovnakou adresou už existuje</legend>
			<label class="choice"><input type="radio" name="existing" value="skip" checked><span><b>Preskočiť</b><small>Bezpečné, nič sa neprepíše.</small></span></label>
			<label class="choice"><input type="radio" name="existing" value="update"><span><b>Aktualizovať</b><small>Prepíše text, kategóriu a obrázok existujúceho článku.</small></span></label>
		</fieldset>
		<div class="actions"><span></span><button class="btn btn--solid" type="submit" id="wpi-go">Spustiť import</button></div>
	</form>
	<div class="panel" id="wpi-run" hidden>
		<h2 id="wpi-title">Príprava…</h2>
		<div class="wpi-bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" id="wpi-bar"><span id="wpi-fill"></span></div>
		<p class="muted" id="wpi-text" aria-live="polite"></p>
		<p class="alert alert--bad" id="wpi-err" hidden role="alert"></p>
		<ul class="wpi-log" id="wpi-log"></ul>
		<p id="wpi-done" hidden><a class="btn btn--solid" href="<?= e( url( 'admin/posts' ) ) ?>">Zobraziť články →</a> <button class="btn" type="button" id="wpi-again">Importovať ďalší súbor</button></p>
	</div>
</div>
<style>
.wpi-bar{height:12px;border-radius:999px;background:rgba(255,255,255,.1);overflow:hidden;margin:14px 0}
.wpi-bar span{display:block;height:100%;width:0;background:#3CFFD0;border-radius:999px;transition:width .25s ease}
.wpi-log{list-style:none;margin:0;padding:0;max-height:320px;overflow:auto;font:13px/1.7 ui-monospace,SFMono-Regular,Menlo,monospace;color:var(--muted,#8794A3)}
.wpi-log li{border-top:1px solid rgba(255,255,255,.06);padding:2px 0}
@media (prefers-reduced-motion:reduce){.wpi-bar span{transition:none}}
</style>
<noscript><p class="alert alert--bad">Import vyžaduje zapnutý JavaScript.</p></noscript>
<script src="<?= e( url( 'plugins/wp-import/import.js' ) ) ?>?v=<?= e( ORBITA_VERSION ) ?>" defer></script>
