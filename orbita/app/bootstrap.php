<?php
/**
 * Orbita CMS – jadro: konštanty, pomocné funkcie, načítanie tried.
 */

declare(strict_types=1);

const ORBITA_VERSION = '1.4.0';
const ORBITA_MIN_PHP = '8.2.0';
/** Adresa servera štatistík inštalácií (prázdne = vypnuté; dá sa nastaviť aj v Nastaveniach). */
const ORBITA_STATS_URL = '';
define('ORBITA_ROOT', dirname(__DIR__));
define('ORBITA_STORAGE', ORBITA_ROOT . '/storage');

foreach ( array( 'Db', 'Security', 'Markdown', 'Models', 'Plugins', 'Stats', 'Installer', 'Front', 'Admin' ) as $orbita_class_file ) {
	require_once __DIR__ . '/' . $orbita_class_file . '.php';
}

/** Bezpečný výpis do HTML. */
function e( null|string|int|float $s ): string {
	return htmlspecialchars( (string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
}

function is_https(): bool {
	return ( ! empty( $_SERVER['HTTPS'] ) && 'off' !== $_SERVER['HTTPS'] )
		|| ( ( $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '' ) === 'https' )
		|| ( (int) ( $_SERVER['SERVER_PORT'] ?? 0 ) === 443 );
}

/** Podadresár, v ktorom Orbita beží ('' pre koreň domény). */
function base_path(): string {
	static $b = null;
	if ( null === $b ) {
		$dir = str_replace( '\\', '/', dirname( (string) ( $_SERVER['SCRIPT_NAME'] ?? '/index.php' ) ) );
		$b   = '/' === $dir || '.' === $dir ? '' : rtrim( $dir, '/' );
	}
	return $b;
}

function url( string $path = '' ): string {
	return base_path() . '/' . ltrim( $path, '/' );
}

function abs_url( string $path = '' ): string {
	$host = preg_replace( '/[^A-Za-z0-9.\-:\[\]]/', '', (string) ( $_SERVER['HTTP_HOST'] ?? 'localhost' ) );
	return ( is_https() ? 'https://' : 'http://' ) . $host . url( $path );
}

function redirect( string $to, int $code = 302 ): never {
	header( 'Location: ' . ( preg_match( '#^https?://#', $to ) ? $to : url( $to ) ), true, $code );
	exit;
}

/** Cesta požiadavky bez podadresára a query ('/' pre úvodnú). */
function request_path(): string {
	$path = (string) parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '/' ), PHP_URL_PATH );
	$path = rawurldecode( $path );
	$b    = base_path();
	if ( '' !== $b && str_starts_with( $path, $b ) ) {
		$path = substr( $path, strlen( $b ) );
	}
	if ( str_starts_with( $path, '/index.php' ) ) {
		$path = substr( $path, strlen( '/index.php' ) );
	}
	$path = '/' . trim( $path, '/' );
	return '//' === $path ? '/' : $path;
}

function now(): string {
	return gmdate( 'Y-m-d H:i:s' );
}

function slugify( string $s ): string {
	$map = array( 'á' => 'a', 'ä' => 'a', 'č' => 'c', 'ď' => 'd', 'é' => 'e', 'ě' => 'e', 'í' => 'i', 'ĺ' => 'l', 'ľ' => 'l', 'ň' => 'n', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o', 'ŕ' => 'r', 'ř' => 'r', 'š' => 's', 'ť' => 't', 'ú' => 'u', 'ů' => 'u', 'ü' => 'u', 'ý' => 'y', 'ž' => 'z', 'ß' => 'ss' );
	$s   = strtr( mb_strtolower( trim( $s ), 'UTF-8' ), $map );
	$s   = preg_replace( '/[^a-z0-9]+/', '-', $s ) ?? '';
	return trim( substr( $s, 0, 120 ), '-' );
}

/** Dátum v časovej zóne webu. */
function fmt_date( ?string $utc, string $format = 'j. n. Y' ): string {
	if ( ! $utc ) {
		return '';
	}
	try {
		$d = new DateTimeImmutable( $utc, new DateTimeZone( 'UTC' ) );
		return $d->setTimezone( new DateTimeZone( Settings::get( 'timezone', 'Europe/Bratislava' ) ) )->format( $format );
	} catch ( Throwable ) {
		return $utc;
	}
}

function json_out( array $data, int $code = 200 ): never {
	http_response_code( $code );
	header( 'Content-Type: application/json; charset=utf-8' );
	echo json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	exit;
}

function config(): array {
	static $c = null;
	if ( null === $c ) {
		$f = ORBITA_STORAGE . '/config.php';
		$c = is_file( $f ) ? ( require $f ) : array();
	}
	return is_array( $c ) ? $c : array();
}

function is_installed(): bool {
	return is_file( ORBITA_STORAGE . '/installed.lock' ) && is_file( ORBITA_STORAGE . '/config.php' );
}

/** Vykreslí šablónu z priečinka app/views alebo témy; vráti HTML. */
function view( string $file, array $vars = array() ): string {
	$path = ORBITA_ROOT . '/' . $file . '.php';
	if ( ! is_file( $path ) ) {
		return '';
	}
	extract( $vars, EXTR_SKIP );
	ob_start();
	include $path;
	return (string) ob_get_clean();
}

function orbita_log( string $msg ): void {
	@file_put_contents( ORBITA_STORAGE . '/logs/orbita.log', '[' . gmdate( 'c' ) . '] ' . $msg . "\n", FILE_APPEND | LOCK_EX );
}

set_exception_handler(
	static function ( Throwable $t ): void {
		orbita_log( get_class( $t ) . ': ' . $t->getMessage() . ' @ ' . $t->getFile() . ':' . $t->getLine() );
		if ( ! headers_sent() ) {
			http_response_code( 500 );
			header( 'Content-Type: text/html; charset=utf-8' );
		}
		$debug = ! empty( $_SERVER['ORBITA_DEBUG'] );
		echo '<!doctype html><meta charset="utf-8"><title>Chyba</title><body style="font:16px system-ui;background:#05070A;color:#F2F5F7;padding:48px"><h1 style="font-weight:300">Niečo sa pokazilo</h1><p>Chyba bola zapísaná do protokolu (storage/logs/orbita.log).</p>' . ( $debug ? '<pre>' . e( (string) $t ) . '</pre>' : '' ) . '</body>';
		exit;
	}
);
