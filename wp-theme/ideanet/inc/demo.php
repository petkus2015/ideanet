<?php
/**
 * Ukážkový obsah po aktivácii témy.
 *
 * Aby web nebol po zapnutí témy prázdny, naplnia sa typy obsahu tým, čo
 * bolo na statickej verzii. Všetko sa dá v administrácii prepísať alebo
 * zmazať. Spustí sa to iba raz.
 *
 * @package IDEANET
 */

defined( 'ABSPATH' ) || exit;

/**
 * Naplní obsah pri prvej aktivácii témy.
 */
function ideanet_seed() {
	if ( get_option( 'ideanet_seeded' ) ) {
		return;
	}
	update_option( 'ideanet_seeded', wp_get_theme()->get( 'Version' ) );

	ideanet_register_post_types();

	$assets = get_theme_file_uri( 'assets/media' );

	/* ── portfólio ───────────────────────────
	   Dĺžka sa tu nevypĺňa zámerne: prehliadač si ju prečíta z videa. */
	$reels = array(
		array( 'Ranná káva', 'Gastro', 'Brand film pre mestskú kaviareň — jeden natáčací deň, šesť reels.', 'napad,kamera,strih,post' ),
		array( 'Séria pre klub', 'Fitness', 'Dvanásť tréningových reels natočených počas jedného popoludnia.', 'kamera,strih' ),
		array( 'Detail chuti', 'Produkt', 'Makro produktové zábery pre e-shop s pralinkami.', 'napad,kamera,strih,post,fx' ),
		array( 'Prehliadka bytu', 'Reality', 'Plynulá gimbal prehliadka novostavby pre realitnú kanceláriu.', 'kamera,dron,strih,post' ),
		array( 'Aftermovie', 'Event', 'Zostrih z firemnej konferencie dodaný do 24 hodín.', 'kamera,dron,strih,post,ai' ),
		array( 'Lookbook jeseň', 'Fashion', 'Vertikálny lookbook pre lokálnu módnu značku.', 'napad,strih,post,fx,ai' ),
		array( 'Pred a po', 'Beauty', 'Premenový formát pre kadernícky salón, kompletne na kľúč.', 'napad,kamera,strih,post' ),
		array( 'Ako to funguje', 'Startup', 'Vysvetľovacie video k aplikácii — scenár, natáčanie, motion.', 'napad,strih,post,fx,ai' ),
	);

	foreach ( $reels as $i => $r ) {
		$n = str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT );
		ideanet_seed_post(
			'ideanet_reel',
			$r[0],
			'',
			array_merge(
				array(
					'poster' => $assets . '/posters/reel-' . $n . '.svg',
					'cat'    => $r[1],
					'webm'   => $assets . '/videos/reel-' . $n . '.webm',
				),
				ideanet_roly_meta( $r[3] )
			),
			$i,
			$r[2]
		);
	}

	/* ── vizuály ───────────────────────────── */
	$vizualy = array(
		array( 'Identita kaviarne', 'Identita', 'Logo, farby a šablóny pre mestskú kaviareň.' ),
		array( 'Šablóny pre fitness', 'Vizuály', 'Sada príspevkov na tréningy a rozpisy.' ),
		array( 'Rebranding salónu', 'Identita', 'Nové logo a vizuálny rukopis pre kaderníctvo.' ),
		array( 'Vizuál pre kliniku', 'Vizuály', 'Pokojný set pre zubnú ambulanciu.' ),
		array( 'Set pre e-shop', 'Vizuály', 'Grafiky na akcie, novinky a recenzie.' ),
		array( 'Identita podujatia', 'Event', 'Pozvánka, oznámenie a cover pre konferenciu.' ),
	);

	foreach ( $vizualy as $i => $v ) {
		$n = str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT );
		ideanet_seed_post(
			'ideanet_vizual',
			$v[0],
			'',
			array(
				'image' => $assets . '/visuals/vizual-' . $n . '.svg',
				'cat'   => $v[1],
			),
			$i,
			$v[2]
		);
	}

	/* ── referencie ────────────────────────── */
	$ref = array(
		array( 'Kaviareň', 'Prvá séria reels nám za dva týždne zdvihla dosah o 340 %. Konečne nemusíme riešiť, kto to natočí.', 'Marek H.', 'majiteľ kaviarne' ),
		array( 'Agentúra', 'Prišiel, natočil, o tri dni poslal osem hotových videí. Nulová réžia z našej strany.', 'Lucia K.', 'marketing manager' ),
		array( 'E-shop', 'Náš profil konečne vyzerá ako jedna značka. Grading je presne to, čo nám chýbalo.', 'Tomáš B.', 'zakladateľ e-shopu' ),
		array( 'Web — vibe coding', 'Vibe coding som dovtedy bral ako buzzword. Web mi postavil za týždeň a to, čo som chcel inak, menil rovno predo mnou na hovore.', 'Jana P.', 'majiteľka štúdia' ),
		array( 'Riešenie na mieru', 'Potrebovali sme kalkulačku napojenú na náš cenník, nie ďalší plugin. Napísal nám ju na mieru a odvtedy beží bez toho, aby sa jej musel niekto venovať.', 'Martin S.', 'konateľ' ),
	);

	foreach ( $ref as $i => $r ) {
		ideanet_seed_post( 'ideanet_referencia', $r[0], $r[1], array( 'autor' => $r[2], 'rola' => $r[3] ), $i );
	}

	/* ── služby ────────────────────────────── */
	$sluzby = array(
		array(
			'Mesačná tvorba obsahu',
			'Poviete mi, čo potrebujete komunikovať. Navrhnem témy, raz mesačne prídem a za pár hodín vznikne obsah na celý mesiac.',
			'Pre firmy',
			"1 – 2 Reels mesačne\nNámety v cene\nFixná mesačná cena",
			'',
			'cennik',
			'',
		),
		array(
			'White-label produkcia',
			'Preberám celú produkčnú časť Reels pre vašich klientov. Vy komunikujete s klientom, ja natáčam a strihám. Fakturujem vám, nie im.',
			'Pre agentúry',
			"Natáčanie + hotové Reels\nDodanie do 24 hodín\nNDA na požiadanie",
			'',
			'cennik',
			'1',
		),
		array(
			'Same-day Reel',
			'Konferencia, otvorenie prevádzky alebo launch — hlavné video dostanete ešte v deň eventu, pripravené na IG aj TikTok.',
			'Eventy',
			"Same-day Reel alebo do 24 h\nRezervovaný termín",
			'',
			'cennik',
			'',
		),
		array(
			'Kontrakt',
			'Keď video nepotrebujete po kampaniach, ale stále. Dohodneme pevný rozsah hodín v mesiaci, ja ich držím voľné a vy neriešite zakaždým termín ani novú ponuku.',
			'Dlhodobo',
			"Pevne rezervovaný čas každý mesiac\nNatáčanie, strih aj grafika pod jednou rukou\nPrednosť pri súrnych termínoch",
			'Polovičný úväzok alebo dohodou — podľa voľných kapacít.',
			'kontakt',
			'',
		),
	);

	foreach ( $sluzby as $i => $s ) {
		ideanet_seed_post(
			'ideanet_sluzba',
			$s[0],
			$s[1],
			array(
				'tag'      => $s[2],
				'features' => $s[3],
				'note'     => $s[4],
				'target'   => $s[5],
				'best'     => $s[6],
			),
			$i
		);
	}

	/* ── proces ────────────────────────────── */
	$kroky = array(
		array( 'Témy a zadanie', 'Poviete mi, čo potrebujete komunikovať. Vrátim sa s návrhom tém a zoznamom záberov.' ),
		array( 'Natáčací blok', 'Prídem na dohodnutý čas — podľa balíka 1 až 4 hodiny — a natočím materiál na celú sériu.' ),
		array( 'Strih a titulky', 'Strih, color, hudba, titulky. Pripomienky pošlete naraz v jednom kole revízií.' ),
		array( 'Dodanie do 24 hodín', 'Hotové Reels 1080 × 1920 cez cloud, pripravené na publikovanie. Same-day ešte v deň natáčania na požiadanie.' ),
	);

	foreach ( $kroky as $i => $k ) {
		ideanet_seed_post( 'ideanet_krok', $k[0], $k[1], array(), $i );
	}

	/* ── podmienky ─────────────────────────── */
	$podmienky = array(
		array( 'Revízie', '1 kolo v cene, pri grafike dve. Ďalšie úpravy 35 € / h.' ),
		array( 'Dodanie', 'Video do 24 hodín od natáčania. Grafika a podcast majú vlastné termíny — od 3 do 10 pracovných dní podľa rozsahu.' ),
		array( 'Same-day', 'Dodanie ešte v deň natáčania + 30 %. Z 390 € je tak 507 €.' ),
		array( 'Doprava', 'Bratislava, Žilina a Brno sú v cene. Mimo nich 0,40 € / km tam aj späť, alebo podľa dohody.' ),
		array( 'Storno', 'Nad 48 h zdarma, 24 – 48 h 30 %, pod 24 h 50 %, nedostavenie 100 %.' ),
		array( 'Surový materiál', 'Zábery z natáčania nie sú v cene. Na požiadanie od + 80 €.' ),
		array( 'Portfólio a NDA', 'Publikované videá môžem ukázať v portfóliu. NDA rešpektujem bez príplatku.' ),
		array( 'Platba', 'Jednorazovo 50 / 50, pri pravidelnej spolupráci faktúra so splatnosťou 14 dní.' ),
	);

	foreach ( $podmienky as $i => $p ) {
		ideanet_seed_post( 'ideanet_podmienka', $p[0], $p[1], array(), $i );
	}

	ideanet_seed_hlas();
	ideanet_seed_baliky();
	ideanet_seed_fotky();
	ideanet_seed_weby( $assets );
	ideanet_seed_redizajn( $assets );
	ideanet_seed_menus();
}
add_action( 'after_switch_theme', 'ideanet_seed' );

