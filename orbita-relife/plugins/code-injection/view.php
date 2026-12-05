<?php /** @var array $list @var ?array $edit @var bool $new @var string $csrf */
$form = $edit ?? ( $new ? array( 'id' => '', 'name' => '', 'loc' => 'head', 'scope' => 'all', 'path' => '', 'code' => '', 'on' => true ) : null ); ?>
<div class="head"><div><div class="kicker">ROZŠÍRENIA</div><h1>Code Injection</h1><p class="muted">Vlastný kód (analytika, píxely, štýly, skripty) vložený do hlavičky, za <code>&lt;body&gt;</code> alebo do päty. Kód sa vypisuje bez úprav – vkladajte len kód, ktorému dôverujete.</p></div>
<?php if ( ! $form ) : ?><a class="btn btn--solid" href="<?= e( url( 'admin/p/code-injection?novy=1' ) ) ?>">Nový úryvok +</a><?php endif; ?></div>
<?php if ( $form ) : ?>
<form method="post" class="panel" autocomplete="off"><?= $csrf // phpcs:ignore ?><input type="hidden" name="do" value="save"><input type="hidden" name="id" value="<?= e( $form['id'] ) ?>">
	<div class="panel__head"><h2><?= $form['id'] ? 'Upraviť úryvok' : 'Nový úryvok' ?></h2></div>
	<label>Názov<input name="name" value="<?= e( $form['name'] ) ?>" placeholder="napr. Google Analytics" required></label>
	<label>Kam vložiť<select name="loc"><?php foreach ( CodeInjection::LOCS as $k => $n ) : ?><option value="<?= e( $k ) ?>" <?= $form['loc'] === $k ? 'selected' : '' ?>><?= e( $n ) ?></option><?php endforeach; ?></select></label>
	<label>Kde zobraziť<select name="scope"><?php foreach ( CodeInjection::SCOPES as $k => $n ) : ?><option value="<?= e( $k ) ?>" <?= $form['scope'] === $k ? 'selected' : '' ?>><?= e( $n ) ?></option><?php endforeach; ?></select></label>
	<label>Predpona adresy <small class="muted">(len pri voľbe „Adresy začínajúce na…“, napr. /akcie)</small><input name="path" value="<?= e( $form['path'] ) ?>"></label>
	<label>Kód<textarea name="code" rows="10" class="mono" spellcheck="false" placeholder="&lt;script&gt;…&lt;/script&gt; alebo &lt;style&gt;…&lt;/style&gt;"><?= e( $form['code'] ) ?></textarea></label>
	<label class="check"><input type="checkbox" name="on" value="1" <?= ! empty( $form['on'] ) ? 'checked' : '' ?>> Zapnutý</label>
	<p><button class="btn btn--solid" type="submit">Uložiť úryvok</button> <a class="btn" href="<?= e( url( 'admin/p/code-injection' ) ) ?>">Zrušiť</a></p>
</form>
<?php else : ?>
<div class="panel panel--flush"><div class="table-wrap"><table class="grid">
	<thead><tr><th>Názov</th><th>Umiestnenie</th><th>Zobrazenie</th><th>Stav</th><th></th></tr></thead><tbody>
	<?php foreach ( $list as $s ) : ?>
		<tr>
			<td><a class="title" href="<?= e( url( 'admin/p/code-injection?edit=' . rawurlencode( $s['id'] ) ) ) ?>"><?= e( $s['name'] ) ?></a></td>
			<td><?= e( CodeInjection::LOCS[ $s['loc'] ] ?? '' ) ?></td>
			<td><?= e( CodeInjection::SCOPES[ $s['scope'] ] ?? '' ) ?><?= 'path' === $s['scope'] ? ' <small class="muted">' . e( $s['path'] ) . '</small>' : '' ?></td>
			<td><em class="pill pill--<?= ! empty( $s['on'] ) ? 'published' : 'draft' ?>"><?= ! empty( $s['on'] ) ? 'Zapnutý' : 'Vypnutý' ?></em></td>
			<td class="acts">
				<form method="post" style="display:inline"><?= $csrf // phpcs:ignore ?><input type="hidden" name="do" value="toggle"><input type="hidden" name="id" value="<?= e( $s['id'] ) ?>"><button class="btn btn--sm" type="submit"><?= ! empty( $s['on'] ) ? 'Vypnúť' : 'Zapnúť' ?></button></form>
				<form method="post" style="display:inline" onsubmit="return confirm('Odstrániť úryvok „<?= e( addslashes( $s['name'] ) ) ?>“?')"><?= $csrf // phpcs:ignore ?><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= e( $s['id'] ) ?>"><button class="btn btn--sm" type="submit">Odstrániť</button></form>
			</td>
		</tr>
	<?php endforeach; ?>
	<?php if ( ! $list ) : ?><tr><td colspan="5" class="muted center">Zatiaľ žiadny úryvok. Pridajte prvý tlačidlom „Nový úryvok“.</td></tr><?php endif; ?>
	</tbody></table></div></div>
<?php endif; ?>
