<?php
/**
 * Objednávka publikácie článku a predplatených balíkov (1 / 3 / 10 článkov) s platbou cez Stripe.
 *
 * Cena sa počíta v kalkulačke podľa výberu; podľa výberu sa otvorí príslušný Stripe odkaz na platbu
 * (Payment Link). Objednávka sa pred presmerovaním uloží v administrácii (Objednávky), vrátane príloh.
 *
 * @package Relife
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ---------- Nastavenia (Objednávky → Cenník a platby) ---------- */

/**
 * @return array<string,mixed>
 */
function relife_ord_defaults(): array {
	return array(
		'prices'         => array( '1' => 190, '3' => 480, '10' => 1400 ),
		'links'          => array( '1' => '', '1r' => '', '3' => '', '3r' => '', '10' => '', '10r' => '' ),
		'surcharge'      => 150,
		'surcharge_mode' => 'per_article',
		'future_price'   => 0,
		'future_from'    => '',
		'valid_text'     => 'Predplatený balík môžete čerpať aj počas budúceho roka.',
		'vat_note'       => 'Ceny sú uvedené v eurách; DPH sa pripočíta podľa platnej legislatívy.',
		'notify'         => '',
		'terms_url'      => '',
	);
}

/**
 * @return array<string,mixed>
 */
function relife_ord_settings(): array {
	$saved = get_option( 'relife_ord', array() );
	$saved = is_array( $saved ) ? $saved : array();
	$d     = relife_ord_defaults();
	$out   = array_merge( $d, $saved );
	// Pozor: array_merge by prečíslovalo číselné kľúče (1, 3, 10), preto zjednotenie operátorom +.
	$out['prices'] = ( is_array( $saved['prices'] ?? null ) ? $saved['prices'] : array() ) + $d['prices'];
	$out['links']  = ( is_array( $saved['links'] ?? null ) ? $saved['links'] : array() ) + $d['links'];
	return $out;
}

/**
 * @return array<int,string> počet článkov => názov
 */
function relife_ord_packages(): array {
	return array(
		1  => __( 'Jeden článok', 'relife' ),
		3  => __( 'Balík 3 články', 'relife' ),
		10 => __( 'Balík 10 článkov', 'relife' ),
	);
}

function relife_ord_valid_link( string $url ): bool {
	return (bool) preg_match( '#^https://(buy|checkout|donate)\.stripe\.com/#i', trim( $url ) );
}

function relife_ord_price( int $pkg, bool $redakcia ): float {
	$s     = relife_ord_settings();
	$base  = (float) ( $s['prices'][ (string) $pkg ] ?? 0 );
	$extra = 0.0;
	if ( $redakcia ) {
		$extra = (float) $s['surcharge'] * ( 'per_article' === $s['surcharge_mode'] ? $pkg : 1 );
	}
	return $base + $extra;
}

function relife_ord_link( int $pkg, bool $redakcia ): string {
	$s   = relife_ord_settings();
	$key = $pkg . ( $redakcia ? 'r' : '' );
	$url = (string) ( $s['links'][ $key ] ?? '' );
	return relife_ord_valid_link( $url ) ? $url : '';
}

function relife_ord_money( float $v ): string {
	return number_format_i18n( $v, floor( $v ) === $v ? 0 : 2 ) . ' €';
}

/* ---------- Typ obsahu Objednávka ---------- */

function relife_ord_statuses(): array {
	return array(
		'cakajuca'  => __( 'Čaká na platbu', 'relife' ),
		'zaplatene' => __( 'Zaplatené', 'relife' ),
		'v_rieseni' => __( 'V riešení', 'relife' ),
		'hotovo'    => __( 'Hotovo', 'relife' ),
		'zrusene'   => __( 'Zrušené', 'relife' ),
	);
}

function relife_ord_register(): void {
	register_post_type(
		'relife_order',
		array(
			'labels'        => array(
				'name'          => __( 'Objednávky', 'relife' ),
				'singular_name' => __( 'Objednávka', 'relife' ),
				'edit_item'     => __( 'Objednávka', 'relife' ),
				'all_items'     => __( 'Všetky objednávky', 'relife' ),
				'not_found'     => __( 'Zatiaľ žiadne objednávky.', 'relife' ),
			),
			'public'        => false,
			'show_ui'       => true,
			'show_in_rest'  => false,
			'menu_icon'     => 'dashicons-cart',
			'menu_position' => 27,
			'supports'      => array( 'title' ),
			'capabilities'  => array( 'create_posts' => 'do_not_allow' ),
			'map_meta_cap'  => true,
		)
	);
}
add_action( 'init', 'relife_ord_register' );

