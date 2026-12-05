<?php
/**
 * HTML -> Markdown (podmnožina, ktorú Orbita vykresľuje): nadpisy, odseky, zvýraznenie, odkazy,
 * obrázky, zoznamy, citáty, kód, čiara, tabuľky.
 */

defined( 'ABSPATH' ) || exit;

final class Orbita_Export_Markdown {
	public static function convert( $html ) {
		$html = trim( (string) $html );
		if ( '' === $html ) {
			return '';
		}
		$prev = libxml_use_internal_errors( true );
		$doc  = new DOMDocument();
		$doc->loadHTML( '<?xml encoding="utf-8"?><div id="orbita-root">' . $html . '</div>', LIBXML_NOERROR | LIBXML_NOWARNING );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );
		$root = $doc->getElementById( 'orbita-root' );
		if ( ! $root ) {
			return trim( wp_strip_all_tags( $html ) );
		}
		$md = self::blocks( $root );
		$md = preg_replace( "/\n{3,}/", "\n\n", $md );
		return trim( $md ) . "\n";
	}

	private static function blocks( DOMNode $node ) {
		$out    = '';
		$inline = '';
		$flush  = function () use ( &$out, &$inline ) {
			$t = trim( preg_replace( '/[ \t]+/', ' ', preg_replace( '/ *\n */', "\n", $inline ) ) );
			if ( '' !== $t ) {
				$out .= $t . "\n\n";
			}
			$inline = '';
		};
		foreach ( $node->childNodes as $c ) {
			if ( XML_ELEMENT_NODE === $c->nodeType && self::is_block( $c->nodeName ) ) {
				$flush();
				$out .= self::block( $c );
			} else {
				$inline .= self::inline_node( $c );
			}
		}
		$flush();
		return $out;
	}

	private static function is_block( $n ) {
		return in_array( strtolower( $n ), array( 'p', 'div', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'ul', 'ol', 'blockquote', 'pre', 'hr', 'table', 'figure', 'section', 'article', 'aside', 'details', 'iframe', 'video', 'audio', 'script', 'style', 'noscript' ), true );
	}

	private static function block( DOMElement $e ) {
		$n = strtolower( $e->nodeName );
		switch ( $n ) {
			case 'script':
			case 'style':
			case 'noscript':
				return '';
			case 'p':
				$t = trim( preg_replace( '/[ \t]+/', ' ', preg_replace( '/ *\n */', "\n", self::inline( $e ) ) ) );
				return '' === $t ? '' : $t . "\n\n";
			case 'h1':
			case 'h2':
			case 'h3':
			case 'h4':
			case 'h5':
			case 'h6':
				$lvl = max( 2, (int) substr( $n, 1 ) ); // H1 patrí názvu článku.
				$t   = trim( preg_replace( '/\s+/', ' ', self::inline( $e ) ) );
				return '' === $t ? '' : str_repeat( '#', $lvl ) . ' ' . $t . "\n\n";
			case 'ul':
			case 'ol':
				return self::lst( $e, 0 ) . "\n";
			case 'blockquote':
				$inner = trim( self::blocks( $e ) );
				if ( '' === $inner ) {
					return '';
				}
				return implode( "\n", array_map( function ( $l ) {
					return '' === trim( $l ) ? '>' : '> ' . $l;
				}, explode( "\n", $inner ) ) ) . "\n\n";
			case 'pre':
				$code = $e->textContent;
				$lang = '';
				$ch   = $e->getElementsByTagName( 'code' )->item( 0 );
				if ( $ch && preg_match( '/language-([A-Za-z0-9_-]+)/', (string) $ch->getAttribute( 'class' ), $m ) ) {
					$lang = $m[1];
				}
				return "```" . $lang . "\n" . rtrim( $code, "\n" ) . "\n```\n\n";
			case 'hr':
				return "---\n\n";
			case 'table':
				return self::table( $e );
			case 'figure':
				$img = '';
				$cap = '';
				foreach ( $e->getElementsByTagName( 'img' ) as $im ) {
					$img .= self::img( $im ) . "\n\n";
				}
				foreach ( $e->getElementsByTagName( 'figcaption' ) as $fc ) {
					$cap = trim( self::inline( $fc ) );
				}
				if ( '' === $img ) {
					return self::blocks( $e );
				}
				return $img . ( '' !== $cap ? '*' . $cap . "*\n\n" : '' );
			case 'iframe':
			case 'video':
			case 'audio':
				$src = $e->getAttribute( 'src' );
				if ( '' === $src ) {
					$s = $e->getElementsByTagName( 'source' )->item( 0 );
					$src = $s ? $s->getAttribute( 'src' ) : '';
				}
				return preg_match( '#^https?://#i', $src ) ? '[' . $src . '](' . $src . ")\n\n" : '';
			default: // div, section, article, aside, details.
				return self::blocks( $e );
		}
	}

	private static function lst( DOMElement $l, $depth ) {
		$ordered = 'ol' === strtolower( $l->nodeName );
		$i       = 1;
		$out     = '';
		foreach ( $l->childNodes as $li ) {
			if ( XML_ELEMENT_NODE !== $li->nodeType || 'li' !== strtolower( $li->nodeName ) ) {
				continue;
			}
			$text = '';
			$sub  = '';
			foreach ( $li->childNodes as $c ) {
				if ( XML_ELEMENT_NODE === $c->nodeType && in_array( strtolower( $c->nodeName ), array( 'ul', 'ol' ), true ) ) {
					$sub .= self::lst( $c, $depth + 1 );
				} elseif ( XML_ELEMENT_NODE === $c->nodeType && 'p' === strtolower( $c->nodeName ) ) {
					$text .= self::inline( $c ) . ' ';
				} else {
					$text .= self::inline_node( $c );
				}
			}
			$text = trim( preg_replace( '/\s+/', ' ', $text ) );
			$out .= str_repeat( '  ', $depth ) . ( $ordered ? ( $i++ ) . '. ' : '- ' ) . $text . "\n" . $sub;
		}
		return $out;
	}

	private static function table( DOMElement $t ) {
		$rows = array();
		foreach ( $t->getElementsByTagName( 'tr' ) as $tr ) {
			$cells = array();
			foreach ( $tr->childNodes as $c ) {
				if ( XML_ELEMENT_NODE === $c->nodeType && in_array( strtolower( $c->nodeName ), array( 'td', 'th' ), true ) ) {
					$cells[] = str_replace( '|', '\\|', trim( preg_replace( '/\s+/', ' ', self::inline( $c ) ) ) );
				}
			}
			if ( $cells ) {
				$rows[] = $cells;
			}
		}
		if ( ! $rows ) {
			return '';
		}
		$cols = max( array_map( 'count', $rows ) );
		$fmt  = function ( $r ) use ( $cols ) {
			$r = array_pad( $r, $cols, '' );
			return '| ' . implode( ' | ', $r ) . ' |';
		};
		$out  = $fmt( array_shift( $rows ) ) . "\n| " . implode( ' | ', array_fill( 0, $cols, '---' ) ) . " |\n";
		foreach ( $rows as $r ) {
			$out .= $fmt( $r ) . "\n";
		}
		return $out . "\n";
	}

	private static function inline( DOMNode $n ) {
		$s = '';
		foreach ( $n->childNodes as $c ) {
			$s .= self::inline_node( $c );
		}
		return $s;
	}

	/** Obalí text značkou; medzery z okrajov ostanú mimo značky (Markdown ich nepúšťa dnu). */
	private static function wrap( $t, $mark ) {
		if ( '' === trim( $t ) ) {
			return $t;
		}
		preg_match( '/^(\s*)(.*?)(\s*)$/s', $t, $m );
		return $m[1] . $mark . $m[2] . $mark . $m[3];
	}

	private static function img( DOMElement $e ) {
		$src = $e->getAttribute( 'src' );
		if ( '' === $src ) {
			return '';
		}
		$alt = trim( str_replace( array( '[', ']', "\n" ), ' ', $e->getAttribute( 'alt' ) ) );
		return '![' . $alt . '](' . str_replace( array( ' ', ')' ), array( '%20', '%29' ), $src ) . ')';
	}

	private static function inline_node( DOMNode $c ) {
		if ( XML_TEXT_NODE === $c->nodeType ) {
			return preg_replace( '/([\\\\`*_])/', '\\\\$1', preg_replace( '/\s+/', ' ', $c->nodeValue ) );
		}
		if ( XML_ELEMENT_NODE !== $c->nodeType ) {
			return '';
		}
		$n = strtolower( $c->nodeName );
		switch ( $n ) {
			case 'br':
				return "\n";
			case 'strong':
			case 'b':
				return self::wrap( self::inline( $c ), '**' );
			case 'em':
			case 'i':
				return self::wrap( self::inline( $c ), '*' );
			case 'code':
				return '`' . str_replace( '`', "'", $c->textContent ) . '`';
			case 'a':
				$href = trim( $c->getAttribute( 'href' ) );
				$t    = trim( self::inline( $c ) );
				if ( '' === $t ) {
					return '';
				}
				if ( '' === $href || 0 === strpos( $href, 'javascript:' ) ) {
					return $t;
				}
				return '[' . $t . '](' . str_replace( array( ' ', ')' ), array( '%20', '%29' ), $href ) . ')';
			case 'img':
				return self::img( $c );
			case 'script':
			case 'style':
				return '';
			default:
				if ( self::is_block( $n ) ) {
					return "\n\n" . trim( self::blocks( $c ) ) . "\n\n";
				}
				return self::inline( $c );
		}
	}
}
