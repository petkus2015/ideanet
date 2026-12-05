<?php /** @var ?array $report @var string $err */ ?>
<div class="head"><div><div class="kicker">ROZŠÍRENIA</div><h1>Import z WordPressu</h1><p class="muted">Nahrajte ZIP, ktorý vytvoril WordPress plugin „Orbita Export“ (Nástroje → Export do Orbity). Naimportuje články, stránky, kategórie a náhľadové obrázky.</p></div></div>
<?php if ( $err ) : ?><p class="alert alert--bad"><?= e( $err ) ?></p><?php endif; ?>
<?php if ( $report ) : ?>
	<div class="panel">
		<h2>Import dokončený</h2>
		<ul class="reqs">
			<li class="ok"><span>✓</span>Vytvorených: <?= (int) $report['created'] ?> · aktualizovaných: <?= (int) $report['updated'] ?> · preskočených: <?= (int) $report['skipped'] ?></li>
			<li class="ok"><span>✓</span>Obrázkov uložených: <?= (int) $report['images'] ?> · nových kategórií: <?= (int) $report['cats'] ?></li>
			<?php if ( $report['image_fail'] ) : ?><li class="warn"><span>!</span>Obrázkov sa nepodarilo uložiť: <?= (int) $report['image_fail'] ?></li><?php endif; ?>
		</ul>
		<?php if ( $report['lines'] ) : ?><details><summary>Podrobnosti</summary><ul><?php foreach ( array_slice( $report['lines'], 0, 100 ) as $l ) : ?><li><?= e( $l ) ?></li><?php endforeach; ?></ul></details><?php endif; ?>
		<p><a class="btn btn--solid" href="<?= e( url( 'admin/posts' ) ) ?>">Zobraziť články →</a></p>
	</div>
<?php endif; ?>
<form class="panel" method="post" enctype="multipart/form-data">
	<?= Csrf::field() ?>
	<label>Súbor exportu (ZIP)<input type="file" name="export" accept=".zip,application/zip" required></label>
	<p class="muted small">Limit servera na nahrávanie: <?= e( (string) ini_get( 'upload_max_filesize' ) ) ?>.</p>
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
	<div class="actions"><span></span><button class="btn btn--solid" type="submit">Importovať</button></div>
</form>
