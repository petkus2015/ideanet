<?php
defined( 'ORBITA_ROOT' ) || exit;

if ( ! method_exists( 'Front', 'add_route' ) ) {
	orbita_log( 'RELIFE Magazín vyžaduje Orbitu 1.5.0 alebo novšiu.' );
	return;
}

/**
 * RELIFE Magazín – téma pre Orbitu (vyžaduje Orbitu 1.5.0+).
 * Nastavenia: administrácia -> ROZŠÍRENIA -> RELIFE vzhľad.
 */
final class RelifeTheme {
	public const PALETTE = array( '#FF3D8B', '#3CFFD0', '#A6FF4D', '#FFE14D', '#FF7A2B', '#8F5CFF', '#F5F5F5' );

	public const TEXTS = array(
		'hero_badge'    => array( 'Hlavný článok: štítok', 'VÝBER REDAKCIE' ),
		'quick_title'   => array( 'Rýchle čítanie: nadpis', 'RÝCHLE ČÍTANIE' ),
		'quick_note'    => array( 'Rýchle čítanie: popis', 'Najnovšie za 60 sekúnd' ),
		'today_title'   => array( 'Aktuálne články: nadpis', 'Čo dnes stojí za tvoju pozornosť?' ),
		'today_link'    => array( 'Aktuálne články: odkaz „všetky“', 'Všetky články →' ),
		'pillars_title' => array( 'Tri stĺpce: nadpis', 'Vedieť viac. Žiť lepšie.' ),
		'pillars_note'  => array( 'Tri stĺpce: popis', 'Tri hlavné témy.' ),
		'versus_badge'  => array( 'Porovnanie: štítok', 'VERSUS' ),
		'versus_button' => array( 'Porovnanie: text tlačidla', 'Prečítať porovnanie →' ),
		'tiles_title'   => array( 'Dlaždice rubrík: nadpis', 'Objav svoj ďalší krok' ),
		'around_title'  => array( 'Štyri rubriky: nadpis', 'Okolo sveta a okolo teba' ),
		'formats_title' => array( 'Formáty: nadpis', 'Šesť formátov. Vždy vieš, čo dostaneš.' ),
		'guides_title'  => array( 'Najčítanejšie: nadpis', 'Najčítanejšie' ),
		'footer_text'   => array( 'Pätička: text', 'Digitálny magazín pre generáciu, ktorá chce vedieť viac, žiť lepšie a byť o krok vpred.' ),
		'news_title'    => array( 'Newsletter: nadpis', 'RELIFE Weekly' ),
		'news_text'     => array( 'Newsletter: text', 'Týždenný výber najdôležitejších tém a praktických odporúčaní. Raz týždenne, bez spamu.' ),
	);

	public const VERSUS_DEFAULTS = array(
		'a' => array( 'title' => 'Lacné letenky', 'rows' => "Čo nájdeš | Aktuálne ponuky\nKedy sa oplatí | Sledovanie cien\nKam | Po celej Európe", 'url' => '', 'icon' => 'plane' ),
		'b' => array( 'title' => 'Kam na jedlo', 'rows' => "Čo nájdeš | Overené podniky\nKde | Bratislava, Žilina, Brno\nHodnotenie | Redakčná metodika", 'url' => '', 'icon' => 'fork' ),
	);

	public const FORMATS = array(
		array( 'QUICK TAKE', 'Hlavné za minútu', 'Krátke a rýchle vysvetlenie aktuálnej témy. Ideálne na mobil a sociálne siete.' ),
		array( 'EXPLAINED', 'Zložité jednoducho', 'ETF, AI agenti, kortizol či digitálne súkromie, vysvetlené pre ľudí, nie pre expertov.' ),
		array( 'VERSUS', 'Pomôže rozhodnúť', 'Porovnania aplikácií, produktov, služieb, destinácií či finančných možností.' ),
		array( 'HOW TO', 'Krok za krokom', 'Konkrétne návody s praktickým výsledkom.' ),
		array( 'TREND REPORT', 'Hype alebo zmysel?', 'Čo rastie, prečo sa o tom hovorí a či to má reálny význam.' ),
		array( 'ULTIMATE GUIDE', 'Všetko na jednom mieste', 'Komplexné tematické stránky, ktoré pravidelne aktualizujeme.' ),
	);

