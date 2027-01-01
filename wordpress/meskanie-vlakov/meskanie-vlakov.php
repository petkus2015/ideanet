<?php
/**
 * Plugin Name:       Meškanie vlakov
 * Description:       Tabuľa odchodov a príchodov s aktuálnym meškaním vlakov na Slovensku. Na stránku vložte shortcode [meskanie_vlakov].
 * Version:           1.6.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            IDEANET
 * License:           GPL-2.0-or-later
 * Text Domain:       meskanie-vlakov
 */

defined( 'ABSPATH' ) || exit;

define( 'MV_VERSION', '1.6.0' );
define( 'MV_FILE', __FILE__ );
define( 'MV_DIR', plugin_dir_path( __FILE__ ) );
define( 'MV_URL', plugin_dir_url( __FILE__ ) );

require_once MV_DIR . 'includes/class-mv-fetcher.php';
require_once MV_DIR . 'includes/class-mv-admin.php';

/**
 * Nastavenia pluginu s predvolenými hodnotami.
 */
function mv_settings() {
	$defaults = array(
		'demo'           => 0,
		'google_fonts'   => 1,
		'quick_stations' => 'Bratislava, Žilina, Košice, Banská Bystrica, Poprad-Tatry',
		'gtfs_url'       => MV_Fetcher::GTFS_URL,
	);
	$settings = wp_parse_args( (array) get_option( 'mv_settings', array() ), $defaults );
	if ( in_array( $settings['gtfs_url'], array( MV_Fetcher::GTFS_URL_ZSR, MV_Fetcher::GTFS_URL_ARCGIS ), true ) ) {
		$settings['gtfs_url'] = MV_Fetcher::GTFS_URL; // predvolená adresa uložená staršou verziou
	}
	if ( 'Bratislava, Žilina, Košice, Banská Bystrica, Poprad-Tatry, Nové Zámky' === trim( (string) $settings['quick_stations'] ) ) {
		$settings['quick_stations'] = $defaults['quick_stations']; // pôvodná predvolená hodnota uložená staršou verziou
	}
	return $settings;
}

/* ---------- plánovač: poloha vlakov každé 2 minúty, cestovný poriadok raz denne ---------- */

add_filter(
	'cron_schedules',
	function ( $schedules ) {
		$schedules['mv_2min'] = array(
			'interval' => 2 * MINUTE_IN_SECONDS,
			'display'  => 'Každé 2 minúty (Meškanie vlakov)',
		);
		return $schedules;
	}
);

function mv_schedule_events() {
	// staršia verzia pluginu plánovala každých 5 minút: prenastavíme na 2 minúty
	if ( wp_next_scheduled( 'mv_fetch_trains' ) && 'mv_2min' !== wp_get_schedule( 'mv_fetch_trains' ) ) {
		wp_clear_scheduled_hook( 'mv_fetch_trains' );
	}
	if ( ! wp_next_scheduled( 'mv_fetch_trains' ) ) {
		wp_schedule_event( time(), 'mv_2min', 'mv_fetch_trains' );
	}
	// po aktualizácii pluginu: zabudnúť starú chybu (inak sa ďalší pokus čaká hodinu) a hneď zostaviť cestovný poriadok
	if ( get_option( 'mv_version' ) !== MV_VERSION ) {
		update_option( 'mv_version', MV_VERSION, false );
		$st = (array) get_option( 'mv_status', array() );
		unset( $st['tt_error'], $st['tt_error_at'], $st['tt_local_at'], $st['tt_dl_at'] );
		update_option( 'mv_status', $st, false );
		delete_transient( 'mv_tt_running' );
		if ( ! wp_next_scheduled( 'mv_build_timetable' ) ) {
			wp_schedule_single_event( time(), 'mv_build_timetable' );
		}
	}
}

register_activation_hook(
	__FILE__,
	function () {
		mv_schedule_events();
		wp_schedule_single_event( time(), 'mv_build_timetable' );
	}
);

register_deactivation_hook(
	__FILE__,
	function () {
		wp_clear_scheduled_hook( 'mv_fetch_trains' );
		wp_clear_scheduled_hook( 'mv_build_timetable' );
	}
);

// ak by udalosť z nejakého dôvodu chýbala (napr. po aktualizácii pluginu), naplánuje sa znova
add_action( 'init', 'mv_schedule_events' );
add_action( 'mv_fetch_trains', array( 'MV_Fetcher', 'cron_trains' ) );
add_action( 'mv_build_timetable', array( 'MV_Fetcher', 'cron_download' ) );

/* ---------- počítadlo iPhone widgetov: náhodné číslo zariadenia, prvý a posledný deň, nič viac ---------- */

const MV_WIDGETS_MAX  = 5000; // strop, aby verejná adresa nevedela nafúknuť databázu
const MV_WIDGETS_KEEP = 90;   // po toľkých dňoch bez ozvania sa zariadenie zabudne

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'meskanie-vlakov/v1',
			'/widget',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => 'mv_rest_widget',
			)
		);
	}
);