/**
 * Ceny a balíky.
 */
function ideanet_seed_baliky() {
	$i = 0;

	/* Firmy — mesačné balíky. */
	$plany = array(
		array( 'START', '390 €', '/ mesiac', 'Vstup do pravidelného obsahu.', "1× natáčanie do 2 hodín\n3 hotové Reels\nNámety a témy\nStrih, color, titulky, hudba\n1 kolo revízií\nDodanie do 24 hodín", '', '' ),
		array( 'GROW', '690 €', '/ mesiac', 'Obsah na celý mesiac z jedného natáčania.', "1× natáčanie do 3 hodín\n6 hotových Reels\nNámety a témy\nStrih, color, titulky, hudba\n1 kolo revízií\nDodanie do 24 hodín", 'Najčastejšia voľba', '1' ),
		array( 'PRO', '990 €', '/ mesiac', 'Pre značky, ktoré publikujú často.', "2× natáčanie do 3 hodín\n10 hotových Reels\nNámety a témy\nStrih, color, titulky, hudba\n1 kolo revízií\nDodanie do 24 hodín\nPrioritné termíny", '', '' ),
	);

	foreach ( $plany as $p ) {
		ideanet_seed_post(
			'ideanet_balik',
			$p[0],
			'',
			array(
				'group'    => 'firmy',
				'layout'   => 'plan',
				'price'    => $p[1],
				'unit'     => $p[2],
				'desc'     => $p[3],
				'features' => $p[4],
				'badge'    => $p[5],
				'best'     => $p[6],
			),
			$i++
		);
	}

	/* Firmy — jednorazovo, podcast, vizuály. */
	$riadky = array(
		array( '1 Reel', '160 €', 'natáčanie do 2 hodín + strih', 'jednorazovo', '', '' ),
		array( '3 Reels', '350 €', 'natáčanie do 4 hodín', 'jednorazovo', '', '' ),
		array( 'Podcast u vás', '400 €', 'natáčanie do 3 hodín · epizóda do 70 minút · zostrih 16:9 · 3 vertikálne výstrižky na Reels · zvuk z mikroportov · dodanie do 3 dní', 'podcast', '1', '' ),
		array( 'Vizuály pre siete', '280 €', 'sada šablón pre Instagram a Facebook · formáty 9:16, 1:1 a 16:9 · citáty, oznamy, akcie · vo vašich farbách a písmach · 2 kolá revízií', 'vizualy', '', '' ),
		array( 'Vizuálna identita', '690 €', 'logo a jeho varianty · farebná paleta a písma · sada šablón pre siete · jednoduchý manuál používania · 2 kolá revízií · dodanie do 10 pracovných dní', 'vizualy', '1', '' ),
	);

	foreach ( $riadky as $r ) {
		ideanet_seed_post(
			'ideanet_balik',
			$r[0],
			'',
			array(
				'group'  => 'firmy',
				'layout' => 'tier',
				'price'  => $r[1],
				'desc'   => $r[2],
				'block'  => $r[3],
				'best'   => $r[4],
				'star'   => $r[5],
			),
			$i++
		);
	}

	/* Agentúry — white-label. */
	$wl = array(
		array( 'Reel Basic', '120 €', 'natáčanie do 1 h + 1 Reel', '', '' ),
		array( 'Content Mini', '250 €', 'natáčanie do 2 h + 3 Reels', '', '' ),
		array( 'Content Day', '390 €', 'natáčanie do 3 h + 5 Reels', '1', 'najžiadanejšie' ),
		array( 'Content Plus', '550 €', 'natáčanie do 4 h + 8 Reels', '', '' ),
		array( 'Same-Day Event', '290 €', 'natáčanie do 3 h + 1 Reel v deň eventu', '', '' ),
		array( 'Event Plus', '450 €', 'natáčanie do 5 h + 1 same-day + 2 ďalšie Reels', '', '' ),
	);

	foreach ( $wl as $w ) {
		ideanet_seed_post(
			'ideanet_balik',
			$w[0],
			'',
			array(
				'group'  => 'agentury',
				'layout' => 'tier',
				'price'  => $w[1],
				'desc'   => $w[2],
				'best'   => $w[3],
				'star'   => $w[4],
			),
			$i++
		);
	}

	/* Eventy. */
	$ev = array(
		array( 'Event Mini', '290 €', '/ event', 'Kratšia akcia, jedno zhrnutie.', "Natáčanie do 2 hodín\n1 hotový Reel\nStrih, titulky, hudba\nDodanie do 24 hodín", '', '' ),
		array( 'Event', '450 €', '/ event', 'Celá akcia, dva výstupy.', "Natáčanie do 4 hodín\n2 hotové Reels\nStrih, titulky, hudba\nDodanie do 24 hodín", '', '' ),
		array( 'Event Same-Day', '590 €', '/ event', 'Hlavné video ešte počas eventu.', "Natáčanie do 4 hodín\n1 hlavný Reel dodaný v deň eventu\n2 následné Reels\nStrih, titulky, hudba\nPripravené na IG aj TikTok", 'Najsilnejší formát', '1' ),
	);

	foreach ( $ev as $e ) {
		ideanet_seed_post(
			'ideanet_balik',
			$e[0],
			'',
			array(
				'group'    => 'eventy',
				'layout'   => 'plan',
				'price'    => $e[1],
				'unit'     => $e[2],
				'desc'     => $e[3],
				'features' => $e[4],
				'badge'    => $e[5],
				'best'     => $e[6],
			),
			$i++
		);
	}

	ideanet_seed_post(
		'ideanet_balik',
		'Grafika na event',
		'',
		array(
			'group'  => 'eventy',
			'layout' => 'tier',
			'block'  => 'grafika',
			'price'  => '180 €',
			'desc'   => 'jeden vizuálny koncept · formáty pre siete 9:16, 1:1 a 16:9 · pozvánka, oznámenie a pripomienka termínu · 2 kolá revízií · dodanie do 3 pracovných dní',
			'best'   => '1',
		),
		$i++
	);
}

