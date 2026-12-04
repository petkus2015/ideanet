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