	public const MOODS = array(
		array( 'curious', 'Zvedavý', array( 'tech', 'trendy' ) ),
		array( 'tired', 'Unavený', array( 'health', 'life' ) ),
		array( 'driven', 'Ambiciózny', array( 'money', 'tech' ) ),
		array( 'escape', 'Túžim po úniku', array( 'travel', 'style' ) ),
		array( 'calm', 'Chcem pokoj', array( 'life', 'health' ) ),
	);

	/** Karta vedľa hlavného článku: Anketa (cez hook rl_poll) a Nálada. */
	public static function sidecard(): string {
		$poll = trim( Hooks::output( 'rl_poll' ) );
		$h    = '<aside class="rl-sidecard js-sidecard" aria-label="Anketa a nálada"><div class="rl-tabs" role="tablist"><button type="button" role="tab" class="rl-tabs__btn is-active js-tab-poll" aria-selected="true">Anketa</button><button type="button" role="tab" class="rl-tabs__btn js-tab-mood" aria-selected="false">Nálada</button></div>';
		$h   .= '<div class="rl-panel js-panel-poll">' . ( '' !== $poll ? $poll : '<p class="rl-muted">Zatiaľ nie je aktívna žiadna anketa.</p>' ) . '</div>';
		$h   .= '<div class="rl-panel js-panel-mood" hidden><div class="rl-poll__kicker">TVOJA NÁLADA</div><h2 class="rl-poll__q">Akú máš dnes náladu?</h2><p class="rl-muted">Vyber si a upravíme ti výber článkov.</p><div class="rl-moods">';
		foreach ( self::MOODS as $m ) {
			$h .= '<button type="button" class="rl-mood js-mood" data-mood="' . e( $m[0] ) . '" data-label="' . e( $m[1] ) . '" data-cats="' . e( implode( ',', $m[2] ) ) . '" aria-pressed="false"><span>' . e( $m[1] ) . '</span><span class="rl-mood__hint">' . e( strtoupper( implode( ' · ', $m[2] ) ) ) . '</span></button>';
		}
		return $h . '</div><p class="rl-poll__note">Výber si pamätá len tvoj prehliadač.</p></div></aside>';
	}

	public static function t( string $k ): string {
		return Settings::get( 'rl_t_' . $k, self::TEXTS[ $k ][1] ?? '' );
	}

	public static function color( ?string $cat_slug ): string {
		if ( ! $cat_slug ) {
			return self::PALETTE[0];
		}
		$c = Settings::get( 'rl_color_' . $cat_slug );
		if ( preg_match( '/^#[0-9A-Fa-f]{6}$/', $c ) ) {
			return $c;
		}
		return self::PALETTE[ abs( crc32( $cat_slug ) ) % count( self::PALETTE ) ];
	}

	/** Text na farbe sekcie: tmavý, ak je pozadie svetlé. */
	public static function ink( string $bg ): string {
		$r = hexdec( substr( $bg, 1, 2 ) );
		$g = hexdec( substr( $bg, 3, 2 ) );
		$b = hexdec( substr( $bg, 5, 2 ) );
		return ( 0.299 * $r + 0.587 * $g + 0.114 * $b ) > 140 ? '#131313' : '#FFFFFF';
	}

	public static function versus( string $w ): array {
		$d = self::VERSUS_DEFAULTS[ $w ];
		$rows = array();
		foreach ( preg_split( '/\R/', Settings::get( 'rl_v_' . $w . '_rows', $d['rows'] ) ) ?: array() as $l ) {
			$p = array_map( 'trim', explode( '|', $l, 2 ) );
			if ( '' !== $p[0] ) {
				$rows[] = array( $p[0], $p[1] ?? '' );
			}
		}
		$url = trim( Settings::get( 'rl_v_' . $w . '_url', $d['url'] ) );
		return array(
			'title' => Settings::get( 'rl_v_' . $w . '_title', $d['title'] ),
			'rows'  => $rows,
			'url'   => preg_match( '#^(/|https?://)#', $url ) ? $url : '',
			'icon'  => Settings::get( 'rl_v_' . $w . '_icon', $d['icon'] ),
		);
	}

