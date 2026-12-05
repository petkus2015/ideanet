<?php /** @var string $type @var string $status @var string $q @var string $sort @var int $pg @var int $per @var int $total @var array $rows */
$tabs  = array( '' => 'Všetky' ) + Posts::STATUSES;
$base  = 'admin/posts?type=' . $type;
$sq    = '' !== $q ? '&q=' . rawurlencode( $q ) : '';
$sp    = 'stare' === $sort ? '&zorad=stare' : '';
$pages = max( 1, (int) ceil( $total / $per ) );
?>
<div class="head"><div><div class="kicker">OBSAH</div><h1><?= 'page' === $type ? 'Stránky' : 'Články' ?></h1></div>
<a class="btn btn--solid" href="<?= e( url( 'admin/posts/new?type=' . $type ) ) ?>">Nový <?= 'page' === $type ? 'stránka' : 'článok' ?> +</a></div>
<div class="tabs">
	<?php foreach ( $tabs as $k => $label ) : ?><a class="<?= $status === (string) $k ? 'is-on' : '' ?>" href="<?= e( url( $base . ( '' !== $k ? '&status=' . $k : '' ) . $sq . $sp ) ) ?>"><?= e( $label ) ?></a><?php endforeach; ?>
	<span class="spacer"></span>
	<form class="search" method="get" action="<?= e( url( 'admin/posts' ) ) ?>"><input type="hidden" name="type" value="<?= e( $type ) ?>"><input type="hidden" name="status" value="<?= e( $status ) ?>"><select name="zorad" aria-label="Zoradenie" onchange="this.form.submit()"><option value="nove">Od najnovších</option><option value="stare" <?= 'stare' === $sort ? 'selected' : '' ?>>Od najstarších</option></select><input type="search" name="q" value="<?= e( $q ) ?>" placeholder="Hľadať v názve a texte" aria-label="Hľadať"></form>
</div>
<div class="panel panel--flush">
	<div class="table-wrap"><table class="grid">
		<thead><tr><th>Názov</th><th>Autor</th><?php if ( 'post' === $type ) : ?><th>Kategória</th><?php endif; ?><th>Stav</th><th>Upravené <?= 'stare' === $sort ? '↑' : '↓' ?></th><th></th></tr></thead>
		<tbody>
		<?php foreach ( $rows as $r ) : ?>
			<tr>
				<td><a class="title" href="<?= e( url( 'admin/posts/' . (int) $r['id'] . '/edit' ) ) ?>"><?= e( $r['title'] ) ?></a><small class="muted">/<?= e( $r['slug'] ) ?></small></td>
				<td><?= e( $r['author_name'] ?? '—' ) ?></td>
				<?php if ( 'post' === $type ) : ?><td><?= e( $r['cat_name'] ?? '—' ) ?></td><?php endif; ?>
				<td><em class="pill pill--<?= e( $r['status'] ) ?>"><?= e( Posts::STATUSES[ $r['status'] ] ?? '' ) ?></em><?php if ( 'published' === $r['status'] && $r['published_at'] && $r['published_at'] > now() ) : ?><small class="muted"> naplánované</small><?php endif; ?></td>
				<td class="muted"><?= e( fmt_date( $r['updated_at'], 'j. n. Y H:i' ) ) ?></td>
				<td class="acts"><?php if ( 'published' === $r['status'] ) : ?><a href="<?= e( url( $r['slug'] ) ) ?>" target="_blank" rel="noopener">Zobraziť ↗</a><?php endif; ?></td>
			</tr>
		<?php endforeach; ?>
		<?php if ( ! $rows ) : ?><tr><td colspan="6" class="muted center">Nič nenájdené.</td></tr><?php endif; ?>
		</tbody>
	</table></div>
	<div class="pager"><span class="muted"><?= (int) $total ?> položiek</span>
		<span><?php if ( $pg > 1 ) : ?><a href="<?= e( url( $base . '&status=' . $status . '&q=' . rawurlencode( $q ) . $sp . '&strana=' . ( $pg - 1 ) ) ) ?>">‹ Späť</a><?php endif; ?> <b><?= (int) $pg ?></b> / <?= (int) $pages ?> <?php if ( $pg < $pages ) : ?><a href="<?= e( url( $base . '&status=' . $status . '&q=' . rawurlencode( $q ) . $sp . '&strana=' . ( $pg + 1 ) ) ) ?>">Ďalej ›</a><?php endif; ?></span></div>
</div>
