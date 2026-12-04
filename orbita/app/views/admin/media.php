<?php /** @var array $items */ ?>
<div class="head"><div><div class="kicker">OBSAH</div><h1>Médiá</h1></div></div>
<div class="panel">
	<form method="post" enctype="multipart/form-data" class="uploadbar"><?= Csrf::field() ?>
		<label class="dropzone">Vyberte obrázok (JPG, PNG, WebP, GIF, do 8 MB)<input type="file" name="file" accept="image/jpeg,image/png,image/webp,image/gif" required></label>
		<button class="btn btn--solid" type="submit">Nahrať</button>
	</form>
	<p class="muted small">Obrázky sa overia, zmenšia na najviac 1920 px, očistia od metaúdajov a ak server vie, vytvorí sa aj WebP verzia.</p>
</div>
<div class="gallery">
	<?php foreach ( $items as $m ) : ?>
		<figure class="media">
			<a href="<?= e( url( $m['path'] ) ) ?>" target="_blank" rel="noopener"><img src="<?= e( url( $m['path'] ) ) ?>" alt="<?= e( $m['alt'] ) ?>" loading="lazy" width="<?= (int) $m['width'] ?>" height="<?= (int) $m['height'] ?>"></a>
			<figcaption>
				<code class="muted small"><?= e( url( $m['path'] ) ) ?></code>
				<small class="muted"><?= (int) $m['width'] ?> × <?= (int) $m['height'] ?> · <?= e( number_format( $m['size'] / 1024, 0, ',', ' ' ) ) ?> kB</small>
				<form method="post" class="alt"><?= Csrf::field() ?><input type="hidden" name="alt_id" value="<?= (int) $m['id'] ?>"><input name="alt" value="<?= e( $m['alt'] ) ?>" placeholder="Alternatívny text" aria-label="Alternatívny text"><button class="btn btn--sm" type="submit">Uložiť</button></form>
				<form method="post" data-confirm="Zmazať tento obrázok?"><?= Csrf::field() ?><input type="hidden" name="delete" value="<?= (int) $m['id'] ?>"><button class="link-danger" type="submit">Zmazať</button></form>
			</figcaption>
		</figure>
	<?php endforeach; ?>
	<?php if ( ! $items ) : ?><p class="muted">Zatiaľ žiadne obrázky.</p><?php endif; ?>
</div>