	public static function icon( string $name ): string {
		$p = array(
			'plane' => '<path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.2.4c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.4-.2c.4-.3.6-.7.5-1.2z"/>',
			'fork'  => '<path d="M7 3v6a2 2 0 0 0 4 0V3M9 11v10"/><path d="M17 3c-2 2-2.5 5-2.5 8H17v10"/>',
			'chart' => '<path d="M3 3v18h18M7 15l4-4 3 3 5-6"/>',
			'wallet' => '<path d="M3 7h16a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2zM3 7l12-3v3M17 14h.01"/>',
			'star'  => '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>',
		);
		$d = $p[ $name ] ?? $p['star'];
		return '<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
	}

	/** Karta článku (mriežka) – rovnaké značky ako v téme pre WordPress. */
	public static function card( array $p ): string {
		$col = self::color( $p['cat_slug'] ?? null );
		$w   = ! empty( $p['img'] ) ? Media::webp( $p['img'] ) : '';
		$h   = '<div class="rl-card" data-slug="' . e( $p['slug'] ) . '" data-cat="' . e( (string) ( $p['cat_slug'] ?? '' ) ) . '"><a class="rl-card__link" href="' . e( url( $p['slug'] ) ) . '"><span class="rl-card__media" style="background:' . e( $col ) . '">';
		if ( ! empty( $p['img'] ) ) {
			$h .= '<picture>' . ( $w ? '<source srcset="' . e( url( $w ) ) . '" type="image/webp">' : '' ) . '<img src="' . e( url( $p['img'] ) ) . '" alt="" loading="lazy" decoding="async"></picture>';
		} else {
			$h .= '<span class="rl-card__initial" aria-hidden="true">' . e( mb_strtoupper( mb_substr( (string) ( $p['cat_name'] ?: $p['title'] ), 0, 1 ) ) ) . '</span>';
		}
		if ( ! empty( $p['cat_name'] ) ) {
			$h .= '<span class="rl-tag rl-tag--dark">' . e( $p['cat_name'] ) . '</span>';
		}
		$h .= '</span><h3 class="rl-card__title">' . e( $p['title'] ) . '</h3><span class="rl-meta">' . e( fmt_date( $p['published_at'] ) ) . ' · ' . Posts::reading_minutes( (string) $p['body'] ) . ' min</span></a>';
		$h .= self::save_button( $p ) . '</div>';
		return $h;
	}

	public static function save_button( array $p, string $class = '' ): string {
		return '<button type="button" class="rl-save js-save ' . e( $class ) . '" aria-pressed="false" aria-label="Uložiť článok" data-slug="' . e( $p['slug'] ) . '" data-title="' . e( $p['title'] ) . '" data-img="' . e( (string) ( $p['img'] ?? '' ) ) . '" data-cat="' . e( (string) ( $p['cat_name'] ?? '' ) ) . '"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h12v18l-6-4-6 4z"/></svg></button>';
	}

	/** Riadok v zozname (stĺpce rubrík, bočné zoznamy). */
	public static function item( array $p ): string {
		return '<a class="rl-list__item" href="' . e( url( $p['slug'] ) ) . '">' . ( ! empty( $p['cat_name'] ) ? '<span class="rl-list__format">' . e( mb_strtoupper( (string) $p['cat_name'] ) ) . '</span>' : '' ) . '<span class="rl-list__title">' . e( $p['title'] ) . '</span></a>';
	}

