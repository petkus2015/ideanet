<?php
/**
 * Orbita CMS – administrácia (/admin): prehľad, články, stránky, kategórie, médiá, pluginy, používatelia, nastavenia.
 */

declare(strict_types=1);

final class Admin {
	/** Stránky pridané pluginmi: slug => array( title, callable ). */
	private static array $pages = array();

	/** Plugin zaregistruje vlastnú stránku v administrácii (/admin/p/<slug>, menu ROZŠÍRENIA). Callback vráti HTML. */
	public static function register_page( string $slug, string $title, callable $cb ): void {
		if ( preg_match( '/^[a-z0-9-]+$/', $slug ) ) {
			self::$pages[ $slug ] = array( $title, $cb );
		}
	}

	public static function pages(): array {
		return self::$pages;
	}

	public static function dispatch( string $path ): void {
		Session::start();
		Db::init();
		Plugins::load_enabled();
		Theme::boot();
		send_security_headers( true );
		header( 'Content-Type: text/html; charset=utf-8' );
		$m = $_SERVER['REQUEST_METHOD'] ?? 'GET';
		if ( 'POST' === $m ) {
			Csrf::check();
		}

		if ( '/admin/login' === $path ) {
			self::login();
			return;
		}
		if ( '/admin/logout' === $path && 'POST' === $m ) {
			Auth::logout();
			redirect( 'admin/login' );
		}

		$u = Auth::require();
		$r = match ( true ) {
			'/admin' === $path => self::dashboard( $u ),
			'/admin/posts' === $path => self::posts_list( $u ),
			'/admin/posts/new' === $path => self::post_edit( $u, 0 ),
			(bool) preg_match( '#^/admin/posts/(\d+)/edit$#', $path, $x ) => self::post_edit( $u, (int) $x[1] ),
			(bool) preg_match( '#^/admin/posts/(\d+)/delete$#', $path, $x ) => self::post_delete( $u, (int) $x[1] ),
			'/admin/preview' === $path => self::preview(),
			'/admin/categories' === $path => self::categories( $u ),
			'/admin/media' === $path => self::media( $u ),
			'/admin/media/upload' === $path => self::media_upload( $u ),
			'/admin/plugins' === $path => self::plugins( $u ),
			'/admin/themes' === $path => self::themes( $u ),
			'/admin/users' === $path => self::users( $u ),
			(bool) preg_match( '#^/admin/users/(\d+)$#', $path, $x ) => self::user_edit( $u, (int) $x[1] ),
			'/admin/profile' === $path => self::user_edit( $u, (int) $u['id'], true ),
			'/admin/settings' === $path => self::settings( $u ),
			'/admin/backup' === $path => self::backup( $u ),
			(bool) preg_match( '#^/admin/p/([a-z0-9-]+)$#', $path, $x ) => self::plugin_page( $u, $x[1] ),
			default => null,
		};
		if ( null === $r || false === $r ) {
			http_response_code( 404 );
			echo self::layout( 'Nenájdené', '', $u, '<div class="panel"><h2>Stránka v administrácii neexistuje.</h2><p><a class="btn" href="' . e( url( 'admin' ) ) . '">Späť na prehľad</a></p></div>' );
		}
	}

	/** Vloží obsah do rozloženia administrácie. */
	private static function layout( string $title, string $active, array $u, string $content ): string {
		return view( 'app/views/admin/layout', array( 'title' => $title, 'active' => $active, 'u' => $u, 'content' => $content, 'flash' => Session::flashes() ) );
	}

	private static function show( string $title, string $active, array $u, string $view, array $vars = array() ): bool {
		echo self::layout( $title, $active, $u, view( 'app/views/admin/' . $view, $vars + array( 'u' => $u ) ) );
		return true;
	}

	/* ---------- Prihlásenie ---------- */

