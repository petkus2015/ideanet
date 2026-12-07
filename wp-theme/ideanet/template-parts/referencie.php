<?php
/**
 * Referencie klientov — posúvací pás ako pri vizuáloch a weboch.
 *
 * @package IDEANET
 */

defined( 'ABSPATH' ) || exit;

$quotes = ideanet_items( 'ideanet_referencia', 12 );
if ( ! $quotes ) {
	return;
}
?>
<section class="section section--alt" id="referencie">
	<div class="wrap">
		<?php ideanet_section_head( 'referencie' ); ?>
	</div>

	<div class="reels reels--citaty" id="citaty">
		<button class="reels__arrow reels__arrow--prev" id="prevCitat" aria-label="<?php esc_attr_e( 'Predchádzajúca referencia', 'ideanet' ); ?>" aria-controls="citatRail">
			<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
		</button>

		<div class="rail rail--citaty" id="citatRail" tabindex="0" role="listbox" aria-label="<?php esc_attr_e( 'Referencie klientov', 'ideanet' ); ?>">
			<?php foreach ( $quotes as $i => $quote ) : ?>
				<figure class="quote reveal" data-i="<?php echo (int) $i; ?>" role="option" aria-selected="false">
					<blockquote><?php echo esc_html( wp_strip_all_tags( $quote->post_content ) ); ?></blockquote>
					<figcaption>
						<b><?php echo esc_html( ideanet_meta( $quote->ID, 'autor' ) ); ?></b>
						<span><?php echo esc_html( ideanet_meta( $quote->ID, 'rola' ) ); ?></span>
					</figcaption>
				</figure>
			<?php endforeach; ?>
		</div>

		<button class="reels__arrow reels__arrow--next" id="nextCitat" aria-label="<?php esc_attr_e( 'Ďalšia referencia', 'ideanet' ); ?>" aria-controls="citatRail">
			<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
		</button>

		<div class="rail__dots" id="citatDots" role="tablist" aria-label="<?php esc_attr_e( 'Prejsť na referenciu', 'ideanet' ); ?>">
			<?php foreach ( $quotes as $i => $quote ) : ?>
				<button role="tab" data-i="<?php echo (int) $i; ?>"
					aria-label="<?php
						/* translators: 1: poradie, 2: meno. */
						echo esc_attr( sprintf( __( 'Referencia %1$d: %2$s', 'ideanet' ), $i + 1, ideanet_meta( $quote->ID, 'autor' ) ) );
						?>"></button>
			<?php endforeach; ?>
		</div>
	</div>
</section>
