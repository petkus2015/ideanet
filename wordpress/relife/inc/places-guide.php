<?php
/**
 * Kam na jedlo: metodika hodnotenia, stavy podnikov, autor sprievodcu, štruktúrované dáta a formulár na návrhy.
 *
 * @package Relife
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- Kritériá a váhy (jediný zdroj pravdy pre výpočet aj text na stránke) ---------- */

/**
 * @return array<string, array{0:string,1:int}> kľúč => [názov, váha v %]
 */
function relife_places_criteria(): array {
	return (array) apply_filters(
		'relife_places_criteria',
		array(
			'food'        => array( __( 'Jedlo a chuť', 'relife' ), 40 ),
			'ingredients' => array( __( 'Suroviny a stálosť kvality', 'relife' ), 20 ),
			'service'     => array( __( 'Obsluha', 'relife' ), 15 ),
			'ambience'    => array( __( 'Prostredie a čistota', 'relife' ), 10 ),
			'value'       => array( __( 'Cena za hodnotu', 'relife' ), 15 ),
		)
	);
}

/**
 * Vážený priemer, ak sú vyplnené všetky kritériá; inak null.
 *
 * @param array<string, string|float|int> $scores
 */
function relife_places_overall( array $scores ): ?float {
	$sum = 0.0;
	$w   = 0;
	foreach ( relife_places_criteria() as $k => $c ) {
		if ( ! isset( $scores[ $k ] ) || '' === (string) $scores[ $k ] ) {
			return null;
		}
		$sum += max( 0.0, min( 5.0, (float) $scores[ $k ] ) ) * $c[1];
		$w   += $c[1];
	}
	return $w > 0 ? round( $sum / $w, 1 ) : null;
}

/**
 * @return array<string,string>
 */
function relife_places_status_labels(): array {
	return array(
		'verified' => __( 'Overené redakciou', 'relife' ),
		'reader'   => __( 'Odporúčané čitateľmi', 'relife' ),
		'new'      => __( 'Nové', 'relife' ),
	);
}

function relife_place_status( int $post_id ): string {
	$s = (string) get_post_meta( $post_id, '_rl_place_status', true );
	if ( isset( relife_places_status_labels()[ $s ] ) ) {
		return $s;
	}
	return '' !== (string) get_post_meta( $post_id, '_rl_place_rating', true ) ? 'verified' : 'reader';
}

/* ---------- Nastavenia sprievodcu (autor, pravidlá) ---------- */

/**
 * @return array<string,mixed>
 */
function relife_places_guide(): array {
	$d = array(
		'intro'         => 'Každý podnik hodnotíme podľa rovnakých kritérií. Hviezdičky dostane len miesto, ktoré sme osobne navštívili. Ostatné ukazujeme ako odporúčania čitateľov, kým ich neoverí redakcia.',
		'author_name'   => 'Redakcia RELIFE',
		'author_role'   => '',
		'author_bio'    => 'Hodnotenia pripravuje redakcia RELIFE podľa metodiky na tejto stránke.',
		'author_img'    => '',
		'policy_url'    => '',
		'min_visits'    => 2,
		'recheck'       => 12,
		'suggest_to'    => '',
	);
	$saved = get_option( 'relife_places_guide', array() );
	return is_array( $saved ) ? array_merge( $d, array_filter( $saved, static fn( $v ): bool => '' !== $v && null !== $v ) ) : $d;
}

/* ---------- Metabox: hodnotenie redakcie ---------- */