	private static function login(): void {
		$err   = '';
		$stage = ! empty( $_SESSION['pending_uid'] ) ? 'code' : 'pass';
		if ( 'POST' === $_SERVER['REQUEST_METHOD'] ) {
			$ip = (string) ( $_SERVER['REMOTE_ADDR'] ?? '' );
			if ( 'code' === $stage ) {
				$uid = (int) $_SESSION['pending_uid'];
				$k   = 'totp:' . $uid;
				if ( Throttle::blocked( $k ) ) {
					$err = 'Príliš veľa pokusov. Skúste to neskôr.';
				} else {
					$u = Db::one( 'SELECT * FROM users WHERE id = ?', array( $uid ) );
					if ( $u && $u['totp_secret'] && Totp::verify( (string) $u['totp_secret'], (string) ( $_POST['code'] ?? '' ) ) ) {
						Throttle::clear( $k );
						Auth::login( $u );
						redirect( 'admin' );
					}
					Throttle::fail( $k );
					$err = 'Nesprávny kód.';
				}
			} else {
				$email = strtolower( trim( (string) ( $_POST['email'] ?? '' ) ) );
				$k1    = 'login:ip:' . $ip;
				$k2    = 'login:' . $email;
				if ( Throttle::blocked( $k1 ) || Throttle::blocked( $k2 ) ) {
					$err = 'Príliš veľa neúspešných pokusov. Skúste to o 15 minút.';
				} else {
					$u  = Db::one( 'SELECT * FROM users WHERE email = ?', array( $email ) );
					$ok = $u ? password_verify( (string) ( $_POST['pass'] ?? '' ), (string) $u['pass_hash'] ) : ( password_verify( (string) ( $_POST['pass'] ?? '' ), Auth::hash( 'orbita-dummy' ) ) && false );
					if ( $u && $ok ) {
						Throttle::clear( $k1 );
						Throttle::clear( $k2 );
						if ( password_needs_rehash( (string) $u['pass_hash'], defined( 'PASSWORD_ARGON2ID' ) ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT ) ) {
							Db::update( 'users', array( 'pass_hash' => Auth::hash( (string) $_POST['pass'] ) ), 'id = ?', array( $u['id'] ) );
						}
						if ( $u['totp_secret'] ) {
							session_regenerate_id( true );
							$_SESSION['pending_uid'] = (int) $u['id'];
							redirect( 'admin/login' );
						}
						Auth::login( $u );
						redirect( 'admin' );
					}
					Throttle::fail( $k1, 20 );
					Throttle::fail( $k2 );
					$err = 'Nesprávny e-mail alebo heslo.';
				}
			}
		}
		if ( 'POST' !== $_SERVER['REQUEST_METHOD'] && Auth::user() ) {
			redirect( 'admin' );
		}
		echo view( 'app/views/admin/login', array( 'err' => $err, 'stage' => ! empty( $_SESSION['pending_uid'] ) ? 'code' : 'pass', 'site' => Settings::get( 'site_name', 'Orbita' ) ) );
	}

	/* ---------- Prehľad ---------- */

	private static function dashboard( array $u ): bool {
		$stats = array(
			'posts'   => (int) Db::val( "SELECT COUNT(*) FROM posts WHERE type='post' AND status='published'" ),
			'drafts'  => (int) Db::val( "SELECT COUNT(*) FROM posts WHERE status='draft'" ),
			'review'  => (int) Db::val( "SELECT COUNT(*) FROM posts WHERE status='review'" ),
			'pages'   => (int) Db::val( "SELECT COUNT(*) FROM posts WHERE type='page'" ),
			'media'   => (int) Db::val( 'SELECT COUNT(*) FROM media' ),
			'users'   => (int) Db::val( 'SELECT COUNT(*) FROM users' ),
		);
		$recent = Posts::admin_list( 'post', '', '', Auth::can( 'others' ) ? null : (int) $u['id'], 6, 0 );
		$dbsize = 'sqlite' === Db::$driver && is_file( Db::sqlite_path( (array) ( config()['db'] ?? array() ) ) ) ? (int) filesize( Db::sqlite_path( (array) config()['db'] ) ) : 0;
		register_shutdown_function( static fn() => Stats::ping() );
		$world = Stats::is_viewer( $u ) ? Stats::worldwide() : null;
		return self::show( 'Prehľad', 'overview', $u, 'dashboard', array( 'stats' => $stats, 'recent' => $recent, 'dbsize' => $dbsize, 'world' => $world ) );
	}