function mv_rest_widget( $request ) {
	$id = strtolower( (string) $request->get_param( 'id' ) );
	if ( ! preg_match( '/^[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}$/', $id ) ) {
		return new WP_Error( 'mv_bad_id', 'Neplatné číslo zariadenia.', array( 'status' => 400 ) );
	}
	$all   = (array) get_option( 'mv_widgets', array() );
	$today = wp_date( 'Y-m-d' );
	if ( isset( $all[ $id ] ) && $all[ $id ][1] === $today ) {
		return array( 'ok' => true );
	}
	$limit = wp_date( 'Y-m-d', time() - MV_WIDGETS_KEEP * DAY_IN_SECONDS );
	$all   = array_filter( $all, fn( $d ) => $d[1] >= $limit );
	if ( ! isset( $all[ $id ] ) && count( $all ) >= MV_WIDGETS_MAX ) {
		return array( 'ok' => false );
	}
	$all[ $id ] = array( isset( $all[ $id ] ) ? $all[ $id ][0] : $today, $today );
	update_option( 'mv_widgets', $all, false );
	return array( 'ok' => true );
}

/** Počet zariadení, ktoré sa ozvali za posledných $days dní (vrátane dneška). */
function mv_widgets_active( $days ) {
	$from = wp_date( 'Y-m-d', time() - ( $days - 1 ) * DAY_IN_SECONDS );
	return count( array_filter( (array) get_option( 'mv_widgets', array() ), fn( $d ) => $d[1] >= $from ) );
}

/* ---------- obnovenie pri návšteve: WP-Cron na málo navštevovaných weboch často mešká ---------- */

add_action(
	'rest_api_init',
	function () {
		register_rest_route(
			'meskanie-vlakov/v1',
			'/obnovit',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => 'mv_rest_refresh',
			)
		);
	}
);

/**
 * Stiahne čerstvé údaje, ak sú staršie ako 2 minúty. Zámok na minútu: ŽSR dostane najviac jeden dopyt za minútu,
 * nech stránku otvorí koľkokoľvek ľudí.
 */
function mv_rest_refresh() {
	$st  = (array) get_option( 'mv_status', array() );
	$age = time() - (int) ( $st['trains_ok'] ?? 0 );
	if ( mv_settings()['demo'] || $age < 110 || get_transient( 'mv_refresh_lock' ) ) {
		return array( 'refreshed' => false );
	}
	set_transient( 'mv_refresh_lock', 1, MINUTE_IN_SECONDS );
	// polohy vlakov + chýbajúci alebo včerajší cestovný poriadok z lokálnych súborov (rýchlo, bez sťahovania GTFS)
	MV_Fetcher::cron_trains();
	return array( 'refreshed' => true );
}

/* ---------- shortcode [meskanie_vlakov] ---------- */

// registrácia už pri init: blokové témy vykresľujú obsah stránky (a shortcode) ešte pred wp_enqueue_scripts
add_action(
	'init',
	function () {
		wp_register_script( 'mv-app', MV_URL . 'assets/meskanie-vlakov.js', array(), MV_VERSION, true );
		wp_register_style(
			'mv-fonts',
			'https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@500;600;700&family=IBM+Plex+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@500;700&display=swap',
			array(),
			null
		);
	}
);

/* ---------- optimalizačné pluginy: skript tabule neodkladať, nezlučovať, neupravovať ---------- */

// atribúty, ktoré rešpektujú Cloudflare Rocket Loader, WP Rocket, LiteSpeed Cache, Jetpack Boost a ďalšie
add_filter(
	'script_loader_tag',
	function ( $tag, $handle ) {
		if ( 'mv-app' !== $handle ) {
			return $tag;
		}
		return str_replace( ' src=', ' data-cfasync="false" data-no-optimize="1" data-no-defer="1" data-no-minify="1" data-noptimize="1" data-jetpack-boost="ignore" nowprocket src=', $tag );
	},
	10,
	2
);

function mv_exclude_list( $list ) {
	$list   = is_array( $list ) ? $list : array();
	$list[] = 'meskanie-vlakov/assets/';
	return $list;
}
foreach ( array(
	'rocket_delay_js_exclusions',      // WP Rocket: oneskorenie JS
	'rocket_exclude_defer_js',         // WP Rocket: defer
	'rocket_exclude_js',               // WP Rocket: minifikácia/zlučovanie
	'litespeed_optm_js_defer_exc',     // LiteSpeed Cache: defer/delay
	'litespeed_optimize_js_excludes',  // LiteSpeed Cache: minifikácia/zlučovanie
	'perfmatters_delay_js_exclusions', // Perfmatters
) as $mv_filter ) {
	add_filter( $mv_filter, 'mv_exclude_list' );
}
foreach ( array( 'sgo_js_minify_exclude', 'sgo_javascript_combine_exclude', 'sgo_js_async_exclude' ) as $mv_filter ) {
	// SiteGround Optimizer: zoznam handle-ov
	add_filter(
		$mv_filter,
		function ( $list ) {
			$list   = is_array( $list ) ? $list : array();
			$list[] = 'mv-app';
			return $list;
		}
	);
}
add_filter(
	'autoptimize_filter_js_exclude',
	function ( $exclude ) {
		return ( is_string( $exclude ) && '' !== $exclude ? $exclude . ', ' : '' ) . 'meskanie-vlakov/assets/';
	}
);

