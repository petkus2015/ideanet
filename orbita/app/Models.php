<?php
/**
 * Orbita CMS – nastavenia, obsah, kategórie, médiá, cache.
 */

declare(strict_types=1);

final class Settings {
	private static ?array $all = null;

	public static function all(): array {
		if ( null === self::$all ) {
			self::$all = array();
			foreach ( Db::all( 'SELECT k, v FROM settings' ) as $r ) {
				self::$all[ $r['k'] ] = $r['v'];
			}
		}
		return self::$all;
	}

	public static function get( string $k, string $default = '' ): string {
		$a = self::all();
		return isset( $a[ $k ] ) ? (string) $a[ $k ] : $default;
	}

	public static function set( string $k, string $v ): void {
		if ( null === Db::val( 'SELECT k FROM settings WHERE k = ?', array( $k ) ) ) {
			Db::insert( 'settings', array( 'k' => $k, 'v' => $v ) );
		} else {
			Db::update( 'settings', array( 'v' => $v ), 'k = ?', array( $k ) );
		}
		self::$all = null;
	}
}

final class Cache {
	public static function dir(): string {
		return ORBITA_STORAGE . '/cache';
	}

	public static function enabled(): bool {
		return ! is_file( self::dir() . '/disabled' );
	}

	public static function set_enabled( bool $on ): void {
		@mkdir( self::dir(), 0755, true );
		$f = self::dir() . '/disabled';
		if ( $on && is_file( $f ) ) {
			unlink( $f );
		} elseif ( ! $on ) {
			file_put_contents( $f, '1' );
		}
	}

	/** Pravidlá cache zapísané pluginom Starcache (storage/cache/rules.json): ttl, exclude[], browser, minify. */
	public static function rules(): array {
		static $r = null;
		if ( null === $r ) {
			$j = json_decode( (string) @file_get_contents( self::dir() . '/rules.json' ), true );
			$r = array_merge( array( 'ttl' => 1800, 'exclude' => array(), 'browser' => 0, 'minify' => false ), is_array( $j ) ? $j : array() );
		}
		return $r;
	}

	/** Je táto adresa vylúčená z cache? (predpona alebo presná zhoda) */
	public static function excluded( string $path ): bool {
		foreach ( (array) self::rules()['exclude'] as $x ) {
			$x = (string) $x;
			if ( '' !== $x && ( $path === $x || str_starts_with( $path, rtrim( $x, '/' ) . '/' ) || ( str_ends_with( $x, '*' ) && str_starts_with( $path, rtrim( $x, '*' ) ) ) ) ) {
				return true;
			}
		}
		return false;
	}

	/** Opatrné zmenšenie HTML: odstráni komentáre a medzery medzi značkami mimo pre/textarea/script/style. */
	public static function minify( string $html ): string {
		$keep = array();
		$html = (string) preg_replace_callback( '#<(pre|textarea|script|style)\b.*?</\1>#is', static function ( array $m ) use ( &$keep ): string {
			$keep[] = $m[0];
			return "\x01" . ( count( $keep ) - 1 ) . "\x02";
		}, $html );
		$html = (string) preg_replace( '/<!--(?!\[if|<!).*?-->/s', '', $html );
		$html = (string) preg_replace( '/>\s+</', '> <', $html );
		$html = (string) preg_replace( '/[ \t]*\n[ \t\n]*/', "\n", $html );
		return (string) preg_replace_callback( '/\x01(\d+)\x02/', static fn( array $m ): string => $keep[ (int) $m[1] ] ?? '', $html );
	}

	public static function file( string $key ): string {
		return self::dir() . '/' . md5( $key ) . '.html';
	}

	public static function flush(): int {
		$n = 0;
		foreach ( glob( self::dir() . '/*.html' ) ?: array() as $f ) {
			if ( @unlink( $f ) ) {
				++$n;
			}
		}
		return $n;
	}
}

final class Posts {
	public const STATUSES = array( 'draft' => 'Koncept', 'review' => 'Na schválenie', 'published' => 'Publikované' );

	/** Verejne viditeľné: publikované a s dátumom v minulosti. */
	private static function visible(): string {
		return "p.status = 'published' AND (p.published_at IS NULL OR p.published_at <= '" . now() . "')";
	}

	public static function find( int $id ): ?array {
		return Db::one( 'SELECT * FROM posts WHERE id = ?', array( $id ) );
	}