function relife_ord_columns( array $cols ): array {
	return array(
		'cb'        => $cols['cb'] ?? '',
		'title'     => __( 'Objednávka', 'relife' ),
		'rl_pkg'    => __( 'Balík', 'relife' ),
		'rl_total'  => __( 'Cena', 'relife' ),
		'rl_client' => __( 'Zákazník', 'relife' ),
		'rl_status' => __( 'Stav', 'relife' ),
		'rl_left'   => __( 'Zostáva článkov', 'relife' ),
		'date'      => __( 'Dátum', 'relife' ),
	);
}
add_filter( 'manage_relife_order_posts_columns', 'relife_ord_columns' );

function relife_ord_column_content( string $col, int $id ): void {
	$m = static fn( string $k ): string => (string) get_post_meta( $id, '_rl_ord_' . $k, true );
	switch ( $col ) {
		case 'rl_pkg':
			$p = (int) $m( 'pkg' );
			echo esc_html( ( relife_ord_packages()[ $p ] ?? '—' ) . ( '1' === $m( 'redakcia' ) ? ' + ' . __( 'redakcia píše', 'relife' ) : '' ) );
			break;
		case 'rl_total':
			echo esc_html( relife_ord_money( (float) $m( 'total' ) ) );
			break;
		case 'rl_client':
			echo esc_html( $m( 'name' ) ) . '<br><a href="mailto:' . esc_attr( $m( 'email' ) ) . '">' . esc_html( $m( 'email' ) ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
			break;
		case 'rl_status':
			echo esc_html( relife_ord_statuses()[ $m( 'status' ) ] ?? '—' );
			break;
		case 'rl_left':
			echo '' !== $m( 'left' ) ? esc_html( $m( 'left' ) ) : '—';
			break;
	}
}
add_action( 'manage_relife_order_posts_custom_column', 'relife_ord_column_content', 10, 2 );

function relife_ord_metabox(): void {
	add_meta_box(
		'relife_ord_meta',
		__( 'Detail objednávky', 'relife' ),
		static function ( WP_Post $post ): void {
			wp_nonce_field( 'relife_ord_save', 'relife_ord_nonce' );
			$m = static fn( string $k ): string => (string) get_post_meta( $post->ID, '_rl_ord_' . $k, true );
			$p = (int) $m( 'pkg' );
			?>
			<table class="form-table" role="presentation"><tbody>
				<tr><th><?php esc_html_e( 'Balík', 'relife' ); ?></th><td><?php echo esc_html( ( relife_ord_packages()[ $p ] ?? '—' ) . ( '1' === $m( 'redakcia' ) ? ' + ' . __( 'článok píše redakcia (2 kolá revízií)', 'relife' ) : '' ) ); ?></td></tr>
				<tr><th><?php esc_html_e( 'Cena', 'relife' ); ?></th><td><strong><?php echo esc_html( relife_ord_money( (float) $m( 'total' ) ) ); ?></strong></td></tr>
				<tr><th><?php esc_html_e( 'Zákazník', 'relife' ); ?></th><td><?php echo esc_html( $m( 'name' ) ); ?><?php echo '' !== $m( 'company' ) ? ' · ' . esc_html( $m( 'company' ) ) : ''; ?><br><a href="mailto:<?php echo esc_attr( $m( 'email' ) ); ?>"><?php echo esc_html( $m( 'email' ) ); ?></a></td></tr>
				<tr><th><?php esc_html_e( 'Zadanie / poznámka', 'relife' ); ?></th><td><?php echo '' !== $m( 'note' ) ? nl2br( esc_html( $m( 'note' ) ) ) : '—'; // phpcs:ignore WordPress.Security.EscapeOutput ?></td></tr>
				<?php if ( '' !== $m( 'text' ) ) : ?>
					<tr><th><?php esc_html_e( 'Vložený text článku', 'relife' ); ?></th><td><textarea readonly rows="8" class="large-text"><?php echo esc_textarea( $m( 'text' ) ); ?></textarea></td></tr>
				<?php endif; ?>
				<tr><th><?php esc_html_e( 'Príloha (článok)', 'relife' ); ?></th><td>
					<?php
					$f = $m( 'file_url' );
					echo '' !== $f ? '<a href="' . esc_url( $f ) . '" target="_blank" rel="noopener">' . esc_html( $m( 'file_name' ) ) . '</a>' : '—'; // phpcs:ignore WordPress.Security.EscapeOutput
					?>
				</td></tr>
				<tr><th><?php esc_html_e( 'Obrázky', 'relife' ); ?></th><td>
					<?php
					if ( 'send' === $m( 'images' ) ) {
						$imgs = get_post_meta( $post->ID, '_rl_ord_image_urls', true );
						if ( is_array( $imgs ) && $imgs ) {
							foreach ( $imgs as $u ) {
								echo '<a href="' . esc_url( (string) $u ) . '" target="_blank" rel="noopener">' . esc_html( wp_basename( (string) $u ) ) . '</a><br>'; // phpcs:ignore WordPress.Security.EscapeOutput
							}
						} else {
							esc_html_e( 'Zákazník pošle obrázky (zatiaľ nenahral).', 'relife' );
						}
					} else {
						esc_html_e( 'Výber obrázkov nechal na redakcii.', 'relife' );
					}
					?>
				</td></tr>
				<tr><th><label for="rl_ord_status"><?php esc_html_e( 'Stav', 'relife' ); ?></label></th><td>
					<select name="rl_ord_status" id="rl_ord_status">
						<?php foreach ( relife_ord_statuses() as $k => $lbl ) : ?>
							<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $m( 'status' ), $k ); ?>><?php echo esc_html( $lbl ); ?></option>
						<?php endforeach; ?>
					</select>
					<p class="description"><?php esc_html_e( 'Platbu skontrolujte v Stripe (odkaz nesie číslo objednávky ako „client_reference_id“) a stav nastavte ručne.', 'relife' ); ?></p>
				</td></tr>
				<tr><th><label for="rl_ord_left"><?php esc_html_e( 'Zostáva článkov v balíku', 'relife' ); ?></label></th><td>
					<input type="number" min="0" name="rl_ord_left" id="rl_ord_left" value="<?php echo esc_attr( $m( 'left' ) ); ?>" class="small-text">
					<p class="description"><?php esc_html_e( 'Pri čerpaní balíka znižte. Predplatený balík sa dá čerpať aj v budúcom roku.', 'relife' ); ?></p>
				</td></tr>
			</tbody></table>
			<?php
		},
		'relife_order',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'relife_ord_metabox' );

function relife_ord_save( int $post_id ): void {
	if ( ! isset( $_POST['relife_ord_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['relife_ord_nonce'] ) ), 'relife_ord_save' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$st = isset( $_POST['rl_ord_status'] ) ? sanitize_key( wp_unslash( $_POST['rl_ord_status'] ) ) : '';
	if ( isset( relife_ord_statuses()[ $st ] ) ) {
		update_post_meta( $post_id, '_rl_ord_status', $st );
	}
	if ( isset( $_POST['rl_ord_left'] ) && '' !== $_POST['rl_ord_left'] ) {
		update_post_meta( $post_id, '_rl_ord_left', (string) max( 0, (int) $_POST['rl_ord_left'] ) );
	}
}
add_action( 'save_post_relife_order', 'relife_ord_save' );

/* ---------- Stránka objednávky pod Inzerciou ---------- */

function relife_ord_create_page(): void {
	$existing = get_posts( array( 'post_type' => 'page', 'post_status' => 'any', 'posts_per_page' => 1, 'fields' => 'ids', 'meta_key' => '_wp_page_template', 'meta_value' => 'template-order.php' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	if ( $existing ) {
		return;
	}
	$parent = get_posts( array( 'post_type' => 'page', 'post_status' => 'any', 'posts_per_page' => 1, 'fields' => 'ids', 'meta_key' => '_wp_page_template', 'meta_value' => 'template-advertise.php' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	$id     = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => 'Objednať publikáciu článku',
			'post_name'    => 'objednat-clanok',
			'post_parent'  => $parent ? (int) $parent[0] : 0,
			'post_content' => '',
		)
	);
	if ( $id && ! is_wp_error( $id ) ) {
		update_post_meta( (int) $id, '_wp_page_template', 'template-order.php' );
	}
}
add_action( 'after_switch_theme', 'relife_ord_create_page' );

function relife_ord_maybe_create_page(): void {
	if ( get_option( 'relife_ord_page_done' ) || ! current_user_can( 'edit_pages' ) ) {
		return;
	}
	relife_create_adv_page();
	relife_ord_create_page();
	update_option( 'relife_ord_page_done', 1, false );
}
add_action( 'admin_init', 'relife_ord_maybe_create_page' );

function relife_ord_url(): string {
	$pages = get_pages( array( 'meta_key' => '_wp_page_template', 'meta_value' => 'template-order.php', 'number' => 1 ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	return $pages ? (string) get_permalink( $pages[0] ) : '';
}

function relife_ord_enqueue(): void {
	if ( is_page_template( 'template-order.php' ) ) {
		wp_enqueue_script( 'relife-order', RELIFE_URI . '/assets/js/order.js', array(), RELIFE_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
	}
}
add_action( 'wp_enqueue_scripts', 'relife_ord_enqueue' );

/* ---------- Príjem objednávky (REST) ---------- */

function relife_ord_routes(): void {
	register_rest_route(
		'relife/v1',
		'/order',
		array(
			'methods'             => 'POST',
			'callback'            => 'relife_ord_rest_create',
			'permission_callback' => '__return_true',
		)
	);
}
add_action( 'rest_api_init', 'relife_ord_routes' );

/**
 * Uloží jeden nahraný súbor do chráneného priečinka s náhodným názvom; vráti [url, názov] alebo chybu.
 *
 * @param array<string,mixed> $file
 * @param array<int,string>   $exts
 * @return array{0:string,1:string}|WP_Error
 */
function relife_ord_store_file( array $file, array $exts, int $max_bytes, string $sub ) {
	if ( UPLOAD_ERR_OK !== (int) ( $file['error'] ?? UPLOAD_ERR_NO_FILE ) ) {
		return new WP_Error( 'relife_file', __( 'Súbor sa nepodarilo nahrať. Skúste to znova.', 'relife' ), array( 'status' => 400 ) );
	}
	$name = sanitize_file_name( (string) ( $file['name'] ?? '' ) );
	$ext  = strtolower( (string) pathinfo( $name, PATHINFO_EXTENSION ) );
	if ( ! in_array( $ext, $exts, true ) ) {
		/* translators: %s: allowed extensions */
		return new WP_Error( 'relife_file', sprintf( __( 'Nepovolený typ súboru. Povolené: %s.', 'relife' ), implode( ', ', $exts ) ), array( 'status' => 400 ) );
	}
	if ( (int) ( $file['size'] ?? 0 ) > $max_bytes ) {
		/* translators: %d: megabytes */
		return new WP_Error( 'relife_file', sprintf( __( 'Súbor je príliš veľký (max. %d MB).', 'relife' ), (int) round( $max_bytes / MB_IN_BYTES ) ), array( 'status' => 400 ) );
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	$filter = static function ( array $d ) use ( $sub ): array {
		$d['subdir'] = '/relife-orders/' . $sub;
		$d['path']   = $d['basedir'] . $d['subdir'];
		$d['url']    = $d['baseurl'] . $d['subdir'];
		return $d;
	};
	add_filter( 'upload_dir', $filter );
	$r = wp_handle_upload( $file, array( 'test_form' => false, 'test_type' => false ) );
	remove_filter( 'upload_dir', $filter );
	if ( isset( $r['error'] ) ) {
		return new WP_Error( 'relife_file', (string) $r['error'], array( 'status' => 400 ) );
	}
	return array( (string) $r['url'], $name );
}

/**
 * Zabezpečí, aby sa v priečinku s prílohami nedal vypísať obsah.
 */
function relife_ord_protect_dir(): void {
	$up   = wp_upload_dir();
	$base = $up['basedir'] . '/relife-orders';
	if ( ! wp_mkdir_p( $base ) ) {
		return;
	}
	if ( ! file_exists( $base . '/index.php' ) ) {
		file_put_contents( $base . '/index.php', "<?php\n// Ticho je zlato.\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	}
	if ( ! file_exists( $base . '/.htaccess' ) ) {
		file_put_contents( $base . '/.htaccess', "Options -Indexes\n<FilesMatch \"\\.(php|phtml|phar|cgi|pl)$\">\nRequire all denied\n</FilesMatch>\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	}
}

function relife_ord_err( string $msg, int $status = 400 ): WP_Error {
	return new WP_Error( 'relife_order', $msg, array( 'status' => $status ) );
}

/**
 * @return WP_REST_Response|WP_Error
 */
function relife_ord_rest_create( WP_REST_Request $req ) {
	$body  = $req->get_body_params();
	$files = $req->get_file_params();
	$get   = static fn( string $k ): string => isset( $body[ $k ] ) && is_string( $body[ $k ] ) ? wp_unslash( $body[ $k ] ) : '';

	// Ochrana pred robotmi: pasca, minimálny čas vyplnenia, limit na IP.
	if ( '' !== $get( 'website' ) || (int) $get( 'elapsed' ) < 3 ) {
		return relife_ord_err( __( 'Objednávku sa nepodarilo odoslať. Skúste to znova.', 'relife' ) );
	}
	$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$key = 'relife_ord_' . md5( $ip );
	$cnt = (int) get_transient( $key );
	if ( $cnt >= 5 ) {
		return relife_ord_err( __( 'Príliš veľa pokusov. Skúste to o chvíľu.', 'relife' ), 429 );
	}
	set_transient( $key, $cnt + 1, 10 * MINUTE_IN_SECONDS );

	$pkg      = (int) $get( 'package' );
	$redakcia = '1' === $get( 'redakcia' );
	$name     = sanitize_text_field( $get( 'name' ) );
	$email    = sanitize_email( $get( 'email' ) );
	$company  = sanitize_text_field( $get( 'company' ) );
	$note     = sanitize_textarea_field( $get( 'note' ) );
	$text     = sanitize_textarea_field( $get( 'text' ) );
	$images   = 'send' === $get( 'images' ) ? 'send' : 'us';

	if ( ! isset( relife_ord_packages()[ $pkg ] ) ) {
		return relife_ord_err( __( 'Vyberte balík.', 'relife' ) );
	}
	if ( '' === $name || ! is_email( $email ) ) {
		return relife_ord_err( __( 'Vyplňte meno a platný e-mail.', 'relife' ) );
	}
	if ( '1' !== $get( 'consent' ) ) {
		return relife_ord_err( __( 'Potvrďte súhlas so spracovaním údajov.', 'relife' ) );
	}

	$has_file = isset( $files['article'] ) && is_array( $files['article'] ) && UPLOAD_ERR_NO_FILE !== (int) ( $files['article']['error'] ?? UPLOAD_ERR_NO_FILE );
	if ( 1 === $pkg && ! $redakcia && ! $has_file && '' === trim( $text ) ) {
		return relife_ord_err( __( 'Priložte článok (Word alebo textový súbor) alebo vložte jeho text.', 'relife' ) );
	}
	if ( $redakcia && 1 === $pkg && '' === trim( $note ) ) {
		return relife_ord_err( __( 'Napíšte zadanie: o čom má článok byť.', 'relife' ) );
	}

	$total = relife_ord_price( $pkg, $redakcia );
	$id    = wp_insert_post(
		array(
			'post_type'   => 'relife_order',
			'post_status' => 'publish',
			'post_title'  => sprintf( '%s – %s', relife_ord_packages()[ $pkg ] . ( $redakcia ? ' + redakcia' : '' ), $name ),
		)
	);
	if ( ! $id || is_wp_error( $id ) ) {
		return relife_ord_err( __( 'Objednávku sa nepodarilo uložiť.', 'relife' ), 500 );
	}
	$id = (int) $id;
	wp_update_post( array( 'ID' => $id, 'post_title' => sprintf( '#%d · %s', $id, relife_ord_packages()[ $pkg ] . ( $redakcia ? ' + redakcia' : '' ) . ' · ' . $name ) ) );
	$meta = array(
		'pkg'      => (string) $pkg,
		'redakcia' => $redakcia ? '1' : '0',
		'total'    => (string) $total,
		'name'     => $name,
		'email'    => $email,
		'company'  => $company,
		'note'     => $note,
		'text'     => $text,
		'images'   => $images,
		'status'   => 'cakajuca',
		'left'     => (string) $pkg,
	);
	foreach ( $meta as $k => $v ) {
		update_post_meta( $id, '_rl_ord_' . $k, $v );
	}

	// Prílohy.
	relife_ord_protect_dir();
	$sub    = wp_generate_password( 16, false, false );
	$notice = array();
	if ( $has_file ) {
		$r = relife_ord_store_file( $files['article'], array( 'doc', 'docx', 'odt', 'rtf', 'txt', 'md', 'pdf' ), 10 * MB_IN_BYTES, $sub );
		if ( is_wp_error( $r ) ) {
			wp_delete_post( $id, true );
			return $r;
		}
		update_post_meta( $id, '_rl_ord_file_url', $r[0] );
		update_post_meta( $id, '_rl_ord_file_name', $r[1] );
	}
	if ( 'send' === $images && isset( $files['images']['name'] ) && is_array( $files['images']['name'] ) ) {
		$urls = array();
		$n    = min( 8, count( $files['images']['name'] ) );
		for ( $i = 0; $i < $n; $i++ ) {
			if ( UPLOAD_ERR_NO_FILE === (int) $files['images']['error'][ $i ] ) {
				continue;
			}
			$one = array(
				'name'     => $files['images']['name'][ $i ],
				'type'     => $files['images']['type'][ $i ],
				'tmp_name' => $files['images']['tmp_name'][ $i ],
				'error'    => $files['images']['error'][ $i ],
				'size'     => $files['images']['size'][ $i ],
			);
			$r   = relife_ord_store_file( $one, array( 'jpg', 'jpeg', 'png', 'webp', 'gif' ), 8 * MB_IN_BYTES, $sub );
			if ( is_wp_error( $r ) ) {
				$notice[] = $r->get_error_message();
				continue;
			}
			$urls[] = $r[0];
		}
		update_post_meta( $id, '_rl_ord_image_urls', $urls );
	}

	$link     = relife_ord_link( $pkg, $redakcia );
	$redirect = '';
	if ( '' !== $link ) {
		$redirect = add_query_arg( array( 'client_reference_id' => 'RL' . $id, 'prefilled_email' => rawurlencode( $email ) ), $link );
		update_post_meta( $id, '_rl_ord_stripe_url', $link );
	}

	// E-maily.
	$s    = relife_ord_settings();
	$to   = is_email( (string) $s['notify'] ) ? (string) $s['notify'] : (string) get_option( 'admin_email' );
	$edit = admin_url( 'post.php?post=' . $id . '&action=edit' );
	wp_mail(
		$to,
		sprintf( '[RELIFE objednávka] #%d %s – %s', $id, relife_ord_packages()[ $pkg ] . ( $redakcia ? ' + redakcia' : '' ), relife_ord_money( $total ) ),
		sprintf( "Nová objednávka #%d (čaká na platbu cez Stripe)\n\nBalík: %s%s\nCena: %s\nMeno: %s\nFirma: %s\nE-mail: %s\nObrázky: %s\n\nZadanie / poznámka:\n%s\n\nDetail a prílohy: %s\n", $id, relife_ord_packages()[ $pkg ], $redakcia ? ' + článok píše redakcia' : '', relife_ord_money( $total ), $name, $company, $email, 'send' === $images ? 'zákazník pošle' : 'výber nechal na nás', $note, $edit ),
		array( 'Reply-To: ' . $name . ' <' . $email . '>' )
	);
	wp_mail(
		$email,
		sprintf( 'Objednávka #%d na RELIFE: %s', $id, relife_ord_packages()[ $pkg ] ),
		sprintf(
			"Dobrý deň,\n\ndakujeme za objednávku #%d (%s%s, %s).\n%s\n\nOzveme sa vám e-mailom. Ak máte otázku, odpovedzte na túto správu.\n\nRELIFE",
			$id,
			relife_ord_packages()[ $pkg ],
			$redakcia ? ' + článok píše redakcia' : '',
			relife_ord_money( $total ),
			'' !== $redirect ? 'Platbu dokončíte cez zabezpečenú platobnú bránu Stripe.' : 'Platobný odkaz vám pošleme e-mailom.'
		)
	);

	return new WP_REST_Response(
		array(
			'ok'       => true,
			'order'    => $id,
			'total'    => $total,
			'redirect' => $redirect,
			'notice'   => $notice,
		)
	);
}

/* ---------- Administrácia: Objednávky → Cenník a platby ---------- */

function relife_ord_admin_menu(): void {
	add_submenu_page( 'edit.php?post_type=relife_order', __( 'Cenník a platby', 'relife' ), __( 'Cenník a platby', 'relife' ), 'manage_options', 'relife-ord-settings', 'relife_ord_settings_page' );
}
add_action( 'admin_menu', 'relife_ord_admin_menu' );

function relife_ord_settings_save(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Nemáte oprávnenie.', 'relife' ), 403 );
	}
	check_admin_referer( 'relife_ord_settings' );
	$in  = isset( $_POST['ord'] ) && is_array( $_POST['ord'] ) ? wp_unslash( $_POST['ord'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$d   = relife_ord_defaults();
	$out = array();
	foreach ( array( '1', '3', '10' ) as $k ) {
		$out['prices'][ $k ] = max( 0, (float) str_replace( ',', '.', (string) ( $in['prices'][ $k ] ?? $d['prices'][ $k ] ) ) );
	}
	$bad = array();
	foreach ( array_keys( $d['links'] ) as $k ) {
		$u = esc_url_raw( trim( (string) ( $in['links'][ $k ] ?? '' ) ) );
		if ( '' !== $u && ! relife_ord_valid_link( $u ) ) {
			$bad[] = $k;
			$u     = '';
		}
		$out['links'][ $k ] = $u;
	}
	$out['surcharge']      = max( 0, (float) str_replace( ',', '.', (string) ( $in['surcharge'] ?? 150 ) ) );
	$out['surcharge_mode'] = 'once' === ( $in['surcharge_mode'] ?? '' ) ? 'once' : 'per_article';
	$out['future_price']   = max( 0, (float) str_replace( ',', '.', (string) ( $in['future_price'] ?? 0 ) ) );
	$out['future_from']    = sanitize_text_field( (string) ( $in['future_from'] ?? '' ) );
	$out['valid_text']     = sanitize_text_field( (string) ( $in['valid_text'] ?? $d['valid_text'] ) );
	$out['vat_note']       = sanitize_text_field( (string) ( $in['vat_note'] ?? $d['vat_note'] ) );
	$out['notify']         = sanitize_email( (string) ( $in['notify'] ?? '' ) );
	$out['terms_url']      = esc_url_raw( (string) ( $in['terms_url'] ?? '' ) );
	update_option( 'relife_ord', $out, false );
	wp_safe_redirect( add_query_arg( array( 'post_type' => 'relife_order', 'page' => 'relife-ord-settings', 'saved' => 1, 'badlinks' => implode( ',', $bad ) ), admin_url( 'edit.php' ) ) );
	exit;
}
add_action( 'admin_post_relife_ord_settings', 'relife_ord_settings_save' );

function relife_ord_settings_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s    = relife_ord_settings();
	$pk   = relife_ord_packages();
	$url  = relife_ord_url();
	$bad  = isset( $_GET['badlinks'] ) ? array_filter( explode( ',', sanitize_text_field( wp_unslash( $_GET['badlinks'] ) ) ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
	$miss = array();
	foreach ( array( 1, 3, 10 ) as $n ) {
		foreach ( array( false, true ) as $r ) {
			if ( '' === relife_ord_link( $n, $r ) ) {
				$miss[] = $n . ( $r ? 'r' : '' );
			}
		}
	}
	?>
	<style>.rlo{max-width:980px}.rlo table.widefat td,.rlo table.widefat th{vertical-align:middle}.rlo input.rl-url{width:100%}.rlo .card{max-width:980px;margin:16px 0;padding:8px 20px 16px}</style>
	<div class="wrap rlo">
		<h1><?php esc_html_e( 'Objednávky – cenník a platby cez Stripe', 'relife' ); ?></h1>
		<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success"><p><?php esc_html_e( 'Uložené.', 'relife' ); ?></p></div>
		<?php endif; ?>
		<?php if ( $bad ) : ?>
			<div class="notice notice-error"><p><?php esc_html_e( 'Niektoré odkazy neboli uložené: musia začínať https://buy.stripe.com/ (Payment Link zo Stripe).', 'relife' ); ?></p></div>
		<?php endif; ?>
		<?php if ( $miss ) : ?>
			<div class="notice notice-warning"><p><?php esc_html_e( 'Chýbajú Stripe odkazy pre niektoré kombinácie. Objednávka sa pri nich uloží, ale zákazník nebude presmerovaný na platbu (dostane e-mail, že mu pošlete platobný odkaz).', 'relife' ); ?></p></div>
		<?php endif; ?>
		<p><?php esc_html_e( 'Zákazník na stránke Objednať publikáciu vyberie balík, prípadne zaškrtne „článok píše redakcia“. Kalkulačka spočíta cenu a podľa výberu otvorí príslušný Stripe odkaz.', 'relife' ); ?>
			<?php if ( $url ) : ?> <a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Zobraziť stránku ↗', 'relife' ); ?></a><?php endif; ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="relife_ord_settings">
			<?php wp_nonce_field( 'relife_ord_settings' ); ?>
			<div class="card postbox">
				<h2><?php esc_html_e( 'Ceny a Stripe odkazy', 'relife' ); ?></h2>
				<p class="description"><?php esc_html_e( 'V Stripe vytvorte pre každý riadok produkt s rovnakou cenou (Produkty → Payment Links) a vložte jeho odkaz. Šesť odkazov = šesť kombinácií výberu.', 'relife' ); ?></p>
				<table class="widefat striped"><thead><tr>
					<th><?php esc_html_e( 'Balík', 'relife' ); ?></th><th><?php esc_html_e( 'Cena (€)', 'relife' ); ?></th>
					<th><?php esc_html_e( 'Stripe odkaz – článok dodá zákazník', 'relife' ); ?></th>
					<th><?php esc_html_e( 'Stripe odkaz – článok píše redakcia', 'relife' ); ?></th></tr></thead><tbody>
					<?php foreach ( array( 1, 3, 10 ) as $n ) : ?>
						<tr>
							<td><strong><?php echo esc_html( $pk[ $n ] ); ?></strong></td>
							<td><input type="number" step="0.01" min="0" class="small-text" name="ord[prices][<?php echo (int) $n; ?>]" value="<?php echo esc_attr( (string) $s['prices'][ (string) $n ] ); ?>"></td>
							<td><input type="url" class="rl-url" name="ord[links][<?php echo (int) $n; ?>]" value="<?php echo esc_attr( (string) $s['links'][ (string) $n ] ); ?>" placeholder="https://buy.stripe.com/…"></td>
							<td><input type="url" class="rl-url" name="ord[links][<?php echo (int) $n; ?>r]" value="<?php echo esc_attr( (string) $s['links'][ $n . 'r' ] ); ?>" placeholder="https://buy.stripe.com/…"></td>
						</tr>
					<?php endforeach; ?>
				</tbody></table>
			</div>
			<div class="card postbox">
				<h2><?php esc_html_e( 'Priplatok za písanie redakciou', 'relife' ); ?></h2>
				<p>
					<label><?php esc_html_e( 'Priplatok (€)', 'relife' ); ?> <input type="number" step="0.01" min="0" class="small-text" name="ord[surcharge]" value="<?php echo esc_attr( (string) $s['surcharge'] ); ?>"></label>
					&nbsp;
					<select name="ord[surcharge_mode]">
						<option value="per_article" <?php selected( $s['surcharge_mode'], 'per_article' ); ?>><?php esc_html_e( 'za každý článok (v balíku 3 sa násobí tromi)', 'relife' ); ?></option>
						<option value="once" <?php selected( $s['surcharge_mode'], 'once' ); ?>><?php esc_html_e( 'jednorazovo za celú objednávku', 'relife' ); ?></option>
					</select>
				</p>
				<p class="description"><?php esc_html_e( 'Zahŕňa napísanie článku redakciou a dve kolá revízií. Cena v tabuľke vyššie (aj Stripe odkaz) musí zodpovedať základ + priplatok.', 'relife' ); ?></p>
			</div>
			<div class="card postbox">
				<h2><?php esc_html_e( 'Texty na stránke', 'relife' ); ?></h2>
				<p><label><?php esc_html_e( 'Budúca cena jedného článku (€, voliteľné)', 'relife' ); ?> <input type="number" step="0.01" min="0" class="small-text" name="ord[future_price]" value="<?php echo esc_attr( $s['future_price'] ? (string) $s['future_price'] : '' ); ?>"></label>
					&nbsp; <label><?php esc_html_e( 'platí od', 'relife' ); ?> <input type="text" name="ord[future_from]" value="<?php echo esc_attr( (string) $s['future_from'] ); ?>" placeholder="1. 1. 2027"></label></p>
				<p class="description"><?php esc_html_e( 'Ak vyplníte, na stránke sa zobrazí upozornenie, že ceny porastú, a balík si zákazník zafixuje súčasnú cenu.', 'relife' ); ?></p>
				<p><label><?php esc_html_e( 'Platnosť balíka', 'relife' ); ?><br><input type="text" class="large-text" name="ord[valid_text]" value="<?php echo esc_attr( (string) $s['valid_text'] ); ?>"></label></p>
				<p><label><?php esc_html_e( 'Poznámka k cene (DPH)', 'relife' ); ?><br><input type="text" class="large-text" name="ord[vat_note]" value="<?php echo esc_attr( (string) $s['vat_note'] ); ?>"></label></p>
				<p><label><?php esc_html_e( 'Odkaz na obchodné podmienky (voliteľné)', 'relife' ); ?><br><input type="url" class="large-text" name="ord[terms_url]" value="<?php echo esc_attr( (string) $s['terms_url'] ); ?>"></label></p>
				<p><label><?php esc_html_e( 'E-mail pre oznámenie o novej objednávke', 'relife' ); ?><br><input type="email" class="regular-text" name="ord[notify]" value="<?php echo esc_attr( (string) $s['notify'] ); ?>" placeholder="<?php echo esc_attr( (string) get_option( 'admin_email' ) ); ?>"></label></p>
			</div>
			<?php submit_button( __( 'Uložiť', 'relife' ) ); ?>
		</form>
	</div>
	<?php
}
