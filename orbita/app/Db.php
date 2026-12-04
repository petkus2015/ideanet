<?php
/**
 * Orbita CMS – databáza (PDO, SQLite alebo MariaDB/MySQL) a migrácie.
 */

declare(strict_types=1);

final class Db {
	private static ?PDO $pdo = null;
	public static string $driver = 'sqlite';

	/** Pripojenie podľa konfigurácie ( ['driver'=>'sqlite','path'=>…] alebo mysql ). */
	public static function connect( array $c, bool $withDb = true ): PDO {
		$driver = (string) ( $c['driver'] ?? 'sqlite' );
		if ( 'mysql' === $driver ) {
			$dsn = 'mysql:host=' . $c['host'] . ';port=' . (int) ( $c['port'] ?? 3306 ) . ( $withDb ? ';dbname=' . $c['name'] : '' ) . ';charset=utf8mb4';
			$pdo = new PDO(
				$dsn,
				(string) $c['user'],
				(string) $c['pass'],
				array(
					PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
					PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
					PDO::ATTR_EMULATE_PREPARES   => false,
				)
			);
			$pdo->exec( "SET time_zone = '+00:00'" );
		} else {
			$pdo = new PDO(
				'sqlite:' . self::sqlite_path( $c ),
				null,
				null,
				array(
					PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
					PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
				)
			);
			$pdo->exec( 'PRAGMA journal_mode=WAL; PRAGMA foreign_keys=ON; PRAGMA busy_timeout=5000; PRAGMA synchronous=NORMAL;' );
		}
		self::$driver = $driver;
		return $pdo;
	}

	/** Cesta k súboru SQLite (relatívna cesta sa berie od koreňa Orbity). */
	public static function sqlite_path( array $c ): string {
		$p = (string) ( $c['path'] ?? '' );
		return ( str_starts_with( $p, '/' ) || preg_match( '#^[A-Za-z]:[\\/]#', $p ) ) ? $p : ORBITA_ROOT . '/' . $p;
	}

	public static function init(): void {
		if ( null === self::$pdo ) {
			self::$pdo = self::connect( (array) ( config()['db'] ?? array() ) );
		}
	}

	public static function use( PDO $pdo, string $driver ): void {
		self::$pdo    = $pdo;
		self::$driver = $driver;
	}

	public static function pdo(): PDO {
		self::init();
		return self::$pdo;
	}

	public static function q( string $sql, array $p = array() ): PDOStatement {
		$st = self::pdo()->prepare( $sql );
		$st->execute( $p );
		return $st;
	}

	public static function all( string $sql, array $p = array() ): array {
		return self::q( $sql, $p )->fetchAll();
	}

	public static function one( string $sql, array $p = array() ): ?array {
		$r = self::q( $sql, $p )->fetch();
		return false === $r ? null : $r;
	}

	public static function val( string $sql, array $p = array() ): mixed {
		$r = self::q( $sql, $p )->fetchColumn();
		return false === $r ? null : $r;
	}

	public static function exec( string $sql, array $p = array() ): int {
		return self::q( $sql, $p )->rowCount();
	}

	public static function insert( string $table, array $data ): int {
		$cols = implode( ',', array_map( static fn( $c ) => '`' . $c . '`', array_keys( $data ) ) );
		$qs   = implode( ',', array_fill( 0, count( $data ), '?' ) );
		self::q( "INSERT INTO `$table` ($cols) VALUES ($qs)", array_values( $data ) );
		return (int) self::pdo()->lastInsertId();
	}

	public static function update( string $table, array $data, string $where, array $wp = array() ): int {
		$set = implode( ',', array_map( static fn( $c ) => '`' . $c . '`=?', array_keys( $data ) ) );
		return self::q( "UPDATE `$table` SET $set WHERE $where", array_merge( array_values( $data ), $wp ) )->rowCount();
	}

	/** Schéma. {AI} {LT} {SUF} sa prepíšu podľa ovládača. */
	public static function schema( string $driver ): array {
		$ai  = 'mysql' === $driver ? 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY' : 'INTEGER PRIMARY KEY AUTOINCREMENT';
		$lt  = 'mysql' === $driver ? 'LONGTEXT' : 'TEXT';
		$suf = 'mysql' === $driver ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';
		$int = 'mysql' === $driver ? 'INT UNSIGNED' : 'INTEGER';
		$sql = array(
			"CREATE TABLE IF NOT EXISTS users (id $ai, email VARCHAR(190) NOT NULL UNIQUE, name VARCHAR(190) NOT NULL, pass_hash VARCHAR(255) NOT NULL, role VARCHAR(20) NOT NULL DEFAULT 'author', totp_secret VARCHAR(64) NULL, created_at DATETIME NOT NULL, last_login DATETIME NULL)$suf",
			"CREATE TABLE IF NOT EXISTS categories (id $ai, name VARCHAR(190) NOT NULL, slug VARCHAR(190) NOT NULL UNIQUE, description VARCHAR(500) NOT NULL DEFAULT '')$suf",
			"CREATE TABLE IF NOT EXISTS media (id $ai, filename VARCHAR(255) NOT NULL, path VARCHAR(255) NOT NULL, mime VARCHAR(80) NOT NULL, size $int NOT NULL DEFAULT 0, width $int NOT NULL DEFAULT 0, height $int NOT NULL DEFAULT 0, alt VARCHAR(255) NOT NULL DEFAULT '', user_id $int NULL, created_at DATETIME NOT NULL)$suf",
			"CREATE TABLE IF NOT EXISTS posts (id $ai, type VARCHAR(10) NOT NULL DEFAULT 'post', title VARCHAR(255) NOT NULL, slug VARCHAR(190) NOT NULL UNIQUE, answer VARCHAR(600) NOT NULL DEFAULT '', body $lt NOT NULL, status VARCHAR(12) NOT NULL DEFAULT 'draft', category_id $int NULL, author_id $int NULL, media_id $int NULL, seo_title VARCHAR(190) NOT NULL DEFAULT '', seo_desc VARCHAR(300) NOT NULL DEFAULT '', published_at DATETIME NULL, created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL, views $int NOT NULL DEFAULT 0)$suf",
			'CREATE INDEX idx_posts_list ON posts (type, status, published_at)',
			"CREATE TABLE IF NOT EXISTS settings (k VARCHAR(100) NOT NULL PRIMARY KEY, v $lt NOT NULL)$suf",
			"CREATE TABLE IF NOT EXISTS plugins (slug VARCHAR(100) NOT NULL PRIMARY KEY, enabled $int NOT NULL DEFAULT 0)$suf",
			"CREATE TABLE IF NOT EXISTS throttle (k VARCHAR(190) NOT NULL PRIMARY KEY, hits $int NOT NULL DEFAULT 0, until_ts $int NOT NULL DEFAULT 0)$suf",
		);
		return $sql;
	}

	public static function migrate( PDO $pdo, string $driver ): void {
		foreach ( self::schema( $driver ) as $sql ) {
			try {
				$pdo->exec( $sql );
			} catch ( PDOException $e ) {
				// Index už existuje pri opakovanom spustení.
				if ( ! str_contains( $e->getMessage(), 'already exists' ) && ! str_contains( $e->getMessage(), 'Duplicate key name' ) ) {
					throw $e;
				}
			}
		}
	}
}
