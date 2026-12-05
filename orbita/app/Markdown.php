<?php
/**
 * Orbita CMS – bezpečný Markdown (HTML zo vstupu sa nikdy nevypíše, len escapuje).
 * Podporuje: nadpisy, odseky, tučné, kurzíva, odkazy, obrázky, zoznamy, citáty, kód, čiaru, tabuľky.
 */

declare(strict_types=1);

final class Markdown {
	public static function render( string $md ): string {
		$md    = str_replace( array( "\r\n", "\r" ), "\n", $md );
		$lines = explode( "\n", $md );
		$out   = '';
		$i     = 0;
		$n     = count( $lines );
		while ( $i < $n ) {
			$line = $lines[ $i ];
			if ( '' === trim( $line ) ) {
				++$i;
				continue;
			}
			// Blok kódu.
			if ( preg_match( '/^```\s*([A-Za-z0-9_-]*)\s*$/', $line ) ) {
				$code = array();
				++$i;
				while ( $i < $n && ! preg_match( '/^```\s*$/', $lines[ $i ] ) ) {
					$code[] = $lines[ $i ];
					++$i;
				}
				++$i;
				$out .= '<pre><code>' . e( implode( "\n", $code ) ) . "</code></pre>\n";
				continue;
			}
			// Nadpis.
			if ( preg_match( '/^(#{1,6})\s+(.*?)\s*#*\s*$/', $line, $m ) ) {
				$lvl  = min( 6, max( 2, strlen( $m[1] ) ) ); // h1 je len nadpis článku.
				$text = $m[2];
				$out .= '<h' . $lvl . ' id="' . e( slugify( $text ) ) . '">' . self::inline( $text ) . '</h' . $lvl . ">\n";
				++$i;
				continue;
			}
			// Čiara.
			if ( preg_match( '/^(\*\s*){3,}$|^(-\s*){3,}$|^(_\s*){3,}$/', trim( $line ) ) ) {
				$out .= "<hr>\n";
				++$i;
				continue;
			}
			// Citát.
			if ( preg_match( '/^>\s?/', $line ) ) {
				$q = array();
				while ( $i < $n && preg_match( '/^>\s?(.*)$/', $lines[ $i ], $m ) ) {
					$q[] = $m[1];
					++$i;
				}
				$out .= '<blockquote>' . self::render( implode( "\n", $q ) ) . "</blockquote>\n";
				continue;
			}
			// Zoznam.
			if ( preg_match( '/^(\s*)([-*+]|\d+\.)\s+/', $line ) ) {
				$ordered = (bool) preg_match( '/^\s*\d+\./', $line );
				$items   = array();
				while ( $i < $n && preg_match( '/^\s*(?:[-*+]|\d+\.)\s+(.*)$/', $lines[ $i ], $m ) ) {
					$items[] = $m[1];
					++$i;
				}
				$tag  = $ordered ? 'ol' : 'ul';
				$out .= "<$tag>" . implode( '', array_map( static fn( $t ) => '<li>' . self::inline( $t ) . '</li>', $items ) ) . "</$tag>\n";
				continue;
			}
			// Tabuľka.
			if ( str_contains( $line, '|' ) && isset( $lines[ $i + 1 ] ) && preg_match( '/^\s*\|?\s*:?-{2,}:?\s*(\|\s*:?-{2,}:?\s*)*\|?\s*$/', $lines[ $i + 1 ] ) ) {
				$cells = static fn( string $l ): array => array_map( 'trim', explode( '|', trim( trim( $l ), '|' ) ) );
				$head  = $cells( $line );
				$i    += 2;
				$rows  = array();
				while ( $i < $n && str_contains( $lines[ $i ], '|' ) && '' !== trim( $lines[ $i ] ) ) {
					$rows[] = $cells( $lines[ $i ] );
					++$i;
				}
				$out .= '<div class="table-wrap"><table><thead><tr>' . implode( '', array_map( static fn( $c ) => '<th>' . self::inline( $c ) . '</th>', $head ) ) . '</tr></thead><tbody>';
				foreach ( $rows as $r ) {
					$out .= '<tr>' . implode( '', array_map( static fn( $c ) => '<td>' . self::inline( $c ) . '</td>', $r ) ) . '</tr>';
				}
				$out .= "</tbody></table></div>\n";
				continue;
			}
			// Odsek.
			$p = array();
			while ( $i < $n && '' !== trim( $lines[ $i ] ) && ! preg_match( '/^(#{1,6}\s|```|>\s?|(\s*)([-*+]|\d+\.)\s+)/', $lines[ $i ] ) ) {
				$p[] = trim( $lines[ $i ] );
				++$i;
			}
			if ( $p ) {
				$out .= '<p>' . self::inline( implode( ' ', $p ) ) . "</p>\n";
			} else {
				++$i;
			}
		}
		return $out;
	}

