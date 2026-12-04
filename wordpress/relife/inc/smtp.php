<?php
/**
 * E-mail cez SMTP (Nastavenia → RELIFE e-mail). Heslo sa ukladá šifrované; testovací e-mail ukáže presnú chybu.
 *
 * Voliteľne v wp-config.php (má prednosť pred databázou): define( 'RELIFE_SMTP_PASS', '…' );
 *
 * @package Relife
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** @return array<string,mixed> */
function relife_smtp_settings(): array {
	$d = array( 'enabled' => 0, 'host' => '', 'port' => 587, 'secure' => 'tls', 'user' => '', 'pass' => '', 'from' => '', 'from_name' => '' );
	$s = get_option( 'relife_smtp', array() );
	$s = is_array( $s ) ? array_merge( $d, $s ) : $d;
	return $s;
}

function relife_smtp_key(): string {
	return substr( hash( 'sha256', wp_salt( 'auth' ), true ), 0, defined( 'SODIUM_CRYPTO_SECRETBOX_KEYBYTES' ) ? SODIUM_CRYPTO_SECRETBOX_KEYBYTES : 32 );
}

function relife_smtp_encrypt( string $plain ): string {
	if ( '' === $plain ) {
		return '';
	}
	if ( ! function_exists( 'sodium_crypto_secretbox' ) ) {
		return 'plain:' . base64_encode( $plain );
	}
	$nonce = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
	return 'sbx:' . base64_encode( $nonce . sodium_crypto_secretbox( $plain, $nonce, relife_smtp_key() ) );
}

