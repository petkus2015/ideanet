<?php
/**
 * Pre koho je to určené.
 *
 * Odbory sú jedna veta, nie dlaždice — zoznam deviatich boxov bral
 * viac miesta, než koľko povedal.
 *
 * @package IDEANET
 */

defined( 'ABSPATH' ) || exit;

$odbory = ideanet_opt( 'prekoho_text' );
?>
<section class="section section--alt" id="prekoho">
	<div class="wrap">
		<?php ideanet_section_head( 'prekoho' ); ?>

		<?php if ( $odbory ) : ?>
			<p class="odbory reveal"><?php echo wp_kses( $odbory, ideanet_kses() ); ?></p>
		<?php endif; ?>
	</div>
</section>