/**
 * Naimportuje súbor z témy do knižnice médií.
 *
 * Fotky v sade sú prílohy, nie adresy — inak by sa nedali vyberať
 * v knižnici ani zmenšovať. Ukážkové fotky preto treba do knižnice
 * skopírovať.
 *
 * @param string $cesta Cesta k súboru v téme.
 * @return int ID prílohy, alebo 0.
 */
function ideanet_import_fotky( $cesta ) {
	if ( ! file_exists( $cesta ) ) {
		return 0;
	}

	require_once ABSPATH . 'wp-admin/includes/image.php';

	$obsah = file_get_contents( $cesta ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- vlastný súbor témy, nie vzdialená adresa.
	if ( false === $obsah ) {
		return 0;
	}

	$nahrate = wp_upload_bits( basename( $cesta ), null, $obsah );
	if ( ! empty( $nahrate['error'] ) ) {
		return 0;
	}

	$typ = wp_check_filetype( $nahrate['file'] );
	$id  = wp_insert_attachment(
		array(
			'post_mime_type' => $typ['type'],
			'post_title'     => sanitize_file_name( basename( $cesta, '.jpg' ) ),
			'post_status'    => 'inherit',
		),
		$nahrate['file']
	);

	if ( is_wp_error( $id ) || ! $id ) {
		return 0;
	}

	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $nahrate['file'] ) );

	return (int) $id;
}

/**
 * Dve ukážkové fotosady do sekcie Fotky.
 */
function ideanet_seed_fotky() {
	if ( get_posts( array( 'post_type' => 'ideanet_fotoset', 'post_status' => 'any', 'posts_per_page' => 1 ) ) ) {
		return;
	}

	$sady = array(
		array( 'kaviaren', 'Kaviareň u Nás', 'Gastro', 'Otvorenie prevádzky — interiér, káva a ľudia.' ),
		array( 'event', 'Firemný večer', 'Event', 'Reportáž z galavečera, od príchodu hostí po kapelu.' ),
	);

	foreach ( $sady as $i => $sada ) {
		$ids = array();

		for ( $n = 1; $n <= 7; $n++ ) {
			$cesta = get_theme_file_path( 'assets/media/fotky/' . $sada[0] . '-' . str_pad( (string) $n, 2, '0', STR_PAD_LEFT ) . '.jpg' );
			$id    = ideanet_import_fotky( $cesta );
			if ( $id ) {
				$ids[] = $id;
			}
		}

		if ( ! $ids ) {
			continue;
		}

		$post_id = ideanet_seed_post(
			'ideanet_fotoset',
			$sada[1],
			'',
			array(
				'cat'   => $sada[2],
				'fotky' => implode( ',', $ids ),
			),
			$i,
			$sada[3]
		);

		if ( ! is_wp_error( $post_id ) ) {
			set_post_thumbnail( $post_id, $ids[0] );
		}
	}
}

/**
 * Jednorazové doplnenie sekcie Fotky na už bežiacom webe.
 */
function ideanet_fotky_setup() {
	if ( get_option( 'ideanet_fotky_setup' ) ) {
		return;
	}

	ideanet_register_post_types();
	ideanet_seed_fotky();

	update_option( 'ideanet_fotky_setup', 1 );
}
add_action( 'admin_init', 'ideanet_fotky_setup' );

/**
 * Zvislé ukážky webov do sekcie Webdizajn.
 *
 * @param string $assets Adresa priečinka s ukážkovými súbormi.
 */
function ideanet_seed_weby( $assets ) {
	if ( get_posts( array( 'post_type' => 'ideanet_web', 'post_status' => 'any', 'posts_per_page' => 1 ) ) ) {
		return;
	}

	$weby = array(
		array( 'Kaviareň', 'Gastro', 'Jednostránkový web s menu, otváracími hodinami a rezerváciou.' ),
		array( 'Fitness štúdio', 'Fitness', 'Rozvrh tréningov, profily trénerov a členstvá online.' ),
		array( 'Zubná klinika', 'Zdravie', 'Ošetrenia, profily lekárov a objednanie termínu online.' ),
		array( 'Stavebná firma', 'Stavby', 'Referencie z realizácií a formulár na cenovú ponuku.' ),
	);

	foreach ( $weby as $i => $web ) {
		$n = $i + 1;
		ideanet_seed_post(
			'ideanet_web',
			$web[0],
			'',
			array(
				'poster' => $assets . '/webs/web-ukazka-' . $n . '.jpg',
				'cat'    => $web[1],
				'video'  => $assets . '/webs/web-ukazka-' . $n . '.mp4',
				'webm'   => $assets . '/webs/web-ukazka-' . $n . '.webm',
				/* Zástupná adresa — nahraďte ju webom klienta. */
				'url'    => home_url( '/' ),
			),
			$i,
			$web[2]
		);
	}
}

/**
 * Jednorazové doplnenie sekcie Webdizajn na už bežiacom webe.
 *
 * Ukážkový obsah sa plní len pri prvej aktivácii témy, takže web, ktorý
 * tému mal zapnutú skôr, by sekciu nikdy nedostal.
 */
function ideanet_weby_setup() {
	if ( get_option( 'ideanet_weby_setup' ) ) {
		return;
	}

	ideanet_register_post_types();
	ideanet_seed_weby( get_theme_file_uri( 'assets/media' ) );

	update_option( 'ideanet_weby_setup', 1 );
}
add_action( 'admin_init', 'ideanet_weby_setup' );

/**
 * Zo zoznamu rolí spraví zaškrtnuté polia reelu.
 *
 * Nezaškrtnuté sa neukladajú vôbec — ideanet_seed_post prázdne hodnoty
 * preskakuje a prázdne meta pole znamená to isté ako nezaškrtnuté.
 *
 * @param string $zoznam Roly oddelené čiarkou, napríklad "kamera,strih".
 * @return array<string,string>
 */
