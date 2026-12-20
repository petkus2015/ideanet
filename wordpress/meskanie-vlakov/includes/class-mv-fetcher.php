<?php
/**
 * Sťahovanie dát na serveri (PHP verzia scripts/fetch_zsr.py).
 *
 * - poloha a meškanie vlakov z mapa.zsr.sk (nedokumentované API) každé 2 minúty
 * - história súhrnu za 24 h
 * - cestovný poriadok na dnes z otvorených GTFS dát ŽSR (CC0) raz denne
 *
 * Výsledky sú statické JSON súbory v wp-content/uploads/meskanie-vlakov/.
 */

defined( 'ABSPATH' ) || exit;

class MV_Fetcher {

	const BASE         = 'https://mapa.zsr.sk';
	const API          = 'https://mapa.zsr.sk/api/action';
	const GTFS_BUNDLED      = MV_DIR . 'data/gtfs-zsr.zip';
	// nový grafikon (od 13. 12. 2026) pribalený vopred, aby prechod fungoval aj bez sťahovania
	const GTFS_BUNDLED_NEXT = MV_DIR . 'data/gtfs-zsr-next.zip';
	// dátová sada ŽSR „Grafikon vlakovej dopravy vo formáte GTFS“ v Národnom katalógu otvorených dát
	// (https://data.gov.sk/set/ebeeedf1-aca2-451a-bdc0-35d536714888)
	const GTFS_URL     = 'https://data.slovensko.sk/download?id=9f1751af-dd3d-4720-b558-12f15248ca3d';
	// predchádzajúca predvolená adresa: vracia cestovný poriadok MHD Bratislava, nie vlakov
	const GTFS_URL_ARCGIS = 'https://www.arcgis.com/sharing/rest/content/items/aba12fd2cbac4843bc7406151bc66106/data';
	const NOT_RAIL        = 42; // kód chyby: súbor GTFS neobsahuje vlaky
	// pôvodná adresa na zsr.sk (teraz vracia stránku „GTFS info“), skúša sa ako záložná
	const GTFS_URL_ZSR = 'https://www.zsr.sk/files/pre-cestujucich/cestovny-poriadok/gtfs/gtfs.zip';
	const HISTORY_LEN  = 720; // 24 h po 2 min
	const TT_FORMAT    = 3;   // 2 = stanice s kódmi, 3 = názvy vlakov z route_long_name
	const UA           = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126 Safari/537.36';
	const GROUPS       = array(
		'reg' => array( 'OS', 'REX', 'ZR', 'SP', 'MOS', 'RRR' ),
		'r'   => array( 'R' ),
		'ex'  => array( 'EX', 'IC', 'SC', 'RJ', 'LE' ),
		'int' => array( 'EC', 'EN', 'RJX', 'ICE', 'NJ' ), // + malé rj/rjx, pozri group_of()
	);

	/* ---------- súbory ---------- */

	public static function dir() {
		$u = wp_upload_dir( null, false );
		return trailingslashit( $u['basedir'] ) . 'meskanie-vlakov/';
	}

	public static function file_url( $name ) {
		$u = wp_upload_dir( null, false );
		return set_url_scheme( trailingslashit( $u['baseurl'] ) . 'meskanie-vlakov/' . $name );
	}