	private static function safe_url( string $u, bool $image = false ): string {
		$u = trim( html_entity_decode( $u, ENT_QUOTES, 'UTF-8' ) );
		if ( preg_match( '#^(https?://|/|\#)#i', $u ) || ( ! $image && preg_match( '#^mailto:#i', $u ) ) ) {
			return $u;
		}
		return '';
	}

	public static function inline( string $s ): string {
		$s = e( $s );
		// Kód.
		$codes = array();
		$s     = preg_replace_callback(
			'/`([^`]+)`/',
			static function ( array $m ) use ( &$codes ): string {
				$codes[] = '<code>' . $m[1] . '</code>';
				return "\x01" . ( count( $codes ) - 1 ) . "\x02";
			},
			$s
		) ?? $s;
		// Spätné lomky: \* \_ atď. sa vypíšu ako znak.
		$s = preg_replace_callback( '/\\\\([\\\\`*_\[\]()!#>|+.-])/', static fn( array $m ): string => "\x03" . ord( $m[1] ) . "\x04", $s ) ?? $s;
		// Obrázok.
		$s = preg_replace_callback(
			'/!\[([^\]]*)\]\(([^)\s]+)(?:\s+&quot;([^&]*)&quot;)?\)/',
			static function ( array $m ): string {
				$u = self::safe_url( $m[2], true );
				return '' === $u ? $m[0] : '<img src="' . e( $u ) . '" alt="' . $m[1] . '" loading="lazy" decoding="async">';
			},
			$s
		) ?? $s;
		// Odkaz.
		$s = preg_replace_callback(
			'/\[([^\]]+)\]\(([^)\s]+)\)/',
			static function ( array $m ): string {
				$u = self::safe_url( $m[2] );
				if ( '' === $u ) {
					return $m[1];
				}
				$ext = preg_match( '#^https?://#i', $u ) ? ' rel="noopener noreferrer"' : '';
				return '<a href="' . e( $u ) . '"' . $ext . '>' . $m[1] . '</a>';
			},
			$s
		) ?? $s;
		$s = preg_replace( '/\*\*(.+?)\*\*|__(.+?)__/s', '<strong>$1$2</strong>', $s ) ?? $s;
		$s = preg_replace( '/(?<![*\w])\*(?!\s)(.+?)(?<!\s)\*(?!\*)|(?<![_\w])_(?!\s)(.+?)(?<!\s)_(?![_\w])/s', '<em>$1$2</em>', $s ) ?? $s;
		$s = preg_replace_callback( '/\x03(\d+)\x04/', static fn( array $m ): string => chr( (int) $m[1] ), $s ) ?? $s;
		$s = preg_replace_callback( '/\x01(\d+)\x02/', static fn( array $m ): string => $codes[ (int) $m[1] ] ?? '', $s ) ?? $s;
		return $s;
	}

	/** Čistý text bez značiek (na výťah a SEO). */
	public static function plain( string $md, int $len = 160 ): string {
		$t = strip_tags( self::render( $md ) );
		$t = trim( preg_replace( '/\s+/', ' ', html_entity_decode( $t, ENT_QUOTES, 'UTF-8' ) ) ?? '' );
		return mb_strlen( $t ) > $len ? rtrim( mb_substr( $t, 0, $len - 1 ) ) . '…' : $t;
	}
}
