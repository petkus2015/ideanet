<?php
/**
 * Orbita CMS – anonymná štatistika inštalácií.
 *
 * Inštalácia raz za 24 h odošle na server štatistík (ORBITA_STATS_URL alebo Nastavenia) iba: náhodné ID inštalácie,
 * verziu Orbity, verziu PHP a typ databázy. Žiadna doména, e-mail ani obsah. Dá sa vypnúť v Nastaveniach.
 * Celkový počet inštalácií vidí na prehľade len používateľ s e-mailom uloženým v Nastaveniach (Zobrazovať počet inštalácií).
 */

declare(strict_types=1);

final class Stats {
	public static function url(): string {
		$u = trim( Settings::get( 'stats_url', defined( 'ORBITA_STATS_URL' ) ? ORBITA_STATS_URL : '' ) );
		return preg_match( '#^https?://#i', $u ) ? rtrim( $u, '/' ) : '';
	}

	public static function enabled(): bool {
		return '0' !== Settings::get( 'telemetry', '1' ) && '' !== self::url();
	}

	public static function install_id(): string {
		$id = Settings::get( 'install_id' );
		if ( ! preg_match( '/^[a-f0-9]{32}$/', $id ) ) {
			$id = bin2hex( random_bytes( 16 ) );
			Settings::set( 'install_id', $id );
		}
		return $id;
	}

	private static function request( string $method, string $url, ?string $body, array $headers ): ?string {
		$ctx = stream_context_create(
			array(
				'http' => array(
					'method'        => $method,
					'timeout'       => 2.5,
					'ignore_errors' => true,
					'header'        => implode( "\r\n", $headers ),
					'content'       => $body ?? '',
					'user_agent'    => 'Orbita/' . ORBITA_VERSION,
				),
			)
		);
		$r = @file_get_contents( $url, false, $ctx );
		return false === $r ? null : $r;
	}

	/** Pošle ping najviac raz za 24 h (aj pri chybe, aby nespomaľoval administráciu). */
	public static function ping( bool $force = false ): void {
		if ( ! self::enabled() ) {
			return;
		}
		if ( ! $force && time() - (int) Settings::get( 'stats_last_ping', '0' ) < 86400 ) {
			return;
		}
		Settings::set( 'stats_last_ping', (string) time() );
		self::request(
			'POST',
			self::url() . '/index.php',
			json_encode( array( 'id' => self::install_id(), 'version' => ORBITA_VERSION, 'php' => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION, 'db' => Db::$driver ) ),
			array( 'Content-Type: application/json' )
		);
	}

	public static function is_viewer( array $u ): bool {
		$v = strtolower( trim( Settings::get( 'stats_viewer' ) ) );
		return '' !== $v && strtolower( (string) $u['email'] ) === $v;
	}

	/** Celkový počet inštalácií zo servera štatistík (cache 2 min). Vráti pole alebo array('error'=>…). */
	public static function worldwide(): array {
		$c = json_decode( Settings::get( 'stats_cache', '' ), true );
		if ( is_array( $c ) && time() - (int) ( $c['t'] ?? 0 ) < 120 && isset( $c['data']['total'] ) ) {
			return $c['data'];
		}
		if ( '' === self::url() ) {
			return array( 'error' => 'Server štatistík nie je nastavený (Nastavenia → Štatistika inštalácií).' );
		}
		$raw  = self::request( 'GET', self::url() . '/index.php?action=count', null, array( 'X-Stats-Key: ' . Settings::get( 'stats_key' ) ) );
		$data = is_string( $raw ) ? json_decode( $raw, true ) : null;
		if ( ! is_array( $data ) || ! isset( $data['total'] ) ) {
			return array( 'error' => 'Server štatistík neodpovedá alebo odmietol kľúč.' );
		}
		Settings::set( 'stats_cache', json_encode( array( 't' => time(), 'data' => $data ) ) );
		return $data;
	}
}