	/* ---------- Články a stránky ---------- */

	private static function posts_list( array $u ): bool {
		Auth::require( 'content' );
		$type   = 'page' === ( $_GET['type'] ?? '' ) ? 'page' : 'post';
		$status = (string) ( $_GET['status'] ?? '' );
		$q      = trim( (string) ( $_GET['q'] ?? '' ) );
		$pg     = max( 1, (int) ( $_GET['strana'] ?? 1 ) );
		$per    = 20;
		$sort   = 'stare' === ( $_GET['zorad'] ?? '' ) ? 'stare' : 'nove';
		$own    = Auth::can( 'others' ) ? null : (int) $u['id'];
		$total  = Posts::admin_count( $type, $status, $q, $own );
		$rows   = Posts::admin_list( $type, $status, $q, $own, $per, ( $pg - 1 ) * $per, 'stare' === $sort );
		return self::show( 'page' === $type ? 'Stránky' : 'Články', 'page' === $type ? 'pages' : 'posts', $u, 'posts', compact( 'type', 'status', 'q', 'sort', 'pg', 'per', 'total', 'rows' ) );
	}

	private static function post_edit( array $u, int $id ): bool {
		Auth::require( 'content' );
		$post = $id ? Posts::find( $id ) : null;
		if ( $id && ! $post ) {
			return false;
		}
		if ( $post && ! Auth::can( 'others' ) && (int) $post['author_id'] !== (int) $u['id'] ) {
			http_response_code( 403 );
			echo self::layout( 'Zakázané', '', $u, '<div class="panel"><h2>Tento článok nemôžete upravovať.</h2></div>' );
			return true;
		}
		$err = '';
		if ( 'POST' === $_SERVER['REQUEST_METHOD'] ) {
			$type   = 'page' === ( $_POST['type'] ?? '' ) ? 'page' : 'post';
			$title  = trim( (string) ( $_POST['title'] ?? '' ) );
			$status = (string) ( $_POST['status'] ?? 'draft' );
			if ( ! isset( Posts::STATUSES[ $status ] ) ) {
				$status = 'draft';
			}
			if ( 'published' === $status && ! Auth::can( 'publish' ) ) {
				$status = 'review';
			}
			if ( '' === $title ) {
				$err = 'Zadajte názov.';
			} else {
				$pub = trim( (string) ( $_POST['published_at'] ?? '' ) );
				try {
					$pub = '' === $pub ? ( 'published' === $status ? ( $post['published_at'] ?? now() ) : ( $post['published_at'] ?? null ) ) : ( new DateTimeImmutable( $pub, new DateTimeZone( Settings::get( 'timezone', 'Europe/Bratislava' ) ) ) )->setTimezone( new DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' );
				} catch ( Throwable ) {
					$pub = now();
				}
				$slug = trim( (string) ( $_POST['slug'] ?? '' ) );
				$slug = Posts::unique_slug( '' === $slug ? $title : $slug, $id );
				$cat  = (int) ( $_POST['category_id'] ?? 0 );
				$med  = (int) ( $_POST['media_id'] ?? 0 );
				$data = array(
					'type'         => $type,
					'title'        => mb_substr( $title, 0, 255 ),
					'slug'         => $slug,
					'answer'       => mb_substr( trim( (string) ( $_POST['answer'] ?? '' ) ), 0, 600 ),
					'body'         => (string) ( $_POST['body'] ?? '' ),
					'status'       => $status,
					'category_id'  => 'post' === $type && $cat && Db::val( 'SELECT id FROM categories WHERE id = ?', array( $cat ) ) ? $cat : null,
					'media_id'     => $med && Db::val( 'SELECT id FROM media WHERE id = ?', array( $med ) ) ? $med : null,
					'seo_title'    => mb_substr( trim( (string) ( $_POST['seo_title'] ?? '' ) ), 0, 190 ),
					'seo_desc'     => mb_substr( trim( (string) ( $_POST['seo_desc'] ?? '' ) ), 0, 300 ),
					'published_at' => $pub,
					'updated_at'   => now(),
				);
				if ( $post ) {
					Db::update( 'posts', $data, 'id = ?', array( $id ) );
				} else {
					$data['author_id']  = (int) $u['id'];
					$data['created_at'] = now();
					$id                 = Db::insert( 'posts', $data );
				}
				Cache::flush();
				Hooks::fire( 'post_saved', $id );
				Session::flash( 'ok', 'Uložené.' );
				redirect( 'admin/posts/' . $id . '/edit' );
			}
			$post = array_merge( $post ?? array(), $_POST, array( 'id' => $id ) );
		}
		$post ??= array( 'id' => 0, 'type' => 'page' === ( $_GET['type'] ?? '' ) ? 'page' : 'post', 'title' => '', 'slug' => '', 'answer' => '', 'body' => '', 'status' => 'draft', 'category_id' => null, 'media_id' => null, 'seo_title' => '', 'seo_desc' => '', 'published_at' => null );
		$images = Db::all( "SELECT id, path, alt FROM media ORDER BY id DESC LIMIT 24" );
		return self::show( $post['id'] ? 'Upraviť' : 'Nový', 'page' === $post['type'] ? 'pages' : 'posts', $u, 'post-edit', array( 'post' => $post, 'cats' => Categories::all(), 'images' => $images, 'err' => $err ) );
	}

	private static function post_delete( array $u, int $id ): bool {
		Auth::require( 'content' );
		$p = Posts::find( $id );
		if ( $p && ( Auth::can( 'others' ) || (int) $p['author_id'] === (int) $u['id'] ) && ( 'POST' === $_SERVER['REQUEST_METHOD'] ) ) {
			Db::exec( 'DELETE FROM posts WHERE id = ?', array( $id ) );
			Cache::flush();
			Session::flash( 'ok', 'Položka bola zmazaná.' );
		}
		redirect( 'admin/posts' . ( $p && 'page' === $p['type'] ? '?type=page' : '' ) );
	}

	private static function preview(): bool {
		Auth::require( 'content' );
		header( 'Content-Type: text/html; charset=utf-8' );
		echo Markdown::render( (string) ( $_POST['body'] ?? '' ) );
		return true;
	}

	/* ---------- Kategórie ---------- */

	private static function categories( array $u ): bool {
		Auth::require( 'categories' );
		if ( 'POST' === $_SERVER['REQUEST_METHOD'] ) {
			if ( ! empty( $_POST['delete'] ) ) {
				$cid = (int) $_POST['delete'];
				Db::exec( 'UPDATE posts SET category_id = NULL WHERE category_id = ?', array( $cid ) );
				Db::exec( 'DELETE FROM categories WHERE id = ?', array( $cid ) );
				Session::flash( 'ok', 'Kategória bola zmazaná.' );
			} else {
				$name = trim( (string) ( $_POST['name'] ?? '' ) );
				$slug = slugify( '' !== trim( (string) ( $_POST['slug'] ?? '' ) ) ? (string) $_POST['slug'] : $name );
				if ( '' === $name || '' === $slug ) {
					Session::flash( 'err', 'Zadajte názov kategórie.' );
				} elseif ( Db::val( 'SELECT id FROM categories WHERE slug = ?', array( $slug ) ) ) {
					Session::flash( 'err', 'Kategória s touto adresou už existuje.' );
				} else {
					Db::insert( 'categories', array( 'name' => mb_substr( $name, 0, 190 ), 'slug' => $slug, 'description' => mb_substr( trim( (string) ( $_POST['description'] ?? '' ) ), 0, 500 ) ) );
					Session::flash( 'ok', 'Kategória bola pridaná.' );
				}
			}
			Cache::flush();
			redirect( 'admin/categories' );
		}
		return self::show( 'Kategórie', 'categories', $u, 'categories', array( 'cats' => Categories::all() ) );
	}

	/* ---------- Médiá ---------- */

	private static function media( array $u ): bool {
		Auth::require( 'media' );
		if ( 'POST' === $_SERVER['REQUEST_METHOD'] ) {
			if ( ! empty( $_POST['delete'] ) ) {
				Media::delete( (int) $_POST['delete'] );
				Cache::flush();
				Session::flash( 'ok', 'Súbor bol zmazaný.' );
			} elseif ( ! empty( $_POST['alt_id'] ) ) {
				Db::update( 'media', array( 'alt' => mb_substr( trim( (string) ( $_POST['alt'] ?? '' ) ), 0, 255 ) ), 'id = ?', array( (int) $_POST['alt_id'] ) );
				Session::flash( 'ok', 'Alternatívny text uložený.' );
			} elseif ( ! empty( $_FILES['file'] ) ) {
				try {
					Media::store( $_FILES['file'], (int) $u['id'] );
					Session::flash( 'ok', 'Obrázok bol nahraný.' );
				} catch ( Throwable $t ) {
					Session::flash( 'err', $t->getMessage() );
				}
			}
			redirect( 'admin/media' );
		}
		return self::show( 'Médiá', 'media', $u, 'media', array( 'items' => Db::all( 'SELECT * FROM media ORDER BY id DESC LIMIT 120' ) ) );
	}

	private static function media_upload( array $u ): bool {
		Auth::require( 'media' );
		if ( 'POST' !== $_SERVER['REQUEST_METHOD'] || empty( $_FILES['file'] ) ) {
			json_out( array( 'ok' => false, 'error' => 'Chýba súbor.' ), 400 );
		}
		try {
			$m = Media::store( $_FILES['file'], (int) $u['id'] );
			json_out( array( 'ok' => true, 'id' => (int) $m['id'], 'url' => url( $m['path'] ), 'alt' => $m['alt'] ) );
		} catch ( Throwable $t ) {
			json_out( array( 'ok' => false, 'error' => $t->getMessage() ), 400 );
		}
	}

	/* ---------- Pluginy ---------- */

	private static function plugin_page( array $u, string $slug ): bool {
		Auth::require( 'plugins' );
		if ( ! isset( self::$pages[ $slug ] ) ) {
			return false;
		}
		$html = (string) ( self::$pages[ $slug ][1] )( $u );
		echo self::layout( self::$pages[ $slug ][0], 'p-' . $slug, $u, $html );
		return true;
	}

	private static function plugins( array $u ): bool {
		Auth::require( 'plugins' );
		if ( 'POST' === $_SERVER['REQUEST_METHOD'] ) {
			if ( 'upload' === ( $_POST['do'] ?? '' ) ) {
				self::package_upload( 'plugins', 'admin/plugins' );
			}
			Plugins::toggle( (string) ( $_POST['slug'] ?? '' ), ! empty( $_POST['enable'] ) );
			Session::flash( 'ok', 'Plugin bol ' . ( ! empty( $_POST['enable'] ) ? 'zapnutý.' : 'vypnutý.' ) );
			redirect( 'admin/plugins' );
		}
		return self::show( 'Pluginy', 'plugins', $u, 'plugins', array( 'plugins' => Plugins::all() ) );
	}

	/** Spoločné spracovanie nahratého ZIPu témy/pluginu. */
	private static function package_upload( string $kind, string $back ): never {
		$f = $_FILES['pkg'] ?? null;
		if ( ! $f || ( $f['error'] ?? UPLOAD_ERR_NO_FILE ) !== UPLOAD_ERR_OK ) {
			$big = in_array( (int) ( $f['error'] ?? 0 ), array( UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE ), true );
			Session::flash( 'err', $big ? 'Súbor je väčší ako limit servera (' . ini_get( 'upload_max_filesize' ) . ').' : 'Vyberte súbor ZIP.' );
			redirect( $back );
		}
		if ( ! is_uploaded_file( $f['tmp_name'] ) && empty( $_SERVER['ORBITA_TEST'] ) ) {
			Session::flash( 'err', 'Neplatné nahrávanie.' );
			redirect( $back );
		}
		try {
			[ $slug, $how ] = Packages::install( (string) $f['tmp_name'], $kind, ! empty( $_POST['replace'] ), (string) $f['name'] );
			Session::flash( 'ok', ( 'themes' === $kind ? 'Téma' : 'Plugin' ) . ' „' . $slug . '“ bola ' . $how . '.' );
		} catch ( Throwable $t ) {
			Session::flash( 'err', $t->getMessage() );
		}
		redirect( $back );
	}

	/* ---------- Témy ---------- */

	private static function themes( array $u ): bool {
		Auth::require( 'settings' );
		if ( 'POST' === $_SERVER['REQUEST_METHOD'] ) {
			$do   = (string) ( $_POST['do'] ?? '' );
			$slug = (string) ( $_POST['slug'] ?? '' );
			if ( 'upload' === $do ) {
				self::package_upload( 'themes', 'admin/themes' );
			}
			if ( 'activate' === $do && Theme::exists( $slug ) ) {
				Settings::set( 'theme', $slug );
				Cache::flush();
				Session::flash( 'ok', 'Téma bola aktivovaná.' );
			} elseif ( 'delete' === $do && Theme::exists( $slug ) && 'orbita' !== $slug && Theme::slug() !== $slug ) {
				Packages::remove( 'themes', $slug );
				Cache::flush();
				Session::flash( 'ok', 'Téma bola odstránená.' );
			} else {
				Session::flash( 'err', 'Túto tému nemožno odstrániť (aktívna alebo základná).' );
			}
			redirect( 'admin/themes' );
		}
		return self::show( 'Témy', 'themes', $u, 'themes', array( 'themes' => Theme::all(), 'active' => Theme::slug() ) );
	}

	/* ---------- Používatelia ---------- */

	private static function users( array $u ): bool {
		Auth::require( 'users' );
		if ( 'POST' === $_SERVER['REQUEST_METHOD'] ) {
			$email = strtolower( trim( (string) ( $_POST['email'] ?? '' ) ) );
			$name  = trim( (string) ( $_POST['name'] ?? '' ) );
			$pass  = (string) ( $_POST['pass'] ?? '' );
			$role  = in_array( $_POST['role'] ?? '', array( 'admin', 'editor', 'author' ), true ) ? (string) $_POST['role'] : 'author';
			if ( ! filter_var( $email, FILTER_VALIDATE_EMAIL ) || '' === $name ) {
				Session::flash( 'err', 'Zadajte meno a platný e-mail.' );
			} elseif ( mb_strlen( $pass ) < 10 ) {
				Session::flash( 'err', 'Heslo musí mať aspoň 10 znakov.' );
			} elseif ( Db::val( 'SELECT id FROM users WHERE email = ?', array( $email ) ) ) {
				Session::flash( 'err', 'Používateľ s týmto e-mailom už existuje.' );
			} else {
				Db::insert( 'users', array( 'email' => $email, 'name' => $name, 'pass_hash' => Auth::hash( $pass ), 'role' => $role, 'created_at' => now() ) );
				Session::flash( 'ok', 'Používateľ bol vytvorený.' );
			}
			redirect( 'admin/users' );
		}
		return self::show( 'Používatelia', 'users', $u, 'users', array( 'users' => Db::all( 'SELECT id, email, name, role, totp_secret, last_login FROM users ORDER BY id' ) ) );
	}

	private static function user_edit( array $me, int $id, bool $self = false ): bool {
		if ( ! $self && ! Auth::can( 'users' ) ) {
			Auth::require( 'users' );
		}
		$target = Db::one( 'SELECT * FROM users WHERE id = ?', array( $id ) );
		if ( ! $target ) {
			return false;
		}
		$isme = (int) $target['id'] === (int) $me['id'];
		if ( 'POST' === $_SERVER['REQUEST_METHOD'] ) {
			$act = (string) ( $_POST['action'] ?? 'save' );
			if ( 'totp_start' === $act && $isme ) {
				$_SESSION['totp_new'] = Totp::secret();
				redirect( $self ? 'admin/profile' : 'admin/users/' . $id );
			} elseif ( 'totp_confirm' === $act && $isme && ! empty( $_SESSION['totp_new'] ) ) {
				if ( Totp::verify( (string) $_SESSION['totp_new'], (string) ( $_POST['code'] ?? '' ) ) ) {
					Db::update( 'users', array( 'totp_secret' => $_SESSION['totp_new'] ), 'id = ?', array( $id ) );
					unset( $_SESSION['totp_new'] );
					Session::flash( 'ok', 'Dvojfázové overenie je zapnuté.' );
				} else {
					Session::flash( 'err', 'Kód nesedí. Skontrolujte čas v telefóne a skúste znova.' );
				}
				redirect( $self ? 'admin/profile' : 'admin/users/' . $id );
			} elseif ( 'totp_off' === $act && ( $isme || Auth::can( 'users' ) ) ) {
				Db::update( 'users', array( 'totp_secret' => null ), 'id = ?', array( $id ) );
				Session::flash( 'ok', 'Dvojfázové overenie je vypnuté.' );
				redirect( $self ? 'admin/profile' : 'admin/users/' . $id );
			} elseif ( 'delete' === $act && Auth::can( 'users' ) && ! $isme ) {
				Db::exec( 'DELETE FROM users WHERE id = ?', array( $id ) );
				Db::exec( 'UPDATE posts SET author_id = ? WHERE author_id = ?', array( $me['id'], $id ) );
				Session::flash( 'ok', 'Používateľ bol zmazaný, jeho obsah prešiel na vás.' );
				redirect( 'admin/users' );
			} else {
				$name  = trim( (string) ( $_POST['name'] ?? '' ) );
				$email = strtolower( trim( (string) ( $_POST['email'] ?? $target['email'] ) ) );
				$pass  = (string) ( $_POST['pass'] ?? '' );
				$data  = array( 'name' => mb_substr( $name, 0, 190 ) );
				$bad   = '';
				if ( '' === $name ) {
					$bad = 'Zadajte meno.';
				}
				if ( Auth::can( 'users' ) ) {
					if ( ! filter_var( $email, FILTER_VALIDATE_EMAIL ) ) {
						$bad = 'Zadajte platný e-mail.';
					} elseif ( Db::val( 'SELECT id FROM users WHERE email = ? AND id <> ?', array( $email, $id ) ) ) {
						$bad = 'Tento e-mail už používa iný účet.';
					}
					$data['email'] = $email;
					$role          = in_array( $_POST['role'] ?? '', array( 'admin', 'editor', 'author' ), true ) ? (string) $_POST['role'] : $target['role'];
					if ( $isme && 'admin' !== $role ) {
						$role = 'admin'; // správca si nemôže odobrať vlastnú rolu.
					}
					$data['role'] = $role;
				}
				if ( '' !== $pass ) {
					if ( mb_strlen( $pass ) < 10 ) {
						$bad = 'Nové heslo musí mať aspoň 10 znakov.';
					} else {
						$data['pass_hash'] = Auth::hash( $pass );
					}
				}
				if ( '' !== $bad ) {
					Session::flash( 'err', $bad );
				} else {
					Db::update( 'users', $data, 'id = ?', array( $id ) );
					Session::flash( 'ok', 'Uložené.' );
				}
				redirect( $self ? 'admin/profile' : 'admin/users/' . $id );
			}
		}
		$secret = $isme ? ( $_SESSION['totp_new'] ?? '' ) : '';
		return self::show(
			$self ? 'Profil' : 'Používateľ',
			$self ? 'profile' : 'users',
			$me,
			'user-edit',
			array(
				'target' => $target,
				'self'   => $self,
				'isme'   => $isme,
				'secret' => $secret,
				'uri'    => $secret ? Totp::uri( $secret, (string) $target['email'], Settings::get( 'site_name', 'Orbita' ) ) : '',
			)
		);
	}

	/* ---------- Nastavenia ---------- */

	private static function settings( array $u ): bool {
		Auth::require( 'settings' );
		if ( 'POST' === $_SERVER['REQUEST_METHOD'] ) {
			if ( ! empty( $_POST['flush_cache'] ) ) {
				Session::flash( 'ok', 'Cache vyčistená (' . Cache::flush() . ' súborov).' );
			} else {
				$tz = (string) ( $_POST['timezone'] ?? 'Europe/Bratislava' );
				if ( ! in_array( $tz, DateTimeZone::listIdentifiers(), true ) ) {
					$tz = 'Europe/Bratislava';
				}
				Settings::set( 'site_name', mb_substr( trim( (string) ( $_POST['site_name'] ?? '' ) ) ?: 'Orbita', 0, 120 ) );
				Settings::set( 'tagline', mb_substr( trim( (string) ( $_POST['tagline'] ?? '' ) ), 0, 200 ) );
				Settings::set( 'timezone', $tz );
				$th = (string) ( $_POST['theme'] ?? '' );
				Settings::set( 'theme', Theme::exists( $th ) ? $th : 'orbita' );
				Settings::set( 'per_page', (string) max( 1, min( 50, (int) ( $_POST['per_page'] ?? 10 ) ) ) );
				Settings::set( 'telemetry', ! empty( $_POST['telemetry'] ) ? '1' : '0' );
				Settings::set( 'stats_url', trim( (string) ( $_POST['stats_url'] ?? '' ) ) );
				Settings::set( 'stats_viewer', mb_substr( trim( (string) ( $_POST['stats_viewer'] ?? '' ) ), 0, 190 ) );
				if ( '' !== trim( (string) ( $_POST['stats_key'] ?? '' ) ) ) {
					Settings::set( 'stats_key', trim( (string) $_POST['stats_key'] ) );
				}
				Settings::set( 'stats_cache', '' );
				Settings::set( 'head_code', (string) ( $_POST['head_code'] ?? '' ) );
				Settings::set( 'footer_code', (string) ( $_POST['footer_code'] ?? '' ) );
				Cache::set_enabled( ! empty( $_POST['cache_on'] ) );
				Cache::flush();
				Session::flash( 'ok', 'Nastavenia sú uložené.' );
			}
			redirect( 'admin/settings' );
		}
		$free = @disk_free_space( ORBITA_ROOT );
		return self::show( 'Nastavenia', 'settings', $u, 'settings', array( 's' => Settings::all(), 'cache_on' => Cache::enabled(), 'themes' => Theme::all(), 'theme' => Theme::slug(), 'sqlite' => 'sqlite' === Db::$driver, 'free' => $free ? (int) $free : 0 ) );
	}

	private static function backup( array $u ): bool {
		Auth::require( 'settings' );
		$path = Db::sqlite_path( (array) ( config()['db'] ?? array() ) );
		if ( 'sqlite' !== Db::$driver || ! is_file( $path ) ) {
			Session::flash( 'err', 'Zálohu súboru je možné stiahnuť len pri SQLite. Pri MariaDB použite zálohovanie hostingu.' );
			redirect( 'admin/settings' );
		}
		if ( ! hash_equals( Csrf::token(), (string) ( $_GET['t'] ?? '' ) ) ) {
			http_response_code( 419 );
			exit( 'Neplatný token.' );
		}
		Db::pdo()->exec( 'PRAGMA wal_checkpoint(TRUNCATE)' );
		header( 'Content-Type: application/octet-stream' );
		header( 'Content-Disposition: attachment; filename="orbita-zaloha-' . gmdate( 'Ymd-His' ) . '.sqlite"' );
		header( 'Content-Length: ' . filesize( $path ) );
		readfile( $path );
		exit;
	}
}
