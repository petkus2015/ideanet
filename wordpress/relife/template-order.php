<?php
/**
 * Template Name: Objednať publikáciu
 *
 * @package Relife
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$s        = relife_ord_settings();
$pk       = relife_ord_packages();
$single   = (float) $s['prices']['1'];
$adv_url  = relife_adv_url();
$cfg      = array(
	'prices'    => array_map( 'floatval', $s['prices'] ),
	'surcharge' => (float) $s['surcharge'],
	'mode'      => (string) $s['surcharge_mode'],
	'rest'      => esc_url_raw( rest_url( 'relife/v1/order' ) ),
	'links'     => array_map( static fn( $u ): bool => relife_ord_valid_link( (string) $u ), $s['links'] ),
);
$future_p = (float) $s['future_price'];

get_header();
?>
<section class="rl-adv-hero">
	<div class="rl-wrap">
		<p class="rl-kicker"><?php esc_html_e( 'INZEROVANIE · OBJEDNÁVKA', 'relife' ); ?></p>
		<h1 class="rl-pagetitle"><?php the_title(); ?></h1>
		<p class="rl-muted rl-lead"><?php esc_html_e( 'Objednajte si publikáciu jedného článku alebo výhodný balík 3 či 10 článkov. Vyberiete si, dokončíte platbu kartou cez Stripe a my sa ozveme.', 'relife' ); ?></p>
		<?php if ( '' !== $adv_url ) : ?><a class="rl-pill rl-pill--outline" href="<?php echo esc_url( $adv_url ); ?>">← <?php esc_html_e( 'Späť na Inzerciu', 'relife' ); ?></a><?php endif; ?>
	</div>
</section>

<section class="rl-wrap rl-block rl-ord">
	<?php if ( $future_p > 0 ) : ?>
		<p class="rl-ord__alert" role="note">
			<strong><?php esc_html_e( 'Ceny porastú.', 'relife' ); ?></strong>
			<?php
			echo esc_html(
				sprintf(
					/* translators: 1: date, 2: price */
					__( 'Od %1$s bude jeden článok stáť %2$s. Predplatený balík si zafixuje súčasnú cenu.', 'relife' ),
					'' !== $s['future_from'] ? (string) $s['future_from'] : __( 'nového cenníka', 'relife' ),
					relife_ord_money( $future_p )
				)
			);
			?>
			<?php echo esc_html( (string) $s['valid_text'] ); ?>
		</p>
	<?php else : ?>
		<p class="rl-ord__alert" role="note"><?php echo esc_html( (string) $s['valid_text'] ); ?></p>
	<?php endif; ?>

	<noscript><p class="rl-adv-note rl-adv-note--err"><?php esc_html_e( 'Na objednávku je potrebný zapnutý JavaScript. Ak ho nemôžete zapnúť, napíšte nám cez formulár na stránke Inzercia.', 'relife' ); ?></p></noscript>

	<form class="rl-ord__form js-ord" method="post" enctype="multipart/form-data" novalidate data-cfg="<?php echo esc_attr( (string) wp_json_encode( $cfg ) ); ?>">
		<p class="rl-form__hp" aria-hidden="true"><label>Web <input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>

		<fieldset class="rl-ord__step">
			<legend><span class="rl-ord__n">1</span> <?php esc_html_e( 'Vyberte balík', 'relife' ); ?></legend>
			<div class="rl-ord__pkgs">
				<?php
				foreach ( array( 1, 3, 10 ) as $n ) :
					$price = (float) $s['prices'][ (string) $n ];
					$per   = $n > 0 ? $price / $n : 0;
					$save  = $single * $n - $price;
					?>
					<label class="rl-ord__pkg">
						<input type="radio" name="package" value="<?php echo (int) $n; ?>" <?php checked( 1, $n ); ?>>
						<span class="rl-ord__card">
							<?php if ( 10 === $n ) : ?><span class="rl-ord__badge"><?php esc_html_e( 'Najvýhodnejšie', 'relife' ); ?></span><?php endif; ?>
							<span class="rl-ord__name"><?php echo esc_html( $pk[ $n ] ); ?></span>
							<span class="rl-ord__price"><?php echo esc_html( relife_ord_money( $price ) ); ?></span>
							<?php if ( $n > 1 ) : ?>
								<span class="rl-ord__per"><?php echo esc_html( sprintf( /* translators: %s price per article */ __( '%s za článok', 'relife' ), relife_ord_money( round( $per, 2 ) ) ) ); ?></span>
								<?php if ( $save > 0 ) : ?><span class="rl-ord__save"><?php echo esc_html( sprintf( /* translators: %s amount saved */ __( 'Ušetríte %s', 'relife' ), relife_ord_money( $save ) ) ); ?></span><?php endif; ?>
								<span class="rl-ord__sub"><?php esc_html_e( 'Predplatené, čerpáte kedykoľvek aj v budúcom roku', 'relife' ); ?></span>
							<?php else : ?>
								<span class="rl-ord__sub"><?php esc_html_e( 'Jednorazová platba, článok pošlete rovno pri objednávke', 'relife' ); ?></span>
							<?php endif; ?>
							<span class="rl-ord__tick" aria-hidden="true"></span>
						</span>
					</label>
				<?php endforeach; ?>
			</div>
		</fieldset>

		<fieldset class="rl-ord__step">
			<legend><span class="rl-ord__n">2</span> <?php esc_html_e( 'Kto napíše článok', 'relife' ); ?></legend>
			<label class="rl-ord__opt">
				<input type="checkbox" name="redakcia" value="1" class="js-ord-red">
				<span>
					<strong><?php esc_html_e( 'Článok napíše redakcia', 'relife' ); ?></strong>
					<em><?php echo esc_html( sprintf( /* translators: %s surcharge */ __( 'priplatok %s', 'relife' ), relife_ord_money( (float) $s['surcharge'] ) . ( 'per_article' === $s['surcharge_mode'] ? ' ' . __( 'za každý článok', 'relife' ) : '' ) ) ); ?></em>
					<small><?php esc_html_e( 'Napíšeme ho za vás podľa zadania a v cene sú dve kolá revízií. Bez zaškrtnutia dodáte hotový článok.', 'relife' ); ?></small>
				</span>
			</label>
		</fieldset>

		<fieldset class="rl-ord__step js-ord-materials">
			<legend><span class="rl-ord__n">3</span> <span class="js-ord-materials-title"><?php esc_html_e( 'Pošlite článok', 'relife' ); ?></span></legend>

			<div class="js-ord-article">
				<label class="rl-field"><span class="js-ord-file-label"><?php esc_html_e( 'Príloha: Word (.docx, .doc), OpenDocument, RTF, PDF alebo textový súbor (.txt, .md), do 10 MB', 'relife' ); ?></span>
					<input type="file" name="article" accept=".doc,.docx,.odt,.rtf,.txt,.md,.pdf"></label>
				<label class="rl-field js-ord-text"><span><?php esc_html_e( 'Alebo vložte text článku', 'relife' ); ?></span><textarea name="text" rows="6"></textarea></label>
			</div>

			<label class="rl-field js-ord-note"><span class="js-ord-note-label"><?php esc_html_e( 'Poznámka (voliteľné)', 'relife' ); ?></span><textarea name="note" rows="4"></textarea></label>

			<div class="rl-ord__images js-ord-images">
				<p class="rl-ord__lbl"><?php esc_html_e( 'Obrázky', 'relife' ); ?></p>
				<label class="rl-ord__radio"><input type="radio" name="images" value="us" checked> <span><?php esc_html_e( 'Výber obrázkov nechám na vás', 'relife' ); ?></span></label>
				<label class="rl-ord__radio"><input type="radio" name="images" value="send"> <span><?php esc_html_e( 'Obrázky pošlem sám', 'relife' ); ?></span></label>
				<label class="rl-field js-ord-imgfile" hidden><span><?php esc_html_e( 'Obrázky (JPG, PNG, WebP; najviac 8, každý do 8 MB)', 'relife' ); ?></span>
					<input type="file" name="images[]" accept=".jpg,.jpeg,.png,.webp,.gif" multiple></label>
			</div>

			<p class="rl-ord__pkgnote js-ord-pkgnote" hidden><?php esc_html_e( 'Pri balíku nepotrebujete poslať nič teraz. Články nám pošlete postupne, kedykoľvek ich budete mať, a odpočítame ich z balíka. Môžete ich čerpať aj počas budúceho roka.', 'relife' ); ?></p>
		</fieldset>

		<fieldset class="rl-ord__step">
			<legend><span class="rl-ord__n">4</span> <?php esc_html_e( 'Vaše údaje', 'relife' ); ?></legend>
			<div class="rl-form__row">
				<label class="rl-field"><span><?php esc_html_e( 'Meno a priezvisko', 'relife' ); ?></span><input type="text" name="name" required autocomplete="name"></label>
				<label class="rl-field"><span><?php esc_html_e( 'E-mail', 'relife' ); ?></span><input type="email" name="email" required autocomplete="email"></label>
			</div>
			<label class="rl-field"><span><?php esc_html_e( 'Firma (voliteľné)', 'relife' ); ?></span><input type="text" name="company" autocomplete="organization"></label>
			<label class="rl-ord__opt rl-ord__opt--plain">
				<input type="checkbox" name="consent" value="1" required>
				<span><?php esc_html_e( 'Súhlasím so spracovaním osobných údajov na účely vybavenia objednávky', 'relife' ); ?><?php if ( '' !== $s['terms_url'] ) : ?> <?php esc_html_e( 'a s', 'relife' ); ?> <a href="<?php echo esc_url( (string) $s['terms_url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'obchodnými podmienkami', 'relife' ); ?></a><?php endif; ?>.</span>
			</label>
		</fieldset>

		<div class="rl-ord__bar" role="region" aria-label="<?php esc_attr_e( 'Súhrn objednávky', 'relife' ); ?>">
			<div class="rl-ord__sum" aria-live="polite">
				<span class="rl-ord__sumline js-ord-line"></span>
				<span class="rl-ord__total"><span class="js-ord-total">—</span></span>
				<span class="rl-ord__vat"><?php echo esc_html( (string) $s['vat_note'] ); ?></span>
			</div>
			<button type="submit" class="rl-pill rl-pill--accent rl-ord__go js-ord-go"><span class="js-ord-go-t"><?php esc_html_e( 'Pokračovať na platbu', 'relife' ); ?></span></button>
		</div>
		<p class="rl-adv-note rl-adv-note--err js-ord-err" role="alert" hidden></p>
		<p class="rl-adv-note rl-adv-note--ok js-ord-ok" role="status" hidden></p>
		<p class="rl-muted rl-ord__secure"><?php esc_html_e( 'Platba prebieha na zabezpečenej stránke Stripe. Údaje o karte nikdy nevidíme ani neukladáme.', 'relife' ); ?></p>
	</form>

	<?php if ( have_posts() ) : while ( have_posts() ) : the_post(); ?>
		<div class="rl-adv-content rl-ord__content"><?php the_content(); ?></div>
	<?php endwhile; endif; ?>

	<div class="rl-ord__faq">
		<h2 class="rl-sechead__title"><?php esc_html_e( 'Časté otázky', 'relife' ); ?></h2>
		<details><summary><?php esc_html_e( 'Ako funguje predplatený balík?', 'relife' ); ?></summary><p><?php echo esc_html( (string) $s['valid_text'] ); ?> <?php esc_html_e( 'Zaplatíte raz za celý balík a články nám posielate postupne. Pri každom odpočítame jeden z balíka.', 'relife' ); ?></p></details>
		<details><summary><?php esc_html_e( 'Čo znamená „článok píše redakcia“?', 'relife' ); ?></summary><p><?php esc_html_e( 'Podľa vášho zadania napíšeme overený a zaujímavý článok. V cene sú dve kolá revízií, v ktorých ho spolu doladíme.', 'relife' ); ?></p></details>
		<details><summary><?php esc_html_e( 'Aké súbory môžem priložiť?', 'relife' ); ?></summary><p><?php esc_html_e( 'Word (.docx, .doc), OpenDocument (.odt), RTF, PDF a textové súbory (.txt, .md) do 10 MB. Môžete tiež vložiť text priamo do formulára.', 'relife' ); ?></p></details>
		<details><summary><?php esc_html_e( 'Kto vyberie obrázky?', 'relife' ); ?></summary><p><?php esc_html_e( 'Ak nechcete posielať vlastné, obrázky k článku vyberieme my. Spoluprácu vždy jasne označíme.', 'relife' ); ?></p></details>
	</div>
</section>
<?php
get_footer();