function relife_smtp_decrypt( string $stored ): string {
	if ( str_starts_with( $stored, 'plain:' ) ) {
		return (string) base64_decode( substr( $stored, 6 ), true );
	}
	if ( ! str_starts_with( $stored, 'sbx:' ) || ! function_exists( 'sodium_crypto_secretbox_open' ) ) {
		return '';
	}
	$raw = base64_decode( substr( $stored, 4 ), true );
	if ( false === $raw || strlen( $raw ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ) {
		return '';
	}
	$plain = sodium_crypto_secretbox_open( substr( $raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), substr( $raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ), relife_smtp_key() );
	return false === $plain ? '' : $plain;
}

function relife_smtp_password(): string {
	if ( defined( 'RELIFE_SMTP_PASS' ) && '' !== (string) RELIFE_SMTP_PASS ) {
		return (string) RELIFE_SMTP_PASS;
	}
	return relife_smtp_decrypt( (string) relife_smtp_settings()['pass'] );
}

/** Nastaví PHPMailer na SMTP, ak je zapnuté. */
function relife_smtp_init( $mailer ): void {
	$s = relife_smtp_settings();
	if ( empty( $s['enabled'] ) || '' === trim( (string) $s['host'] ) ) {
		return;
	}
	$mailer->isSMTP();
	$mailer->Host        = trim( (string) $s['host'] );
	$mailer->Port        = (int) $s['port'];
	$mailer->SMTPAuth    = '' !== (string) $s['user'];
	$mailer->SMTPSecure  = in_array( $s['secure'], array( 'ssl', 'tls' ), true ) ? (string) $s['secure'] : '';
	$mailer->SMTPAutoTLS = 'tls' === $s['secure'];
	$mailer->Timeout     = 15;
	if ( $mailer->SMTPAuth ) {
		$mailer->Username = (string) $s['user'];
		$mailer->Password = relife_smtp_password();
	}
	if ( is_email( (string) $s['from'] ) ) {
		$mailer->setFrom( (string) $s['from'], '' !== (string) $s['from_name'] ? (string) $s['from_name'] : (string) get_bloginfo( 'name' ), false );
		$mailer->Sender = (string) $s['from']; // obálka správy sa zhoduje s odosielateľom (lepšia doručiteľnosť, SPF).
	}
}
add_action( 'phpmailer_init', 'relife_smtp_init' );

function relife_smtp_menu(): void {
	add_options_page( __( 'RELIFE e-mail (SMTP)', 'relife' ), __( 'RELIFE e-mail (SMTP)', 'relife' ), 'manage_options', 'relife-smtp', 'relife_smtp_page' );
}
add_action( 'admin_menu', 'relife_smtp_menu' );

function relife_smtp_save(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Nemáte oprávnenie.', 'relife' ), 403 );
	}
	check_admin_referer( 'relife_smtp' );
	$old  = relife_smtp_settings();
	$in   = isset( $_POST['smtp'] ) && is_array( $_POST['smtp'] ) ? wp_unslash( $_POST['smtp'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$pass = (string) ( $in['pass'] ?? '' );
	$new  = array(
		'enabled'   => ! empty( $in['enabled'] ) ? 1 : 0,
		'host'      => sanitize_text_field( (string) ( $in['host'] ?? '' ) ),
		'port'      => max( 1, min( 65535, (int) ( $in['port'] ?? 587 ) ) ),
		'secure'    => in_array( $in['secure'] ?? '', array( 'ssl', 'tls', 'none' ), true ) ? (string) $in['secure'] : 'tls',
		'user'      => sanitize_text_field( (string) ( $in['user'] ?? '' ) ),
		'pass'      => '' !== $pass ? relife_smtp_encrypt( $pass ) : (string) $old['pass'],
		'from'      => sanitize_email( (string) ( $in['from'] ?? '' ) ),
		'from_name' => sanitize_text_field( (string) ( $in['from_name'] ?? '' ) ),
	);
	if ( ! empty( $in['clear_pass'] ) ) {
		$new['pass'] = '';
	}
	update_option( 'relife_smtp', $new, false );
	wp_safe_redirect( add_query_arg( array( 'page' => 'relife-smtp', 'saved' => 1 ), admin_url( 'options-general.php' ) ) );
	exit;
}
add_action( 'admin_post_relife_smtp_save', 'relife_smtp_save' );

/** Pošle testovací e-mail a vráti chybu (alebo prázdny reťazec). */
function relife_smtp_send_test( string $to ): string {
	$err = '';
	$cb  = static function ( WP_Error $e ) use ( &$err ): void {
		$err = $e->get_error_message();
	};
	add_action( 'wp_mail_failed', $cb );
	$ok = wp_mail(
		$to,
		sprintf( '[%s] Test e-mailu (SMTP)', get_bloginfo( 'name' ) ),
		"Ak čítate túto správu, odosielanie e-mailov z webu funguje.\n\nOdoslané: " . wp_date( 'j. n. Y H:i:s' ) . "\n"
	);
	remove_action( 'wp_mail_failed', $cb );
	return $ok ? '' : ( '' !== $err ? $err : __( 'Odoslanie zlyhalo (server nevrátil podrobnosti).', 'relife' ) );
}

function relife_smtp_test(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Nemáte oprávnenie.', 'relife' ), 403 );
	}
	check_admin_referer( 'relife_smtp_test' );
	$to  = isset( $_POST['to'] ) ? sanitize_email( wp_unslash( $_POST['to'] ) ) : '';
	$to  = is_email( $to ) ? $to : (string) wp_get_current_user()->user_email;
	$err = relife_smtp_send_test( $to );
	wp_safe_redirect( add_query_arg( array( 'page' => 'relife-smtp', 'test' => '' === $err ? 'ok' : 'err', 'to' => rawurlencode( $to ), 'msg' => rawurlencode( mb_substr( $err, 0, 300 ) ) ), admin_url( 'options-general.php' ) ) );
	exit;
}
add_action( 'admin_post_relife_smtp_test', 'relife_smtp_test' );

function relife_smtp_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$s    = relife_smtp_settings();
	$test = isset( $_GET['test'] ) ? sanitize_key( wp_unslash( $_GET['test'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	?>
	<div class="wrap" style="max-width:820px">
		<h1><?php esc_html_e( 'RELIFE e-mail (SMTP)', 'relife' ); ?></h1>
		<p><?php esc_html_e( 'Cez SMTP chodia všetky e-maily z webu: oznámenia o objednávkach, potvrdenia zákazníkom, formulár Inzercie a návrhy podnikov. Údaje (server, port, používateľa a heslo) vám dá poskytovateľ pošty alebo hosting.', 'relife' ); ?></p>
		<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success"><p><?php esc_html_e( 'Uložené. Overte to testovacím e-mailom nižšie.', 'relife' ); ?></p></div>
		<?php endif; ?>
		<?php if ( 'ok' === $test ) : ?>
			<div class="notice notice-success"><p><?php echo esc_html( sprintf( /* translators: %s e-mail */ __( 'Testovací e-mail bol odoslaný na %s. Skontrolujte schránku aj spam.', 'relife' ), rawurldecode( sanitize_text_field( wp_unslash( $_GET['to'] ?? '' ) ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification ?></p></div>
		<?php elseif ( 'err' === $test ) : ?>
			<div class="notice notice-error"><p><strong><?php esc_html_e( 'Odoslanie zlyhalo:', 'relife' ); ?></strong> <?php echo esc_html( rawurldecode( sanitize_text_field( wp_unslash( $_GET['msg'] ?? '' ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification ?></p></div>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" autocomplete="off">
			<input type="hidden" name="action" value="relife_smtp_save">
			<?php wp_nonce_field( 'relife_smtp' ); ?>
			<table class="form-table" role="presentation"><tbody>
				<tr><th><?php esc_html_e( 'Odosielať cez SMTP', 'relife' ); ?></th><td><label><input type="checkbox" name="smtp[enabled]" value="1" <?php checked( ! empty( $s['enabled'] ) ); ?>> <?php esc_html_e( 'Zapnuté', 'relife' ); ?></label></td></tr>
				<tr><th><label for="smtp-host"><?php esc_html_e( 'SMTP server', 'relife' ); ?></label></th><td><input id="smtp-host" class="regular-text" name="smtp[host]" value="<?php echo esc_attr( (string) $s['host'] ); ?>" placeholder="smtp.example.sk"></td></tr>
				<tr><th><label for="smtp-port"><?php esc_html_e( 'Port a šifrovanie', 'relife' ); ?></label></th><td>
					<input id="smtp-port" type="number" class="small-text" name="smtp[port]" value="<?php echo esc_attr( (string) $s['port'] ); ?>" min="1" max="65535">
					<select name="smtp[secure]" aria-label="<?php esc_attr_e( 'Šifrovanie', 'relife' ); ?>">
						<option value="tls" <?php selected( $s['secure'], 'tls' ); ?>><?php esc_html_e( 'STARTTLS (port 587)', 'relife' ); ?></option>
						<option value="ssl" <?php selected( $s['secure'], 'ssl' ); ?>><?php esc_html_e( 'SSL/TLS (port 465)', 'relife' ); ?></option>
						<option value="none" <?php selected( $s['secure'], 'none' ); ?>><?php esc_html_e( 'Bez šifrovania (port 25, nedoporúčané)', 'relife' ); ?></option>
					</select></td></tr>
				<tr><th><label for="smtp-user"><?php esc_html_e( 'Používateľ', 'relife' ); ?></label></th><td><input id="smtp-user" class="regular-text" name="smtp[user]" value="<?php echo esc_attr( (string) $s['user'] ); ?>" autocomplete="off"></td></tr>
				<tr><th><label for="smtp-pass"><?php esc_html_e( 'Heslo', 'relife' ); ?></label></th><td>
					<input id="smtp-pass" type="password" class="regular-text" name="smtp[pass]" value="" autocomplete="new-password" placeholder="<?php echo '' !== (string) $s['pass'] || defined( 'RELIFE_SMTP_PASS' ) ? '•••••••• (uložené, nechajte prázdne)' : ''; ?>">
					<?php if ( '' !== (string) $s['pass'] ) : ?><br><label><input type="checkbox" name="smtp[clear_pass]" value="1"> <?php esc_html_e( 'Zmazať uložené heslo', 'relife' ); ?></label><?php endif; ?>
					<p class="description"><?php esc_html_e( 'Heslo sa v databáze ukladá šifrované. Môžete ho dať aj do wp-config.php: define( \'RELIFE_SMTP_PASS\', \'…\' );', 'relife' ); ?></p></td></tr>
				<tr><th><label for="smtp-from"><?php esc_html_e( 'Odosielateľ (e-mail)', 'relife' ); ?></label></th><td><input id="smtp-from" type="email" class="regular-text" name="smtp[from]" value="<?php echo esc_attr( (string) $s['from'] ); ?>" placeholder="info@relife.sk">
					<p class="description"><?php esc_html_e( 'Použite adresu z vašej domény, ku ktorej patrí SMTP účet (inak správy skončia v spame). Pre doručiteľnosť majte nastavené SPF a DKIM.', 'relife' ); ?></p></td></tr>
				<tr><th><label for="smtp-fn"><?php esc_html_e( 'Meno odosielateľa', 'relife' ); ?></label></th><td><input id="smtp-fn" class="regular-text" name="smtp[from_name]" value="<?php echo esc_attr( (string) $s['from_name'] ); ?>" placeholder="RELIFE"></td></tr>
			</tbody></table>
			<?php submit_button( __( 'Uložiť nastavenia', 'relife' ) ); ?>
		</form>
		<hr>
		<h2><?php esc_html_e( 'Test odoslania', 'relife' ); ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="relife_smtp_test">
			<?php wp_nonce_field( 'relife_smtp_test' ); ?>
			<p><label for="smtp-to"><?php esc_html_e( 'Poslať testovací e-mail na', 'relife' ); ?></label> <input id="smtp-to" type="email" class="regular-text" name="to" value="<?php echo esc_attr( (string) wp_get_current_user()->user_email ); ?>"> <?php submit_button( __( 'Poslať test', 'relife' ), 'secondary', 'submit', false ); ?></p>
			<p class="description"><?php esc_html_e( 'Ak odoslanie zlyhá, uvidíte presnú chybu servera (zlé heslo, zablokovaný port, nesprávne šifrovanie…).', 'relife' ); ?></p>
		</form>
	</div>
	<?php
}
