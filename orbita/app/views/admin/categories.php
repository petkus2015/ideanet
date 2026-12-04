<?php /** @var array $cats */ ?>
<div class="head"><div><div class="kicker">OBSAH</div><h1>Kategórie</h1></div></div>
<div class="two">
	<div class="panel panel--flush"><div class="table-wrap"><table class="grid">
		<thead><tr><th>Názov</th><th>Adresa</th><th>Články</th><th></th></tr></thead>
		<tbody>
		<?php foreach ( $cats as $c ) : ?>
			<tr><td><b><?= e( $c['name'] ) ?></b><?php if ( $c['description'] ) : ?><small class="muted"><?= e( $c['description'] ) ?></small><?php endif; ?></td><td class="muted">/kategoria/<?= e( $c['slug'] ) ?></td><td><?= (int) $c['n'] ?></td>
			<td class="acts"><form method="post" data-confirm="Zmazať kategóriu „<?= e( $c['name'] ) ?>“? Články ostanú bez kategórie."><?= Csrf::field() ?><input type="hidden" name="delete" value="<?= (int) $c['id'] ?>"><button class="link-danger" type="submit">Zmazať</button></form></td></tr>
		<?php endforeach; ?>
		<?php if ( ! $cats ) : ?><tr><td colspan="4" class="muted center">Zatiaľ žiadne kategórie.</td></tr><?php endif; ?>
		</tbody></table></div></div>
	<div class="panel">
		<div class="panel__head"><h2>Nová kategória</h2></div>
		<form method="post"><?= Csrf::field() ?>
			<label>Názov<input name="name" required maxlength="190"></label>
			<label>Adresa <small class="muted">(voliteľné)</small><input name="slug" maxlength="190" placeholder="vytvorí sa z názvu"></label>
			<label>Popis <small class="muted">(voliteľné)</small><textarea name="description" rows="3" maxlength="500"></textarea></label>
			<button class="btn btn--solid" type="submit">Pridať kategóriu</button>
		</form>
	</div>
</div>