function ideanet_roly_meta( $zoznam ) {
	$out = array();

	foreach ( array_filter( array_map( 'trim', explode( ',', (string) $zoznam ) ) ) as $rola ) {
		$out[ 'r_' . $rola ] = '1';
	}

	return $out;
}

/**
 * Referencie na weby a riešenia na mieru.
 *
 * Referencie vznikli pri aktivácii, takže na už bežiacom webe sa nové
 * samy neobjavia. Pridávame len tie, ktoré tam pod svojím názvom ešte
 * nie sú — kto si ich medzitým založil alebo zmazal, o svoje nepríde.
 */
function ideanet_referencie_setup() {
	if ( get_option( 'ideanet_referencie_setup' ) ) {
		return;
	}

	ideanet_register_post_types();

	$maju_byt = array(
		array(
			'Web — vibe coding',
			'Vibe coding som dovtedy bral ako buzzword. Web mi postavil za týždeň a to, čo som chcel inak, menil rovno predo mnou na hovore.',
			'Jana P.',
			'majiteľka štúdia',
		),
		array(
			'Riešenie na mieru',
			'Potrebovali sme kalkulačku napojenú na náš cenník, nie ďalší plugin. Napísal nám ju na mieru a odvtedy beží bez toho, aby sa jej musel niekto venovať.',
			'Martin S.',
			'konateľ',
		),
	);

	$existujuce = get_posts(
		array(
			'post_type'      => 'ideanet_referencia',
			'post_status'    => 'any',
			'posts_per_page' => 50,
			'orderby'        => 'menu_order',
			'order'          => 'ASC',
		)
	);

	/* Bez jedinej referencie sekcia ani nevznikla — nedopĺňame nič. */
	if ( ! $existujuce ) {
		update_option( 'ideanet_referencie_setup', 1 );
		return;
	}

	$nazvy    = wp_list_pluck( $existujuce, 'post_title' );
	$posledny = 0;
	foreach ( $existujuce as $jedna ) {
		$posledny = max( $posledny, (int) $jedna->menu_order );
	}

	foreach ( $maju_byt as $r ) {
		if ( in_array( $r[0], $nazvy, true ) ) {
			continue;
		}

		++$posledny;
		ideanet_seed_post(
			'ideanet_referencia',
			$r[0],
			$r[1],
			array(
				'autor' => $r[2],
				'rola'  => $r[3],
			),
			$posledny
		);
	}

	update_option( 'ideanet_referencie_setup', 1 );
}
add_action( 'admin_init', 'ideanet_referencie_setup' );

/**
 * Titulok pod telefónom v úvode sa ruší.
 *
 * Prázdna predvolená hodnota sama nestačí — kto si text v Prispôsobiť
 * prepísal, ten má uloženú vlastnú a tá predvolenú prebije. Mažeme ju
 * raz; kto titulok chce späť, vyplní pole znova.
 */
function ideanet_caption_setup() {
	if ( get_option( 'ideanet_caption_setup' ) ) {
		return;
	}

	remove_theme_mod( 'ideanet_hero_caption' );
	update_option( 'ideanet_caption_setup', 1 );
}
add_action( 'admin_init', 'ideanet_caption_setup' );

/**
 * Odbory v sekcii Pre koho: zo zoznamu dlaždíc sa stala veta.
 *
 * Pole sa volalo prekoho_items a bol to riadok na odbor. Teraz je to
 * prekoho_text, jedna až dve vety. Kto si zoznam v Prispôsobiť
 * prepísal, tomu z neho poskladáme vetu, aby o svoje odbory neprišiel;
 * kto nechal predvolený, ten dostane nový text sám.
 */
function ideanet_odbory_setup() {
	if ( get_option( 'ideanet_odbory_setup' ) ) {
		return;
	}

	$stare = get_theme_mod( 'ideanet_prekoho_items' );

	if ( is_string( $stare ) && '' !== trim( $stare ) && ! get_theme_mod( 'ideanet_prekoho_text' ) ) {
		$polozky = array();

		foreach ( preg_split( '/\R/', $stare ) as $riadok ) {
			/* Riadok smel byť „emoji | text“; zaujíma nás posledný stĺpec. */
			$casti = array_map( 'trim', explode( '|', $riadok ) );
			$text  = trim( (string) end( $casti ) );

			if ( '' === $text ) {
				continue;
			}

			/* Vo vete začínajú odbory malým písmenom. */
			if ( function_exists( 'mb_strtolower' ) ) {
				$text = mb_strtolower( mb_substr( $text, 0, 1 ) ) . mb_substr( $text, 1 );
			}

			$polozky[] = $text;
		}

		if ( $polozky ) {
			$posledna = array_pop( $polozky );
			$veta     = $polozky ? implode( ', ', $polozky ) . ' a ' . $posledna : $posledna;

			set_theme_mod(
				'ideanet_prekoho_text',
				/* translators: %s: výpočet odborov oddelený čiarkami. */
				sprintf( __( 'Najviac točím pre %s.', 'ideanet' ), $veta )
			);
		}
	}

	remove_theme_mod( 'ideanet_prekoho_items' );

	/* Veta vpravo od nadpisu je teraz začiatkom odseku pod ním, takže
	   by sa inak čítala dvakrát. Mažeme len tú, ktorú nasadila téma;
	   vlastnú niekomu brať nebudeme. */
	$povodna = 'Najlepšie to funguje tam, kde má značka čo ukazovať a video priamo pomáha predávať. Ak sa v niektorom bode nájdete, viem vám poslať konkrétne nápady.';

	if ( get_theme_mod( 'ideanet_prekoho_note' ) === $povodna ) {
		remove_theme_mod( 'ideanet_prekoho_note' );
	}

	update_option( 'ideanet_odbory_setup', 1 );
}
add_action( 'admin_init', 'ideanet_odbory_setup' );

/**
 * Revízie: jedno pravidlo pre všetkých.
 *
 * Výnimka pri PRO ide preč a hodinovka na ďalšie úpravy je jedna —
 * 35 € / h pre firmy aj agentúry. Podmienky aj karta PRO sú príspevky,
 * takže na už bežiacom webe ich treba prepísať; meníme len to, čo
 * nasadila téma, vlastné znenie niekomu brať nebudeme.
 */
function ideanet_revizie_setup() {
	if ( get_option( 'ideanet_revizie_setup' ) ) {
		return;
	}

	ideanet_register_post_types();

	$stara_veta = '1 kolo v cene, pri PRO a pri grafike dve. Ďalšie úpravy 40 € / h pre firmy, 35 € / h pre agentúry.';
	$nova_veta  = '1 kolo v cene, pri grafike dve. Ďalšie úpravy 35 € / h.';

	$podmienky = get_posts(
		array(
			'post_type'      => 'ideanet_podmienka',
			'post_status'    => 'any',
			'posts_per_page' => 50,
		)
	);

	foreach ( $podmienky as $jedna ) {
		if ( trim( $jedna->post_content ) === $stara_veta ) {
			wp_update_post(
				array(
					'ID'           => $jedna->ID,
					'post_content' => $nova_veta,
				)
			);
		}
	}

	/* Karta PRO sľubovala dve kolá; teraz má jedno ako ostatné. */
	$stare_body = "2× natáčanie do 3 hodín\n10 hotových Reels\nNámety a témy\nStrih, color, titulky, hudba\n2 kolá revízií\nDodanie do 24 hodín\nPrioritné termíny";
	$nove_body  = str_replace( '2 kolá revízií', '1 kolo revízií', $stare_body );

	$baliky = get_posts(
		array(
			'post_type'      => 'ideanet_balik',
			'post_status'    => 'any',
			'posts_per_page' => 50,
		)
	);

	foreach ( $baliky as $balik ) {
		$body = get_post_meta( $balik->ID, '_ideanet_features', true );

		if ( is_string( $body ) && str_replace( "\r\n", "\n", $body ) === $stare_body ) {
			update_post_meta( $balik->ID, '_ideanet_features', $nove_body );
		}
	}

	update_option( 'ideanet_revizie_setup', 1 );
}
add_action( 'admin_init', 'ideanet_revizie_setup' );

