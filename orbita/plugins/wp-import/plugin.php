<?php
defined( 'ORBITA_ROOT' ) || exit;

/**
 * Import z WordPressu: číta ZIP vo formáte orbita-export v1 (manifest.json, posts.json, media/*).
 * ZIP sa nahráva po kúskoch (obíde limit hostingu) a spracúva po dávkach s ukazovateľom priebehu.
 * Súbor môžete tiež nahrať cez FTP do storage/import/.
 */
final class WpImport {
	private const MAX_ZIP   = 800 * 1024 * 1024;
	private const MAX_FILES = 8000;
	private const BATCH     = 4;

	private static function dir(): string {
		$d = ORBITA_STORAGE . '/import';
		if ( ! is_dir( $d ) ) {
			@mkdir( $d, 0755, true );
			@file_put_contents( $d . '/index.php', "<?php\n// Ticho je zlato.\n" );
		}
		return $d;
	}

	private static function bytes( string $v ): int {
		$v = trim( $v );
		$n = (int) $v;
		return match ( strtolower( substr( $v, -1 ) ) ) {
			'g' => $n * 1073741824,
			'm' => $n * 1048576,
			'k' => $n * 1024,
			default => $n,
		};
	}

	/** Bezpečná veľkosť jedného kúska nahrávania. */
	private static function chunk_size(): int {
		$lim = min( self::bytes( (string) ini_get( 'upload_max_filesize' ) ) ?: 2097152, self::bytes( (string) ini_get( 'post_max_size' ) ) ?: 2097152 );
		return (int) max( 16384, min( 4194304, $lim - max( 16384, (int) ( $lim * 0.1 ) ) ) );
	}