	private static function write_json( $name, $data ) {
		$dir = self::dir();
		if ( ! wp_mkdir_p( $dir ) ) {
			throw new RuntimeException( 'Priečinok ' . $dir . ' sa nedá vytvoriť.' );
		}
		$tmp = $dir . $name . '.tmp';
		if ( false === file_put_contents( $tmp, wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
			throw new RuntimeException( 'Súbor ' . $name . ' sa nedá zapísať.' );
		}
		rename( $tmp, $dir . $name ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename
	}

	private static function read_json( $name ) {
		$path = self::dir() . $name;
		if ( ! is_readable( $path ) ) {
			return null;
		}
		return json_decode( (string) file_get_contents( $path ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	}

	private static function set_status( $values ) {
		update_option( 'mv_status', array_merge( (array) get_option( 'mv_status', array() ), $values ), false );
	}

	private static function today() {
		// filter mv_now: iný „dnešný“ čas (napr. na skúšku prechodu na nový grafikon)
		return new DateTimeImmutable( (string) apply_filters( 'mv_now', 'now' ), new DateTimeZone( 'Europe/Bratislava' ) );
	}

	/* ---------- poloha vlakov ---------- */

	/** Úloha plánovača každé 2 minúty. */
	public static function cron_trains() {
		if ( mv_settings()['demo'] ) {
			return;
		}
		try {
			self::fetch_trains();
		} catch ( Exception $e ) {
			self::set_status( array( 'trains_error' => $e->getMessage(), 'trains_error_at' => time() ) );
		}
		self::ensure_timetable();
	}

	/**
	 * Cestovný poriadok na dnes. Najprv rýchlo (pod sekundu) z uložených a pribalených súborov, bez sťahovania,
	 * aby tabuľa po polnoci hneď fungovala. Sťahovanie nového GTFS (veľký súbor, môže trvať minúty) beží osobitne
	 * cez WP-Cron každých 6 hodín (4-krát denne), nikdy počas návštevy stránky; stiahnutý súbor sa uloží na server.
	 */
	public static function ensure_timetable() {
		$tt    = self::read_json( 'timetable.json' );
		$stale = ! $tt || ( $tt['date'] ?? '' ) !== self::today()->format( 'Y-m-d' ) || ( $tt['v'] ?? 1 ) < self::TT_FORMAT;
		$st    = (array) get_option( 'mv_status', array() );
		if ( $stale && time() - (int) ( $st['tt_local_at'] ?? 0 ) > 10 * MINUTE_IN_SECONDS ) {
			self::set_status( array( 'tt_local_at' => time() ) );
			self::build_timetable( true );
		}
		// pokus o stiahnutie (aj keď spadne na časovom limite PHP, ďalší príde o DL_EVERY)
		if ( time() - (int) ( $st['tt_dl_at'] ?? 0 ) > self::DL_EVERY
			&& ! get_transient( 'mv_tt_running' ) && ! wp_next_scheduled( 'mv_build_timetable' ) ) {
			wp_schedule_single_event( time() + 30, 'mv_build_timetable' );
		}
	}

	/** Úloha WP-Cron: stiahne aktuálny GTFS a zostaví cestovný poriadok. */
	public static function cron_download() {
		self::set_status( array( 'tt_dl_at' => time() ) );
		self::build_timetable();
	}

	private static function fetch_raw() {
		$last = '';
		for ( $i = 0; $i < 2; $i++ ) {
			$page    = wp_remote_get(
				self::BASE . '/index.aspx',
				array( 'timeout' => 30, 'user-agent' => self::UA, 'headers' => array( 'Accept-Language' => 'sk,en;q=0.8' ) )
			);
			$cookies = is_wp_error( $page ) ? array() : wp_remote_retrieve_cookies( $page );
			$res     = wp_remote_post(
				self::API,
				array(
					'timeout'    => 30,
					'user-agent' => self::UA,
					'cookies'    => $cookies,
					'headers'    => array(
						'Accept'           => '*/*',
						'Accept-Language'  => 'sk,en;q=0.8',
						'Origin'           => self::BASE,
						'Referer'          => self::BASE . '/index.aspx',
						'X-Requested-With' => 'XMLHttpRequest',
						'Content-Type'     => 'application/x-www-form-urlencoded; charset=UTF-8',
					),
					'body'       => array( 'action' => 'gtall' ),
				)
			);
			if ( is_wp_error( $res ) ) {
				$last = $res->get_error_message();
			} elseif ( 200 !== wp_remote_retrieve_response_code( $res ) ) {
				$last = 'HTTP ' . wp_remote_retrieve_response_code( $res );
			} else {
				$data = json_decode( wp_remote_retrieve_body( $res ), true );
				if ( is_array( $data ) && array_is_list( $data ) ) {
					return $data;
				}
				$last = 'neočakávaná odpoveď';
			}
			sleep( 3 );
		}
		throw new RuntimeException( 'API ŽSR nedostupné: ' . $last );
	}

	public static function fetch_trains() {
		$raw    = self::fetch_raw();
		$trains = array_map( array( __CLASS__, 'normalize' ), $raw );
		usort( $trains, fn( $a, $b ) => $b['delay'] <=> $a['delay'] );
		$ts      = gmdate( 'Y-m-d\TH:i:s+00:00' );
		$stats24 = self::update_ledger( $trains, time() );
		self::write_json( 'trains.json', array( 'updated' => $ts, 'source' => self::API, 'trains' => $trains, 'stats24' => $stats24 ) );

		$hist   = self::read_json( 'history.json' );
		$hist   = is_array( $hist ) ? $hist : array();
		$hist[] = self::summary( $trains, $ts );
		self::write_json( 'history.json', array_slice( $hist, -self::HISTORY_LEN ) );

		self::set_status(
			array(
				'trains_ok'     => time(),
				'trains_count'  => count( $trains ),
				'trains_error'  => '',
				'trains_match'  => self::timetable_matches( $trains ),
				'trains_sample' => self::raw_sample( $raw ),
			)
		);
		return count( $trains );
	}

	/** Koľko vlakov zo ŽSR sa podarilo spárovať s dnešným cestovným poriadkom (podľa čísla vlaku). */
	private static function timetable_matches( $trains ) {
		$tt = self::read_json( 'timetable.json' );
		if ( ! is_array( $tt ) || empty( $tt['trips'] ) ) {
			return null;
		}
		$nums = array();
		foreach ( $tt['trips'] as $trip ) {
			foreach ( self::num_keys( $trip[1] ?? '' ) as $k ) {
				$nums[ $k ] = true;
			}
		}
		$hit = 0;
		foreach ( $trains as $t ) {
			foreach ( self::num_keys( $t['number'] ) as $k ) {
				if ( isset( $nums[ $k ] ) ) {
					++$hit;
					break;
				}
			}
		}
		return $hit;
	}

	/** Čísla v označení vlaku bez úvodných núl („612/613“ -> 612, 613). */
	private static function num_keys( $s ) {
		preg_match_all( '/\d+/', (string) $s, $m );
		return array_values( array_filter( array_map( fn( $x ) => ltrim( $x, '0' ), $m[0] ) ) );
	}

	/** Ukážka surových údajov zo ŽSR pre diagnostiku v nastaveniach (len textové polia, bez trasy). */
	private static function raw_sample( $raw ) {
		$keys = array( 'TypVlaku', 'CisloVlaku', 'NazovVlaku', 'Nazov', 'Dopravca', 'Meska', 'InfoZoStanice', 'NextStation', 'Cas' );
		$out  = array();
		foreach ( array_slice( $raw, 0, 4 ) as $r ) {
			$out[] = array_intersect_key( (array) $r, array_flip( $keys ) );
		}
		return $out;
	}

	/* ---------- evidencia jázd za posledných 24 h (štatistiky podľa druhu vlaku) ---------- */

	const LEDGER_SECONDS = DAY_IN_SECONDS;
	const DL_EVERY       = 6 * HOUR_IN_SECONDS; // ako často sťahovať GTFS ŽSR zo servera
	const NEW_RUN_GAP    = 6 * HOUR_IN_SECONDS; // vlak s rovnakým číslom po 6 h neprítomnosti = nová jazda (ďalší deň)

	private static function run_stats( $runs ) {
		$n    = count( $runs );
		$cats = array( 0, 0, 0, 0, 0 );
		$sum  = 0;
		$on   = 0;
		$max  = 0;
		foreach ( $runs as $r ) {
			$d = (int) $r['d'];
			$sum += $d;
			$on  += $d <= 5 ? 1 : 0;
			$max  = max( $max, (int) $r['m'] );
			$cats[ $d <= 5 ? 0 : ( $d <= 15 ? 1 : ( $d <= 30 ? 2 : ( $d <= 60 ? 3 : 4 ) ) ) ]++;
		}
		return array(
			'n'      => $n,
			'avg'    => $n ? round( $sum / $n, 1 ) : 0,
			'onTime' => $n ? round( 100 * $on / $n, 1 ) : 0,
			'max'    => $max,
			'c'      => $cats,
			'top'    => self::top_run( $runs ),
		);
	}

	/** Jazda s najväčším meškaním: ktorý vlak, kde jazdil a kedy meškal najviac. */
	private static function top_run( $runs ) {
		$top = null;
		foreach ( $runs as $r ) {
			if ( ! $top || (int) $r['m'] > (int) $top['m'] ) {
				$top = $r;
			}
		}
		if ( ! $top || ! (int) $top['m'] ) {
			return null;
		}
		return array(
			'id'    => ! empty( $top['lb'] ) ? $top['lb'] : $top['id'],
			'name'  => $top['nm'] ?? '',
			'route' => $top['rt'] ?? '',
			'max'   => (int) $top['m'],
			'at'    => gmdate( 'Y-m-d\TH:i:s+00:00', (int) ( $top['mt'] ?? $top['l'] ) ),
		);
	}

	/** Každá jazda vlaku: druh, posledné a najväčšie meškanie. Vráti štatistiky za posledných 24 h. */
	private static function update_ledger( $trains, $now ) {
		$runs   = self::read_json( 'ledger.json' );
		$runs   = is_array( $runs ) ? $runs : array();
		$active = array();
		foreach ( $runs as $k => $r ) {
			if ( $now - (int) $r['l'] <= self::NEW_RUN_GAP ) {
				$active[ $r['id'] ] = $k;
			}
		}
		foreach ( $trains as $t ) {
			if ( '' === $t['id'] ) {
				continue;
			}
			$key = $active[ $t['id'] ] ?? null;
			if ( null === $key ) {
				$key          = $t['id'] . '#' . $now;
				$runs[ $key ] = array( 'id' => $t['id'], 'g' => self::group_of( $t ), 'f' => $now, 'm' => 0 );
				$active[ $t['id'] ] = $key;
			}
			if ( $t['delay'] > (int) $runs[ $key ]['m'] || ! isset( $runs[ $key ]['mt'] ) ) {
				$runs[ $key ]['mt'] = $now;
			}
			$runs[ $key ]['d']  = $t['delay'];
			$runs[ $key ]['l']  = $now;
			$runs[ $key ]['m']  = max( (int) $runs[ $key ]['m'], $t['delay'] );
			$runs[ $key ]['lb'] = trim( $t['type'] . ' ' . $t['number'] );
			$runs[ $key ]['nm'] = $t['name'];
			$runs[ $key ]['rt'] = $t['route'];
		}
		$runs = array_filter( $runs, fn( $r ) => $now - (int) $r['l'] <= self::LEDGER_SECONDS );
		self::write_json( 'ledger.json', $runs ? $runs : new stdClass() );
		$since = $runs ? min( array_column( $runs, 'f' ) ) : $now;
		$g     = array();
		foreach ( array_keys( self::GROUPS ) as $grp ) {
			$g[ $grp ] = self::run_stats( array_filter( $runs, fn( $r ) => $r['g'] === $grp ) );
		}
		return array(
			'since' => gmdate( 'Y-m-d\TH:i:s+00:00', (int) $since ),
			'all'   => self::run_stats( $runs ),
			'g'     => $g,
		);
	}

	private static function clean( $s ) {
		return ( null === $s || '' === $s || is_array( $s ) ) ? '' : trim( preg_replace( '/\s+/u', ' ', (string) $s ) );
	}

	private static function to_int( $v ) {
		if ( is_int( $v ) || is_float( $v ) ) {
			return (int) $v;
		}
		return preg_match( '/-?\d+/', (string) $v, $m ) ? (int) $m[0] : null;
	}

	/** Position býva [lat, lon]; ak je prehodená, otočíme ju. */
	private static function coords( $pos ) {
		if ( ! is_array( $pos ) || ! isset( $pos[0], $pos[1] ) || ! is_numeric( $pos[0] ) || ! is_numeric( $pos[1] ) ) {
			return array( null, null );
		}
		$a = (float) $pos[0];
		$b = (float) $pos[1];
		if ( $a >= 47 && $a <= 50 && $b >= 16 && $b <= 23 ) {
			return array( round( $a, 5 ), round( $b, 5 ) );
		}
		if ( $b >= 47 && $b <= 50 && $a >= 16 && $a <= 23 ) {
			return array( round( $b, 5 ), round( $a, 5 ) );
		}
		return array( null, null );
	}

	/** Trasa vlaku ako zoznam [lat, lon] v poradí jazdy (max. $limit bodov). Formát poľa Trasa nie je zdokumentovaný. */
	private static function route_path( $trasa, $limit = 60 ) {
		$pts  = array();
		$walk = function ( $x ) use ( &$walk, &$pts ) {
			if ( is_string( $x ) && '' !== $x && ( '[' === $x[0] || '{' === $x[0] ) ) {
				$x = json_decode( $x, true );
			}
			if ( ! is_array( $x ) ) {
				return;
			}
			if ( 2 === count( $x ) && array_is_list( $x ) && ( is_int( $x[0] ) || is_float( $x[0] ) ) && ( is_int( $x[1] ) || is_float( $x[1] ) ) ) {
				list( $lat, $lon ) = self::coords( $x );
				$p                 = array( round( (float) $lat, 3 ), round( (float) $lon, 3 ) );
				if ( null !== $lat && ( ! $pts || end( $pts ) !== $p ) ) {
					$pts[] = $p;
				}
				return;
			}
			foreach ( $x as $v ) {
				$walk( $v );
			}
		};
		$walk( $trasa );
		$n = count( $pts );
		if ( $n > $limit ) {
			$step = ( $n - 1 ) / ( $limit - 1 );
			$out  = array();
			for ( $i = 0; $i < $limit; $i++ ) {
				$out[] = $pts[ (int) round( $i * $step ) ];
			}
			$pts = $out;
		}
		return $pts;
	}

	private static function normalize( $t ) {
		$delay = self::to_int( $t['Meska'] ?? null );
		if ( null === $delay ) {
			$delay = (int) self::to_int( $t['MeskaText'] ?? '' );
		}
		list( $lat, $lon ) = self::coords( $t['Position'] ?? null );
		$typ               = self::clean( $t['TypVlaku'] ?? '' );
		$num               = self::clean( $t['CisloVlaku'] ?? '' );
		// bez čísla vlaku: z označenia v názve („Os 3309 …“), aby sa vlak dal spárovať s cestovným poriadkom
		if ( '' === $num && preg_match( '/(?:^|[^a-z])(os|rex|zr|sp|r|rr|ex|ic|ec|en|sc|rj|rjx|le|nj)\s*(\d{1,5})\b/i', self::clean( ( $t['NazovVlaku'] ?? '' ) . ' ' . ( $t['Nazov'] ?? '' ) ), $m ) ) {
			$num = $m[2];
			$typ = '' !== $typ ? $typ : $m[1];
		}
		return array(
			'id'         => ( $typ . $num ) ? $typ . $num : self::clean( $t['Nazov'] ?? '' ),
			'type'       => $typ,
			'number'     => $num,
			'name'       => self::clean( $t['NazovVlaku'] ?? '' ),
			'route'      => self::clean( $t['Nazov'] ?? '' ),
			'carrier'    => self::clean( $t['Dopravca'] ?? '' ),
			'delay'      => max( 0, $delay ),
			'delayText'  => self::clean( $t['MeskaText'] ?? '' ),
			'info'       => self::clean( $t['InfoZoStanice'] ?? '' ),
			'time'       => self::clean( $t['Cas'] ?? '' ),     // čas posledného hlásenia (formát ŽSR nie je zdokumentovaný)
			'timePlan'   => self::clean( $t['CasPlan'] ?? '' ),
			'next'       => self::clean( $t['NextStation'] ?? '' ),
			'lat'        => $lat,
			'lon'        => $lon,
			'disruption' => self::clean( $t['Narusenie'] ?? '' ),
			'note'       => self::clean( $t['Poznamka'] ?? '' ),
			'nad'        => array_values( array_filter( array( self::clean( $t['NadOd'] ?? '' ), self::clean( $t['NadDo'] ?? '' ) ) ) ),
			'path'       => self::route_path( $t['Trasa'] ?? null ),
		);
	}

	private static function group_of( $t ) {
		if ( in_array( $t['type'], array( 'rj', 'rjx' ), true ) ) {
			return 'int'; // railjety ÖBB (malými písmenami), nie RegioJet
		}
		$typ = strtoupper( $t['type'] );
		foreach ( self::GROUPS as $g => $types ) {
			if ( in_array( $typ, $types, true ) ) {
				return $g;
			}
		}
		return 'other';
	}

	private static function stats( $trains ) {
		$n = count( $trains );
		$d = array_column( $trains, 'delay' );
		return array(
			'n'      => $n,
			'avg'    => $n ? round( array_sum( $d ) / $n, 1 ) : 0,
			'onTime' => $n ? round( 100 * count( array_filter( $d, fn( $x ) => $x <= 5 ) ) / $n, 1 ) : 0,
			'over15' => count( array_filter( $d, fn( $x ) => $x > 15 ) ),
		);
	}

	private static function summary( $trains, $ts ) {
		$s = array( 't' => $ts ) + self::stats( $trains );
		foreach ( array_keys( self::GROUPS ) as $g ) {
			$s['g'][ $g ] = self::stats( array_values( array_filter( $trains, fn( $t ) => self::group_of( $t ) === $g ) ) );
		}
		return $s;
	}

	/* ---------- cestovný poriadok z GTFS ---------- */

	private static function gtfs_minutes( $value ) {
		return preg_match( '/^\s*(\d+):(\d\d)/', (string) $value, $m ) ? (int) $m[1] * 60 + (int) $m[2] : null;
	}

	/** Názov vlaku z route_long_name: ŽSR ho píše veľkými písmenami („POVAŽAN“ -> „Považan“). */
	private static function train_name( $route ) {
		$name  = self::clean( $route['route_long_name'] ?? '' );
		$upper = function_exists( 'mb_strtoupper' ) ? mb_strtoupper( $name, 'UTF-8' ) : strtoupper( $name );
		if ( '' === $name || in_array( $upper, array( 'REGIOJET', 'LEO EXPRESS', 'RAILJET XPRESS' ), true ) ) {
			return '';
		}
		if ( 'NAD' === $upper ) {
			return 'Náhradná autobusová doprava';
		}
		if ( $name === $upper && function_exists( 'mb_convert_case' ) ) {
			return mb_convert_case( $name, MB_CASE_TITLE, 'UTF-8' );
		}
		return $name;
	}

	/** Typ, číslo a názov vlaku z GTFS (ŽSR: route_short_name „Ex 612“, route_long_name „SPIŠ“). */
	private static function train_ident( $trip, $route ) {
		foreach ( array( $trip['trip_short_name'] ?? '', $route['route_short_name'] ?? '', $trip['trip_headsign'] ?? '' ) as $text ) {
			if ( preg_match( '/^\s*([A-Za-z]{1,4})\s*(\d{1,5})\b\s*(.*)$/u', (string) $text, $m ) ) {
				$name = self::clean( $m[3] );
				return array( $m[1], $m[2], '' !== $name ? $name : self::train_name( $route ) );
			}
		}
		$num = preg_match( '/\d+/', (string) ( $trip['trip_short_name'] ?? '' ), $m ) ? $m[0] : '';
		$typ = substr( preg_replace( '/[^A-Za-z]/', '', (string) ( $route['route_short_name'] ?? '' ) ), 0, 4 );
		return array( $typ, $num, '' );
	}

	/** Riadky CSV súboru zo ZIP archívu ako asociatívne polia. */
	private static function gtfs_rows( ZipArchive $zip, $name ) {
		$fp = $zip->getStream( $name );
		if ( ! $fp ) {
			return;
		}
		$head = fgetcsv( $fp, 0, ',', '"', '\\' );
		if ( ! $head ) {
			return;
		}
		$head[0] = preg_replace( '/^\xEF\xBB\xBF/', '', $head[0] );
		$head    = array_map( 'trim', $head );
		$cols    = count( $head );
		while ( ( $r = fgetcsv( $fp, 0, ',', '"', '\\' ) ) !== false ) {
			if ( array( null ) === $r ) {
				continue;
			}
			yield array_combine( $head, array_slice( array_pad( $r, $cols, '' ), 0, $cols ) );
		}
		fclose( $fp );
	}

	/**
	 * Cestovný poriadok na dnes vo formáte, ktorý číta assets/app.js:
	 * {"date", "stations": [[názov, lat, lon, [kódy]]], "trips": [[typ, číslo, názov, [[stanica, príchod, odchod]], dopravca]]}
	 */
	public static function build_timetable( $local_only = false, $uploaded = '' ) {
		if ( get_transient( 'mv_tt_running' ) ) {
			return;
		}
		set_transient( 'mv_tt_running', 1, 15 * MINUTE_IN_SECONDS );
		try {
			list( $count, $note ) = self::build_timetable_unlocked( $local_only, $uploaded );
			self::set_status( array( 'tt_ok' => time(), 'tt_count' => $count, 'tt_error' => '', 'tt_note' => $note ) );
		} catch ( Exception $e ) {
			self::set_status( array( 'tt_error' => $e->getMessage(), 'tt_error_at' => time() ) );
		} finally {
			delete_transient( 'mv_tt_running' );
		}
	}

	/** Uložená kópia GTFS (posledné úspešné stiahnutie alebo ručne nahratý súbor). */
	public static function gtfs_copy() {
		return self::dir() . 'gtfs.zip';
	}

	/** Je to ZIP? (ZIP začína bajtmi „PK\x03\x04“) */
	public static function is_zip( $path ) {
		return is_readable( $path ) && "PK\x03\x04" === (string) file_get_contents( $path, false, null, 0, 4 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	}

	/**
	 * Stiahne GTFS ako prehliadač (niektoré servery odmietajú WordPress) a overí, že prišiel naozaj ZIP.
	 * Pri chybe vysvetlí, čo server namiesto neho vrátil.
	 */
	private static function download_gtfs( $url, $follow = true ) {
		$tmp = wp_tempnam( 'mv-gtfs' );
		$res = wp_safe_remote_get(
			$url,
			array(
				'timeout'     => 120,
				'redirection' => 5,
				'stream'      => true,
				'filename'    => $tmp,
				'user-agent'  => self::UA,
				'headers'     => array(
					'Accept'          => 'application/zip,application/octet-stream,*/*;q=0.8',
					'Accept-Language' => 'sk,en;q=0.8',
				),
			)
		);
		if ( is_wp_error( $res ) ) {
			wp_delete_file( $tmp );
			throw new RuntimeException( 'GTFS sa nepodarilo stiahnuť: ' . $res->get_error_message() );
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		if ( 200 !== $code || ! self::is_zip( $tmp ) ) {
			$type = wp_remote_retrieve_header( $res, 'content-type' );
			$size = is_readable( $tmp ) ? (int) filesize( $tmp ) : 0;
			$head = is_readable( $tmp ) ? (string) file_get_contents( $tmp, false, null, 0, 2000 ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$page = 200 === $code && $follow && $size < 2 * MB_IN_BYTES ? (string) file_get_contents( $tmp ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			wp_delete_file( $tmp );
			// ŽSR namiesto súboru vracia stránku „GTFS info“: nájdeme na nej odkaz na ZIP a stiahneme ho
			$link = $page ? self::zip_link( $page, $url ) : '';
			if ( $link ) {
				return self::download_gtfs( $link, false );
			}
			$text = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( preg_replace( '/<[^>]*>/', ' ', $head ) ) ) );
			throw new RuntimeException(
				sprintf(
					'Server nevrátil ZIP s cestovným poriadkom (HTTP %d, %s, %s B)%s. Stiahnite súbor v prehliadači a nahrajte ho nižšie.',
					$code,
					$type ? $type : 'neznámy typ',
					number_format_i18n( $size ),
					'' !== $text ? '. Začiatok odpovede: „' . mb_substr( $text, 0, 160 ) . '“' : ''
				)
			);
		}
		return $tmp;
	}

	/** Odkaz na ZIP s GTFS na stránke (prednostne s „gtfs“ v adrese), ako absolútna adresa. */
	private static function zip_link( $html, $base ) {
		// odkaz v href aj adresa v skripte alebo atribúte data-*: akýkoľvek reťazec v úvodzovkách končiaci na .zip
		if ( ! preg_match_all( '/["\'(]((?:https?:)?[^"\'()\s<>]*?\.zip(?:\?[^"\'()\s<>]*)?)["\')]/i', $html, $m ) ) {
			return '';
		}
		$links = array_values( array_unique( array_map( fn( $l ) => str_replace( '\\/', '/', html_entity_decode( $l ) ), $m[1] ) ) );
		usort( $links, fn( $a, $b ) => (int) ( false === stripos( $a, 'gtfs' ) ) <=> (int) ( false === stripos( $b, 'gtfs' ) ) );
		$link = $links[0];
		if ( preg_match( '#^https?://#i', $link ) ) {
			return $link;
		}
		$p    = wp_parse_url( $base );
		$root = ( $p['scheme'] ?? 'https' ) . '://' . ( $p['host'] ?? '' );
		if ( 0 === strpos( $link, '//' ) ) {
			return ( $p['scheme'] ?? 'https' ) . ':' . $link;
		}
		if ( '/' === $link[0] ) {
			return $root . $link;
		}
		return $root . preg_replace( '#/[^/]*$#', '/', $p['path'] ?? '/' ) . $link;
	}

	/** Odložený budúci cestovný poriadok (stiahnutý pred začiatkom platnosti nového grafikonu). */
	public static function gtfs_next() {
		return self::dir() . 'gtfs-next.zip';
	}

	/**
	 * $uploaded: ručne nahratý súbor (spracuje sa ako čerstvo stiahnutý).
	 * Zdroje v poradí: stiahnutý/nahratý, uložená kópia, odložený budúci, pribalený; použije sa prvý,
	 * ktorý má na dnes nejaké spoje. Nový grafikon stiahnutý vopred sa odloží a použije sa od dňa platnosti.
	 */
	private static function build_timetable_unlocked( $local_only = false, $uploaded = '' ) {
		if ( ! class_exists( 'ZipArchive' ) ) {
			throw new RuntimeException( 'Na serveri chýba PHP rozšírenie zip (ZipArchive).' );
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		wp_raise_memory_limit( 'mv_timetable' );
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 300 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged
		}

		wp_mkdir_p( self::dir() );
		$url   = mv_settings()['gtfs_url'];
		$fresh = $uploaded ? $uploaded : null;
		$src   = $uploaded ? 'nahratý súbor' : '';
		$note  = '';
		$err   = null;
		if ( ! $local_only && ! $fresh ) {
			// adresa z nastavení, potom ArcGIS a zsr.sk; prvý platný ZIP vyhráva
			foreach ( array_unique( array( $url, self::GTFS_URL, self::GTFS_URL_ZSR ) ) as $try ) {
				if ( self::GTFS_URL_ARCGIS === $try ) {
					continue;
				}
				try {
					$fresh = self::download_gtfs( $try );
					$src   = $try;
					$err   = null;
					break;
				} catch ( RuntimeException $e ) {
					$err = $err ? $err : $e; // hlásime chybu prvej (hlavnej) adresy
				}
			}
		}

		// uložené súbory bez vlakov (napr. MHD Bratislava zo starej predvolenej adresy) rovno odstránime
		foreach ( array( self::gtfs_copy(), self::gtfs_next() ) as $old ) {
			if ( self::is_zip( $old ) && ! self::is_rail( $old ) ) {
				wp_delete_file( $old );
				$note = trim( $note . ' Odstránil sa uložený súbor ' . basename( $old ) . ', ktorý neobsahoval vlaky.' );
			}
		}

		$candidates = array();
		if ( $fresh ) {
			$candidates[] = array( $fresh, $src, 'fresh' );
		}
		foreach ( array(
			array( self::gtfs_copy(), 'gtfs.zip (uložená kópia)', 'copy' ),
			array( self::gtfs_next(), 'gtfs-next.zip (nový grafikon)', 'next' ),
			array( self::GTFS_BUNDLED_NEXT, 'GTFS pribalený k pluginu (nový grafikon)', 'bundled' ),
			array( self::GTFS_BUNDLED, 'GTFS pribalený k pluginu', 'bundled' ),
		) as $c ) {
			if ( self::is_zip( $c[0] ) ) {
				$candidates[] = $c;
			}
		}
		if ( ! $candidates ) {
			throw $err ? $err : new RuntimeException( 'Nahratý súbor GTFS chýba.' );
		}
		// najnovšia verzia (feed_version) má prednosť: staršia uložená alebo nahratá kópia nesmie prebiť
		// novší pribalený súbor (inak by tabuľa ukazovala časy podľa starého cestovného poriadku)
		foreach ( $candidates as $k => $c ) {
			$candidates[ $k ][3] = self::gtfs_version( $c[0] );
		}
		usort( $candidates, fn( $a, $b ) => strcmp( $b[3], $a[3] ) ); // usort je od PHP 8 stabilný, pri zhode ostáva poradie

		$used   = null;
		$parsed = null;
		$fresh_ok    = false;
		$fresh_end   = '';
		$fresh_start = '';
		$fresh_today = false;
		try {
			foreach ( $candidates as $c ) {
				if ( $used && ( ! $fresh || 'fresh' !== $c[2] ) ) {
					continue; // už máme; čerstvý súbor ešte prečítame kvôli rozhodnutiu, kam ho uložiť
				}
				try {
					$p = self::parse_gtfs( $c[0] );
				} catch ( RuntimeException $e ) {
					if ( 'fresh' === $c[2] ) {
						$err = $e;
					} elseif ( self::NOT_RAIL === $e->getCode() && in_array( $c[2], array( 'copy', 'next' ), true ) ) {
						wp_delete_file( $c[0] ); // uložený nevlakový súbor (napr. MHD Bratislava) by sa inak skúšal stále dookola
						$note = trim( $note . ' Odstránil sa uložený súbor ' . basename( $c[0] ) . ': ' . $e->getMessage() );
					}
					continue;
				}
				if ( 'fresh' === $c[2] ) {
					$fresh_ok    = true;
					$fresh_end   = $p['end'];
					$fresh_start = self::gtfs_start( $c[0] );
					$fresh_today = (bool) $p['trips'];
				}
				if ( $p['trips'] && ! $used ) {
					$used   = $c;
					$parsed = $p;
				}
			}
			// čerstvý platný súbor si necháme: platí dnes a je najnovší -> gtfs.zip, platí až od budúceho grafikonu -> gtfs-next.zip
			if ( $fresh && $fresh_ok ) {
				if ( $fresh_today ) {
					$target = ( $used && 'fresh' === $used[2] ) ? self::gtfs_copy() : null; // starší ako uložený: neprepisovať
				} else {
					$target = self::gtfs_next();
				}
				if ( $fresh_end && $fresh_end < self::today()->format( 'Ymd' ) ) {
					$target = null; // starý súbor, nič neukladáme
				}
				if ( $target && ! @copy( $fresh, $target ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
					$note = trim( $note . ' Zálohu GTFS sa nepodarilo uložiť.' );
				}
			}
			// odložený nový grafikon už platí: stane sa hlavnou kópiou
			if ( $used && 'next' === $used[2] && @rename( self::gtfs_next(), self::gtfs_copy() ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
				$used[0] = self::gtfs_copy();
			}
		} finally {
			if ( $fresh && ! $uploaded ) {
				wp_delete_file( $fresh );
			}
		}

		if ( ! $used ) {
			throw new RuntimeException(
				'Žiadny dostupný cestovný poriadok (GTFS) neobsahuje spoje na dnešný deň, pravdepodobne začal platiť nový grafikon. Nahrajte aktuálny súbor GTFS nižšie.'
				. ( $err ? ' Sťahovanie: ' . $err->getMessage() : '' )
			);
		}
		if ( 'fresh' !== $used[2] && $err ) {
			$note = trim( 'Sťahovanie zlyhalo, použil sa ' . $used[1] . '. ' . $err->getMessage() . ' ' . $note );
		} elseif ( 'fresh' !== $used[2] && $fresh_today ) {
			$note = trim( ( $uploaded ? 'Nahratý' : 'Stiahnutý' ) . ' súbor GTFS je starší ako ' . $used[1] . ', preto sa použil ten novší. ' . $note );
		} elseif ( 'fresh' !== $used[2] && $fresh_ok ) {
			$note = trim( 'Nový cestovný poriadok platí od ' . self::ymd_human( $fresh_start ) . ', odložil sa a použije sa od toho dňa. ' . $note );
		}
		$stations = $parsed['stations'];
		$out      = $parsed['trips'];

		$source = $used[1] . ( $used[3] ? ' · verzia ' . ( preg_match( '/^\d{8}$/', $used[3] ) ? self::ymd_human( $used[3] ) : $used[3] ) : '' );
		self::write_json(
			'timetable.json',
			array(
				'date'     => self::today()->format( 'Y-m-d' ),
				'v'        => self::TT_FORMAT,
				'source'   => $source,
				'stations' => $stations,
				'trips'    => $out,
			)
		);
		// odložený nový grafikon, ktorý sa už používa (rovnaká alebo staršia verzia), netreba ďalej držať
		if ( self::is_zip( self::gtfs_next() ) && 'next' !== $used[2] && $used[3] && strcmp( self::gtfs_version( self::gtfs_next() ), $used[3] ) <= 0 ) {
			wp_delete_file( self::gtfs_next() );
		}
		self::set_status( array( 'tt_source' => $source, 'tt_valid_to' => $parsed['end'], 'tt_next_from' => self::is_zip( self::gtfs_next() ) ? self::gtfs_start( self::gtfs_next() ) : '' ) );
		return array( count( $out ), $note );
	}

	/** „20261213“ -> „13. 12. 2026“ */
	public static function ymd_human( $ymd ) {
		return preg_match( '/^(\d{4})(\d\d)(\d\d)$/', (string) $ymd, $m ) ? (int) $m[3] . '. ' . (int) $m[2] . '. ' . $m[1] : '?';
	}

	/** Obsahuje súbor GTFS vlaky (route_type 2 alebo 100–117)? */
	public static function is_rail( $path ) {
		$zip = new ZipArchive();
		if ( true !== $zip->open( $path ) ) {
			return false;
		}
		$rail = false;
		foreach ( self::gtfs_rows( $zip, 'routes.txt' ) as $r ) {
			$rt = (int) ( $r['route_type'] ?? -1 );
			if ( 2 === $rt || ( $rt >= 100 && $rt <= 117 ) ) {
				$rail = true;
				break;
			}
		}
		$zip->close();
		return $rail;
	}

	/** Verzia GTFS (feed_version z feed_info.txt, ŽSR v tvare RRRRMMDD); prázdna, keď chýba. */
	public static function gtfs_version( $path ) {
		$zip = new ZipArchive();
		if ( true !== $zip->open( $path ) ) {
			return '';
		}
		$v = '';
		foreach ( self::gtfs_rows( $zip, 'feed_info.txt' ) as $r ) {
			$v = trim( (string) ( $r['feed_version'] ?? '' ) );
		}
		$zip->close();
		return $v;
	}

	/** Prvý deň platnosti GTFS (feed_info, inak najskorší začiatok v calendar.txt). */
	public static function gtfs_start( $path ) {
		$zip = new ZipArchive();
		if ( true !== $zip->open( $path ) ) {
			return '';
		}
		$start = '';
		foreach ( self::gtfs_rows( $zip, 'feed_info.txt' ) as $r ) {
			$start = (string) ( $r['feed_start_date'] ?? '' );
		}
		if ( '' === $start ) {
			foreach ( self::gtfs_rows( $zip, 'calendar.txt' ) as $r ) {
				$d     = (string) ( $r['start_date'] ?? '' );
				$start = ( '' === $start || ( '' !== $d && $d < $start ) ) ? $d : $start;
			}
		}
		$zip->close();
		return $start;
	}

	/** Spoje na dnes z jedného súboru GTFS: stations, trips a posledný deň platnosti (end). */
	private static function parse_gtfs( $path ) {
		$zip = new ZipArchive();
		if ( true !== $zip->open( $path ) ) {
			throw new RuntimeException( 'Súbor GTFS je poškodený alebo neúplný (napr. hosting prerušil sťahovanie). Stiahnite ho v prehliadači a nahrajte ho nižšie.' );
		}
		if ( ! $zip->locateName( 'stop_times.txt' ) || ! $zip->locateName( 'trips.txt' ) ) {
			$zip->close();
			throw new RuntimeException( 'ZIP neobsahuje cestovný poriadok GTFS (chýba stop_times.txt alebo trips.txt).' );
		}

		try {
			$today = self::today();
			$ymd   = $today->format( 'Ymd' );
			$wd    = strtolower( $today->format( 'l' ) );

			$services = array();
			$end      = '';
			foreach ( self::gtfs_rows( $zip, 'feed_info.txt' ) as $r ) {
				$end = (string) ( $r['feed_end_date'] ?? '' );
			}
			foreach ( self::gtfs_rows( $zip, 'calendar.txt' ) as $r ) {
				if ( '' === $end || ( $r['end_date'] ?? '' ) > $end ) {
					$end = (string) ( $r['end_date'] ?? $end );
				}
				if ( ( $r['start_date'] ?? '' ) <= $ymd && $ymd <= ( $r['end_date'] ?? '' ) && '1' === ( $r[ $wd ] ?? '' ) ) {
					$services[ $r['service_id'] ] = true;
				}
			}
			foreach ( self::gtfs_rows( $zip, 'calendar_dates.txt' ) as $r ) {
				if ( ( $r['date'] ?? '' ) === $ymd ) {
					if ( '1' === ( $r['exception_type'] ?? '' ) ) {
						$services[ $r['service_id'] ] = true;
					} else {
						unset( $services[ $r['service_id'] ] );
					}
				}
			}

			$agencies = array();
			foreach ( self::gtfs_rows( $zip, 'agency.txt' ) as $r ) {
				$agencies[ $r['agency_id'] ?? '' ] = self::clean( $r['agency_name'] ?? '' );
			}
			// len železnica (route_type 2 a rozšírené 100–117); MHD, autobusy a pod. nepatria na tabuľu vlakov
			$routes = array();
			$agency = '';
			foreach ( self::gtfs_rows( $zip, 'routes.txt' ) as $r ) {
				$rt = (int) ( $r['route_type'] ?? -1 );
				if ( 2 === $rt || ( $rt >= 100 && $rt <= 117 ) ) {
					$routes[ $r['route_id'] ] = $r;
				}
			}
			if ( ! $routes ) {
				foreach ( self::gtfs_rows( $zip, 'agency.txt' ) as $r ) {
					$agency = $agency ? $agency : self::clean( $r['agency_name'] ?? '' );
				}
				throw new RuntimeException( 'Súbor GTFS neobsahuje vlaky' . ( $agency ? ' (dopravca: ' . $agency . ')' : '' ) . ', nejde o cestovný poriadok ŽSR.', self::NOT_RAIL );
			}
			$trips = array();
			foreach ( self::gtfs_rows( $zip, 'trips.txt' ) as $r ) {
				if ( isset( $services[ $r['service_id'] ?? '' ], $routes[ $r['route_id'] ?? '' ] ) ) {
					$trips[ $r['trip_id'] ] = $r;
				}
			}

			// nástupištia jednej stanice zlúčime podľa názvu
			$stations = array();
			$st_index = array();
			$stop_st  = array();
			foreach ( self::gtfs_rows( $zip, 'stops.txt' ) as $r ) {
				$name = self::clean( $r['stop_name'] ?? '' );
				if ( '' === $name ) {
					continue;
				}
				if ( ! isset( $st_index[ $name ] ) ) {
					$lat                = is_numeric( $r['stop_lat'] ?? '' ) ? round( (float) $r['stop_lat'], 4 ) : null;
					$lon                = is_numeric( $r['stop_lon'] ?? '' ) ? round( (float) $r['stop_lon'], 4 ) : null;
					$st_index[ $name ] = count( $stations );
					$stations[]         = array( $name, $lat, $lon, array() );
				}
				$idx                      = $st_index[ $name ];
				$stop_st[ $r['stop_id'] ] = $idx;
				// číselné kódy stanice: ŽSR ich niekedy posiela namiesto názvu ďalšej stanice
				if ( preg_match_all( '/\d{3,}/', ( $r['stop_id'] ?? '' ) . ' ' . ( $r['stop_code'] ?? '' ), $m ) ) {
					foreach ( $m[0] as $code ) {
						$code = ltrim( $code, '0' );
						if ( ! in_array( $code, $stations[ $idx ][3], true ) ) {
							$stations[ $idx ][3][] = $code;
						}
					}
				}
			}

			$times = array();
			foreach ( self::gtfs_rows( $zip, 'stop_times.txt' ) as $r ) {
				$tid = $r['trip_id'] ?? '';
				if ( isset( $trips[ $tid ], $stop_st[ $r['stop_id'] ?? '' ] ) ) {
					$times[ $tid ][] = array(
						(int) ( $r['stop_sequence'] ?? 0 ),
						$stop_st[ $r['stop_id'] ],
						self::gtfs_minutes( $r['arrival_time'] ?? '' ),
						self::gtfs_minutes( $r['departure_time'] ?? '' ),
					);
				}
			}
		} finally {
			$zip->close();
		}


		$out = array();
		foreach ( $times as $tid => $st ) {
			if ( count( $st ) < 2 ) {
				continue;
			}
			usort( $st, fn( $a, $b ) => $a[0] <=> $b[0] );
			$trip  = $trips[ $tid ];
			$route = $routes[ $trip['route_id'] ?? '' ] ?? array();
			list( $typ, $num, $name ) = self::train_ident( $trip, $route );
			$last  = count( $st ) - 1;
			$stops = array();
			foreach ( $st as $i => $s ) {
				$stops[] = array( $s[1], $i ? $s[2] : null, $i < $last ? $s[3] : null );
			}
			$out[] = array( $typ, $num, $name, $stops, $agencies[ $route['agency_id'] ?? '' ] ?? '' );
		}
		usort( $out, fn( $a, $b ) => ( $a[3][0][2] ?? 0 ) <=> ( $b[3][0][2] ?? 0 ) );

		return array( 'stations' => $stations, 'trips' => $out, 'end' => $end );
	}
}

if ( ! function_exists( 'array_is_list' ) ) {
	// PHP < 8.1
	function array_is_list( array $a ) {
		return array() === $a || array_keys( $a ) === range( 0, count( $a ) - 1 );
	}
}
