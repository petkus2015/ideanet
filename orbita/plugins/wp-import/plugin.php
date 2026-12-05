<?php
defined( 'ORBITA_ROOT' ) || exit;

/**
 * Import z WordPressu: číta ZIP vo formáte orbita-export v1 (manifest.json, posts.json, media/*).
 */
final class WpImport {
	private const MAX_ZIP   = 600 * 1024 * 1024;
	private const MAX_FILES = 5000;

	public static function page( array $u ): string {
		$report = null;
		$err    = '';
		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			try {
				$f = $_FILES['export'] ?? null;
				if ( ! $f || ( $f['error'] ?? UPLOAD_ERR_NO_FILE ) !== UPLOAD_ERR_OK ) {
					$code = (int) ( $f['error'] ?? UPLOAD_ERR_NO_FILE );
					throw new RuntimeException( in_array( $code, array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true ) ? 'ZIP je väčší než limit servera (upload_max_filesize = ' . ini_get( 'upload_max_filesize' ) . '). Nahrajte export po častiach (v exporte vyberte menej článkov) alebo ho vložte do priečinka storage/import/ cez FTP.' : 'Vyberte súbor ZIP s exportom.' );
				}
				if ( ! is_uploaded_file( $f['tmp_name'] ) && empty( $_SERVER['ORBITA_TEST'] ) ) {
					throw new RuntimeException( 'Neplatné nahrávanie.' );
				}
				$report = self::run(
					(string) $f['tmp_name'],
					array(
						'status'    => (string) ( $_POST['status'] ?? 'keep' ),
						'existing'  => (string) ( $_POST['existing'] ?? 'skip' ),
					),
					(int) $u['id']
				);
			} catch ( Throwable $t ) {
				$err = $t->getMessage();
			}
		}
		return view( 'plugins/wp-import/view', array( 'report' => $report, 'err' => $err ) );
	}

	public static function run( string $zip_path, array $opt, int $user_id ): array {
		if ( ! class_exists( 'ZipArchive' ) ) {
			throw new RuntimeException( 'Na serveri chýba rozšírenie PHP zip.' );
		}
		if ( filesize( $zip_path ) > self::MAX_ZIP ) {
			throw new RuntimeException( 'ZIP je príliš veľký.' );
		}
		$zip = new ZipArchive();
		if ( true !== $zip->open( $zip_path ) ) {
			throw new RuntimeException( 'Súbor nie je platný ZIP.' );
		}
		if ( $zip->numFiles > self::MAX_FILES ) {
			throw new RuntimeException( 'ZIP obsahuje príliš veľa súborov.' );
		}
		$man   = json_decode( (string) $zip->getFromName( 'manifest.json' ), true );
		$posts = json_decode( (string) $zip->getFromName( 'posts.json' ), true );
		if ( ! is_array( $man ) || ( $man['format'] ?? '' ) !== 'orbita-export' || ! is_array( $posts ) ) {
			throw new RuntimeException( 'Toto nie je export z pluginu Orbita Export (chýba manifest.json alebo posts.json).' );
		}
		if ( (int) ( $man['version'] ?? 0 ) > 1 ) {
			throw new RuntimeException( 'Export je z novšej verzie, aktualizujte Orbitu.' );
		}

		$tmp = ORBITA_STORAGE . '/cache/import-' . bin2hex( random_bytes( 4 ) );
		@mkdir( $tmp, 0755, true );
		$rep = array( 'created' => 0, 'updated' => 0, 'skipped' => 0, 'images' => 0, 'image_fail' => 0, 'cats' => 0, 'lines' => array(), 'site' => (string) ( $man['site']['name'] ?? '' ) );
		$media_cache = array();

		// Obrázok z ZIPu -> media.id (každý súbor sa uloží raz).
		$get_media = function ( string $rel, string $alt = '' ) use ( $zip, $tmp, $user_id, &$media_cache, &$rep ): ?int {
			if ( ! preg_match( '#^media/[A-Za-z0-9._-]{1,150}$#', $rel ) ) {
				return null;
			}
			if ( isset( $media_cache[ $rel ] ) ) {
				return $media_cache[ $rel ];
			}
			$data = $zip->getFromName( $rel );
			if ( false === $data || '' === $data || strlen( $data ) > Media::MAX_BYTES ) {
				$rep['image_fail']++;
				return $media_cache[ $rel ] = null;
			}
			$file = $tmp . '/' . bin2hex( random_bytes( 4 ) );
			file_put_contents( $file, $data );
			try {
				$m = Media::store_path( $file, basename( $rel ), $user_id );
				if ( '' !== $alt ) {
					Db::update( 'media', array( 'alt' => mb_substr( $alt, 0, 255 ) ), 'id = ?', array( (int) $m['id'] ) );
				}
				$rep['images']++;
				$id = (int) $m['id'];
			} catch ( Throwable $t ) {
				$rep['image_fail']++;
				$rep['lines'][] = 'Obrázok ' . $rel . ': ' . $t->getMessage();
				$id = null;
			}
			@unlink( $file );
			return $media_cache[ $rel ] = $id;
		};

		foreach ( $posts as $p ) {
			if ( ! is_array( $p ) || '' === trim( (string) ( $p['title'] ?? '' ) ) ) {
				continue;
			}
			$title = mb_substr( trim( (string) $p['title'] ), 0, 255 );
			$slug  = slugify( (string) ( $p['slug'] ?? '' ) ) ?: slugify( $title );
			$type  = 'page' === ( $p['type'] ?? '' ) ? 'page' : 'post';
			$have  = Db::one( 'SELECT id FROM posts WHERE slug = ?', array( $slug ) );
			if ( $have && 'update' !== $opt['existing'] ) {
				$rep['skipped']++;
				$rep['lines'][] = 'Preskočené (už existuje): ' . $title;
				continue;
			}

			// Kategória.
			$cat = null;
			if ( 'post' === $type && ! empty( $p['category']['name'] ) ) {
				$cslug = slugify( (string) ( $p['category']['slug'] ?? $p['category']['name'] ) ) ?: slugify( (string) $p['category']['name'] );
				$cat   = Db::val( 'SELECT id FROM categories WHERE slug = ?', array( $cslug ) );
				if ( null === $cat ) {
					$cat = Db::insert( 'categories', array( 'name' => mb_substr( (string) $p['category']['name'], 0, 190 ), 'slug' => $cslug, 'description' => mb_substr( (string) ( $p['category']['description'] ?? '' ), 0, 500 ) ) );
					$rep['cats']++;
				}
				$cat = (int) $cat;
			}

			// Obrázky v texte: orbita-media:media/x.jpg -> uploads/…
			$body = (string) ( $p['body'] ?? '' );
			$body = (string) preg_replace_callback(
				'/!\[([^\]]*)\]\(orbita-media:([^)\s]+)\)/',
				static function ( array $m ) use ( $get_media ): string {
					$id = $get_media( $m[2], $m[1] );
					if ( ! $id ) {
						return '';
					}
					$path = (string) Db::val( 'SELECT path FROM media WHERE id = ?', array( $id ) );
					return '![' . $m[1] . '](' . url( $path ) . ')';
				},
				$body
			);

			$media_id = null;
			if ( ! empty( $p['featured'] ) ) {
				$media_id = $get_media( (string) $p['featured'], (string) ( $p['featured_alt'] ?? '' ) );
			}

			$status = (string) ( $p['status'] ?? 'draft' );
			if ( 'draft' === $opt['status'] ) {
				$status = 'draft';
			} elseif ( ! in_array( $status, array( 'published', 'draft' ), true ) ) {
				$status = 'draft';
			}
			$date = self::date( $p['date'] ?? null );
			$data = array(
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
				$rep['updated']++;
			} else {
				$data['author_id']  = $user_id;
				$data['created_at'] = $date ?? now();
				$id                 = Db::insert( 'posts', $data );
				$rep['created']++;
			}
			Hooks::fire( 'post_saved', $id );
		}
		$zip->close();
		foreach ( glob( $tmp . '/*' ) ?: array() as $f ) {
			@unlink( $f );
		}
		@rmdir( $tmp );
		Cache::flush();
		return $rep;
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
