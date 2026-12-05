<?php
defined( 'ORBITA_ROOT' ) || exit;

if ( ! method_exists( 'Cache', 'rules' ) ) {
	orbita_log( 'Starcache vyžaduje Orbitu 1.5.1 alebo novšiu.' );
	return;
}

/**
 * Starcache pre Orbitu – správa statickej cache (jadro ukladá HTML do storage/cache, plugin ju ovláda).
 */
final class Starcache {
	private const TTLS = array( 300 => '5 minút', 900 => '15 minút', 1800 => '30 minút', 3600 => '1 hodina', 21600 => '6 hodín', 86400 => '24 hodín' );

	public static function stats(): array {
		$n = 0;
		$size = 0;
		$old = 0;
		foreach ( glob( Cache::dir() . '/*.html' ) ?: array() as $f ) {
			++$n;
			$size += (int) filesize( $f );
			$old = 0 === $old ? (int) filemtime( $f ) : min( $old, (int) filemtime( $f ) );
		}
		return array( 'files' => $n, 'size' => $size, 'oldest' => $old );
	}

	private static function save_rules(): void {
		$ttl = (int) Settings::get( 'sc_ttl', '1800' );
		$ex  = array_values( array_filter( array_map( 'trim', preg_split( '/\R/', Settings::get( 'sc_exclude', '' ) ) ?: array() ) ) );
		$r   = array(
			'ttl'     => isset( self::TTLS[ $ttl ] ) ? $ttl : 1800,
			'exclude' => array_map( static fn( $x ) => '/' . ltrim( $x, '/' ), $ex ),
			'browser' => max( 0, min( 86400, (int) Settings::get( 'sc_browser', '0' ) ) ),
			'minify'  => '1' === Settings::get( 'sc_minify', '0' ),
		);
		@mkdir( Cache::dir(), 0755, true );
		file_put_contents( Cache::dir() . '/rules.json', json_encode( $r, JSON_UNESCAPED_UNICODE ), LOCK_EX );
	}

	/** URL adresy na zahriatie: úvod, rubriky, stránky a posledné články. */
	private static function urls(): array {
		$u = array( abs_url( '' ) );
		foreach ( Categories::all() as $c ) {
			$u[] = abs_url( 'kategoria/' . $c['slug'] );
		}
		foreach ( Db::all( "SELECT slug FROM posts WHERE status = 'published' AND (published_at IS NULL OR published_at <= ?) ORDER BY id DESC LIMIT 60", array( now() ) ) as $r ) {
			$u[] = abs_url( $r['slug'] );
		}
		return $u;
	}

	private static function warm(): array {
		$ok = 0;
		$bad = 0;
		$ctx = stream_context_create( array( 'http' => array( 'timeout' => 4, 'ignore_errors' => true, 'user_agent' => 'Starcache-warm' ) ) );
		foreach ( self::urls() as $url ) {
			$body = @file_get_contents( $url, false, $ctx );
			false === $body ? ++$bad : ++$ok;
		}
		return array( $ok, $bad );
	}

	public static function page( array $u ): string {
		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			$do = (string) ( $_POST['do'] ?? '' );
			if ( 'purge' === $do ) {
				Session::flash( 'ok', 'Cache vyčistená (' . Cache::flush() . ' stránok).' );
			} elseif ( 'purge_url' === $do ) {
				$p = '/' . trim( (string) parse_url( trim( (string) ( $_POST['path'] ?? '' ) ), PHP_URL_PATH ), '/' );
				$base = base_path();
				$f = Cache::file( ( '' === $base ? '' : $base ) . ( '/' === $p ? '/' : $p ) );
				Session::flash( 'ok', is_file( $f ) && @unlink( $f ) ? 'Stránka ' . $p . ' bola odstránená z cache.' : 'Stránka ' . $p . ' nebola v cache.' );
			} elseif ( 'warm' === $do ) {
				[ $ok, $bad ] = self::warm();
				Session::flash( 'ok', 'Cache zahriata: ' . $ok . ' stránok' . ( $bad ? ', ' . $bad . ' sa nepodarilo načítať.' : '.' ) );
			} elseif ( 'save' === $do ) {
				Cache::set_enabled( ! empty( $_POST['on'] ) );
				$ttl = (int) ( $_POST['ttl'] ?? 1800 );
				Settings::set( 'sc_ttl', (string) ( isset( self::TTLS[ $ttl ] ) ? $ttl : 1800 ) );
				Settings::set( 'sc_exclude', mb_substr( (string) ( $_POST['exclude'] ?? '' ), 0, 2000 ) );
				Settings::set( 'sc_browser', (string) max( 0, min( 86400, (int) ( $_POST['browser'] ?? 0 ) ) ) );
				Settings::set( 'sc_minify', ! empty( $_POST['minify'] ) ? '1' : '0' );
				self::save_rules();
				Cache::flush();
				Session::flash( 'ok', 'Nastavenia Starcache sú uložené, cache bola vyčistená.' );
			}
			redirect( 'admin/p/starcache' );
		}
		self::save_rules(); // pravidlá existujú aj pri prvom otvorení.
		return view( 'plugins/starcache/view', array( 's' => self::stats(), 'on' => Cache::enabled(), 'ttls' => self::TTLS, 'ttl' => Cache::rules()['ttl'], 'ex' => Settings::get( 'sc_exclude', '' ), 'browser' => (int) Settings::get( 'sc_browser', '0' ), 'minify' => '1' === Settings::get( 'sc_minify', '0' ), 'csrf' => Csrf::field() ) );
	}
}

Admin::register_page( 'starcache', 'Starcache', array( 'Starcache', 'page' ) );

// Tlačidlo „Vyčistiť cache“ v hornej lište administrácie.
Hooks::on(
	'admin_top',
	static function (): string {
		return '<form method="post" action="' . e( url( 'admin/p/starcache' ) ) . '">' . Csrf::field() . '<input type="hidden" name="do" value="purge"><button class="btn btn--sm" type="submit" title="Vymaže uložené stránky, web ich načíta nanovo">Vyčistiť cache</button></form>';
	}
);
