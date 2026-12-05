<?php
/**
 * Orbita CMS – samoinštalátor: kontrola požiadaviek, vytvorenie databázy, správca, zamknutie.
 */

declare(strict_types=1);

final class Installer {
	/** Vytvorí chýbajúce súbory .htaccess zo šablón (skryté súbory sa pri FTP z Macu často nenahrajú). */
	public static function ensure_htaccess(): array {
		$map  = array(
			ORBITA_ROOT . '/.htaccess'         => 'root',
			ORBITA_ROOT . '/storage/.htaccess' => 'deny',
			ORBITA_ROOT . '/app/.htaccess'     => 'deny',
			ORBITA_ROOT . '/uploads/.htaccess' => 'uploads',
		);
		$made = array();
		foreach ( $map as $target => $tpl ) {
			if ( is_file( $target ) ) {
				continue;
			}
			$src = ORBITA_ROOT . '/app/templates/' . $tpl . '.htaccess.txt';
			if ( is_file( $src ) && is_dir( dirname( $target ) ) && false !== @file_put_contents( $target, (string) file_get_contents( $src ) ) ) {
				$made[] = str_replace( ORBITA_ROOT . '/', '', $target );
			}
		}
		return $made;
	}

	public static function requirements(): array {
		$w = static function ( string $p ): bool {
			if ( ! is_dir( $p ) ) {
				@mkdir( $p, 0755, true );
			}
			return is_dir( $p ) && is_writable( $p );
		};
		self::ensure_htaccess();
		return array(
			array( 'PHP ' . ORBITA_MIN_PHP . ' alebo novší (máte ' . PHP_VERSION . ')', version_compare( PHP_VERSION, ORBITA_MIN_PHP, '>=' ), true ),
			array( 'Rozšírenie PDO SQLite alebo PDO MySQL', extension_loaded( 'pdo_sqlite' ) || extension_loaded( 'pdo_mysql' ), true ),
			array( 'Rozšírenie mbstring', extension_loaded( 'mbstring' ), true ),
			array( 'Rozšírenie json', extension_loaded( 'json' ), true ),
			array( 'Zapisovateľný priečinok storage/', $w( ORBITA_STORAGE ), true ),
			array( 'Zapisovateľný priečinok uploads/', $w( ORBITA_ROOT . '/uploads' ), true ),
			array( 'Rozšírenie fileinfo / getimagesize (overenie obrázkov)', function_exists( 'getimagesize' ), true ),
			array( 'Rozšírenie GD s WebP (zmenšovanie a WebP, odporúčané)', function_exists( 'imagewebp' ), false ),
			array( 'Hashovanie hesiel Argon2id (odporúčané)', defined( 'PASSWORD_ARGON2ID' ), false ),
			array( 'Rozšírenie PDO SQLite (odporúčané, najrýchlejší štart)', extension_loaded( 'pdo_sqlite' ), false ),
			array( 'Súbor .htaccess (presmerovanie adries a ochrana priečinkov)', is_file( ORBITA_ROOT . '/.htaccess' ) && is_file( ORBITA_ROOT . '/storage/.htaccess' ), false ),
		);
	}

	public static function run(): void {
		Session::start();
		header( 'Content-Type: text/html; charset=utf-8' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'X-Frame-Options: DENY' );
		header( 'Cache-Control: no-store' );
		if ( is_file( ORBITA_STORAGE . '/installed.lock' ) ) {
			if ( 4 === (int) ( $_GET['krok'] ?? 0 ) && ! empty( $_SESSION['inst_done'] ) ) {
				echo view( 'app/views/install', array( 'step' => 4 ) );
				return;
			}
			http_response_code( 403 );
			echo view( 'app/views/install', array( 'step' => 'locked' ) );
			return;
		}
		$step  = (int) ( $_GET['krok'] ?? 1 );
		$step  = max( 1, min( 4, $step ) );
		$error = '';
		$reqs  = self::requirements();
		$ok    = true;
		foreach ( $reqs as $r ) {
			if ( $r[2] && ! $r[1] ) {
				$ok = false;
			}
		}
		if ( ! $ok ) {
			$step = 1;
		}

		if ( 'POST' === $_SERVER['REQUEST_METHOD'] ) {
			Csrf::check();
			try {
				if ( 2 === $step && $ok ) {
					self::save_db_step();
					redirect( 'index.php/install?krok=3' );
				} elseif ( 3 === $step && $ok ) {
					self::finish();
					redirect( 'index.php/install?krok=4' );
				}
			} catch ( Throwable $t ) {
				$error = $t->getMessage();
			}
		}
		if ( 3 === $step && empty( $_SESSION['inst']['db'] ) ) {
			redirect( 'index.php/install?krok=2' );
		}
		if ( 4 === $step && ! is_file( ORBITA_STORAGE . '/installed.lock' ) ) {
			redirect( 'index.php/install' );
		}
		echo view( 'app/views/install', array( 'step' => $step, 'reqs' => $reqs, 'ok' => $ok, 'error' => $error, 'post' => $_POST ) );
	}