function relife_places_review_metabox(): void {
	add_meta_box(
		'relife_place_review',
		__( 'Hodnotenie redakcie (metodika)', 'relife' ),
		static function ( WP_Post $post ): void {
			wp_nonce_field( 'relife_place_review', 'relife_place_review_nonce' );
			$m      = static fn( string $k ): string => (string) get_post_meta( $post->ID, '_rl_place_' . $k, true );
			$scores = get_post_meta( $post->ID, '_rl_place_scores', true );
			$scores = is_array( $scores ) ? $scores : array();
			$all    = relife_places_overall( $scores );
			?>
			<p class="description"><?php esc_html_e( 'Päť kritérií (0 – 5, krok 0,5). Keď sú vyplnené všetky, celkové hodnotenie sa vypočíta samo podľa váh a prepíše pole Hodnotenie vyššie.', 'relife' ); ?></p>
			<table class="form-table" role="presentation"><tbody>
				<?php foreach ( relife_places_criteria() as $k => $c ) : ?>
					<tr><th><label for="rl_sc_<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $c[0] ); ?> <small>(<?php echo (int) $c[1]; ?> %)</small></label></th>
						<td><input type="number" id="rl_sc_<?php echo esc_attr( $k ); ?>" name="rl_scores[<?php echo esc_attr( $k ); ?>]" min="0" max="5" step="0.5" class="small-text" value="<?php echo esc_attr( (string) ( $scores[ $k ] ?? '' ) ); ?>"></td></tr>
				<?php endforeach; ?>
				<tr><th><?php esc_html_e( 'Celkové (vypočítané)', 'relife' ); ?></th><td><strong><?php echo null !== $all ? esc_html( number_format_i18n( $all, 1 ) . ' / 5' ) : '—'; ?></strong></td></tr>
				<tr><th><label for="rl_place_status"><?php esc_html_e( 'Stav', 'relife' ); ?></label></th><td>
					<select name="rl_place_status" id="rl_place_status">
						<option value=""><?php esc_html_e( 'Automaticky (s hodnotením = overené)', 'relife' ); ?></option>
						<?php foreach ( relife_places_status_labels() as $k => $lbl ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $m( 'status' ), $k ); ?>><?php echo esc_html( $lbl ); ?></option>
						<?php endforeach; ?>
					</select></td></tr>
				<tr><th><label for="rl_place_visit"><?php esc_html_e( 'Posledná návšteva', 'relife' ); ?></label></th><td><input type="month" id="rl_place_visit" name="rl_place_visit" value="<?php echo esc_attr( $m( 'visit' ) ); ?>"></td></tr>
				<tr><th><label for="rl_place_visits"><?php esc_html_e( 'Počet návštev', 'relife' ); ?></label></th><td><input type="number" id="rl_place_visits" name="rl_place_visits" min="0" max="99" class="small-text" value="<?php echo esc_attr( $m( 'visits' ) ); ?>"></td></tr>
				<tr><th><label for="rl_place_tip"><?php esc_html_e( 'Čo si dať', 'relife' ); ?></label></th><td><input type="text" id="rl_place_tip" name="rl_place_tip" class="large-text" maxlength="140" value="<?php echo esc_attr( $m( 'tip' ) ); ?>" placeholder="<?php esc_attr_e( 'napr. pečená kačka s knedľou', 'relife' ); ?>"></td></tr>
			</tbody></table>
			<?php
		},
		'relife_place',
		'normal',
		'default'
	);
}
add_action( 'add_meta_boxes', 'relife_places_review_metabox' );

