<?php
/**
 * Dlaždica „Aktuálne meškania vlakov“ vo výpise kategórie Travel (druhý riadok, ako Lacné letenky v prvom).
 *
 * @package Relife
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adresa stránky s meškaniami vlakov: ručne zadaná v Prispôsobiť → RELIFE, inak prvá stránka so shortcodom [meskanie_vlakov].
 */
function relife_trains_url(): string {
	$manual = trim( (string) get_theme_mod( 'relife_trains_url', '' ) );
	if ( '' !== $manual ) {
		return (string) apply_filters( 'relife_trains_url', esc_url_raw( $manual ) );
	}
	$url = get_transient( 'relife_trains_url' );
	if ( ! is_string( $url ) ) {
		$url = '';
		global $wpdb;
		$id = (int) $wpdb->get_var( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_content LIKE '%[meskanie_vlakov%' ORDER BY ID ASC LIMIT 1" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( $id > 0 ) {
			$url = (string) get_permalink( $id );
		}
		set_transient( 'relife_trains_url', $url, HOUR_IN_SECONDS );
	}
	return (string) apply_filters( 'relife_trains_url', $url );
}

/**
 * Po uložení stránky sa adresa nájde znova.
 */
function relife_trains_url_flush(): void {
	delete_transient( 'relife_trains_url' );
}
add_action( 'save_post_page', 'relife_trains_url_flush' );
add_action( 'customize_save_after', 'relife_trains_url_flush' );

/**
 * Štvorcová dlaždica s odkazom na stránku Aktuálne meškania vlakov.
 */
function relife_trains_tile( string $color ): void {
	$url = relife_trains_url();
	if ( '' === $url ) {
		return;
	}
	?>
	<a class="rl-flight-tile rl-train-tile" href="<?php echo esc_url( $url ); ?>" style="background:<?php echo esc_attr( $color ); ?>">
		<svg class="rl-flight-tile__plane" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2C8 2 4 2.5 4 6v9.5A3.5 3.5 0 0 0 7.5 19L6 21v1h2l2-2h4l2 2h2v-1l-1.5-2a3.5 3.5 0 0 0 3.5-3.5V6c0-3.5-4-4-8-4zM7.5 16a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3zm9 0a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3zM18 10H6V6h12v4z"/></svg>
		<span class="rl-flight-tile__kicker"><?php esc_html_e( 'TRAVEL · VLAKY', 'relife' ); ?></span>
		<span class="rl-flight-tile__body">
			<span class="rl-flight-tile__title"><?php esc_html_e( 'Aktuálne meškania vlakov', 'relife' ); ?></span>
			<span class="rl-flight-tile__line"><?php esc_html_e( 'Odchody, príchody a meškanie vlakov na Slovensku v reálnom čase.', 'relife' ); ?></span>
		</span>
		<span class="rl-flight-tile__foot">
			<span></span>
			<span class="rl-flight-tile__go" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
		</span>
	</a>
	<?php
}