	public static function by_slug( string $slug, bool $public = true ): ?array {
		$sql = 'SELECT p.*, c.name AS cat_name, c.slug AS cat_slug, u.name AS author_name FROM posts p LEFT JOIN categories c ON c.id = p.category_id LEFT JOIN users u ON u.id = p.author_id WHERE p.slug = ?' . ( $public ? ' AND ' . self::visible() : '' );
		return Db::one( $sql, array( $slug ) );
	}

	public static function published( int $limit, int $offset = 0, ?int $cat = null, string $q = '' ): array {
		$where = "p.type = 'post' AND " . self::visible();
		$p     = array();
		if ( $cat ) {
			$where .= ' AND p.category_id = ?';
			$p[]    = $cat;
		}
		if ( '' !== $q ) {
			$where .= ' AND (p.title LIKE ? OR p.body LIKE ?)';
			$like   = '%' . str_replace( array( '%', '_' ), array( '\\%', '\\_' ), $q ) . '%';
			$p[]    = $like;
			$p[]    = $like;
		}
		$sql = "SELECT p.*, c.name AS cat_name, c.slug AS cat_slug, u.name AS author_name, m.path AS img, m.alt AS img_alt FROM posts p LEFT JOIN categories c ON c.id = p.category_id LEFT JOIN users u ON u.id = p.author_id LEFT JOIN media m ON m.id = p.media_id WHERE $where ORDER BY p.published_at DESC, p.id DESC LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset;
		return Db::all( $sql, $p );
	}

	public static function count_published( ?int $cat = null, string $q = '' ): int {
		$where = "p.type = 'post' AND " . self::visible();
		$p     = array();
		if ( $cat ) {
			$where .= ' AND p.category_id = ?';
			$p[]    = $cat;
		}
		if ( '' !== $q ) {
			$where .= ' AND (p.title LIKE ? OR p.body LIKE ?)';
			$like   = '%' . str_replace( array( '%', '_' ), array( '\\%', '\\_' ), $q ) . '%';
			$p[]    = $like;
			$p[]    = $like;
		}
		return (int) Db::val( "SELECT COUNT(*) FROM posts p WHERE $where", $p );
	}

	public static function pages(): array {
		return Db::all( "SELECT p.id, p.title, p.slug FROM posts p WHERE p.type = 'page' AND " . self::visible() . ' ORDER BY p.title' );
	}

	public static function image( ?int $media_id ): ?array {
		return $media_id ? Db::one( 'SELECT * FROM media WHERE id = ?', array( $media_id ) ) : null;
	}

	/** Zoznam v administrácii. */
	public static function admin_list( string $type, string $status, string $q, ?int $author, int $limit, int $offset, bool $oldest = false ): array {
		[ $where, $p ] = self::admin_where( $type, $status, $q, $author );
		return Db::all( "SELECT p.*, c.name AS cat_name, u.name AS author_name FROM posts p LEFT JOIN categories c ON c.id = p.category_id LEFT JOIN users u ON u.id = p.author_id WHERE $where ORDER BY p.updated_at " . ( $oldest ? 'ASC, p.id ASC' : 'DESC, p.id DESC' ) . " LIMIT " . (int) $limit . ' OFFSET ' . (int) $offset, $p );
	}

	public static function admin_count( string $type, string $status, string $q, ?int $author ): int {
		[ $where, $p ] = self::admin_where( $type, $status, $q, $author );
		return (int) Db::val( "SELECT COUNT(*) FROM posts p WHERE $where", $p );
	}

	private static function admin_where( string $type, string $status, string $q, ?int $author ): array {
		$where = 'p.type = ?';
		$p     = array( $type );
		if ( isset( self::STATUSES[ $status ] ) ) {
			$where .= ' AND p.status = ?';
			$p[]    = $status;
		}
		if ( '' !== $q ) {
			$where .= " AND (p.title LIKE ? ESCAPE '\\' OR p.slug LIKE ? ESCAPE '\\' OR p.body LIKE ? ESCAPE '\\')";
			$like   = '%' . str_replace( array( '\\', '%', '_' ), array( '\\\\', '\\%', '\\_' ), $q ) . '%';
			array_push( $p, $like, $like, $like );
		}
		if ( $author ) {
			$where .= ' AND p.author_id = ?';
			$p[]    = $author;
		}
		return array( $where, $p );
	}

	/** Jedinečný slug (číslovanie pri kolízii). */
	public static function unique_slug( string $base, int $except_id = 0 ): string {
		$base = '' === slugify( $base ) ? 'obsah' : slugify( $base );
		$slug = $base;
		$i    = 2;
		$bad  = array( 'admin', 'install', 'kategoria', 'hladat', 'rss', 'sitemap', 'robots', 'uploads', 'assets', 'themes', 'plugins', 'storage', 'app' );
		while ( in_array( $slug, $bad, true ) || Db::val( 'SELECT id FROM posts WHERE slug = ? AND id <> ?', array( $slug, $except_id ) ) ) {
			$slug = $base . '-' . $i++;
		}
		return $slug;
	}