/**
 * Témy pre hlasového asistenta.
 *
 * Odpovede sú napísané tak, ako sa hovoria — čísla slovom, lebo
 * „390 €“ prečíta hlas prehliadača ako „tristodeväťdesiat euro“
 * alebo to zamrmle. Kľúče sú kmene bez koncoviek.
 *
 * @param int $od Poradie, od ktorého sa má pokračovať.
 */
function ideanet_seed_hlas( $od = 0 ) {
	$temy = array(
		array( 'Čomu sa venujem', 'Som Peter Miškus, freelancer z Bratislavy. Točím a fotím eventy, strihám vertikálne videá pre sociálne siete, pripravujem vizuály a grafiku pre kampane a staviam weby na WordPresse. Všetko robím sám, od nápadu po dodanie.', 'natacate, nafotite, co robite, comu sa venujete, sluzb, portfolio, kto ste', '' ),
		array( 'Mesačné balíky pre firmy', 'Mesačne mám tri balíky. START je tristodeväťdesiat eur, jedno natáčanie do dvoch hodín a tri hotové reels. GROW je šesťstodeväťdesiat eur, natáčanie do troch hodín a šesť reels. PRO je deväťstodeväťdesiat eur, dve natáčania a desať reels. V každom balíku je strih, color, titulky, hudba aj jedno kolo revízií.', 'balik, mesacn, pravideln, start, grow, pro, predplatn', '' ),
		array( 'Jednorazová tvorba', 'Jednorazovo vyjde jeden reel na stošesťdesiat eur a tri reels na tristopäťdesiat eur. Nie je v tom žiadna viazanosť, pokojne si to vyskúšajte na jednej sérii.', 'jednorazov, jeden reel, jedno video, bez zmluvy, skusobne', '' ),
		array( 'Same-day dodanie', 'Same-day znamená, že hotové video máte ešte v deň natáčania. Je to príplatok tridsať percent — napríklad z tristodeväťdesiat eur je päťstosedem. Treba to dohodnúť dopredu, lebo si na ten deň nechávam voľný strihací blok.', 'same day, sameday, v ten isty den, este dnes, do vecera, priplatok 30', '' ),
		array( 'Dodacia lehota', 'Video dodávam do dvadsiatich štyroch hodín od natáčania. Grafika a weby majú vlastné termíny, podľa rozsahu od troch do desiatich pracovných dní.', 'kedy to bude, ako dlho, ako rychlo, rychlo, doda, lehot, cakat, do 24, hned', '' ),
		array( 'Revízie a úpravy', 'V cene je jedno kolo revízií, pri grafike dve. Ďalšie úpravy sú tridsaťpäť eur na hodinu. Pripomienky stačí poslať naraz v jednom e-maile.', 'reviz, upravy, upravu, zmeny, pripomienk, prerobit', '' ),
		array( 'Kde pôsobím a doprava', 'Pôsobím v Bratislave, Žiline a Brne — tam je doprava v cene. Mimo týchto miest účtujem štyridsať centov za kilometer tam aj späť, alebo sa dohodneme.', 'kde posob, odkial ste, dopravu, cestovn, kilometr, bratislav, zilin, brno, prideti', '' ),
		array( 'Fotenie a fotoreportáže', 'Fotím priamo pri natáčaní, takže z jedného dňa máte video aj fotky. Robím fotoreportáže z eventov, otvorení prevádzok aj z natáčacích dní. Celá sada je na webe v sekcii Fotoreportáže.', 'fot, snimky, portret', '' ),
		array( 'Grafika a vizuály', 'Pripravujem vizuály pre kampane a šablóny pre sociálne siete. Sada šablón stojí dvestoosemdesiat eur, celá vizuálna identita aj s logom, paletou a manuálom šesťstodeväťdesiat eur. Pri grafike sú v cene dve kolá revízií.', 'grafik, vizual, identit, logo, sablon, branding, dizajn', '' ),
		array( 'Weby a vibe coding', 'Staviam weby na WordPresse a píšem ich vibe codingom — s umelou inteligenciou priamo v kóde, takže z nápadu je hotová stránka za dni. Redizajn existujúceho webu má fixnú cenu, väčšie weby a e-shopy nacením na mieru podľa rozsahu.', 'web, stranku, wordpress, kodujete, vibe coding, eshop, redizajn', '' ),
		array( 'Umelá inteligencia v práci', 'Umelú inteligenciu používam na prípravu a rutinu — námety, prepisy, triedenie záberov, pomocné nástroje si píšem sám. Zábery a fotky nie sú generované, tie sú vždy skutočné.', 'ai, umel, inteligenc, automatizac, nastroje', '' ),
		array( 'Pre agentúry', 'Pre agentúry robím white-label produkciu. S klientom komunikujete vy, faktúru dostávate odo mňa. Ďalšie úpravy nad rámec sú tridsaťpäť eur na hodinu.', 'agentur, white label, subdodav, pre kolegov', '' ),
		array( 'Neziskový sektor', 'Robím aj pre neziskovky, občianske združenia a komunitné projekty. Zbierka, dobrovoľnícka výzva či správa pre darcov majú iné zadanie než reklama a počítam s tým. Konkrétne podmienky dohodneme podľa projektu — ozvite sa.', 'neziskov, zdruzeni, nadaci, dobrovoln, zbierk, komunit, darcov', '1' ),
		array( 'Dlhodobá spolupráca', 'Keď potrebujete video stále a nie len po kampaniach, dohodneme pevný rozsah hodín v mesiaci. Ja ich držím voľné a vy neriešite zakaždým termín ani novú ponuku. Rozsah aj cenu dohodneme podľa potreby.', 'kontrakt, dlhodob, uvazok, polovicny, stale, kazdy mesiac, fix', '1' ),
		array( 'Storno a platba', 'Zrušenie nad štyridsaťosem hodín je zadarmo, medzi dvadsiatimi štyrmi a štyridsiatimi ôsmimi hodinami tridsať percent, pod dvadsaťštyri hodín päťdesiat percent. Platí sa polovica vopred a polovica po dodaní, pri pravidelnej spolupráci faktúrou so splatnosťou štrnásť dní.', 'storno, zrusit, zrusen, platba, zaloh, splatnost', '' ),
		array( 'Voľné termíny a kontakt', 'Najrýchlejšie je zavolať alebo napísať — termín si dohodneme priamo.', 'volny termin, kedy mozete, objednat, kontakt, zavolat, napisat, dohodnut, stretnut', '1' ),
	);

	foreach ( $temy as $i => $t ) {
		ideanet_seed_post(
			'ideanet_hlas',
			$t[0],
			$t[1],
			array(
				'kluce'   => $t[2],
				'kontakt' => $t[3],
			),
			$od + $i
		);
	}
}

