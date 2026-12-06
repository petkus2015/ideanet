<?php
/**
 * Template Name: Inzerujte u nás
 *
 * @package Relife
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$data   = relife_adv_data();
$status = isset( $_GET['adv'] ) ? sanitize_key( wp_unslash( $_GET['adv'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification

get_header();
?>
<section class="rl-adv-hero">
	<div class="rl-wrap">
		<p class="rl-kicker"><?php esc_html_e( 'INZEROVANIE', 'relife' ); ?></p>
		<h1 class="rl-pagetitle"><?php esc_html_e( 'Inzerujte u nás', 'relife' ); ?></h1>
		<p class="rl-muted rl-lead"><?php echo esc_html( relife_adv_meta( 'intro', relife_adv_default_intro() ) ); ?></p>
		<div class="rl-adv-hero__cta">
			<a class="rl-pill rl-pill--accent" href="#kontakt"><?php esc_html_e( 'Pošlite nám dopyt', 'relife' ); ?></a>
			<?php if ( function_exists( 'relife_ord_url' ) && '' !== relife_ord_url() ) : ?>
				<a class="rl-pill rl-pill--outline" href="#baliky"><?php esc_html_e( 'Balíky a ceny', 'relife' ); ?></a>
			<?php endif; ?>
		</div>
	</div>
</section>

<?php if ( $data ) : ?>
<section class="rl-wrap rl-block">
	<div class="rl-sechead">
		<h2 class="rl-sechead__title"><?php esc_html_e( 'Rastie naša viditeľnosť v generatívnej AI', 'relife' ); ?></h2>
	</div>
	<div class="rl-chartcard js-chart" data-points="<?php echo esc_attr( (string) wp_json_encode( $data ) ); ?>" data-unit="<?php esc_attr_e( 'zobrazení', 'relife' ); ?>">
		<div class="rl-chartcard__head">
			<div>
				<p class="rl-chartcard__label"><?php esc_html_e( 'Zobrazenia vo funkciách generatívnej AI', 'relife' ); ?></p>
				<p class="rl-chartcard__total"><span class="js-chart-total"><?php echo esc_html( number_format_i18n( array_sum( array_column( $data, 'value' ) ) ) ); ?></span></p>
			</div>
			<div class="rl-seg" role="group" aria-label="<?php esc_attr_e( 'Zobrazenie grafu', 'relife' ); ?>">
				<button type="button" class="rl-seg__btn is-on" data-mode="month" aria-pressed="true"><?php esc_html_e( 'Mesačne', 'relife' ); ?></button>
				<button type="button" class="rl-seg__btn" data-mode="cumulative" aria-pressed="false"><?php esc_html_e( 'Spolu', 'relife' ); ?></button>
			</div>
		</div>
		<div class="rl-chart js-chart-area" aria-hidden="true"></div>
		<table class="screen-reader-text">
			<caption><?php esc_html_e( 'Zobrazenia vo funkciách generatívnej AI podľa mesiacov', 'relife' ); ?></caption>
			<?php foreach ( $data as $p ) : ?>
				<tr><th scope="row"><?php echo esc_html( $p['label'] ); ?></th><td><?php echo esc_html( number_format_i18n( $p['value'] ) ); ?></td></tr>
			<?php endforeach; ?>
		</table>
		<p class="rl-chartcard__src"><?php esc_html_e( 'Zdroj: Google Search Console. Údaje sú zaokrúhlené.', 'relife' ); ?></p>
	</div>
</section>
<?php endif; ?>

<?php if ( have_posts() ) : while ( have_posts() ) : the_post(); ?>
<section class="rl-wrap rl-block rl-adv-content">
	<?php the_content(); ?>
</section>
<?php endwhile; endif; ?>

<?php
$ord_url = function_exists( 'relife_ord_url' ) ? relife_ord_url() : '';
if ( '' !== $ord_url ) :
	$os      = relife_ord_settings();
	$opk     = relife_ord_packages();
	$single  = (float) $os['prices']['1'];
	$fut     = (float) $os['future_price'];
	?>
<section id="baliky" class="rl-wrap rl-block rl-adv-pkgs">
	<div class="rl-sechead"><h2 class="rl-sechead__title"><?php esc_html_e( 'Balíky publikácie článkov', 'relife' ); ?></h2></div>
	<p class="rl-muted rl-lead">
		<?php esc_html_e( 'Objednajte jeden článok alebo výhodný predplatený balík. Platba prebehne kartou cez Stripe.', 'relife' ); ?>
		<?php echo esc_html( (string) $os['valid_text'] ); ?>
		<?php if ( $fut > 0 ) : ?>
			<strong><?php echo esc_html( sprintf( /* translators: 1: date, 2: price */ __( 'Od %1$s bude jeden článok stáť %2$s, balík si zafixuje súčasnú cenu.', 'relife' ), '' !== $os['future_from'] ? (string) $os['future_from'] : __( 'nového cenníka', 'relife' ), relife_ord_money( $fut ) ) ); ?></strong>
		<?php endif; ?>
	</p>
	<div class="rl-adv-pkgs__grid">
		<?php
		foreach ( array( 1, 3, 10 ) as $n ) :
			$price = (float) $os['prices'][ (string) $n ];
			$save  = $single * $n - $price;
			?>
			<article class="rl-adv-pkg<?php echo 10 === $n ? ' is-best' : ''; ?>">
				<?php if ( 10 === $n ) : ?><span class="rl-adv-pkg__badge"><?php esc_html_e( 'Najvýhodnejšie', 'relife' ); ?></span><?php endif; ?>
				<h3><?php echo esc_html( $opk[ $n ] ); ?></h3>
				<p class="rl-adv-pkg__price"><?php echo esc_html( relife_ord_money( $price ) ); ?></p>
				<?php if ( $n > 1 ) : ?>
					<p class="rl-adv-pkg__per"><?php echo esc_html( sprintf( /* translators: %s price per article */ __( '%s za článok', 'relife' ), relife_ord_money( round( $price / $n, 2 ) ) ) ); ?>
						<?php if ( $save > 0 ) : ?><span><?php echo esc_html( sprintf( /* translators: %s saved amount */ __( 'ušetríte %s', 'relife' ), relife_ord_money( $save ) ) ); ?></span><?php endif; ?></p>
				<?php else : ?>
					<p class="rl-adv-pkg__per"><?php esc_html_e( 'jednorazová platba', 'relife' ); ?></p>
				<?php endif; ?>
				<ul>
					<li><?php esc_html_e( 'Overený, redakčne upravený článok', 'relife' ); ?></li>
					<li><?php esc_html_e( 'Štruktúra pre odpovede Googlu a AI (AEO)', 'relife' ); ?></li>
					<li><?php esc_html_e( 'Spolupráca jasne označená', 'relife' ); ?></li>
					<li><?php echo $n > 1 ? esc_html__( 'Čerpanie aj v budúcom roku', 'relife' ) : esc_html__( 'Vlastný text alebo ho napíše redakcia', 'relife' ); ?></li>
				</ul>
				<a class="rl-pill <?php echo 10 === $n ? 'rl-pill--accent' : 'rl-pill--outline'; ?>" href="<?php echo esc_url( add_query_arg( 'balik', (string) $n, $ord_url ) ); ?>"><?php esc_html_e( 'Objednať', 'relife' ); ?></a>
			</article>
		<?php endforeach; ?>
	</div>
	<p class="rl-muted rl-adv-pkgs__note"><?php echo esc_html( (string) $os['vat_note'] ); ?></p>