	private static function save_db_step(): void {
		$driver = 'mysql' === ( $_POST['driver'] ?? '' ) ? 'mysql' : 'sqlite';
		if ( 'sqlite' === $driver ) {
			if ( ! extension_loaded( 'pdo_sqlite' ) ) {
				throw new RuntimeException( 'Na serveri chýba PDO SQLite. Vyberte MariaDB / MySQL.' );
			}
			$dir = ORBITA_STORAGE . '/db';
			if ( ! is_dir( $dir ) && ! @mkdir( $dir, 0755, true ) ) {
				throw new RuntimeException( 'Priečinok storage/db sa nepodarilo vytvoriť.' );
			}
			$path = $_SESSION['inst']['db']['path'] ?? ( 'storage/db/orbita-' . bin2hex( random_bytes( 8 ) ) . '.sqlite' );
			$c    = array( 'driver' => 'sqlite', 'path' => $path );
			Db::connect( $c ); // overí, že sa súbor dá vytvoriť.
			$_SESSION['inst']['db'] = $c;
			return;
		}
		if ( ! extension_loaded( 'pdo_mysql' ) ) {
			throw new RuntimeException( 'Na serveri chýba PDO MySQL.' );
		}
		$c = array(
			'driver' => 'mysql',
			'host'   => trim( (string) ( $_POST['host'] ?? 'localhost' ) ),
			'port'   => (int) ( $_POST['port'] ?? 3306 ) ?: 3306,
			'name'   => trim( (string) ( $_POST['name'] ?? '' ) ),
			'user'   => trim( (string) ( $_POST['user'] ?? '' ) ),
			'pass'   => (string) ( $_POST['pass'] ?? '' ),
		);
		if ( ! preg_match( '/^[A-Za-z0-9_]{1,64}$/', $c['name'] ) ) {
			throw new RuntimeException( 'Názov databázy môže obsahovať len písmená, číslice a podčiarkovník.' );
		}
		if ( '' === $c['host'] || '' === $c['user'] ) {
			throw new RuntimeException( 'Vyplňte server a používateľa databázy.' );
		}
		// Najprv sa skúsi pripojiť priamo k databáze (typicky ju vytvoril hosting). Až keď neexistuje
		// a je zaškrtnuté vytvorenie, skúsi sa ju vytvoriť (vyžaduje právo CREATE).
		try {
			Db::connect( $c );
		} catch ( PDOException $e ) {
			if ( 1049 !== (int) ( $e->errorInfo[1] ?? 0 ) || empty( $_POST['create_db'] ) ) {
				throw new RuntimeException( self::db_error( $e, $c ) );
			}
			try {
				$pdo = Db::connect( $c, false );
				$pdo->exec( 'CREATE DATABASE IF NOT EXISTS `' . $c['name'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci' );
				Db::connect( $c );
			} catch ( PDOException $e2 ) {
				throw new RuntimeException( 'Databáza „' . $c['name'] . '“ neexistuje a nepodarilo sa ju vytvoriť (používateľ nemá právo CREATE). Vytvorte ju v administrácii hostingu a priraďte jej tohto používateľa. ' . self::db_error( $e2, $c ) );
			}
		}
		$_SESSION['inst']['db'] = $c;
	}

	/** Zrozumiteľná chyba pripojenia s radou (heslo sa nikdy nevypisuje). */
	private static function db_error( PDOException $e, array $c ): string {
		$code = (int) ( $e->errorInfo[1] ?? 0 );
		$raw  = ' (server: ' . preg_replace( '/\s+/', ' ', $e->getMessage() ) . ')';
		switch ( $code ) {
			case 1045:
				return 'Prihlásenie do databázy zlyhalo (1045): server nepozná používateľa „' . $c['user'] . '“ alebo heslo nesedí. Skontrolujte používateľa a heslo presne tak, ako sú v administrácii hostingu (rozlišujú sa veľké a malé písmená, na konci nesmie byť medzera) a že používateľ je priradený k tejto databáze. Pri niektorých hostingoch funguje ako server len „localhost“ alebo adresa z administrácie databázy. Ak to nejde, vyberte SQLite: nepotrebuje žiadne údaje.' . $raw;
			case 1044:
				return 'Používateľ „' . $c['user'] . '“ nemá prístup k databáze „' . $c['name'] . '“. Priraďte mu ju v administrácii hostingu.' . $raw;
			case 1049:
				return 'Databáza „' . $c['name'] . '“ neexistuje. Vytvorte ju v administrácii hostingu, alebo zaškrtnite vytvorenie databázy (vyžaduje právo CREATE).' . $raw;
			case 1130:
				return 'Databázový server nepovoľuje pripojenie z tohto hostingu (1130). Povoľte prístup v administrácii databázy alebo použite server, ktorý hosting uvádza pre webový priestor (často „localhost“).' . $raw;
			case 2002:
			case 2003:
			case 2006:
				return 'Nepodarilo sa spojiť so serverom „' . $c['host'] . '“ na porte ' . (int) $c['port'] . '. Skontrolujte názov servera a port.' . $raw;
			default:
				return 'Pripojenie k databáze zlyhalo.' . $raw;
		}
	}

	private static function finish(): void {
		$db = $_SESSION['inst']['db'] ?? null;
		if ( ! is_array( $db ) ) {
			throw new RuntimeException( 'Najprv nastavte databázu.' );
		}
		$site  = trim( (string) ( $_POST['site_name'] ?? '' ) );
		$name  = trim( (string) ( $_POST['admin_name'] ?? '' ) );
		$email = strtolower( trim( (string) ( $_POST['admin_email'] ?? '' ) ) );
		$pass  = (string) ( $_POST['admin_pass'] ?? '' );
		if ( '' === $site || '' === $name ) {
			throw new RuntimeException( 'Vyplňte názov webu a vaše meno.' );
		}
		if ( ! filter_var( $email, FILTER_VALIDATE_EMAIL ) ) {
			throw new RuntimeException( 'Zadajte platný e-mail.' );
		}
		if ( mb_strlen( $pass ) < 10 ) {
			throw new RuntimeException( 'Heslo musí mať aspoň 10 znakov.' );
		}
		if ( $pass !== (string) ( $_POST['admin_pass2'] ?? '' ) ) {
			throw new RuntimeException( 'Heslá sa nezhodujú.' );
		}

		$pdo = Db::connect( $db );
		Db::use( $pdo, (string) $db['driver'] );
		Db::migrate( $pdo, (string) $db['driver'] );
		if ( (int) Db::val( 'SELECT COUNT(*) FROM users' ) > 0 ) {
			throw new RuntimeException( 'Databáza už obsahuje používateľov. Vyberte prázdnu databázu.' );
		}

		$uid = Db::insert( 'users', array( 'email' => $email, 'name' => $name, 'pass_hash' => Auth::hash( $pass ), 'role' => 'admin', 'created_at' => now() ) );
		foreach ( array( 'site_name' => $site, 'tagline' => 'Rýchly a bezpečný obsah', 'timezone' => 'Europe/Bratislava', 'per_page' => '10', 'head_code' => '', 'footer_code' => '', 'telemetry' => empty( $_POST['no_stats'] ) ? '1' : '0' ) as $k => $v ) {
			Settings::set( $k, $v );
		}
		self::sample_content( $uid );
		Stats::ping( true );
		Db::insert( 'plugins', array( 'slug' => 'reading-time', 'enabled' => 1 ) );

		foreach ( array( 'sessions', 'cache', 'logs', 'db' ) as $d ) {
			@mkdir( ORBITA_STORAGE . '/' . $d, 0755, true );
		}
		$cfg = "<?php\ndefined('ORBITA_ROOT') || exit;\nreturn " . var_export(
			array(
				'db'           => $db,
				'key'          => bin2hex( random_bytes( 32 ) ),
				'installed_at' => gmdate( 'c' ),
				'version'      => ORBITA_VERSION,
			),
			true
		) . ";\n";
		if ( false === @file_put_contents( ORBITA_STORAGE . '/config.php', $cfg, LOCK_EX ) ) {
			throw new RuntimeException( 'Nepodarilo sa zapísať storage/config.php (skontrolujte práva zápisu).' );
		}
		@chmod( ORBITA_STORAGE . '/config.php', 0640 );
		file_put_contents( ORBITA_STORAGE . '/installed.lock', gmdate( 'c' ) );
		unset( $_SESSION['inst'] );
		$_SESSION['inst_done'] = true;
		session_regenerate_id( true );
	}

	private static function sample_content( int $uid ): void {
		$c1 = Db::insert( 'categories', array( 'name' => 'Novinky', 'slug' => 'novinky', 'description' => '' ) );
		Db::insert( 'categories', array( 'name' => 'Návody', 'slug' => 'navody', 'description' => '' ) );
		$body = "Orbita je rýchly a bezpečný redakčný systém pre PHP. Tento článok si môžete upraviť alebo zmazať.\n\n## Čo Orbita ponúka\n\n- články, stránky, kategórie a médiá\n- používatelia s rolami a dvojfázovým overením\n- pluginy a statická cache stránok\n\n## Prvé kroky\n\n1. Prihláste sa do administrácie na adrese `/admin`.\n2. Napíšte prvý článok v sekcii **Články**.\n3. Upravte nastavenia webu.\n";
		Db::insert(
			'posts',
			array(
				'type'         => 'post',
				'title'        => 'Vitajte v Orbite',
				'slug'         => 'vitajte-v-orbite',
				'answer'       => 'Orbita je nainštalovaná a pripravená. Prihláste sa na /admin a napíšte prvý článok.',
				'body'         => $body,
				'status'       => 'published',
				'category_id'  => $c1,
				'author_id'    => $uid,
				'published_at' => now(),
				'created_at'   => now(),
				'updated_at'   => now(),
			)
		);
		Db::insert(
			'posts',
			array(
				'type'         => 'page',
				'title'        => 'O nás',
				'slug'         => 'o-nas',
				'body'         => "Toto je ukážková stránka. Upravte ju v administrácii v sekcii **Stránky**.\n",
				'status'       => 'published',
				'author_id'    => $uid,
				'published_at' => now(),
				'created_at'   => now(),
				'updated_at'   => now(),
			)
		);
	}
}