/**
 * Hlasový asistent na už bežiacom webe.
 *
 * Témy vznikajú pri aktivácii témy, takže tam, kde už web beží, by sa
 * samy neobjavili a tlačidlo by nemalo čo povedať. Nasadíme ich raz
 * a len vtedy, keď ešte žiadne nie sú — kto si ich upraví alebo zmaže,
 * toho už nerušíme.
 */
function ideanet_hlas_setup() {
	if ( get_option( 'ideanet_hlas_setup' ) ) {
		return;
	}

	ideanet_register_post_types();

	$uz = get_posts(
		array(
			'post_type'      => 'ideanet_hlas',
			'post_status'    => 'any',
			'posts_per_page' => 1,
		)
	);

	if ( ! $uz ) {
		ideanet_seed_hlas();
	}

	update_option( 'ideanet_hlas_setup', 1 );
}
add_action( 'admin_init', 'ideanet_hlas_setup' );


/**
 * Štvrtá cesta spolupráce — Kontrakt — a ceny preč z kariet služieb.
 *
 * Karty vznikli pri aktivácii, takže na už bežiacom webe sa nová sama
 * neobjaví. Ceny z nich idú preč, patria do cenníka; mažú sa len tie
 * nasadené témou, čo si niekto prepísal, zostáva v databáze.
 */
function ideanet_kontrakt_setup() {
	if ( get_option( 'ideanet_kontrakt_setup' ) ) {
		return;
	}

	ideanet_register_post_types();

	$sluzby = get_posts(
		array(
			'post_type'      => 'ideanet_sluzba',
			'post_status'    => 'any',
			'posts_per_page' => 50,
			'orderby'        => 'menu_order',
			'order'          => 'ASC',
		)
	);

	/* Nerobíme nič na webe, kde sekcia Služby ani nevznikla. */
	if ( ! $sluzby ) {
		update_option( 'ideanet_kontrakt_setup', 1 );
		return;
	}

	$nasadene = array(
		'od <b>390 €</b> / mesiac',
		'od <b>120 €</b> / produkcia',
		'od <b>350 €</b> / event',
	);

	$posledny = 0;
	$uz_je    = false;

	foreach ( $sluzby as $sluzba ) {
		$posledny = max( $posledny, (int) $sluzba->menu_order );

		if ( 'Kontrakt' === $sluzba->post_title ) {
			$uz_je = true;
		}

		$cena = get_post_meta( $sluzba->ID, '_ideanet_price', true );
		if ( in_array( $cena, $nasadene, true ) ) {
			delete_post_meta( $sluzba->ID, '_ideanet_price' );
		}

		$odrazky = get_post_meta( $sluzba->ID, '_ideanet_features', true );
		if ( is_string( $odrazky ) && false !== strpos( $odrazky, 'NDA za 30 €' ) ) {
			update_post_meta( $sluzba->ID, '_ideanet_features', str_replace( 'NDA za 30 €', 'NDA na požiadanie', $odrazky ) );
		}
	}

	if ( ! $uz_je ) {
		ideanet_seed_post(
			'ideanet_sluzba',
			'Kontrakt',
			'Keď video nepotrebujete po kampaniach, ale stále. Dohodneme pevný rozsah hodín v mesiaci, ja ich držím voľné a vy neriešite zakaždým termín ani novú ponuku.',
			array(
				'tag'      => 'Dlhodobo',
				'features' => "Pevne rezervovaný čas každý mesiac\nNatáčanie, strih aj grafika pod jednou rukou\nPrednosť pri súrnych termínoch",
				'note'     => 'Polovičný úväzok alebo dohodou — podľa voľných kapacít.',
				'target'   => 'kontakt',
			),
			$posledny + 1
		);
	}

	/* Nadpis sekcie hovoril o troch cestách a o cenníku pri každej. */
	$stary_nadpis = 'Tri spôsoby spolupráce';
	if ( $stary_nadpis === get_theme_mod( 'ideanet_sluzby_title', $stary_nadpis ) ) {
		set_theme_mod( 'ideanet_sluzby_title', 'Štyri spôsoby spolupráce' );
	}

	$stara_veta = 'Vyberte si, čo sedí na vašu situáciu. Každá cesta má vlastný cenník — kliknutím sa dostanete rovno k nemu.';
	if ( $stara_veta === get_theme_mod( 'ideanet_sluzby_note', $stara_veta ) ) {
		set_theme_mod( 'ideanet_sluzby_note', 'Vyberte si, čo sedí na vašu situáciu. Pri prvých troch sa kliknutím dostanete rovno k cenníku, kontrakt riešime dohodou.' );
	}

	update_option( 'ideanet_kontrakt_setup', 1 );
}
add_action( 'admin_init', 'ideanet_kontrakt_setup' );

/**
 * Podstránka s ponukou redizajnu webov a dve ukážky pred/po.
 *
 * Texty, cena aj počet miest sú v Prispôsobiť — tu vzniká len samotná
 * stránka, aby ju nemusel nikto zakladať ručne a hľadať, ktorú šablónu
 * jej priradiť.
 *
 * @param string $assets Adresa priečinka s ukážkovými súbormi.
 */
function ideanet_seed_redizajn( $assets ) {
	$page_id = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => 'Redizajn webov',
			'post_name'    => 'redizajn-webov',
			'post_content' => '',
		),
		true
	);

	if ( ! is_wp_error( $page_id ) ) {
		update_post_meta( $page_id, '_wp_page_template', 'page-templates/redizajn.php' );
	}

	/* Keď už nejaké ukážky sú, druhú sadu netreba. */
	if ( get_posts( array( 'post_type' => 'ideanet_redizajn', 'post_status' => 'any', 'posts_per_page' => 1 ) ) ) {
		return;
	}

	/* Jedna ukážka stačí — ostatné pribudnú, keď budú skutočné snímky. */
	$ukazky = array(
		array( 'Kaviareň', 'Z 5,8 sekundy načítania na 1,2 sekundy. Menu a otváracie hodiny sú na mobile hneď na prvej obrazovke.' ),
	);

	foreach ( $ukazky as $i => $u ) {
		$n = $i + 1;
		ideanet_seed_post(
			'ideanet_redizajn',
			$u[0],
			$u[1],
			array( 'web' => $assets . '/web/web-' . $n . '.svg' ),
			$i
		);
	}
}

/**
 * Jednorazové upratanie po zrušených ponukách na jednu stranu.
 *
 * Šablóna „Ponuka na jednu stranu" v téme už nie je — cenník aj
 * podmienky sú na úvodnej stránke. Stránky, ktoré tú šablónu používali,
 * by inak zostali visieť ako prázdne. Idú do koša, nie natvrdo preč,
 * takže sa dajú v Stránky → Kôš vrátiť.
 */