	public static function page( array $u ): string {
		$do = (string) ( $_GET['do'] ?? '' );
		if ( '' !== $do ) {
			try {
				if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
					throw new RuntimeException( 'Neplatná požiadavka.' );
				}
				json_out( self::api( $do, (int) $u['id'] ) );
			} catch ( Throwable $t ) {
				json_out( array( 'ok' => false, 'error' => $t->getMessage() ), 400 );
			}
		}
		$ftp = array();
		foreach ( glob( self::dir() . '/*.zip' ) ?: array() as $f ) {
			$ftp[] = array( 'name' => basename( $f ), 'size' => (int) filesize( $f ) );
		}
		return view( 'plugins/wp-import/view', array( 'chunk' => self::chunk_size(), 'ftp' => $ftp, 'csrf' => Csrf::token(), 'api' => url( 'admin/p/wp-import' ), 'limit' => (string) ini_get( 'upload_max_filesize' ) ) );
	}

	private static function api( string $do, int $uid ): array {
		@set_time_limit( 120 );
		switch ( $do ) {
			case 'chunk':
				return self::api_chunk();
			case 'start':
				return self::api_start();
			case 'step':
				return self::api_step( $uid );
		}
		throw new RuntimeException( 'Neznáma akcia.' );
	}

	private static function api_chunk(): array {
		$id = (string) ( $_POST['id'] ?? '' );
		$i  = (int) ( $_POST['i'] ?? 0 );
		$n  = (int) ( $_POST['n'] ?? 1 );
		if ( ! preg_match( '/^[a-f0-9]{16}$/', $id ) || $i < 0 || $n < 1 || $i >= $n ) {
			throw new RuntimeException( 'Neplatný kúsok súboru.' );
		}
		$f = $_FILES['chunk'] ?? null;
		if ( ! $f || ( $f['error'] ?? 1 ) !== UPLOAD_ERR_OK ) {
			throw new RuntimeException( 'Kúsok súboru sa nenahral (server odmietol veľkosť, chyba ' . (int) ( $f['error'] ?? -1 ) . ').' );
		}
		if ( ! is_uploaded_file( $f['tmp_name'] ) && empty( $_SERVER['ORBITA_TEST'] ) ) {
			throw new RuntimeException( 'Neplatné nahrávanie.' );
		}
		$part = self::dir() . '/up-' . $id . '.part';
		if ( 0 === $i ) {
			@unlink( $part );
		} elseif ( ! is_file( $part ) ) {
			throw new RuntimeException( 'Nahrávanie sa prerušilo, začnite znova.' );
		}
		if ( ( is_file( $part ) ? filesize( $part ) : 0 ) + (int) $f['size'] > self::MAX_ZIP ) {
			@unlink( $part );
			throw new RuntimeException( 'ZIP je príliš veľký.' );
		}
		file_put_contents( $part, file_get_contents( $f['tmp_name'] ), FILE_APPEND | LOCK_EX );
		if ( $i === $n - 1 ) {
			rename( $part, self::dir() . '/up-' . $id . '.zip' );
		}
		return array( 'ok' => true, 'file' => 'up-' . $id . '.zip', 'last' => $i === $n - 1 );
	}

	private static function open_zip( string $name ): array {
		if ( ! class_exists( 'ZipArchive' ) ) {
			throw new RuntimeException( 'Na serveri chýba rozšírenie PHP zip.' );
		}
		if ( ! preg_match( '/^[A-Za-z0-9._-]{1,120}\.zip$/', $name ) || ! is_file( self::dir() . '/' . $name ) ) {
			throw new RuntimeException( 'Súbor sa nenašiel.' );
		}
		$zip = new ZipArchive();
		if ( true !== $zip->open( self::dir() . '/' . $name ) ) {
			throw new RuntimeException( 'Súbor nie je platný ZIP.' );
		}
		if ( $zip->numFiles > self::MAX_FILES ) {
			throw new RuntimeException( 'ZIP obsahuje príliš veľa súborov.' );
		}
		$man = json_decode( (string) $zip->getFromName( 'manifest.json' ), true );
		if ( ! is_array( $man ) || ( $man['format'] ?? '' ) !== 'orbita-export' ) {
			throw new RuntimeException( 'Toto nie je export z pluginu Orbita Export (chýba manifest.json).' );
		}
		if ( (int) ( $man['version'] ?? 0 ) > 1 ) {
			throw new RuntimeException( 'Export je z novšej verzie, aktualizujte Orbitu.' );
		}
		return array( $zip, $man );
	}

	private static function api_start(): array {
		$name = (string) ( $_POST['file'] ?? '' );
		[ $zip, $man ] = self::open_zip( $name );
		$posts = json_decode( (string) $zip->getFromName( 'posts.json' ), true );
		$zip->close();
		if ( ! is_array( $posts ) ) {
			throw new RuntimeException( 'Export neobsahuje posts.json.' );
		}
		$jid = bin2hex( random_bytes( 8 ) );
		$job = array(
			'file'     => $name,
			'upload'   => str_starts_with( $name, 'up-' ),
			'status'   => 'draft' === ( $_POST['status'] ?? '' ) ? 'draft' : 'keep',
			'existing' => 'update' === ( $_POST['existing'] ?? '' ) ? 'update' : 'skip',
			'total'    => count( $posts ),
			'pos'      => 0,
			'media'    => array(),
			'rep'      => array( 'created' => 0, 'updated' => 0, 'skipped' => 0, 'images' => 0, 'image_fail' => 0, 'cats' => 0 ),
		);
		file_put_contents( self::dir() . '/job-' . $jid . '.json', json_encode( $job ), LOCK_EX );
		return array( 'ok' => true, 'job' => $jid, 'total' => $job['total'], 'media' => (int) ( $man['counts']['media'] ?? 0 ), 'site' => (string) ( $man['site']['name'] ?? '' ) );
	}

	private static function api_step( int $uid ): array {
		$jid = (string) ( $_POST['job'] ?? '' );
		$jf  = self::dir() . '/job-' . $jid . '.json';
		if ( ! preg_match( '/^[a-f0-9]{16}$/', $jid ) || ! is_file( $jf ) ) {
			throw new RuntimeException( 'Import sa nenašiel (možno už skončil).' );
		}
		$job = json_decode( (string) file_get_contents( $jf ), true );
		[ $zip ] = self::open_zip( (string) $job['file'] );
		$posts = json_decode( (string) $zip->getFromName( 'posts.json' ), true );
		$tmp   = self::dir() . '/tmp-' . $jid;
		@mkdir( $tmp, 0755, true );
		$lines = array();
		$end   = min( $job['total'], $job['pos'] + self::BATCH );
		for ( ; $job['pos'] < $end; $job['pos']++ ) {
			$lines[] = self::one( $zip, (array) $posts[ $job['pos'] ], $job, $uid, $tmp );
		}
		$zip->close();
		foreach ( glob( $tmp . '/*' ) ?: array() as $f ) {
			@unlink( $f );
		}
		@rmdir( $tmp );
		$done = $job['pos'] >= $job['total'];
		if ( $done ) {
			Cache::flush();
			@unlink( $jf );
			if ( $job['upload'] ) {
				@unlink( self::dir() . '/' . $job['file'] );
			}
		} else {
			file_put_contents( $jf, json_encode( $job ), LOCK_EX );
		}
		return array( 'ok' => true, 'done' => $done, 'pos' => $job['pos'], 'total' => $job['total'], 'rep' => $job['rep'], 'lines' => array_values( array_filter( $lines ) ) );
	}

	/** Uloží obrázok z ZIPu (každý súbor raz za celý import). */
	private static function media( ZipArchive $zip, string $rel, string $alt, array &$job, int $uid, string $tmp ): ?int {
		if ( ! preg_match( '#^media/[A-Za-z0-9._-]{1,150}$#', $rel ) ) {
			return null;
		}
		if ( array_key_exists( $rel, $job['media'] ) ) {
			return $job['media'][ $rel ];
		}
		$data = $zip->getFromName( $rel );
		if ( false === $data || '' === $data || strlen( $data ) > Media::MAX_BYTES ) {
			$job['rep']['image_fail']++;
			return $job['media'][ $rel ] = null;
		}
		$file = $tmp . '/' . bin2hex( random_bytes( 4 ) );
		file_put_contents( $file, $data );
		$id = null;
		try {
			$m = Media::store_path( $file, basename( $rel ), $uid );
			if ( '' !== $alt ) {
				Db::update( 'media', array( 'alt' => mb_substr( $alt, 0, 255 ) ), 'id = ?', array( (int) $m['id'] ) );
			}
			$job['rep']['images']++;
			$id = (int) $m['id'];
		} catch ( Throwable ) {
			$job['rep']['image_fail']++;
		}
		@unlink( $file );
		return $job['media'][ $rel ] = $id;
	}

	/** Spracuje jeden článok; vráti riadok do protokolu. */
	private static function one( ZipArchive $zip, array $p, array &$job, int $uid, string $tmp ): string {
		if ( '' === trim( (string) ( $p['title'] ?? '' ) ) ) {
			return '';
		}
		$title = mb_substr( trim( (string) $p['title'] ), 0, 255 );
		$slug  = slugify( (string) ( $p['slug'] ?? '' ) ) ?: slugify( $title );
		$type  = 'page' === ( $p['type'] ?? '' ) ? 'page' : 'post';
		$have  = Db::one( 'SELECT id FROM posts WHERE slug = ?', array( $slug ) );
		if ( $have && 'update' !== $job['existing'] ) {
			$job['rep']['skipped']++;
			return '↷ Preskočené (už existuje): ' . $title;
		}
		$cat = null;
		if ( 'post' === $type && ! empty( $p['category']['name'] ) ) {
			$cslug = slugify( (string) ( $p['category']['slug'] ?? $p['category']['name'] ) ) ?: slugify( (string) $p['category']['name'] );
			$cat   = Db::val( 'SELECT id FROM categories WHERE slug = ?', array( $cslug ) );
			if ( null === $cat ) {
				$cat = Db::insert( 'categories', array( 'name' => mb_substr( (string) $p['category']['name'], 0, 190 ), 'slug' => $cslug, 'description' => mb_substr( (string) ( $p['category']['description'] ?? '' ), 0, 500 ) ) );
				$job['rep']['cats']++;
			}
			$cat = (int) $cat;
		}
		$body = (string) preg_replace_callback(
			'/!\[([^\]]*)\]\(orbita-media:([^)\s]+)\)/',
			function ( array $m ) use ( $zip, &$job, $uid, $tmp ): string {
				$id = self::media( $zip, $m[2], $m[1], $job, $uid, $tmp );
				if ( ! $id ) {
					return '';
				}
				return '![' . $m[1] . '](' . url( (string) Db::val( 'SELECT path FROM media WHERE id = ?', array( $id ) ) ) . ')';
			},
			(string) ( $p['body'] ?? '' )
		);
		$media_id = ! empty( $p['featured'] ) ? self::media( $zip, (string) $p['featured'], (string) ( $p['featured_alt'] ?? '' ), $job, $uid, $tmp ) : null;
		$status   = 'draft' === $job['status'] || 'published' !== ( $p['status'] ?? '' ) ? 'draft' : 'published';
		$date     = self::date( $p['date'] ?? null );
		$data     = array(
			'type'         => $type,
			'title'        => $title,
			'slug'         => $slug,
			'answer'       => mb_substr( trim( (string) ( $p['answer'] ?? '' ) ), 0, 600 ),
			'body'         => $body,
			'status'       => $status,
			'category_id'  => $cat,
			'media_id'     => $media_id,
			'seo_title'    => mb_substr( trim( (string) ( $p['seo_title'] ?? '' ) ), 0, 190 ),
			'seo_desc'     => mb_substr( trim( (string) ( $p['seo_desc'] ?? '' ) ), 0, 300 ),
			'published_at' => $date,
			'updated_at'   => self::date( $p['modified'] ?? null ) ?? now(),
		);
		if ( $have ) {
			Db::update( 'posts', $data, 'id = ?', array( (int) $have['id'] ) );
			$id = (int) $have['id'];
			$job['rep']['updated']++;
			$verb = '⟳ Aktualizované';
		} else {
			$data['author_id']  = $uid;
			$data['created_at'] = $date ?? now();
			$id                 = Db::insert( 'posts', $data );
			$job['rep']['created']++;
			$verb = '✓ Vytvorené';
		}
		Hooks::fire( 'post_saved', $id );
		return $verb . ': ' . $title . ( $media_id ? ' (s obrázkom)' : '' );
	}

	private static function date( mixed $v ): ?string {
		if ( ! is_string( $v ) || '' === $v || str_starts_with( $v, '0000' ) ) {
			return null;
		}
		try {
			return ( new DateTimeImmutable( $v, new DateTimeZone( 'UTC' ) ) )->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
		} catch ( Throwable ) {
			return null;
		}
	}
}

Admin::register_page( 'wp-import', 'Import z WP', array( 'WpImport', 'page' ) );