	public static function admin( array $u ): string {
		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			foreach ( array_keys( self::TEXTS ) as $k ) {
				Settings::set( 'rl_t_' . $k, mb_substr( trim( (string) ( $_POST[ 't_' . $k ] ?? '' ) ), 0, 300 ) );
			}
			foreach ( array( 'a', 'b' ) as $w ) {
				Settings::set( 'rl_v_' . $w . '_title', mb_substr( trim( (string) ( $_POST[ 'v_' . $w . '_title' ] ?? '' ) ), 0, 80 ) );
				Settings::set( 'rl_v_' . $w . '_rows', mb_substr( (string) ( $_POST[ 'v_' . $w . '_rows' ] ?? '' ), 0, 600 ) );
				Settings::set( 'rl_v_' . $w . '_url', mb_substr( trim( (string) ( $_POST[ 'v_' . $w . '_url' ] ?? '' ) ), 0, 300 ) );
				$ic = (string) ( $_POST[ 'v_' . $w . '_icon' ] ?? 'star' );
				Settings::set( 'rl_v_' . $w . '_icon', in_array( $ic, array( 'plane', 'fork', 'chart', 'wallet', 'star' ), true ) ? $ic : 'star' );
			}
			foreach ( Categories::all() as $c ) {
				$col = (string) ( $_POST[ 'color_' . $c['slug'] ] ?? '' );
				Settings::set( 'rl_color_' . $c['slug'], preg_match( '/^#[0-9A-Fa-f]{6}$/', $col ) ? $col : '' );
			}
			$pil = array();
			foreach ( (array) ( $_POST['pillars'] ?? array() ) as $s ) {
				$s = (string) $s;
				if ( preg_match( '/^[a-z0-9-]+$/', $s ) && count( $pil ) < 3 ) {
					$pil[] = $s;
				}
			}
			Settings::set( 'rl_pillars', implode( ',', $pil ) );
			$na = trim( (string) ( $_POST['news_action'] ?? '' ) );
			Settings::set( 'rl_news_action', preg_match( '#^https?://#', $na ) ? $na : '' );
			Cache::flush();
			Session::flash( 'ok', 'Vzhľad RELIFE uložený.' );
			redirect( 'admin/p/relife-vzhlad' );
		}
		return view( 'themes/relife-magazin/admin', array( 'cats' => Categories::all(), 'active' => 'relife-magazin' === Theme::slug() ) );
	}

	/** Slugy rubrík pre tri stĺpce (nastavené, inak tri s najviac článkami). */
	public static function pillars(): array {
		$set = array_values( array_filter( explode( ',', Settings::get( 'rl_pillars' ) ) ) );
		if ( $set ) {
			return $set;
		}
		$c = Categories::all();
		usort( $c, static fn( $a, $b ) => (int) $b['n'] <=> (int) $a['n'] );
		return array_column( array_slice( array_filter( $c, static fn( $x ) => (int) $x['n'] > 0 ), 0, 3 ), 'slug' );
	}
}

// Zabudované pluginy témy: Starcache a Code Injection sa pri prvom spustení zapnú samy
// (neskôr ich možno vypnúť v Pluginoch; vypnutie sa rešpektuje).
if ( '1' !== Settings::get( 'rl_seed_plugins', '' ) ) {
	foreach ( array( 'starcache', 'code-injection' ) as $rl_p ) {
		if ( is_file( Plugins::dir() . '/' . $rl_p . '/plugin.php' ) ) {
			Plugins::toggle( $rl_p, true );
			try {
				require_once Plugins::dir() . '/' . $rl_p . '/plugin.php';
			} catch ( Throwable $t ) {
				orbita_log( 'RELIFE: plugin ' . $rl_p . ': ' . $t->getMessage() );
			}
		}
	}
	Settings::set( 'rl_seed_plugins', '1' );
}

Admin::register_page( 'relife-vzhlad', 'RELIFE vzhľad', array( 'RelifeTheme', 'admin' ) );

// Stránka „Uložené“ (obsah sa skladá v prehliadači zo zoznamu uloženého v localStorage).
Front::add_route(
	'#^/ulozene$#',
	static function (): int {
		$html = '<section class="rl-hero"><div class="rl-kicker">TVOJ VÝBER</div><h1 class="rl-pagetitle">Uložené články</h1><p class="rl-muted" id="rl-saved-empty">Zatiaľ si nič neuložil. Pri článku klikni na ikonu záložky.</p></section><div class="rl-grid" id="rl-saved-list"></div>';
		return Front::custom( 'Uložené články', $html );
	}
);