function ideanet_zrus_ponuky() {
	if ( get_option( 'ideanet_ponuky_zrusene' ) ) {
		return;
	}
	update_option( 'ideanet_ponuky_zrusene', 1 );

	$stranky = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => 'any',
			'posts_per_page' => 50,
			'meta_key'       => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- jednorazovo, pri pár stránkach.
			'meta_value'     => 'page-templates/ponuka.php', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- jednorazovo, pri pár stránkach.
		)
	);

	foreach ( $stranky as $stranka ) {
		wp_trash_post( $stranka->ID );
	}

	foreach ( array( 'ideanet_ponuka_firmy_url', 'ideanet_ponuka_agentury_url' ) as $mod ) {
		remove_theme_mod( $mod );
	}
}
add_action( 'admin_init', 'ideanet_zrus_ponuky' );

/**
 * Vloží položku menu hneď za danú adresu.
 *
 * @param array  $polozky Položky ako adresa => názov.
 * @param string $za      Adresa, za ktorú sa vkladá.
 * @param string $url     Adresa novej položky.
 * @param string $label   Názov novej položky.
 * @return array
 */
function ideanet_vloz_za( $polozky, $za, $url, $label ) {
	$kluce = array_keys( $polozky );
	$kde   = array_search( $za, $kluce, true );
	$kde   = ( false === $kde ) ? count( $kluce ) : $kde + 1;

	return array_slice( $polozky, 0, $kde, true )
		+ array( $url => $label )
		+ array_slice( $polozky, $kde, null, true );
}

/**
 * Nájde podstránku s ponukou redizajnu.
 *
 * Hľadá podľa šablóny, nie podľa adresy — stránku si môže niekto
 * premenovať a odkaz na ňu má zostať tam, kde je.
 *
 * @return WP_Post|null
 */
function ideanet_redizajn_stranka() {
	$podla_sablony = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
			'posts_per_page' => 1,
			'meta_key'       => '_wp_page_template', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- raz za čas, pri pár stránkach.
			'meta_value'     => 'page-templates/redizajn.php', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- raz za čas, pri pár stránkach.
		)
	);

	if ( $podla_sablony ) {
		return $podla_sablony[0];
	}

	$podla_adresy = get_page_by_path( 'redizajn-webov' );

	return $podla_adresy ? $podla_adresy : null;
}

/**
 * Jednorazové dorobenie podstránky s ponukou redizajnu.
 *
 * Ukážkový obsah sa plní len pri prvej aktivácii témy. Weby, ktoré ju
 * mali zapnutú skôr, než podstránka vznikla, by ju teda nikdy nedostali
 * — ani stránku, ani odkaz v menu. Toto to dorobí pri prvom otvorení
 * administrácie po aktualizácii.
 *
 * Keď si niekto stránku alebo položku menu zmaže, späť sa nepridá:
 * číslo v nastavení ostáva uložené.
 */
function ideanet_redizajn_setup() {
	$hotovo = (int) get_option( 'ideanet_redizajn_setup' );
	if ( $hotovo >= 6 ) {
		return;
	}

	$stranka = ideanet_redizajn_stranka();

	if ( ! $stranka ) {
		ideanet_register_post_types();
		ideanet_seed_redizajn( get_theme_file_uri( 'assets/media' ) );
		$stranka = ideanet_redizajn_stranka();
	}

	if ( ! $stranka ) {
		return; // nepodarilo sa; skúsi sa pri ďalšom načítaní.
	}

	if ( $hotovo < 2 ) {
		ideanet_redizajn_do_menu( $stranka );
	}

	if ( $hotovo < 4 ) {
		ideanet_redizajn_jeden_obrazok();
		ideanet_redizajn_nadpisy_ukazok( $stranka->ID );
	}

	/* $hotovo > 0 = web túto podstránku už mal. Na čerstvej inštalácii
	   sa počet voľných miest nemá prečo znižovať, tam sú ešte všetky. */
	if ( $hotovo > 0 && $hotovo < 6 ) {
		ideanet_redizajn_bez_podstranok( $stranka->ID );
	}

	/* Texty sa už neupravujú v Prispôsobiť, ale pri stránke. */
	ideanet_red_prefill( $stranka->ID );
	update_option( 'ideanet_red_page', $stranka->ID, false );

	update_option( 'ideanet_redizajn_setup', 6 );
}
add_action( 'admin_init', 'ideanet_redizajn_setup' );

/**
 * Z ponuky vypadol limit na počet podstránok.
 *
 * Prepisujú sa len vety, ktoré nikto nemenil — vlastný text zostáva.
 * Zároveň sa doplní, koľko miest je ešte voľných; aj to len vtedy, keď
 * tam ešte stojí pôvodná hodnota a nikto s ňou nehýbal.
 *
 * @param int $page_id ID podstránky.
 */
function ideanet_redizajn_bez_podstranok( $page_id ) {
	$vety = array(
		'red_gets'    => array(
			'Nový dizajn vášho WordPress webu až do {podstranok} podstránok',
			'Nový dizajn vášho WordPress webu',
		),
		'red_prekoho' => array(
			'WordPress prezentačné weby bez e-shopu, do {podstranok} podstránok',
			'WordPress prezentačné weby bez e-shopu',
		),
	);

	foreach ( $vety as $key => $def ) {
		list( $stara, $nova ) = $def;
		$name  = '_ideanet_' . $key;
		$teraz = (string) get_post_meta( $page_id, $name, true );

		if ( '' !== $teraz && false !== strpos( $teraz, $stara ) ) {
			update_post_meta( $page_id, $name, str_replace( $stara, $nova, $teraz ) );
		}
	}

	delete_post_meta( $page_id, '_ideanet_red_pages' );

	/* Prvé miesta sú obsadené — ale len ak s číslom nikto nehýbal. */
	$volne = (string) get_post_meta( $page_id, '_ideanet_red_slots_left', true );
	if ( '' === $volne || '10' === $volne ) {
		update_post_meta( $page_id, '_ideanet_red_slots_left', '4' );
	}
}

/**
 * Premenovanie sekcie s ukážkami.
 *
 * Sekcia sa volala „Pred a po", lebo ukazovala aj pôvodný web. Teraz sú
 * to ukážky hotových webov. Prepisuje sa len text, ktorý nikto nemenil
 * — vlastný text zostáva, ako je.
 *
 * @param int $page_id ID podstránky.
 */
function ideanet_redizajn_nadpisy_ukazok( $page_id ) {
	$texty = array(
		'red_ukazky_eyebrow' => array(
			array( 'Ukážky' ),
			'Redizajn webu',
		),
		'red_ukazky_title'   => array(
			array( 'Pred a po' ),
			'Ukážky klientov',
		),
		'red_ukazky_note'    => array(
			array(
				'Rovnaká firma, rovnaká adresa, len prehľadnejšie, rýchlejšie a čitateľne na mobile.',
				'Rovnaká firma, rovnaká adresa — len prehľadnejšie, rýchlejšie a čitateľne na mobile.',
			),
			'Weby, ktoré som robil. Prehľadné, rýchle a čitateľné na mobile.',
		),
	);

	foreach ( $texty as $key => $def ) {
		list( $stare, $nove ) = $def;
		$teraz = (string) get_post_meta( $page_id, '_ideanet_' . $key, true );

		if ( '' === $teraz || in_array( $teraz, $stare, true ) ) {
			update_post_meta( $page_id, '_ideanet_' . $key, $nove );
		}
	}

	/* Štítky Pred a Po už nemajú kde svietiť. */
	delete_post_meta( $page_id, '_ideanet_red_label_pred' );
	delete_post_meta( $page_id, '_ideanet_red_label_po' );
}

