<?php /** @var array $plugins */ ?>
<div class="head"><div><div class="kicker">SYSTÉM</div><h1>Pluginy</h1><p class="muted">Plugin je priečinok v <code>plugins/</code> s <code>plugin.json</code> a <code>plugin.php</code>. Nahrajte ho cez FTP a zapnite tu.</p></div></div>
<div class="plugins">
	<?php foreach ( $plugins as $p ) : ?>
		<div class="plugin<?= $p['enabled'] ? ' is-on' : '' ?>">
			<div class="plugin__head"><div><b><?= e( $p['name'] ) ?></b><small class="muted">v<?= e( $p['version'] ) ?><?= $p['author'] ? ' · ' . e( $p['author'] ) : '' ?></small></div>
				<form method="post"><?= Csrf::field() ?><input type="hidden" name="slug" value="<?= e( $p['slug'] ) ?>"><input type="hidden" name="enable" value="<?= $p['enabled'] ? '' : '1' ?>"><button class="switch<?= $p['enabled'] ? ' is-on' : '' ?>" type="submit" role="switch" aria-checked="<?= $p['enabled'] ? 'true' : 'false' ?>" aria-label="<?= $p['enabled'] ? 'Vypnúť' : 'Zapnúť' ?> plugin <?= e( $p['name'] ) ?>"><span></span></button></form></div>
			<p><?= e( $p['description'] ) ?></p>
			<div class="tags"><?php foreach ( $p['permissions'] as $perm ) : ?><span class="tag"><?= e( (string) $perm ) ?></span><?php endforeach; ?></div>
		</div>
	<?php endforeach; ?>
	<?php if ( ! $plugins ) : ?><p class="muted">Žiadne pluginy v priečinku plugins/.</p><?php endif; ?>
</div>
<p class="alert alert--warn">Pluginy sú PHP kód a bežia s plnými právami webu. Inštalujte len pluginy, ktorým dôverujete.</p>
