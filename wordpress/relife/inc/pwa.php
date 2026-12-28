<?php
/**
 * Pridanie webu na plochu mobilu (PWA): manifest, ikony a meta pre iOS.
 *
 * @package Relife
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** Adresa manifestu (generuje sa dynamicky, aby mal správny názov a adresu webu). */
function relife_manifest_url(): string {
	return add_query_arg( 'relife-manifest', '1', home_url( '/' ) );
}

/** Odkazy v <head>: manifest a meta pre „aplikáciu“ na ploche. */
function relife_pwa_head(): void {
	$title = (string) get_bloginfo( 'name' );
	echo '<link rel="manifest" href="' . esc_url( relife_manifest_url() ) . '">' . "\n";
	echo '<meta name="mobile-web-app-capable" content="yes">' . "\n";
	echo '<meta name="apple-mobile-web-app-capable" content="yes">' . "\n";
	echo '<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">' . "\n";
	echo '<meta name="apple-mobile-web-app-title" content="' . esc_attr( $title ) . '">' . "\n";
}
add_action( 'wp_head', 'relife_pwa_head', 3 );

/** /?relife-manifest=1 → web app manifest (JSON). */
function relife_pwa_manifest(): void {
	if ( empty( $_GET['relife-manifest'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	$name = (string) get_bloginfo( 'name' );
	$u    = RELIFE_URI . '/assets/img/';
	if ( has_site_icon() ) {
		$icons = array(
			array( 'src' => get_site_icon_url( 192 ), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any' ),
			array( 'src' => get_site_icon_url( 512 ), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any' ),
		);
	} else {
		$icons = array(
			array( 'src' => $u . 'favicon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any' ),
			array( 'src' => $u . 'icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any' ),
		);
	}
	$manifest = array(
		'name'             => $name,
		'short_name'       => mb_substr( $name, 0, 12 ),
		'description'      => (string) get_bloginfo( 'description' ),
		'lang'             => get_bloginfo( 'language' ),
		'start_url'        => home_url( '/' ),
		'scope'            => home_url( '/' ),
		'display'          => 'standalone',
		'background_color' => '#131313',
		'theme_color'      => '#131313',
		'icons'            => $icons,
	);
	nocache_headers();
	header( 'Content-Type: application/manifest+json; charset=utf-8' );
	header( 'Cache-Control: public, max-age=3600' );
	echo wp_json_encode( $manifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ); // phpcs:ignore WordPress.Security.EscapeOutput
	exit;
}
add_action( 'template_redirect', 'relife_pwa_manifest', 0 );

/** Jednoduchý service worker (iba prepúšťa požiadavky): Chrome na Androide ho vyžaduje, aby ponúkol inštaláciu jedným ťuknutím. */
function relife_pwa_sw(): void {
	if ( empty( $_GET['relife-sw'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return;
	}
	nocache_headers();
	header( 'Content-Type: application/javascript; charset=utf-8' );
	header( 'Service-Worker-Allowed: ' . ( wp_parse_url( home_url( '/' ), PHP_URL_PATH ) ?: '/' ) );
	echo "self.addEventListener('install',function(){self.skipWaiting();});\nself.addEventListener('activate',function(e){e.waitUntil(self.clients.claim());});\nself.addEventListener('fetch',function(){});\n"; // phpcs:ignore WordPress.Security.EscapeOutput
	exit;
}
add_action( 'template_redirect', 'relife_pwa_sw', 0 );

function relife_pwa_register_sw(): void {
	$url   = add_query_arg( 'relife-sw', '1', home_url( '/' ) );
	$scope = (string) ( wp_parse_url( home_url( '/' ), PHP_URL_PATH ) ?: '/' );
	echo '<script>if("serviceWorker"in navigator){window.addEventListener("load",function(){navigator.serviceWorker.register(' . wp_json_encode( $url ) . ',{scope:' . wp_json_encode( $scope ) . '}).catch(function(){});});}</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
}
add_action( 'wp_footer', 'relife_pwa_register_sw', 99 );
