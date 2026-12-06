<?php
/**
 * Archív sekcie (kategórie), formátu, autora a pod.
 *
 * @package Relife
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$term  = get_queried_object();
$color = $term instanceof WP_Term && 'category' === $term->taxonomy ? relife_section_color( $term ) : 'var(--rl-accent)';
?>
<header class="rl-archivehead" style="--rl-section:<?php echo esc_attr( $color ); ?>">
	<div class="rl-wrap">
		<span class="rl-archivehead__bar"></span>
		<h1 class="rl-pagetitle"><?php the_archive_title(); ?></h1>
		<?php the_archive_description( '<p class="rl-muted rl-lead">', '</p>' ); ?>
	</div>
</header>

<div class="rl-wrap rl-block">
	<?php if ( have_posts() ) : ?>
		<?php
		// Kategória Travel (Cestovanie): na prvej strane štvorcová dlaždica s odkazom na Lacné letenky.
		$show_flights = $term instanceof WP_Term && 'category' === $term->taxonomy && ! is_paged()
			&& function_exists( 'relife_flights_tile' ) && 'travel' === ( isset( relife_sections()[ $term->slug ] ) ? $term->slug : relife_term_section_slug( $term ) );
		?>
		<div class="rl-grid rl-grid--4">
			<?php
			if ( $show_flights ) {
				relife_flights_tile( $color );
			}
			$rl_i = 0;
			while ( have_posts() ) {
				the_post();
				// Druhý riadok (4 stĺpce): dlaždica Meškanie vlakov je v ňom tretia (po 5 článkoch; Letenky + 3 články tvoria prvý riadok).
				if ( $show_flights && 5 === $rl_i && function_exists( 'relife_trains_tile' ) ) {
					relife_trains_tile( $color );
				}
				++$rl_i;
				relife_card( (int) get_the_ID() );
			}
			if ( $show_flights && $rl_i <= 5 && function_exists( 'relife_trains_tile' ) ) {
				relife_trains_tile( $color ); // málo článkov: dlaždica ide na koniec výpisu.
			}
			?>
		</div>
		<?php relife_pagination(); ?>
	<?php else : ?>
		<p class="rl-muted"><?php esc_html_e( 'V tejto sekcii zatiaľ nič nemáme.', 'relife' ); ?></p>
	<?php endif; ?>
</div>
<?php
get_footer();
