<?php
/**
 * Orbita – server štatistík inštalácií (jeden súbor, SQLite).
 *  POST  (JSON {id, version, php, db})        -> zapíše/aktualizuje inštaláciu, odpoveď 204
 *  GET   ?action=count + hlavička X-Stats-Key -> {total, active_30d, new_7d, versions}
 * Uložené: náhodné ID inštalácie, verzia Orbity, verzia PHP, typ DB, prvý a posledný ping. Nič iné (ani IP adresa).
 * Nastavenie: skopírujte config.sample.php na config.php a nastavte kľúč.
 */

declare(strict_types=1);

header( 'Content-Type: application/json; charset=utf-8' );
header( 'X-Content-Type-Options: nosniff' );
header( 'Cache-Control: no-store' );

$cfg = __DIR__ . '/config.php';
if ( ! is_file( $cfg ) ) {
	http_response_code( 503 );
	echo json_encode( array( 'error' => 'Chýba config.php (pozri config.sample.php).' ) );
	exit;
}
$conf = require $cfg;
$dir  = __DIR__ . '/data';
if ( ! is_dir( $dir ) ) {
	@mkdir( $dir, 0750, true );
	@file_put_contents( $dir . '/.htaccess', "Require all denied\n<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n" );
	@file_put_contents( $dir . '/index.php', "<?php\n" );
}
$pdo = new PDO( 'sqlite:' . $dir . '/stats.sqlite', null, null, array( PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION ) );
$pdo->exec( 'CREATE TABLE IF NOT EXISTS installs (id TEXT PRIMARY KEY, first_seen INTEGER NOT NULL, last_seen INTEGER NOT NULL, version TEXT NOT NULL, php TEXT NOT NULL, db TEXT NOT NULL, pings INTEGER NOT NULL DEFAULT 1)' );

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ( 'POST' === $method ) {
	$in = json_decode( (string) file_get_contents( 'php://input', false, null, 0, 2048 ), true );
	if ( ! is_array( $in ) || ! preg_match( '/^[a-f0-9]{32}$/', (string) ( $in['id'] ?? '' ) ) ) {
		http_response_code( 400 );
		echo json_encode( array( 'error' => 'bad request' ) );
		exit;
	}
	$ver = preg_replace( '/[^0-9A-Za-z.\-]/', '', substr( (string) ( $in['version'] ?? '' ), 0, 20 ) );
	$php = preg_replace( '/[^0-9.]/', '', substr( (string) ( $in['php'] ?? '' ), 0, 10 ) );
	$db  = in_array( $in['db'] ?? '', array( 'sqlite', 'mysql' ), true ) ? $in['db'] : 'other';
	$now = time();
	$st  = $pdo->prepare( 'UPDATE installs SET last_seen = ?, version = ?, php = ?, db = ?, pings = pings + 1 WHERE id = ?' );
	$st->execute( array( $now, $ver, $php, $db, $in['id'] ) );
	if ( 0 === $st->rowCount() ) {
		$pdo->prepare( 'INSERT INTO installs (id, first_seen, last_seen, version, php, db) VALUES (?,?,?,?,?,?)' )->execute( array( $in['id'], $now, $now, $ver, $php, $db ) );
	}
	http_response_code( 204 );
	exit;
}

if ( 'count' === ( $_GET['action'] ?? '' ) ) {
	$key = (string) ( $_SERVER['HTTP_X_STATS_KEY'] ?? '' );
	if ( '' === $key || ! hash_equals( (string) ( $conf['key'] ?? '' ), $key ) ) {
		http_response_code( 403 );
		echo json_encode( array( 'error' => 'forbidden' ) );
		exit;
	}
	$now = time();
	$ver = array();
	foreach ( $pdo->query( 'SELECT version, COUNT(*) n FROM installs GROUP BY version ORDER BY n DESC LIMIT 12' ) as $r ) {
		$ver[ $r['version'] ] = (int) $r['n'];
	}
	echo json_encode(
		array(
			'total'      => (int) $pdo->query( 'SELECT COUNT(*) FROM installs' )->fetchColumn(),
			'active_30d' => (int) $pdo->query( 'SELECT COUNT(*) FROM installs WHERE last_seen > ' . ( $now - 30 * 86400 ) )->fetchColumn(),
			'new_7d'     => (int) $pdo->query( 'SELECT COUNT(*) FROM installs WHERE first_seen > ' . ( $now - 7 * 86400 ) )->fetchColumn(),
			'versions'   => $ver,
		)
	);
	exit;
}
http_response_code( 404 );
echo json_encode( array( 'service' => 'orbita-stats' ) );
