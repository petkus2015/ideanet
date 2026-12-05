<?php
/**
 * Orbita CMS – háky (hooks) a pluginy. Plugin = priečinok plugins/<slug>/ s plugin.json a plugin.php.
 *
 * Háky: the_content (filter), head, footer (výstup), post_saved (udalosť).
 */

declare(strict_types=1);

final class Hooks {
	private static array $h = array();

	public static function on( string $name, callable $fn, int $priority = 10 ): void {
		self::$h[ $name ][ $priority ][] = $fn;
	}

	public static function filter( string $name, mixed $value, mixed ...$args ): mixed {
		foreach ( self::sorted( $name ) as $fn ) {
			$value = $fn( $value, ...$args );
		}
		return $value;
	}

	/** Zozbiera textový výstup všetkých funkcií. */
	public static function output( string $name, mixed ...$args ): string {
		$out = '';
		foreach ( self::sorted( $name ) as $fn ) {
			$out .= (string) $fn( ...$args );
		}
		return $out;
	}

	public static function fire( string $name, mixed ...$args ): void {
		foreach ( self::sorted( $name ) as $fn ) {
			$fn( ...$args );
		}
	}

	private static function sorted( string $name ): array {
		if ( empty( self::$h[ $name ] ) ) {
			return array();
		}
		ksort( self::$h[ $name ] );
		return array_merge( ...self::$h[ $name ] );
	}
}

final class Plugins {
	public static function dir(): string {
		return ORBITA_ROOT . '/plugins';
	}

	/** Všetky nájdené pluginy s metaúdajmi a stavom. */
	public static function all(): array {
		$out     = array();
		$enabled = array();
		foreach ( Db::all( 'SELECT slug, enabled FROM plugins' ) as $r ) {
			$enabled[ $r['slug'] ] = (int) $r['enabled'];
		}
		foreach ( glob( self::dir() . '/*', GLOB_ONLYDIR ) ?: array() as $d ) {
			$slug = basename( $d );
			$f    = $d . '/plugin.json';
			if ( ! preg_match( '/^[a-z0-9-]+$/', $slug ) || ! is_file( $f ) || ! is_file( $d . '/plugin.php' ) ) {
				continue;
			}
			$m = json_decode( (string) file_get_contents( $f ), true );
			if ( ! is_array( $m ) ) {
				continue;
			}
			$out[] = array(
				'slug'        => $slug,
				'name'        => (string) ( $m['name'] ?? $slug ),
				'version'     => (string) ( $m['version'] ?? '1.0' ),
				'author'      => (string) ( $m['author'] ?? '' ),
				'description' => (string) ( $m['description'] ?? '' ),
				'permissions' => (array) ( $m['permissions'] ?? array() ),
				'enabled'     => ! empty( $enabled[ $slug ] ),
			);
		}
		return $out;
	}

	public static function load_enabled(): void {
		foreach ( Db::all( 'SELECT slug FROM plugins WHERE enabled = 1' ) as $r ) {
			$slug = (string) $r['slug'];
			$file = self::dir() . '/' . $slug . '/plugin.php';
			if ( preg_match( '/^[a-z0-9-]+$/', $slug ) && is_file( $file ) ) {
				try {
					require_once $file;
				} catch ( Throwable $t ) {
					orbita_log( 'Plugin ' . $slug . ': ' . $t->getMessage() );
				}
			}
		}
	}

	public static function toggle( string $slug, bool $on ): void {
		if ( ! preg_match( '/^[a-z0-9-]+$/', $slug ) || ! is_file( self::dir() . '/' . $slug . '/plugin.php' ) ) {
			return;
		}
		if ( null === Db::val( 'SELECT slug FROM plugins WHERE slug = ?', array( $slug ) ) ) {
			Db::insert( 'plugins', array( 'slug' => $slug, 'enabled' => $on ? 1 : 0 ) );
		} else {
			Db::update( 'plugins', array( 'enabled' => $on ? 1 : 0 ), 'slug = ?', array( $slug ) );
		}
		Cache::flush();
	}
}