</section>
<?php endif; ?>

<section id="kontakt" class="rl-wrap rl-block">
	<div class="rl-sechead"><h2 class="rl-sechead__title"><?php esc_html_e( 'Kontakt', 'relife' ); ?></h2></div>
	<?php if ( 'ok' === $status ) : ?>
		<p class="rl-adv-note rl-adv-note--ok" role="status"><?php esc_html_e( 'Ďakujeme, dopyt sme prijali. Ozveme sa vám čo najskôr.', 'relife' ); ?></p>
	<?php elseif ( 'err' === $status ) : ?>
		<p class="rl-adv-note rl-adv-note--err" role="alert"><?php esc_html_e( 'Správu sa nepodarilo odoslať. Skontrolujte údaje a skúste to o chvíľu znova.', 'relife' ); ?></p>
	<?php endif; ?>
	<div class="rl-adv-mail">
		<p class="rl-adv-mail__lead"><?php esc_html_e( 'Napíšte nám priamo na e-mail alebo použite formulár nižšie:', 'relife' ); ?></p>
		<div class="rl-adv-mail__row">
			<a class="rl-adv-mail__addr" href="mailto:media@relife.sk">media@relife.sk</a>
			<button type="button" class="rl-pill rl-pill--outline js-copy-mail" data-copy="media@relife.sk" data-done="<?php esc_attr_e( 'Skopírované', 'relife' ); ?>"><span class="js-copy-mail-t"><?php esc_html_e( 'Kopírovať', 'relife' ); ?></span></button>
		</div>
	</div>
	<form class="rl-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="relife_adv">
		<input type="hidden" name="page_id" value="<?php echo (int) get_queried_object_id(); ?>">
		<?php wp_nonce_field( 'relife_adv', 'relife_adv_nonce' ); ?>
		<p class="rl-form__hp" aria-hidden="true"><label>Web <input type="text" name="website" tabindex="-1" autocomplete="off"></label></p>
		<div class="rl-form__row">
			<label class="rl-field"><span><?php esc_html_e( 'Meno', 'relife' ); ?></span><input type="text" name="name" required autocomplete="name"></label>
			<label class="rl-field"><span><?php esc_html_e( 'E-mail', 'relife' ); ?></span><input type="email" name="email" required autocomplete="email"></label>
		</div>
		<div class="rl-form__row">
			<label class="rl-field"><span><?php esc_html_e( 'Firma (voliteľné)', 'relife' ); ?></span><input type="text" name="company" autocomplete="organization"></label>
			<label class="rl-field"><span><?php esc_html_e( 'Záujem', 'relife' ); ?></span>
				<select name="topic">
					<option><?php esc_html_e( 'Publikovanie článkov', 'relife' ); ?></option>
					<option><?php esc_html_e( 'Písanie článkov na zadanú tému', 'relife' ); ?></option>
					<option><?php esc_html_e( 'Iné', 'relife' ); ?></option>
				</select>
			</label>
		</div>
		<label class="rl-field"><span><?php esc_html_e( 'Správa', 'relife' ); ?></span><textarea name="message" rows="5" required></textarea></label>
		<button type="submit" class="rl-pill rl-pill--accent"><?php esc_html_e( 'Odoslať dopyt', 'relife' ); ?></button>
	</form>
</section>
<?php
get_footer();
