<?php /** @var array $cats @var bool $active */
$pil = RelifeTheme::pillars();
?>
<div class="head"><div><div class="kicker">ROZŠÍRENIA</div><h1>RELIFE vzhľad</h1><p class="muted">Texty a sekcie úvodnej stránky témy RELIFE Magazín. Rubriky sú kategórie z Orbity, farby a popisy dlaždíc sa berú z nich.</p></div></div>
<?php if ( ! $active ) : ?><p class="alert alert--warn">Téma RELIFE Magazín teraz nie je aktívna. Aktivujete ju v sekcii Témy.</p><?php endif; ?>
<form method="post" class="panel" autocomplete="off"><?= Csrf::field() ?>
	<div class="panel__head"><h2>Rubriky: farby a tri stĺpce</h2></div>
	<?php if ( ! $cats ) : ?><p class="muted">Najprv vytvorte kategórie (Kategórie v menu).</p><?php endif; ?>
	<?php foreach ( $cats as $c ) : ?>
		<div class="row" style="align-items:end">
			<label>Farba rubriky „<?= e( $c['name'] ) ?>“<input type="color" name="color_<?= e( $c['slug'] ) ?>" value="<?= e( RelifeTheme::color( $c['slug'] ) ) ?>" style="height:44px;padding:4px"></label>
			<label class="check"><input type="checkbox" name="pillars[]" value="<?= e( $c['slug'] ) ?>" <?= in_array( $c['slug'], $pil, true ) ? 'checked' : '' ?>> Zobraziť medzi tromi stĺpcami (max. 3)</label>
		</div>
	<?php endforeach; ?>
	<div class="panel__head"><h2>Dve veľké karty (Porovnanie / odkazy na podstránky)</h2></div>
	<?php foreach ( array( 'a' => 'Karta A', 'b' => 'Karta B' ) as $w => $label ) : $v = RelifeTheme::versus( $w ); ?>
		<fieldset class="panel__sub"><legend><?= e( $label ) ?></legend>
			<div class="row"><label>Nadpis<input name="v_<?= e( $w ) ?>_title" value="<?= e( $v['title'] ) ?>" maxlength="80"></label>
			<label>Ikona<select name="v_<?= e( $w ) ?>_icon"><?php foreach ( array( 'plane' => 'Lietadlo', 'fork' => 'Jedlo', 'chart' => 'Graf', 'wallet' => 'Peňaženka', 'star' => 'Hviezda' ) as $k => $n ) : ?><option value="<?= e( $k ) ?>" <?= $v['icon'] === $k ? 'selected' : '' ?>><?= e( $n ) ?></option><?php endforeach; ?></select></label></div>
			<label>Odkaz <small class="muted">(napr. /kam-na-jedlo alebo https://…; prázdne = bez odkazu)</small><input name="v_<?= e( $w ) ?>_url" value="<?= e( $v['url'] ) ?>" maxlength="300"></label>
			<label>Riadky <small class="muted">(jeden na riadok, tvar „Názov | Hodnota“)</small><textarea name="v_<?= e( $w ) ?>_rows" rows="4"><?= e( implode( "\n", array_map( static fn( $r ) => $r[0] . ' | ' . $r[1], $v['rows'] ) ) ) ?></textarea></label>
		</fieldset>
	<?php endforeach; ?>
	<div class="panel__head"><h2>Texty sekcií</h2></div>
	<?php foreach ( RelifeTheme::TEXTS as $k => $d ) : ?>
		<label><?= e( $d[0] ) ?><input name="t_<?= e( $k ) ?>" value="<?= e( RelifeTheme::t( $k ) ) ?>" maxlength="300"></label>
	<?php endforeach; ?>
	<label>Newsletter: adresa formulára <small class="muted">(odkaz od vášho newsletter nástroja; prázdne = formulár sa len zobrazí)</small><input type="url" name="news_action" value="<?= e( Settings::get( 'rl_news_action' ) ) ?>" placeholder="https://"></label>
	<button class="btn btn--solid" type="submit">Uložiť vzhľad</button>
</form>
