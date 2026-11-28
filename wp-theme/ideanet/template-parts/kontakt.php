<?php
/**
 * Kontakt a formulár na dopyt.
 *
 * @package IDEANET
 */

defined( 'ABSPATH' ) || exit;

$facts  = ideanet_pairs( 'contact_facts', 2 );
$email  = ideanet_opt( 'contact_email' );
$phone  = ideanet_opt( 'contact_phone' );
$social = ideanet_opt( 'contact_social' );
?>
<section class="section section--contact" id="kontakt">
	<div class="wrap contact">
		<div class="contact__copy reveal">
			<p class="eyebrow"><span class="dot"></span> <?php echo esc_html( ideanet_opt( 'kontakt_eyebrow' ) ); ?></p>
			<h2><?php ideanet_text( 'kontakt_title' ); ?></h2>
			<p class="lead"><?php ideanet_text( 'kontakt_note' ); ?></p>

			<ul class="contact__list" role="list">
				<?php if ( $email ) : ?>
					<li><span aria-hidden="true"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="M4 7.5l8 5.5 8-5.5"/></svg></span><a href="mailto:<?php echo esc_attr( $email ); ?>"><?php echo esc_html( $email ); ?></a></li>
				<?php endif; ?>
				<?php if ( $phone ) : ?>
					<li><span aria-hidden="true"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6.3 3.5h3l1.5 3.9-2 1.5a12.4 12.4 0 005.8 5.8l1.5-2 3.9 1.5v3a1.6 1.6 0 01-1.7 1.6A16.8 16.8 0 013.4 5.2 1.6 1.6 0 015 3.5z"/></svg></span><a href="tel:<?php echo esc_attr( preg_replace( '/\s+/', '', $phone ) ); ?>"><?php echo esc_html( $phone ); ?></a></li>
				<?php endif; ?>
				<?php if ( $social ) : ?>
					<li><span aria-hidden="true"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.2" y="3.2" width="17.6" height="17.6" rx="5.2"/><circle cx="12" cy="12" r="4.1"/><circle cx="17.2" cy="6.8" r="1.1" fill="currentColor" stroke="none"/></svg></span><a href="<?php echo esc_url( ideanet_opt( 'contact_social_url' ) ? ideanet_opt( 'contact_social_url' ) : '#portfolio' ); ?>"><?php echo esc_html( $social ); ?></a></li>
				<?php endif; ?>
			</ul>

			<?php if ( $facts ) : ?>
				<ul class="contact__facts" role="list">
					<?php foreach ( $facts as $fact ) : ?>
						<li>
							<b><?php echo esc_html( $fact[0] ); ?></b>
							<?php if ( '' !== $fact[1] ) : ?>
								<span><?php echo esc_html( $fact[1] ); ?></span>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>

		<?php get_template_part( 'template-parts/form' ); ?>
	</div>
</section>