/**
 * Z dvojice obrázkov zostáva jeden — hotový web.
 *
 * Ukážky najprv ukazovali web pred aj po. Pôvodný web sa už neukazuje,
 * tak sa snímka hotového webu presunie do nového poľa a tá pôvodná
 * zmizne. Obrázky v knižnici médií zostávajú nedotknuté.
 */
function ideanet_redizajn_jeden_obrazok() {
	$ukazky = get_posts(
		array(
			'post_type'      => 'ideanet_redizajn',
			'post_status'    => 'any',
			'posts_per_page' => 100,
		)
	);

	foreach ( $ukazky as $ukazka ) {
		$po = (string) get_post_meta( $ukazka->ID, '_ideanet_po', true );

		/* Ukážkový súbor v téme sa pri tej zmene premenoval. */
		$po = str_replace( '/assets/media/web/po-', '/assets/media/web/web-', $po );

		if ( '' !== $po && '' === (string) get_post_meta( $ukazka->ID, '_ideanet_web', true ) ) {
			update_post_meta( $ukazka->ID, '_ideanet_web', $po );
		}

		delete_post_meta( $ukazka->ID, '_ideanet_po' );
		delete_post_meta( $ukazka->ID, '_ideanet_pred' );
	}
}

/**
 * Doplní odkaz na podstránku do horného menu a do menu na mobile.
 *
 * @param WP_Post $stranka Podstránka s ponukou redizajnu.
 */
function ideanet_redizajn_do_menu( $stranka ) {
	$odkaz = get_permalink( $stranka );

	$locations = get_nav_menu_locations();
	$kam       = array(
		'primary' => __( 'Redizajn', 'ideanet' ),
		'mobile'  => __( 'Redizajn webov', 'ideanet' ),
	);

	foreach ( $kam as $location => $label ) {
		if ( empty( $locations[ $location ] ) ) {
			continue;
		}

		$menu_id = (int) $locations[ $location ];
		$polozky = wp_get_nav_menu_items( $menu_id );
		if ( ! is_array( $polozky ) ) {
			continue;
		}

		/* Keď tam už odkaz je — či ako stránka, či ako ručne napísaná
		   adresa —, druhý netreba. */
		foreach ( $polozky as $polozka ) {
			$je_stranka = 'post_type' === $polozka->type && (int) $polozka->object_id === $stranka->ID;
			$je_adresa  = untrailingslashit( $polozka->url ) === untrailingslashit( $odkaz );
			if ( $je_stranka || $je_adresa ) {
				continue 2;
			}
		}

		/* Hneď za cenník — ponuka patrí k cenám, nie na koniec. */
		$kde = count( $polozky ) + 1;
		foreach ( $polozky as $polozka ) {
			if ( false !== strpos( $polozka->url, '#cennik' ) ) {
				$kde = (int) $polozka->menu_order + 1;
				break;
			}
		}

		foreach ( $polozky as $polozka ) {
			if ( (int) $polozka->menu_order >= $kde ) {
				wp_update_post(
					array(
						'ID'         => $polozka->ID,
						'menu_order' => (int) $polozka->menu_order + 1,
					)
				);
			}
		}

		wp_update_nav_menu_item(
			$menu_id,
			0,
			array(
				'menu-item-title'     => $label,
				'menu-item-object'    => 'page',
				'menu-item-object-id' => $stranka->ID,
				'menu-item-type'      => 'post_type',
				'menu-item-status'    => 'publish',
				'menu-item-position'  => $kde,
			)
		);
	}
}
/**
 * Vytvorí menu a priradí ich k umiestneniam.
 */
function ideanet_seed_menus() {
	$sekcie = array(
		'#portfolio'  => 'Portfólio',
		'#sluzby'     => 'Služby',
		'#cennik'     => 'Cenník',
		'#podmienky'  => 'Podmienky',
		'#kontakt'    => 'Kontakt',
	);

	$pata = array(
		'#portfolio' => 'Portfólio',
		'#vizualy'   => 'Vizuály',
		'#cennik'    => 'Cenník',
		'#podmienky' => 'Podmienky',
		'#kontakt'   => 'Kontakt',
	);

	$locations = get_theme_mod( 'nav_menu_locations', array() );

	/* Podstránka s ponukou redizajnu nie je kotva na úvodnej stránke, tak
	   sa pridá ako odkaz na stránku — inak by sa na ňu nedalo nikde
	   kliknúť. V hornom menu je skrátená, nech sa riadok nerozsype.
	   V spodnej lište nie je: tam sú štyri ikony a tlačidlo Viac. */
	$mobil    = $sekcie;
	$redizajn = get_page_by_path( 'redizajn-webov' );

	if ( $redizajn ) {
		$odkaz  = get_permalink( $redizajn );
		$sekcie = ideanet_vloz_za( $sekcie, '#cennik', $odkaz, 'Redizajn' );
		$mobil  = ideanet_vloz_za( $mobil, '#cennik', $odkaz, 'Redizajn webov' );
		$pata   = ideanet_vloz_za( $pata, '#cennik', $odkaz, 'Redizajn webov' );
	}

	$menus = array(
		'primary' => array( 'Hlavné menu', $sekcie ),
		'mobile'  => array( 'Mobilné menu', $mobil ),
		'tabbar'  => array(
			'Spodná lišta',
			array(
				'#portfolio' => 'Portfólio',
				'#vizualy'   => 'Vizuály',
				'#cennik'    => 'Cenník',
				'#kontakt'   => 'Kontakt',
			),
		),
		'footer'  => array(
			'Pätička',
			$pata,
		),
	);

	foreach ( $menus as $location => $def ) {
		list( $name, $items ) = $def;

		if ( wp_get_nav_menu_object( $name ) ) {
			continue;
		}

		$menu_id = wp_create_nav_menu( $name );
		if ( is_wp_error( $menu_id ) ) {
			continue;
		}

		foreach ( $items as $url => $label ) {
			wp_update_nav_menu_item(
				$menu_id,
				0,
				array(
					'menu-item-title'  => $label,
					'menu-item-url'    => 0 === strpos( $url, 'http' ) ? $url : home_url( '/' ) . $url,
					'menu-item-status' => 'publish',
					'menu-item-type'   => 'custom',
				)
			);
		}

		$locations[ $location ] = $menu_id;
	}

	set_theme_mod( 'nav_menu_locations', $locations );
}

/**
 * Založí jednu položku obsahu aj s vlastnými poľami.
 *
 * @param string $type    Typ obsahu.
 * @param string $title   Nadpis.
 * @param string $content Obsah.
 * @param array  $meta    Vlastné polia bez predpony.
 * @param int    $order   Poradie.
 * @param string $excerpt Výpis.
 * @return int|WP_Error
 */
function ideanet_seed_post( $type, $title, $content = '', $meta = array(), $order = 0, $excerpt = '' ) {
	$id = wp_insert_post(
		array(
			'post_type'    => $type,
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_content' => $content,
			'post_excerpt' => $excerpt,
			'menu_order'   => $order,
		),
		true
	);

	if ( is_wp_error( $id ) ) {
		return $id;
	}

	foreach ( $meta as $key => $value ) {
		if ( '' !== $value ) {
			update_post_meta( $id, '_ideanet_' . $key, $value );
		}
	}

	return $id;
}