/** Inštalácia a odstránenie tém a pluginov zo ZIP súboru. */
final class Packages {
	private const EXT       = array( 'php', 'css', 'js', 'json', 'txt', 'md', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'svg', 'ico', 'woff', 'woff2', 'ttf', 'otf', 'html' );
	private const MAX_BYTES = 60 * 1024 * 1024;
	private const MAX_FILES = 2000;

	private static function base( string $kind ): string {
		return ORBITA_ROOT . '/' . ( 'themes' === $kind ? 'themes' : 'plugins' );
	}

	/**
	 * Rozbalí ZIP do themes/<slug>/ alebo plugins/<slug>/. Vráti array( slug, nový|prepísaný ).
	 */
	public static function install( string $zip_path, string $kind, bool $replace, string $orig_name = '' ): array {
		if ( ! class_exists( 'ZipArchive' ) ) {
			throw new RuntimeException( 'Na serveri chýba rozšírenie PHP zip.' );
		}
		$zip = new ZipArchive();
		if ( true !== $zip->open( $zip_path ) ) {
			throw new RuntimeException( 'Súbor nie je platný ZIP.' );
		}
		if ( $zip->numFiles < 1 || $zip->numFiles > self::MAX_FILES ) {
			throw new RuntimeException( 'ZIP je prázdny alebo obsahuje príliš veľa súborov.' );
		}
		$names = array();
		$total = 0;
		for ( $i = 0; $i < $zip->numFiles; $i++ ) {
			$st = $zip->statIndex( $i );
			$n  = str_replace( '\\', '/', (string) $st['name'] );
			if ( str_starts_with( $n, '__MACOSX/' ) || str_ends_with( $n, '.DS_Store' ) ) {
				continue;
			}
			if ( '' === $n || str_starts_with( $n, '/' ) || str_contains( $n, '../' ) || preg_match( '/^[A-Za-z]:/', $n ) || str_contains( $n, "\0" ) ) {
				throw new RuntimeException( 'ZIP obsahuje nebezpečnú cestu.' );
			}
			$names[ $i ] = $n;
			$total      += (int) $st['size'];
		}
		if ( $total > self::MAX_BYTES ) {
			throw new RuntimeException( 'Obsah ZIPu je príliš veľký.' );
		}
		// Spoločný koreňový priečinok (themes/relife/... alebo relife/...).
		$files = array_filter( $names, static fn( $n ) => ! str_ends_with( $n, '/' ) );
		$marker = 'themes' === $kind ? 'layout.php' : 'plugin.php';
		$prefix = null;
		foreach ( $files as $n ) {
			if ( basename( $n ) === $marker ) {
				$dir = dirname( $n );
				if ( null === $prefix || strlen( $dir ) < strlen( $prefix ) ) {
					$prefix = $dir;
				}
			}
		}
		if ( null === $prefix ) {
			throw new RuntimeException( 'themes' === $kind ? 'ZIP neobsahuje tému (chýba layout.php).' : 'ZIP neobsahuje plugin (chýba plugin.php).' );
		}
		$prefix = '.' === $prefix ? '' : $prefix . '/';
		$slug   = '' === $prefix ? slugify( pathinfo( $orig_name, PATHINFO_FILENAME ) ) : basename( rtrim( $prefix, '/' ) );
		if ( 'themes' === $kind && '' === $prefix ) {
			$m    = json_decode( (string) $zip->getFromName( 'theme.json' ), true );
			$slug = slugify( (string) ( $m['name'] ?? '' ) ) ?: $slug;
		}
		$slug = preg_replace( '/-\d+(\.\d+)*$/', '', $slug ) ?? $slug; // relife-1.0.0 -> relife
		if ( ! preg_match( '/^[a-z0-9-]{1,60}$/', $slug ) ) {
			throw new RuntimeException( 'Názov balíka nie je platný (povolené: a-z, 0-9, pomlčka).' );
		}
		$dest   = self::base( $kind ) . '/' . $slug;
		$exists = is_dir( $dest );
		if ( $exists && ! $replace ) {
			throw new RuntimeException( ( 'themes' === $kind ? 'Téma' : 'Plugin' ) . ' „' . $slug . '“ už existuje. Zaškrtnite „Prepísať existujúcu“.' );
		}
		// Najprv skontroluje všetky súbory, až potom zapisuje.
		$plan = array();
		foreach ( $files as $i => $n ) {
			if ( ! str_starts_with( $n, $prefix ) ) {
				continue;
			}
			$rel = substr( $n, strlen( $prefix ) );
			$ext = strtolower( pathinfo( $rel, PATHINFO_EXTENSION ) );
			if ( '' === $rel || str_starts_with( basename( $rel ), '.' ) || ! in_array( $ext, self::EXT, true ) ) {
				if ( 'txt' === $ext || '' === $rel ) {
					continue;
				}
				throw new RuntimeException( 'ZIP obsahuje nepovolený súbor: ' . $rel );
			}
			$plan[ $i ] = $rel;
		}
		if ( ! $plan ) {
			throw new RuntimeException( 'ZIP je prázdny.' );
		}
		$tmp = ORBITA_STORAGE . '/cache/pkg-' . bin2hex( random_bytes( 4 ) );
		foreach ( $plan as $i => $rel ) {
			$to = $tmp . '/' . $rel;
			if ( ! is_dir( dirname( $to ) ) && ! @mkdir( dirname( $to ), 0755, true ) ) {
				throw new RuntimeException( 'Do dočasného priečinka sa nedá zapisovať (storage/cache).' );
			}
			$data = $zip->getFromIndex( $i );
			if ( false === $data || false === file_put_contents( $to, $data ) ) {
				throw new RuntimeException( 'Súbor ' . $rel . ' sa nepodarilo rozbaliť.' );
			}
		}
		$zip->close();
		if ( $exists ) {
			self::rrmdir( $dest );
		}
		if ( ! @rename( $tmp, $dest ) ) {
			self::copy_dir( $tmp, $dest );
			self::rrmdir( $tmp );
		}
		if ( ! is_file( $dest . '/' . $marker ) ) {
			throw new RuntimeException( 'Inštalácia zlyhala (skontrolujte práva zápisu do priečinka ' . ( 'themes' === $kind ? 'themes' : 'plugins' ) . '/).' );
		}
		Cache::flush();
		return array( $slug, $exists ? 'prepísaná' : 'nainštalovaná' );
	}

	public static function remove( string $kind, string $slug ): void {
		if ( ! preg_match( '/^[a-z0-9-]+$/', $slug ) ) {
			return;
		}
		$d = self::base( $kind ) . '/' . $slug;
		if ( is_dir( $d ) && str_starts_with( (string) realpath( $d ), (string) realpath( self::base( $kind ) ) . DIRECTORY_SEPARATOR ) ) {
			self::rrmdir( $d );
		}
	}

	public static function rrmdir( string $d ): void {
		foreach ( glob( $d . '/{,.}*[!.]*', GLOB_BRACE ) ?: array() as $f ) {
			is_dir( $f ) && ! is_link( $f ) ? self::rrmdir( $f ) : @unlink( $f );
		}
		@rmdir( $d );
	}

	private static function copy_dir( string $from, string $to ): void {
		@mkdir( $to, 0755, true );
		foreach ( glob( $from . '/*' ) ?: array() as $f ) {
			is_dir( $f ) ? self::copy_dir( $f, $to . '/' . basename( $f ) ) : copy( $f, $to . '/' . basename( $f ) );
		}
	}
}
