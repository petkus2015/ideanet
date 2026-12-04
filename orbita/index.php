<?php
/**
 * Orbita CMS – jediný vstupný bod. Všetky požiadavky (okrem existujúcich súborov) prechádzajú sem.
 */

declare(strict_types=1);

if ( version_compare( PHP_VERSION, '8.2.0', '<' ) ) {
	http_response_code( 500 );
	header( 'Content-Type: text/html; charset=utf-8' );
	exit( 'Orbita vyžaduje PHP 8.2 alebo novší. Na serveri beží PHP ' . htmlspecialchars( PHP_VERSION ) . '. Zmeňte verziu PHP v nastaveniach hostingu.' );
}

// Vstavaný server PHP (vývoj): statické súbory sa obslúžia priamo, citlivé priečinky nie.
if ( 'cli-server' === PHP_SAPI ) {
	$orbita_p = (string) parse_url( (string) $_SERVER['REQUEST_URI'], PHP_URL_PATH );
	$orbita_f = __DIR__ . $orbita_p;
	if ( '/' !== $orbita_p && is_file( $orbita_f ) && ! preg_match( '#^/(app|storage)/|\.php$#', $orbita_p ) ) {
		return false;
	}
}

require __DIR__ . '/app/bootstrap.php';

$orbita_path = request_path();

// Test presmerovania adries (volá ho inštalátor z prehliadača).
if ( '/orbita-rewrite-test' === $orbita_path ) {
	header( 'Content-Type: text/plain; charset=utf-8' );
	exit( 'orbita-ok' );
}

if ( ! is_installed() ) {
	if ( '/install' !== $orbita_path ) {
		redirect( 'index.php/install' );
	}
	Installer::run();
	exit;
}

if ( '/install' === $orbita_path ) {
	Installer::run(); // zobrazí „inštalácia je zamknutá“.
	exit;
}

if ( '/admin' === $orbita_path || str_starts_with( $orbita_path, '/admin/' ) ) {
	Admin::dispatch( $orbita_path );
} else {
	Front::dispatch( $orbita_path );
}
