<?php /** @var array $users */
$roles = array( 'admin' => 'Správca', 'editor' => 'Editor', 'author' => 'Autor' );
?>
<div class="head"><div><div class="kicker">SYSTÉM</div><h1>Používatelia</h1></div></div>
<div class="two">
	<div class="panel panel--flush"><div class="table-wrap"><table class="grid">
		<thead><tr><th>Používateľ</th><th>Rola</th><th>2FA</th><th>Posledné prihlásenie</th></tr></thead>
		<tbody>
		<?php foreach ( $users as $x ) : ?>
			<tr><td><a class="title" href="<?= e( url( 'admin/users/' . (int) $x['id'] ) ) ?>"><?= e( $x['name'] ) ?></a><small class="muted"><?= e( $x['email'] ) ?></small></td>
			<td><span class="tag"><?= e( $roles[ $x['role'] ] ?? $x['role'] ) ?></span></td>
			<td class="<?= $x['totp_secret'] ? 'ok' : 'warn' ?>"><?= $x['totp_secret'] ? '● zapnuté' : '○ vypnuté' ?></td>
			<td class="muted"><?= $x['last_login'] ? e( fmt_date( $x['last_login'], 'j. n. Y H:i' ) ) : '—' ?></td></tr>
		<?php endforeach; ?>
		</tbody></table></div></div>
	<div class="panel">
		<div class="panel__head"><h2>Nový používateľ</h2></div>
		<form method="post" autocomplete="off"><?= Csrf::field() ?>
			<label>Meno<input name="name" required></label>
			<label>E-mail<input type="email" name="email" required></label>
			<label>Heslo <small class="muted">(min. 10 znakov)</small><input type="password" name="pass" minlength="10" required autocomplete="new-password"></label>
			<label>Rola<select name="role"><option value="author">Autor (píše, neposiela na web)</option><option value="editor">Editor (publikuje)</option><option value="admin">Správca (všetko)</option></select></label>
			<button class="btn btn--solid" type="submit">Vytvoriť používateľa</button>
		</form>
	</div>
</div>