	public static function reading_minutes( string $body ): int {
		return max( 1, (int) ceil( str_word_count( strip_tags( $body ) ) / 200 ) );
	}
}

final class Categories {
	public static function all(): array {
		return Db::all( "SELECT c.*, (SELECT COUNT(*) FROM posts p WHERE p.category_id = c.id AND p.type = 'post' AND p.status = 'published') AS n FROM categories c ORDER BY c.name" );
	}

	public static function by_slug( string $slug ): ?array {
		return Db::one( 'SELECT * FROM categories WHERE slug = ?', array( $slug ) );
	}
}

/** Témy: priečinok themes/<slug>/ s layout.php (+ home, post, page, 404, theme.css, theme.json). */
final class Theme {
	public static function exists( string $slug ): bool {
		return (bool) preg_match( '/^[a-z0-9-]+$/', $slug ) && is_file( ORBITA_ROOT . '/themes/' . $slug . '/layout.php' );
	}

	/** Aktívna téma; chýbajúca alebo neplatná sa nahradí základnou „orbita“. */
	public static function slug(): string {
		static $s = null;
		if ( null === $s ) {
			$def = trim( (string) @file_get_contents( ORBITA_ROOT . '/themes/default.txt' ) );
			$cur = Settings::get( 'theme', '' !== $def ? $def : 'orbita' );
			$s   = self::exists( $cur ) ? $cur : 'orbita';
		}
		return $s;
	}

	/** Načíta themes/<aktívna>/theme.php (háky, vlastné adresy, stránky v administrácii). */
	public static function boot(): void {
		$f = ORBITA_ROOT . '/themes/' . self::slug() . '/theme.php';
		if ( is_file( $f ) ) {
			try {
				require_once $f;
			} catch ( Throwable $t ) {
				orbita_log( 'Téma: ' . $t->getMessage() );
			}
		}
	}

	/** Šablóna aktívnej témy, inak základnej. */
	public static function tpl( string $name ): string {
		$p = 'themes/' . self::slug() . '/' . $name;
		return is_file( ORBITA_ROOT . '/' . $p . '.php' ) ? $p : 'themes/orbita/' . $name;
	}

	public static function asset( string $file ): string {
		return url( 'themes/' . self::slug() . '/' . $file ) . '?v=' . ORBITA_VERSION;
	}

	public static function all(): array {
		$out = array();
		foreach ( glob( ORBITA_ROOT . '/themes/*', GLOB_ONLYDIR ) ?: array() as $d ) {
			$slug = basename( $d );
			if ( ! self::exists( $slug ) ) {
				continue;
			}
			$m     = json_decode( (string) @file_get_contents( $d . '/theme.json' ), true );
			$out[] = array(
				'slug'        => $slug,
				'name'        => (string) ( $m['name'] ?? $slug ),
				'description' => (string) ( $m['description'] ?? '' ),
				'version'     => (string) ( $m['version'] ?? '' ),
			);
		}
		return $out;
	}
}