function relife_places_review_save( int $post_id ): void {
	if ( ! isset( $_POST['relife_place_review_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['relife_place_review_nonce'] ) ), 'relife_place_review' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$in     = isset( $_POST['rl_scores'] ) && is_array( $_POST['rl_scores'] ) ? wp_unslash( $_POST['rl_scores'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$scores = array();
	foreach ( array_keys( relife_places_criteria() ) as $k ) {
		$v = isset( $in[ $k ] ) ? trim( (string) $in[ $k ] ) : '';
		if ( '' !== $v ) {
			$scores[ $k ] = (string) ( round( max( 0, min( 5, (float) str_replace( ',', '.', $v ) ) ) * 2 ) / 2 );
		}
	}
	if ( $scores ) {
		update_post_meta( $post_id, '_rl_place_scores', $scores );
	} else {
		delete_post_meta( $post_id, '_rl_place_scores' );
	}
	$overall = relife_places_overall( $scores );
	if ( null !== $overall ) {
		update_post_meta( $post_id, '_rl_place_rating', (string) $overall );
	}
	$st = isset( $_POST['rl_place_status'] ) ? sanitize_key( wp_unslash( $_POST['rl_place_status'] ) ) : '';
	if ( isset( relife_places_status_labels()[ $st ] ) ) {
		update_post_meta( $post_id, '_rl_place_status', $st );
	} else {
		delete_post_meta( $post_id, '_rl_place_status' );
	}
	$visit = isset( $_POST['rl_place_visit'] ) ? sanitize_text_field( wp_unslash( $_POST['rl_place_visit'] ) ) : '';
	if ( preg_match( '/^\d{4}-\d{2}$/', $visit ) ) {
		update_post_meta( $post_id, '_rl_place_visit', $visit );
	} else {
		delete_post_meta( $post_id, '_rl_place_visit' );
	}
	$visits = isset( $_POST['rl_place_visits'] ) ? trim( (string) wp_unslash( $_POST['rl_place_visits'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( '' !== $visits ) {
		update_post_meta( $post_id, '_rl_place_visits', (string) max( 0, min( 99, (int) $visits ) ) );
	} else {
		delete_post_meta( $post_id, '_rl_place_visits' );
	}
	$tip = isset( $_POST['rl_place_tip'] ) ? sanitize_text_field( wp_unslash( $_POST['rl_place_tip'] ) ) : '';
	if ( '' !== $tip ) {
		update_post_meta( $post_id, '_rl_place_tip', mb_substr( $tip, 0, 140 ) );
	} else {
		delete_post_meta( $post_id, '_rl_place_tip' );
	}
}
add_action( 'save_post_relife_place', 'relife_places_review_save', 20 );

/** Údaje o hodnotení pre šablónu. @return array<string,mixed> */
function relife_places_review_data( int $post_id ): array {
	$scores = get_post_meta( $post_id, '_rl_place_scores', true );
	return array(
		'status' => relife_place_status( $post_id ),
		'scores' => is_array( $scores ) ? $scores : array(),
		'visit'  => (string) get_post_meta( $post_id, '_rl_place_visit', true ),
		'visits' => (int) get_post_meta( $post_id, '_rl_place_visits', true ),
		'tip'    => (string) get_post_meta( $post_id, '_rl_place_tip', true ),
	);
}

/** „11/2026“ z „2026-11“. */
function relife_places_visit_label( string $ym ): string {
	return preg_match( '/^(\d{4})-(\d{2})$/', $ym, $m ) ? $m[2] . '/' . $m[1] : '';
}

/* ---------- Administrácia: karta Metodika a autor (na obrazovke Mestá a zoznamy) ---------- */

function relife_places_guide_card(): void {
	$g = relife_places_guide();
	?>
	<div class="rlc-card">
		<h2><?php esc_html_e( 'Metodika a autor sprievodcu', 'relife' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Zobrazí sa na stránke Kam na jedlo v bloku „Ako hodnotíme“ a „Kto hodnotí“. Kritériá a váhy sú v téme (päť kritérií), pri podniku sa vyplnia v poli „Hodnotenie redakcie“.', 'relife' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="relife_places_guide">
			<?php wp_nonce_field( 'relife_places_guide' ); ?>
			<p><label><strong><?php esc_html_e( 'Úvodný text metodiky', 'relife' ); ?></strong><br><textarea name="guide[intro]" rows="3" class="large-text"><?php echo esc_textarea( (string) $g['intro'] ); ?></textarea></label></p>
			<div class="rlc-row">
				<div><label><?php esc_html_e( 'Minimum návštev pred hodnotením', 'relife' ); ?></label><input type="number" min="1" max="9" class="small-text" name="guide[min_visits]" value="<?php echo (int) $g['min_visits']; ?>"></div>
				<div><label><?php esc_html_e( 'Preverenie najneskôr po (mesiacoch)', 'relife' ); ?></label><input type="number" min="1" max="60" class="small-text" name="guide[recheck]" value="<?php echo (int) $g['recheck']; ?>"></div>
			</div>
			<div class="rlc-row">
				<div><label><?php esc_html_e( 'Autor / tím (meno)', 'relife' ); ?></label><input type="text" class="regular-text" name="guide[author_name]" value="<?php echo esc_attr( (string) $g['author_name'] ); ?>"></div>
				<div><label><?php esc_html_e( 'Funkcia / skúsenosť (voliteľné)', 'relife' ); ?></label><input type="text" class="regular-text" name="guide[author_role]" value="<?php echo esc_attr( (string) $g['author_role'] ); ?>"></div>
			</div>
			<p><label><strong><?php esc_html_e( 'Krátky popis autora (len pravdivé údaje)', 'relife' ); ?></strong><br><textarea name="guide[author_bio]" rows="3" class="large-text"><?php echo esc_textarea( (string) $g['author_bio'] ); ?></textarea></label></p>
			<div class="rlc-row">
				<div class="grow"><label><?php esc_html_e( 'Fotka autora (adresa obrázka z Médií)', 'relife' ); ?></label><input type="url" name="guide[author_img]" value="<?php echo esc_attr( (string) $g['author_img'] ); ?>" placeholder="https://…"></div>
				<div class="grow"><label><?php esc_html_e( 'Odkaz na redakčnú politiku (voliteľné)', 'relife' ); ?></label><input type="url" name="guide[policy_url]" value="<?php echo esc_attr( (string) $g['policy_url'] ); ?>" placeholder="https://…"></div>
			</div>
			<p><label><strong><?php esc_html_e( 'E-mail pre návrhy podnikov a opravy', 'relife' ); ?></strong><br><input type="email" class="regular-text" name="guide[suggest_to]" value="<?php echo esc_attr( (string) $g['suggest_to'] ); ?>" placeholder="<?php echo esc_attr( (string) get_option( 'admin_email' ) ); ?>"></label></p>
			<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Uložiť metodiku a autora', 'relife' ); ?></button></p>
		</form>
	</div>
	<?php
}

function relife_places_guide_save(): void {
	if ( ! current_user_can( 'edit_pages' ) ) {
		wp_die( esc_html__( 'Nemáte oprávnenie.', 'relife' ), 403 );
	}
	check_admin_referer( 'relife_places_guide' );
	$in  = isset( $_POST['guide'] ) && is_array( $_POST['guide'] ) ? wp_unslash( $_POST['guide'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$out = array(
		'intro'       => sanitize_textarea_field( (string) ( $in['intro'] ?? '' ) ),
		'author_name' => sanitize_text_field( (string) ( $in['author_name'] ?? '' ) ),
		'author_role' => sanitize_text_field( (string) ( $in['author_role'] ?? '' ) ),
		'author_bio'  => sanitize_textarea_field( (string) ( $in['author_bio'] ?? '' ) ),
		'author_img'  => esc_url_raw( (string) ( $in['author_img'] ?? '' ) ),
		'policy_url'  => esc_url_raw( (string) ( $in['policy_url'] ?? '' ) ),
		'min_visits'  => max( 1, min( 9, (int) ( $in['min_visits'] ?? 2 ) ) ),
		'recheck'     => max( 1, min( 60, (int) ( $in['recheck'] ?? 12 ) ) ),
		'suggest_to'  => sanitize_email( (string) ( $in['suggest_to'] ?? '' ) ),
	);
	update_option( 'relife_places_guide', $out, false );
	wp_safe_redirect( add_query_arg( array( 'guide_saved' => 1 ), relife_places_hub_url() ) );
	exit;
}
add_action( 'admin_post_relife_places_guide', 'relife_places_guide_save' );

function relife_places_guide_notice(): void {
	if ( isset( $_GET['page'], $_GET['guide_saved'] ) && 'relife-places-cities' === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification
		echo '<div class="notice notice-success"><p>' . esc_html__( 'Metodika a autor sú uložené.', 'relife' ) . '</p></div>';
	}
}
add_action( 'admin_notices', 'relife_places_guide_notice' );

/* ---------- Formulár „Navrhni podnik alebo oprav údaj“ ---------- */

function relife_places_suggest_handle(): void {
	$back = wp_get_referer() ?: home_url( '/' );
	$back = remove_query_arg( 'navrh', $back );
	$ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$key  = 'relife_sug_' . md5( $ip );
	$name = isset( $_POST['place'] ) ? sanitize_text_field( wp_unslash( $_POST['place'] ) ) : '';
	if ( ! empty( $_POST['website'] ) || '' === $name || get_transient( $key ) ) {
		wp_safe_redirect( add_query_arg( 'navrh', 'err', $back ) . '#navrh' );
		exit;
	}
	set_transient( $key, 1, MINUTE_IN_SECONDS );
	$city  = isset( $_POST['city'] ) ? sanitize_text_field( wp_unslash( $_POST['city'] ) ) : '';
	$note  = isset( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) : '';
	$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$g     = relife_places_guide();
	$to    = is_email( (string) $g['suggest_to'] ) ? (string) $g['suggest_to'] : (string) get_option( 'admin_email' );
	$ok    = wp_mail(
		$to,
		sprintf( '[RELIFE Kam na jedlo] Návrh: %s (%s)', $name, $city ),
		sprintf( "Podnik: %s\nMesto: %s\nE-mail: %s\n\n%s", $name, $city, $email, $note ),
		is_email( $email ) ? array( 'Reply-To: ' . $email ) : array()
	);
	wp_safe_redirect( add_query_arg( 'navrh', $ok ? 'ok' : 'err', $back ) . '#navrh' );
	exit;
}
add_action( 'admin_post_nopriv_relife_place_suggest', 'relife_places_suggest_handle' );
add_action( 'admin_post_relife_place_suggest', 'relife_places_suggest_handle' );

/* ---------- Štruktúrované dáta (schema.org) ---------- */

function relife_places_jsonld(): void {
	if ( ! is_page_template( 'template-places.php' ) ) {
		return;
	}
	$city  = relife_places_current_city();
	$items = array();
	$pos   = 0;
	foreach ( relife_places_data( $city instanceof WP_Term ? $city->slug : '' ) as $pl ) {
		$rev  = relife_places_review_data( (int) $pl['id'] );
		$rest = array(
			'@type'   => 'Restaurant',
			'name'    => $pl['name'],
			'address' => '' !== $pl['address'] ? $pl['address'] : ( $city instanceof WP_Term ? $city->name : '' ),
		);
		$cuisines = array_map( static fn( $t ): string => $t->name, $pl['cats'] );
		if ( $cuisines ) {
			$rest['servesCuisine'] = $cuisines;
		}
		if ( '' !== $pl['url'] ) {
			$rest['hasMap'] = $pl['url'];
		}
		if ( 'verified' === $rev['status'] && '' !== $pl['rating'] && (float) $pl['rating'] > 0 ) {
			$review = array(
				'@type'        => 'Review',
				'author'       => array( '@type' => 'Organization', 'name' => 'RELIFE' ),
				'reviewRating' => array( '@type' => 'Rating', 'ratingValue' => (float) $pl['rating'], 'bestRating' => 5, 'worstRating' => 0 ),
			);
			if ( '' !== $rev['visit'] ) {
				$review['datePublished'] = $rev['visit'];
			}
			$rest['review'] = $review;
		}
		$items[] = array( '@type' => 'ListItem', 'position' => ++$pos, 'item' => $rest );
	}
	if ( ! $items ) {
		return;
	}
	$data = array(
		'@context'        => 'https://schema.org',
		'@type'           => 'ItemList',
		'name'            => 'Kam na jedlo' . ( $city instanceof WP_Term ? ' – ' . $city->name : '' ),
		'itemListElement' => $items,
	);
	echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput
}
add_action( 'wp_head', 'relife_places_jsonld', 20 );
