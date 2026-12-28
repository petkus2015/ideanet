<?php
/**
 * RELIFE – funkcie témy.
 *
 * @package Relife
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'RELIFE_VERSION', (string) wp_get_theme( get_template() )->get( 'Version' ) ); // Verzia sa berie z hlavičky style.css.
define( 'RELIFE_DIR', get_template_directory() );
define( 'RELIFE_URI', get_template_directory_uri() );

require_once RELIFE_DIR . '/inc/setup.php';
require_once RELIFE_DIR . '/inc/content-model.php';
require_once RELIFE_DIR . '/inc/template-tags.php';
require_once RELIFE_DIR . '/inc/embeds.php';
require_once RELIFE_DIR . '/inc/comments-off.php';
require_once RELIFE_DIR . '/inc/performance.php';
require_once RELIFE_DIR . '/inc/analytics.php';
require_once RELIFE_DIR . '/inc/adsense-check.php';
require_once RELIFE_DIR . '/inc/stats.php';
require_once RELIFE_DIR . '/inc/polls.php';
require_once RELIFE_DIR . '/inc/charts.php';
require_once RELIFE_DIR . '/inc/places.php';
require_once RELIFE_DIR . '/inc/places-guide.php';
require_once RELIFE_DIR . '/inc/next-article.php';
require_once RELIFE_DIR . '/inc/ads.php';
require_once RELIFE_DIR . '/inc/tables.php';
require_once RELIFE_DIR . '/inc/redirects.php';
require_once RELIFE_DIR . '/inc/smtp.php';
require_once RELIFE_DIR . '/inc/advertise.php';
require_once RELIFE_DIR . '/inc/orders.php';
require_once RELIFE_DIR . '/inc/flights.php';
require_once RELIFE_DIR . '/inc/trains.php';
require_once RELIFE_DIR . '/inc/pwa.php';
require_once RELIFE_DIR . '/inc/customizer.php';
require_once RELIFE_DIR . '/inc/demo-content.php';
