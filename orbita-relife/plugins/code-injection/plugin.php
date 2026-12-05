<?php
defined( 'ORBITA_ROOT' ) || exit;

/**
 * Code Injection – správa vlastných úryvkov kódu vkladaných do šablóny.
 * Kód sa vypisuje bez úprav, preto je stránka dostupná len správcom s právom „plugins“.
 */
final class CodeInjection {
	public const LOCS   = array( 'head' => 'Hlavička (<head>)', 'body_open' => 'Hneď za <body>', 'footer' => 'Pätka (pred </body>)' );
	public const SCOPES = array( 'all' => 'Celý web', 'home' => 'Len úvodná stránka', 'post' => 'Len články', 'page' => 'Len stránky', 'category' => 'Len rubriky', 'path' => 'Adresy začínajúce na…' );

	public static function all(): array {
		$d = json_decode( Settings::get( 'ci_snippets', '[]' ), true );
		return is_array( $d ) ? $d : array();
	}

	private static function store( array $list ): void {
		Settings::set( 'ci_snippets', json_encode( array_values( $list ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) );
		Cache::flush();
	}

	private static function matches( array $s, string $path ): bool {
		$p    = '/' . trim( $path, '/' );
		$base = base_path();
		if ( '' !== $base && str_starts_with( $p, $base ) ) {
			$p = '/' . trim( substr( $p, strlen( $base ) ), '/' );
		}
		switch ( $s['scope'] ?? 'all' ) {
			case 'home':
				return '/' === $p;
			case 'category':
				return str_starts_with( $p, '/kategoria/' );
			case 'path':
				$v = '/' . ltrim( (string) ( $s['path'] ?? '' ), '/' );
				return '/' !== $v && str_starts_with( $p, $v );
			case 'post':
			case 'page':
				if ( '/' === $p || str_starts_with( $p, '/kategoria/' ) || str_starts_with( $p, '/admin' ) ) {
					return false;
				}
				$row = Db::one( 'SELECT type FROM posts WHERE slug = ?', array( trim( $p, '/' ) ) );
				return $row && $row['type'] === $s['scope'];
		}
		return true;
	}

	public static function output( string $loc ): string {
		$out = '';
		$path = request_path();
		foreach ( self::all() as $s ) {
			if ( ! empty( $s['on'] ) && ( $s['loc'] ?? '' ) === $loc && self::matches( $s, $path ) ) {
				$out .= "\n<!-- ci:" . preg_replace( '/[^\w .-]/u', '', (string) $s['name'] ) . " -->\n" . $s['code'] . "\n";
			}
		}
		return $out;
	}

	public static function page( array $u ): string {
		Auth::require( 'plugins' );
		$list = self::all();
		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			$do = (string) ( $_POST['do'] ?? '' );
			$id = (string) ( $_POST['id'] ?? '' );
			if ( 'save' === $do ) {
				$row = array(
					'id'    => '' !== $id ? $id : bin2hex( random_bytes( 4 ) ),
					'name'  => mb_substr( trim( (string) ( $_POST['name'] ?? '' ) ) ?: 'Úryvok', 0, 80 ),
					'loc'   => isset( self::LOCS[ $_POST['loc'] ?? '' ] ) ? $_POST['loc'] : 'head',
					'scope' => isset( self::SCOPES[ $_POST['scope'] ?? '' ] ) ? $_POST['scope'] : 'all',
					'path'  => mb_substr( trim( (string) ( $_POST['path'] ?? '' ) ), 0, 190 ),
					'code'  => mb_substr( (string) ( $_POST['code'] ?? '' ), 0, 60000 ),
					'on'    => ! empty( $_POST['on'] ),
				);
				$done = false;
				foreach ( $list as $i => $s ) {
					if ( $s['id'] === $row['id'] ) {
						$list[ $i ] = $row;
						$done = true;
					}
				}
				$done || $list[] = $row;
				self::store( $list );
				Session::flash( 'ok', 'Úryvok „' . $row['name'] . '“ je uložený.' );
			} elseif ( 'toggle' === $do ) {
				foreach ( $list as $i => $s ) {
					if ( $s['id'] === $id ) {
						$list[ $i ]['on'] = empty( $s['on'] );
					}
				}
				self::store( $list );
			} elseif ( 'delete' === $do ) {
				self::store( array_filter( $list, static fn( $s ) => $s['id'] !== $id ) );
				Session::flash( 'ok', 'Úryvok bol odstránený.' );
			}
			redirect( 'admin/p/code-injection' . ( 'save' === $do && ! empty( $_POST['stay'] ) ? '?edit=' . rawurlencode( $row['id'] ) : '' ) );
		}
		$edit = null;
		if ( isset( $_GET['edit'] ) ) {
			foreach ( $list as $s ) {
				if ( $s['id'] === (string) $_GET['edit'] ) {
					$edit = $s;
				}
			}
		}
		return view( 'plugins/code-injection/view', array( 'list' => $list, 'edit' => $edit, 'new' => isset( $_GET['novy'] ), 'csrf' => Csrf::field() ) );
	}
}

Admin::register_page( 'code-injection', 'Code Injection', array( 'CodeInjection', 'page' ) );
Hooks::on( 'head', static fn() => CodeInjection::output( 'head' ) );
Hooks::on( 'footer', static fn() => CodeInjection::output( 'footer' ) );
Hooks::on( 'body_open', static fn() => CodeInjection::output( 'body_open' ) );
