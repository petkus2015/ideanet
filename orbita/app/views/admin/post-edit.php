<?php /** @var array $post @var array $cats @var array $images @var string $err @var array $u */
$is_page = 'page' === $post['type'];
$pubval  = ! empty( $post['published_at'] ) && preg_match( '/^\d{4}-\d{2}-\d{2} /', (string) $post['published_at'] ) ? fmt_date( (string) $post['published_at'], 'Y-m-d\TH:i' ) : '';
$sel_img = null;
foreach ( $images as $im ) {
	if ( (int) $im['id'] === (int) ( $post['media_id'] ?? 0 ) ) {
		$sel_img = $im;
	}
}
if ( ! $sel_img && ! empty( $post['media_id'] ) ) {
	$sel_img = Posts::image( (int) $post['media_id'] );
}
?>
<form method="post" class="editor" action="<?= e( url( $post['id'] ? 'admin/posts/' . (int) $post['id'] . '/edit' : 'admin/posts/new' ) ) ?>" data-preview="<?= e( url( 'admin/preview' ) ) ?>" data-upload="<?= e( url( 'admin/media/upload' ) ) ?>" data-csrf="<?= e( Csrf::token() ) ?>">
	<?= Csrf::field() ?>
	<input type="hidden" name="type" value="<?= e( $post['type'] ) ?>">
	<div class="editor__bar">
		<a class="btn btn--sm" href="<?= e( url( 'admin/posts' . ( $is_page ? '?type=page' : '' ) ) ) ?>">← Späť</a>
		<span class="kicker"><?= $is_page ? 'STRÁNKA' : 'ČLÁNOK' ?> · <?= e( mb_strtoupper( Posts::STATUSES[ $post['status'] ] ?? 'Koncept' ) ) ?></span>
		<span class="spacer"></span>
		<?php if ( $post['id'] && 'published' === $post['status'] ) : ?><a class="btn btn--sm" href="<?= e( url( (string) $post['slug'] ) ) ?>" target="_blank" rel="noopener">Zobraziť ↗</a><?php endif; ?>
		<button class="btn btn--solid btn--sm" type="submit"><?= $post['id'] ? 'Uložiť' : 'Vytvoriť' ?></button>
	</div>
	<?php if ( $err ) : ?><div class="alert alert--bad" role="alert"><?= e( $err ) ?></div><?php endif; ?>
	<div class="editor__grid">
		<div class="editor__main">
			<label class="sr" for="f-title">Názov</label>
			<input id="f-title" class="title-input" name="title" value="<?= e( $post['title'] ) ?>" placeholder="Názov" required autofocus>
			<label class="label" for="f-answer">Odpoveď v skratke <small class="muted">(zobrazí sa nad textom, pomáha vyhľadávačom a AI)</small></label>
			<textarea id="f-answer" name="answer" rows="2" maxlength="600"><?= e( $post['answer'] ) ?></textarea>
			<div class="toolbar" role="toolbar" aria-label="Formátovanie">
				<button type="button" data-md="bold" title="Tučné"><b>B</b></button>
				<button type="button" data-md="italic" title="Kurzíva"><i>I</i></button>
				<button type="button" data-md="h2" title="Nadpis">H2</button>
				<button type="button" data-md="h3" title="Podnadpis">H3</button>
				<button type="button" data-md="ul" title="Zoznam">• Zoznam</button>
				<button type="button" data-md="quote" title="Citát">„ Citát</button>
				<button type="button" data-md="link" title="Odkaz">Odkaz</button>
				<label class="btn-file" title="Nahrať obrázok do textu">Obrázok<input type="file" id="f-upload" accept="image/jpeg,image/png,image/webp,image/gif" hidden></label>
				<span class="spacer"></span>
				<button type="button" id="f-preview-toggle">Náhľad</button>
			</div>
			<textarea id="f-body" class="body-input" name="body" rows="22" spellcheck="true" placeholder="Píšte vo formáte Markdown…"><?= e( $post['body'] ) ?></textarea>
			<div id="f-preview" class="preview prose" hidden></div>
			<p class="muted small">Markdown: <code>## nadpis</code>, <code>**tučné**</code>, <code>*kurzíva*</code>, <code>[text](adresa)</code>, <code>![popis](adresa obrázka)</code>, zoznamy s <code>-</code> alebo <code>1.</code>, citát <code>&gt;</code>.</p>
		</div>
		<aside class="editor__side">
			<div class="box"><div class="kicker">PUBLIKOVANIE</div>
				<label>Stav
					<select name="status">
						<?php foreach ( Posts::STATUSES as $k => $lbl ) : if ( 'published' === $k && ! Auth::can( 'publish' ) ) { continue; } ?>
							<option value="<?= e( $k ) ?>" <?= $post['status'] === $k ? 'selected' : '' ?>><?= e( $lbl ) ?></option>
						<?php endforeach; ?>
					</select></label>
				<label>Dátum publikovania <small class="muted">(budúci = naplánované)</small><input type="datetime-local" name="published_at" value="<?= e( $pubval ) ?>"></label>
				<label>Adresa (slug)<input name="slug" value="<?= e( $post['slug'] ) ?>" placeholder="vytvorí sa z názvu"></label>
				<?php if ( ! Auth::can( 'publish' ) ) : ?><p class="muted small">Môžete odoslať na schválenie. Publikuje editor alebo správca.</p><?php endif; ?>
			</div>
			<?php if ( ! $is_page ) : ?>
			<div class="box"><div class="kicker">KATEGÓRIA</div>
				<select name="category_id" aria-label="Kategória"><option value="0">— bez kategórie —</option>
					<?php foreach ( $cats as $c ) : ?><option value="<?= (int) $c['id'] ?>" <?= (int) $post['category_id'] === (int) $c['id'] ? 'selected' : '' ?>><?= e( $c['name'] ) ?></option><?php endforeach; ?>
				</select></div>
			<?php endif; ?>
			<div class="box"><div class="kicker">TITULNÝ OBRÁZOK</div>
				<input type="hidden" name="media_id" id="f-media" value="<?= (int) ( $post['media_id'] ?? 0 ) ?>">
				<div class="featured" id="f-featured"><?php if ( $sel_img ) : ?><img src="<?= e( url( $sel_img['path'] ) ) ?>" alt=""><?php else : ?><span class="muted small">Žiadny. Vyberte nižšie alebo nahrajte.</span><?php endif; ?></div>
				<div class="thumbs" id="f-thumbs">
					<?php foreach ( $images as $im ) : ?><button type="button" class="thumb<?= (int) $im['id'] === (int) ( $post['media_id'] ?? 0 ) ? ' is-on' : '' ?>" data-id="<?= (int) $im['id'] ?>" data-src="<?= e( url( $im['path'] ) ) ?>" data-md="![<?= e( $im['alt'] ) ?>](<?= e( url( $im['path'] ) ) ?>)" aria-label="Vybrať obrázok"><img src="<?= e( url( $im['path'] ) ) ?>" alt="" loading="lazy"></button><?php endforeach; ?>
				</div>
				<button type="button" class="btn btn--sm" id="f-clear-media">Odstrániť titulný obrázok</button>
			</div>
			<div class="box"><div class="kicker">SEO</div>
				<label>SEO názov<input name="seo_title" value="<?= e( $post['seo_title'] ) ?>" maxlength="190" placeholder="predvolene názov"></label>
				<label>Popis pre vyhľadávače<textarea name="seo_desc" rows="3" maxlength="300" placeholder="predvolene odpoveď v skratke"><?= e( $post['seo_desc'] ) ?></textarea></label>
			</div>
		</aside>
	</div>
</form>
<?php if ( $post['id'] ) : ?>
<form method="post" class="danger" action="<?= e( url( 'admin/posts/' . (int) $post['id'] . '/delete' ) ) ?>" data-confirm="Naozaj zmazať? Toto sa nedá vrátiť.">
	<?= Csrf::field() ?><button class="btn btn--danger btn--sm" type="submit">Zmazať <?= $is_page ? 'stránku' : 'článok' ?></button>
</form>
<?php endif; ?>