add_shortcode( 'meskanie_vlakov', 'mv_shortcode' );

/**
 * [meskanie_vlakov sirka="plna" stanice="Žilina, Košice"]
 */
function mv_shortcode( $atts ) {
	static $rendered = false;
	if ( $rendered ) {
		return '<!-- Meškanie vlakov: na jednej stránke môže byť len raz -->';
	}
	$rendered = true;

	$atts     = shortcode_atts(
		array(
			'sirka'   => '',
			'stanice' => '',
		),
		$atts,
		'meskanie_vlakov'
	);
	$settings = mv_settings();
	$stations = $atts['stanice'] ? $atts['stanice'] : $settings['quick_stations'];

	$config = array(
		'trainsUrl'     => MV_Fetcher::file_url( 'trains.json' ),
		'historyUrl'    => MV_Fetcher::file_url( 'history.json' ),
		'timetableUrl'  => MV_Fetcher::file_url( 'timetable.json' ),
		'refreshUrl'    => rest_url( 'meskanie-vlakov/v1/obnovit' ),
		'cssUrl'        => MV_URL . 'assets/app.css?ver=' . MV_VERSION,
		'demo'          => (bool) $settings['demo'],
		'quickStations' => array_values( array_filter( array_map( 'trim', explode( ',', $stations ) ) ) ),
		// odkaz na nahratie cestovného poriadku vidí len správca (keď chýba)
		'adminUrl'      => current_user_can( 'manage_options' ) ? admin_url( 'options-general.php?page=meskanie-vlakov' ) : '',
		// dôvod, prečo chýba cestovný poriadok, vidí tiež len správca
		'ttError'       => current_user_can( 'manage_options' ) ? (string) ( get_option( 'mv_status', array() )['tt_error'] ?? '' ) : '',
		'noDataNotice'  => '<b>Ukážkové dáta.</b> Údaje zo ŽSR sa ešte nestiahli. Prvé stiahnutie prebehne do 2 minút po aktivácii pluginu.',
	);

	if ( $settings['google_fonts'] ) {
		wp_enqueue_style( 'mv-fonts' );
	}
	wp_enqueue_script( 'mv-app' );

	$template = file_get_contents( MV_DIR . 'templates/app.html' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	// alignfull: štandardná trieda WordPressu na roztiahnutie bloku na celú šírku (téma má prednosť pred :host)
	$full = 'plna' === $atts['sirka'];
	$width = $full ? ' data-width="plna"' : '';

	// na mobile od kraja po kraj: téma obsah odsadzuje, tak tabuľu roztiahneme na šírku okna
	$css = '<style>@media (max-width: 860px){#meskanie-vlakov.mv-host{width:100vw!important;max-width:100vw!important;'
		. 'margin-left:calc(50% - 50vw)!important;margin-right:calc(50% - 50vw)!important;border-radius:0!important}}</style>';

	// text vo vnútri sa ukazuje len kým sa tabuľa nespustí (potom ho prekryje Shadow DOM)
	return $css . '<div id="meskanie-vlakov" class="mv-host' . ( $full ? ' alignfull' : '' ) . '"' . $width . ' data-config="' . esc_attr( wp_json_encode( $config ) ) . '">'
		. '<p style="padding:24px;border-radius:14px;background:#0a0f1c;color:#e7ecf7;font:17px/1.5 system-ui,sans-serif">Načítavam meškanie vlakov…</p></div>'
		. '<link rel="preload" as="style" href="' . esc_url( $config['cssUrl'] ) . '">'
		. mv_prefetch_script( $config )
		. '<template id="mv-template">' . $template . '</template>'
		. '<noscript><p>Na zobrazenie meškania vlakov je potrebný zapnutý JavaScript.</p></noscript>';
}

/**
 * Dáta tabule sa začnú sťahovať hneď počas načítania stránky, nie až keď príde skript v pätičke.
 * Skript tabule si ich vyzdvihne z window.__mvPre; keď tu niečo zlyhá, stiahne si ich sám.
 */
function mv_prefetch_script( $config ) {
	$urls = wp_json_encode(
		array(
			'trains'  => $config['trainsUrl'],
			'tt'      => $config['timetableUrl'],
			'history' => $config['historyUrl'],
		)
	);
	return '<script data-cfasync="false" data-no-optimize="1" data-no-defer="1" data-no-minify="1" data-jetpack-boost="ignore" nowprocket>'
		. '(function(u){try{if(!window.fetch)return;var n=Date.now(),p=window.__mvPre={};'
		. 'function g(k,url,o){p[k]=fetch(url,o).then(function(r){if(!r.ok)throw new Error("HTTP "+r.status);return r.json()});p[k].catch(function(){})}'
		. 'g("trains",u.trains+"?t="+n,{cache:"no-store"});g("tt",u.tt,{cache:"no-cache"});g("history",u.history+"?t="+n,{cache:"no-store"})}catch(e){}})('
		. $urls . ');</script>';
}
