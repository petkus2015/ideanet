<?php /** @var array $themes @var string $active */ ?>
<div class="head"><div><div class="kicker">SYSTÉM</div><h1>Témy</h1><p class="muted">Téma určuje vzhľad webu. Novú nainštalujete nahraním ZIPu (alebo rozbalením do priečinka <code>themes/</code> cez FTP).</p></div></div>
<div class="plugins">
	<?php foreach ( $themes as $t ) : $on = $t['slug'] === $active; ?>
		<div class="plugin<?= $on ? ' is-on' : '' ?>">
			<div class="plugin__head"><div><b><?= e( $t['name'] ) ?></b><small class="muted"><?= $t['version'] ? 'v' . e( $t['version'] ) . ' · ' : '' ?><code><?= e( $t['slug'] ) ?></code></small></div>
				<?php if ( $on ) : ?><span class="tag">AKTÍVNA</span><?php endif; ?></div>
			<p><?= e( $t['description'] ) ?></p>
			<div class="actions" style="justify-content:flex-start;gap:8px">
				<?php if ( ! $on ) : ?>
					<form method="post"><?= Csrf::field() ?><input type="hidden" name="do" value="activate"><input type="hidden" name="slug" value="<?= e( $t['slug'] ) ?>"><button class="btn btn--solid btn--sm" type="submit">Aktivovať</button></form>
					<?php if ( 'orbita' !== $t['slug'] ) : ?><form method="post" data-confirm="Naozaj odstrániť tému <?= e( $t['name'] ) ?>?"><?= Csrf::field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="slug" value="<?= e( $t['slug'] ) ?>"><button class="btn btn--sm" type="submit">Odstrániť</button></form><?php endif; ?>
				<?php endif; ?>
				<a class="btn btn--sm" href="<?= e( url( '' ) ) ?>" target="_blank" rel="noopener">Zobraziť web ↗</a>
			</div>
		</div>
	<?php endforeach; ?>
</div>
<form class="panel" method="post" enctype="multipart/form-data"><?= Csrf::field() ?><input type="hidden" name="do" value="upload">
	<div class="panel__head"><h2>Nainštalovať tému</h2></div>
	<label>Súbor ZIP s témou<input type="file" name="pkg" accept=".zip,application/zip" required></label>
	<label class="check"><input type="checkbox" name="replace" value="1"> Prepísať existujúcu tému s rovnakým názvom (aktualizácia)</label>
	<p class="muted small">Téma obsahuje PHP kód a beží s plnými právami webu. Inštalujte len témy, ktorým dôverujete. Limit nahrávania servera: <?= e( (string) ini_get( 'upload_max_filesize' ) ) ?>.</p>
	<button class="btn btn--solid" type="submit">Nahrať a nainštalovať</button>
</form>
