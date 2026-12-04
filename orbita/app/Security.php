<?php
/**
 * Orbita CMS – relácie, CSRF, obmedzenie pokusov, dvojfázové overenie (TOTP), prihlasovanie.
 */

declare(strict_types=1);

final class Session {
	public static function start(): void {
		if ( PHP_SESSION_ACTIVE === session_status() ) {
			return;
		}
		$dir = ORBITA_STORAGE . '/sessions';
		if ( ! is_dir( $dir ) ) {
			@mkdir( $dir, 0700, true );
		}
		if ( is_dir( $dir ) && is_writable( $dir ) ) {
			session_save_path( $dir );
		}
		session_name( 'orbita_s' );
		session_set_cookie_params(
			array(
				'lifetime' => 0,
				'path'     => base_path() . '/',
				'secure'   => is_https(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
		ini_set( 'session.use_strict_mode', '1' );
		ini_set( 'session.gc_maxlifetime', '28800' );
		session_start();
	}

	public static function flash( string $type, string $msg ): void {
		$_SESSION['flash'][] = array( $type, $msg );
	}

	public static function flashes(): array {
		$f = $_SESSION['flash'] ?? array();
		unset( $_SESSION['flash'] );
		return $f;
	}
}

final class Csrf {
	public static function token(): string {
		Session::start();
		if ( empty( $_SESSION['csrf'] ) ) {
			$_SESSION['csrf'] = bin2hex( random_bytes( 24 ) );
		}
		return (string) $_SESSION['csrf'];
	}

	public static function field(): string {
		return '<input type="hidden" name="_csrf" value="' . e( self::token() ) . '">';
	}

	/** Overí token z formulára alebo hlavičky X-CSRF-Token; pri chybe skončí. */
	public static function check(): void {
		Session::start();
		$sent = (string) ( $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '' );
		if ( '' === $sent || empty( $_SESSION['csrf'] ) || ! hash_equals( (string) $_SESSION['csrf'], $sent ) ) {
			http_response_code( 419 );
			echo 'Platnosť formulára vypršala. Vráťte sa späť, obnovte stránku a skúste to znova.';
			exit;
		}
	}
}

final class Throttle {
	/** Zablokuje po $max neúspešných pokusoch na $lock sekúnd. */
	public static function blocked( string $key ): int {
		$r = Db::one( 'SELECT hits, until_ts FROM throttle WHERE k = ?', array( $key ) );
		return $r && (int) $r['until_ts'] > time() ? (int) $r['until_ts'] - time() : 0;
	}

	public static function fail( string $key, int $max = 5, int $lock = 900 ): void {
		$r = Db::one( 'SELECT hits, until_ts FROM throttle WHERE k = ?', array( $key ) );
		if ( ! $r ) {
			Db::insert( 'throttle', array( 'k' => $key, 'hits' => 1, 'until_ts' => 0 ) );
			return;
		}
		$hits  = (int) $r['hits'] + 1;
		$until = $hits >= $max ? time() + $lock : 0;
		Db::update( 'throttle', array( 'hits' => $until ? 0 : $hits, 'until_ts' => $until ), 'k = ?', array( $key ) );
	}

	public static function clear( string $key ): void {
		Db::exec( 'DELETE FROM throttle WHERE k = ?', array( $key ) );
	}
}

final class Totp {
	private const ALPHA = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

	public static function secret(): string {
		return self::b32( random_bytes( 20 ) );
	}

	private static function b32( string $bin ): string {
		$bits = '';
		foreach ( str_split( $bin ) as $c ) {
			$bits .= str_pad( decbin( ord( $c ) ), 8, '0', STR_PAD_LEFT );
		}
		$out = '';
		foreach ( str_split( $bits, 5 ) as $chunk ) {
			$out .= self::ALPHA[ bindec( str_pad( $chunk, 5, '0' ) ) ];
		}
		return $out;
	}

	private static function unb32( string $s ): string {
		$bits = '';
		foreach ( str_split( strtoupper( $s ) ) as $c ) {
			$p = strpos( self::ALPHA, $c );
			if ( false !== $p ) {
				$bits .= str_pad( decbin( $p ), 5, '0', STR_PAD_LEFT );
			}
		}
		$out = '';
		foreach ( str_split( $bits, 8 ) as $byte ) {
			if ( 8 === strlen( $byte ) ) {
				$out .= chr( bindec( $byte ) );
			}
		}
		return $out;
	}

	public static function code( string $secret, ?int $time = null ): string {
		$counter = intdiv( $time ?? time(), 30 );
		$hash    = hash_hmac( 'sha1', pack( 'N*', 0, $counter ), self::unb32( $secret ), true );
		$o       = ord( $hash[19] ) & 0xf;
		$n       = ( ( ord( $hash[ $o ] ) & 0x7f ) << 24 ) | ( ord( $hash[ $o + 1 ] ) << 16 ) | ( ord( $hash[ $o + 2 ] ) << 8 ) | ord( $hash[ $o + 3 ] );
		return str_pad( (string) ( $n % 1000000 ), 6, '0', STR_PAD_LEFT );
	}

	public static function verify( string $secret, string $code ): bool {
		$code = preg_replace( '/\s+/', '', $code ) ?? '';
		if ( ! preg_match( '/^\d{6}$/', $code ) ) {
			return false;
		}
		for ( $i = -1; $i <= 1; $i++ ) {
			if ( hash_equals( self::code( $secret, time() + 30 * $i ), $code ) ) {
				return true;
			}
		}
		return false;
	}

	public static function uri( string $secret, string $account, string $issuer ): string {
		return 'otpauth://totp/' . rawurlencode( $issuer . ':' . $account ) . '?secret=' . $secret . '&issuer=' . rawurlencode( $issuer ) . '&digits=6&period=30';
	}
}

final class Auth {
	public static function hash( string $pass ): string {
		return password_hash( $pass, defined( 'PASSWORD_ARGON2ID' ) ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT );
	}

	public static function user(): ?array {
		Session::start();
		$id = (int) ( $_SESSION['uid'] ?? 0 );
		if ( ! $id ) {
			return null;
		}
		static $cache = array();
		return $cache[ $id ] ??= Db::one( 'SELECT * FROM users WHERE id = ?', array( $id ) );
	}

	public static function login( array $user ): void {
		session_regenerate_id( true );
		$_SESSION['uid'] = (int) $user['id'];
		unset( $_SESSION['pending_uid'] );
		Db::update( 'users', array( 'last_login' => now() ), 'id = ?', array( $user['id'] ) );
	}

	public static function logout(): void {
		Session::start();
		$_SESSION = array();
		session_destroy();
	}

	public static function can( string $cap ): bool {
		$u = self::user();
		if ( ! $u ) {
			return false;
		}
		$caps = array(
			'admin'  => array( 'content', 'publish', 'others', 'media', 'categories', 'plugins', 'users', 'settings' ),
			'editor' => array( 'content', 'publish', 'others', 'media', 'categories' ),
			'author' => array( 'content', 'media' ),
		);
		return in_array( $cap, $caps[ $u['role'] ] ?? array(), true );
	}

	/** Vyžaduje prihlásenie (a oprávnenie), inak presmeruje. */
	public static function require( string $cap = '' ): array {
		$u = self::user();
		if ( ! $u ) {
			redirect( 'admin/login' );
		}
		if ( '' !== $cap && ! self::can( $cap ) ) {
			http_response_code( 403 );
			echo view( 'app/views/admin/forbidden' );
			exit;
		}
		return $u;
	}
}

function send_security_headers( bool $admin = false ): void {
	if ( headers_sent() ) {
		return;
	}
	header( 'X-Content-Type-Options: nosniff' );
	header( 'Referrer-Policy: strict-origin-when-cross-origin' );
	header( 'Permissions-Policy: camera=(), microphone=(), geolocation=()' );
	header( 'Cross-Origin-Opener-Policy: same-origin' );
	if ( is_https() ) {
		header( 'Strict-Transport-Security: max-age=31536000' );
	}
	if ( $admin ) {
		header( 'X-Frame-Options: DENY' );
		header( 'Cache-Control: no-store' );
		header( "Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'" );
	}
}