final class Media {
	public const ALLOWED = array( 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif' );
	public const MAX_BYTES = 8 * 1024 * 1024;

	/** Uloží nahraný obrázok: overí skutočný typ, premenuje, zmenší, vytvorí WebP. */
	public static function store( array $file, int $user_id ): array {
		if ( ( $file['error'] ?? UPLOAD_ERR_NO_FILE ) !== UPLOAD_ERR_OK ) {
			throw new RuntimeException( 'Súbor sa nepodarilo nahrať (chyba ' . (int) ( $file['error'] ?? -1 ) . ').' );
		}
		if ( (int) $file['size'] > self::MAX_BYTES ) {
			throw new RuntimeException( 'Súbor je väčší ako 8 MB.' );
		}
		if ( ! is_uploaded_file( $file['tmp_name'] ) && empty( $_SERVER['ORBITA_TEST'] ) ) {
			throw new RuntimeException( 'Neplatné nahrávanie.' );
		}
		return self::store_path( (string) $file['tmp_name'], (string) $file['name'], $user_id );
	}

	/** Uloží obrázok z lokálneho súboru (dôveryhodný zdroj, napr. import). Typ sa stále overuje. */
	public static function store_path( string $tmp, string $orig_name, int $user_id ): array {
		$file = array( 'tmp_name' => $tmp, 'name' => $orig_name );
		$info = @getimagesize( $file['tmp_name'] );
		$mime = $info['mime'] ?? '';
		if ( ! $info || ! isset( self::ALLOWED[ $mime ] ) ) {
			throw new RuntimeException( 'Povolené sú obrázky JPG, PNG, WebP a GIF.' );
		}
		$ext  = self::ALLOWED[ $mime ];
		$sub  = gmdate( 'Y/m' );
		$dir  = ORBITA_ROOT . '/uploads/' . $sub;
		if ( ! is_dir( $dir ) && ! @mkdir( $dir, 0755, true ) ) {
			throw new RuntimeException( 'Priečinok uploads/ nie je zapisovateľný.' );
		}
		$base = slugify( pathinfo( (string) $file['name'], PATHINFO_FILENAME ) );
		$base = ( '' === $base ? 'obrazok' : $base ) . '-' . bin2hex( random_bytes( 3 ) );
		$name = $base . '.' . $ext;
		$dest = $dir . '/' . $name;
		$w    = (int) $info[0];
		$h    = (int) $info[1];
		$done = false;
		if ( function_exists( 'imagecreatefromstring' ) && 'image/gif' !== $mime ) {
			$im = @imagecreatefromstring( (string) file_get_contents( $file['tmp_name'] ) );
			if ( $im ) {
				if ( 'image/jpeg' === $mime && function_exists( 'exif_read_data' ) ) {
					$ex = @exif_read_data( $file['tmp_name'] );
					$o  = (int) ( $ex['Orientation'] ?? 1 );
					$im = 6 === $o ? imagerotate( $im, -90, 0 ) : ( 3 === $o ? imagerotate( $im, 180, 0 ) : ( 8 === $o ? imagerotate( $im, 90, 0 ) : $im ) );
				}
				$w = imagesx( $im );
				$h = imagesy( $im );
				if ( $w > 1920 ) {
					$nh  = (int) round( $h * 1920 / $w );
					$res = imagescale( $im, 1920, $nh );
					if ( $res ) {
						$im = $res;
						$w  = 1920;
						$h  = $nh;
					}
				}
				if ( 'image/png' === $mime || 'image/webp' === $mime ) {
					imagealphablending( $im, false );
					imagesavealpha( $im, true );
				}
				$done = 'image/jpeg' === $mime ? imagejpeg( $im, $dest, 85 ) : ( 'image/png' === $mime ? imagepng( $im, $dest, 7 ) : imagewebp( $im, $dest, 82 ) );
				if ( $done && 'image/webp' !== $mime && function_exists( 'imagewebp' ) ) {
					@imagewebp( $im, $dir . '/' . $base . '.webp', 82 );
				}
			}
		}
		if ( ! $done && ! move_uploaded_file( $file['tmp_name'], $dest ) && ! @copy( $file['tmp_name'], $dest ) ) {
			throw new RuntimeException( 'Súbor sa nepodarilo uložiť.' );
		}
		@chmod( $dest, 0644 );
		$id = Db::insert(
			'media',
			array(
				'filename'   => $name,
				'path'       => 'uploads/' . $sub . '/' . $name,
				'mime'       => $mime,
				'size'       => (int) filesize( $dest ),
				'width'      => $w,
				'height'     => $h,
				'alt'        => '',
				'user_id'    => $user_id,
				'created_at' => now(),
			)
		);
		return (array) Db::one( 'SELECT * FROM media WHERE id = ?', array( $id ) );
	}

	public static function delete( int $id ): void {
		$m = Db::one( 'SELECT * FROM media WHERE id = ?', array( $id ) );
		if ( ! $m ) {
			return;
		}
		$f = ORBITA_ROOT . '/' . $m['path'];
		if ( str_starts_with( realpath( dirname( $f ) ) ?: '', realpath( ORBITA_ROOT . '/uploads' ) ?: '#' ) ) {
			@unlink( $f );
			@unlink( preg_replace( '/\.[a-z]+$/', '.webp', $f ) ?? '' );
		}
		Db::exec( 'DELETE FROM media WHERE id = ?', array( $id ) );
		Db::exec( 'UPDATE posts SET media_id = NULL WHERE media_id = ?', array( $id ) );
	}

	/** Adresa WebP súrodenca, ak existuje. */
	public static function webp( string $path ): string {
		$w = preg_replace( '/\.(jpe?g|png)$/i', '.webp', $path ) ?? '';
		return $w !== $path && is_file( ORBITA_ROOT . '/' . $w ) ? $w : '';
	}
}
