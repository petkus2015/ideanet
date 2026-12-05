<?php
/**
 * Orbita CMS – verejná časť webu: úvod, články, stránky, kategórie, hľadanie, RSS, sitemap, robots, cache.
 */

declare(strict_types=1);

final class Front {
	private const CACHE_TTL = 1800;

	/** Vlastné adresy pridané pluginmi/témou: array( regex, callable ). Callback vráti stavový kód (int) alebo null. */
	private static array $routes = array();

	/** Zaregistruje adresu, napr. add_route( '#^/inzercia$#', fn( array $m ): int => Front::custom( 'Inzercia', $html ) ). */
	public static function add_route( string $regex, callable $cb ): void {
		self::$routes[] = array( $regex, $cb );
	}

	/** Vykreslí vlastný HTML obsah v rozložení aktívnej témy (stránky pluginov). */
	public static function custom( string $title, string $html, array $meta = array() ): int {
		self::page( 'raw', array( 'html' => $html ), array_merge( array( 'title' => $title . ' – ' . Settings::get( 'site_name', 'Orbita' ) ), $meta ) );
		return 200;
	}

	public static function dispatch( string $path ): void {
		$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
		$cache  = 'GET' === $method && empty( $_COOKIE['orbita_s'] ) && Cache::enabled() && ! Cache::excluded( $path );
		$key    = (string) ( $_SERVER['REQUEST_URI'] ?? '/' );
		$file   = Cache::file( $key );
		if ( $cache && is_file( $file ) && ( time() - filemtime( $file ) ) < (int) Cache::rules()['ttl'] ) {
			header( 'Content-Type: ' . ( file_get_contents( $file, false, null, 0, 5 ) === '<?xml' ? 'application/xml' : 'text/html' ) . '; charset=utf-8' );
			header( 'X-Orbita-Cache: HIT' );
			if ( (int) Cache::rules()['browser'] > 0 ) {
				header( 'Cache-Control: public, max-age=' . (int) Cache::rules()['browser'] );
			}
			send_security_headers();
			readfile( $file );
			return;
		}

		Db::init();
		Plugins::load_enabled();
		Theme::boot();
		send_security_headers();
		ob_start();
		$code = self::route( $path );
		$out  = (string) ob_get_clean();
		http_response_code( $code );
		header( 'X-Orbita-Cache: ' . ( $cache ? 'MISS' : 'BYPASS' ) );
		echo $out;
		if ( $cache && 200 === $code && 'GET' === $method && ! str_starts_with( $path, '/hladat' ) ) {
			@mkdir( Cache::dir(), 0755, true );
			@file_put_contents( $file, Cache::rules()['minify'] ? Cache::minify( $out ) : $out, LOCK_EX );
		}
	}

	private static function route( string $path ): int {
		header( 'Content-Type: text/html; charset=utf-8' );
		if ( '/' === $path ) {
			return self::home();
		}
		if ( '/rss.xml' === $path ) {
			return self::rss();
		}
		if ( '/sitemap.xml' === $path ) {
			return self::sitemap();
		}
		if ( '/robots.txt' === $path ) {
			header( 'Content-Type: text/plain; charset=utf-8' );
			echo "User-agent: *\nDisallow: /admin\nDisallow: /storage/\nSitemap: " . abs_url( 'sitemap.xml' ) . "\n";
			return 200;
		}
		if ( '/hladat' === $path ) {
			return self::search();
		}
		foreach ( self::$routes as [ $re, $cb ] ) {
			if ( preg_match( $re, $path, $rm ) ) {
				$code = $cb( $rm );
				if ( is_int( $code ) ) {
					return $code;
				}
			}
		}
		if ( preg_match( '#^/kategoria/([a-z0-9-]+)$#', $path, $m ) ) {
			return self::category( $m[1] );
		}
		if ( preg_match( '#^/([a-z0-9-]+)$#', $path, $m ) ) {
			$p = Posts::by_slug( $m[1] );
			if ( $p ) {
				return self::single( $p );
			}
		}
		return self::not_found();
	}

	private static function page( string $tpl, array $vars, array $meta = array() ): void {
		$site = Settings::get( 'site_name', 'Orbita' );
		$meta = array_merge(
			array(
				'title'     => $site,
				'desc'      => Settings::get( 'tagline' ),
				'canonical' => abs_url( request_path() ),
				'type'      => 'website',
				'image'     => '',
				'jsonld'    => '',
			),
			$meta
		);
		$content = view( Theme::tpl( $tpl ), $vars + array( 'site' => $site ) );
		echo view(
			Theme::tpl( 'layout' ),
			array(
				'content' => $content,
				'meta'    => $meta,
				'site'    => $site,
				'pages'   => Posts::pages(),
				'cats'    => array_values( array_filter( Categories::all(), static fn( $c ) => (int) $c['n'] > 0 ) ),
				'body_open' => Hooks::output( 'body_open' ),
				'head'    => Hooks::output( 'head' ) . Settings::get( 'head_code' ),
				'footer'  => Hooks::output( 'footer' ) . Settings::get( 'footer_code' ),
			)
		);
	}

	private static function per_page(): int {
		return max( 1, min( 50, (int) Settings::get( 'per_page', '10' ) ) );
	}

	private static function home(): int {
		$pg = max( 1, (int) ( $_GET['strana'] ?? 1 ) );
		$pp = self::per_page();
		self::page(
			'home',
			array(
				'posts' => Posts::published( $pp, ( $pg - 1 ) * $pp ),
				'pg'    => $pg,
				'pages' => (int) ceil( Posts::count_published() / $pp ),
				'base'  => url( '' ),
			),
			array( 'canonical' => abs_url( '' ) . ( $pg > 1 ? '?strana=' . $pg : '' ) )
		);
		return 200;
	}

	private static function category( string $slug ): int {
		$c = Categories::by_slug( $slug );
		if ( ! $c ) {
			return self::not_found();
		}
		$pg = max( 1, (int) ( $_GET['strana'] ?? 1 ) );
		$pp = self::per_page();
		self::page(
			'home',
			array(
				'posts'   => Posts::published( $pp, ( $pg - 1 ) * $pp, (int) $c['id'] ),
				'pg'      => $pg,
				'pages'   => (int) ceil( Posts::count_published( (int) $c['id'] ) / $pp ),
				'base'    => url( 'kategoria/' . $slug ),
				'heading' => $c['name'],
			),
			array( 'title' => $c['name'] . ' – ' . Settings::get( 'site_name' ), 'desc' => $c['description'] ?: 'Články v kategórii ' . $c['name'] )
		);
		return 200;
	}

	private static function search(): int {
		$q = trim( mb_substr( (string) ( $_GET['q'] ?? '' ), 0, 80 ) );
		self::page(
			'home',
			array(
				'posts'   => '' === $q ? array() : Posts::published( 20, 0, null, $q ),
				'pg'      => 1,
				'pages'   => 1,
				'base'    => url( 'hladat' ),
				'heading' => '' === $q ? 'Hľadať' : 'Výsledky pre „' . $q . '“',
				'search'  => $q,
			),
			array( 'title' => 'Hľadať – ' . Settings::get( 'site_name' ) )
		);
		return 200;
	}

	private static function single( array $p ): int {
		$html = Hooks::filter( 'the_content', Markdown::render( (string) $p['body'] ), $p );
		$img  = Posts::image( $p['media_id'] ? (int) $p['media_id'] : null );
		$desc = '' !== $p['seo_desc'] ? $p['seo_desc'] : ( '' !== $p['answer'] ? $p['answer'] : Markdown::plain( (string) $p['body'] ) );
		$ld   = array(
			'@context'      => 'https://schema.org',
			'@type'         => 'post' === $p['type'] ? 'Article' : 'WebPage',
			'headline'      => $p['title'],
			'description'   => $desc,
			'datePublished' => gmdate( 'c', (int) strtotime( (string) ( $p['published_at'] ?? $p['created_at'] ) . ' UTC' ) ),
			'dateModified'  => gmdate( 'c', (int) strtotime( (string) $p['updated_at'] . ' UTC' ) ),
			'author'        => array( '@type' => 'Person', 'name' => $p['author_name'] ?: Settings::get( 'site_name' ) ),
			'publisher'     => array( '@type' => 'Organization', 'name' => Settings::get( 'site_name' ) ),
			'mainEntityOfPage' => abs_url( $p['slug'] ),
		);
		if ( $img ) {
			$ld['image'] = abs_url( $img['path'] );
		}
		self::page(
			'post' === $p['type'] ? 'post' : 'page',
			array( 'p' => $p, 'html' => $html, 'img' => $img ),
			array(
				'title'     => ( '' !== $p['seo_title'] ? $p['seo_title'] : $p['title'] ) . ' – ' . Settings::get( 'site_name' ),
				'desc'      => $desc,
				'canonical' => abs_url( $p['slug'] ),
				'type'      => 'post' === $p['type'] ? 'article' : 'website',
				'image'     => $img ? abs_url( $img['path'] ) : '',
				'jsonld'    => json_encode( $ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
			)
		);
		return 200;
	}

	private static function not_found(): int {
		self::page( '404', array(), array( 'title' => 'Stránka sa nenašla – ' . Settings::get( 'site_name' ) ) );
		return 404;
	}

	private static function rss(): int {
		header( 'Content-Type: application/rss+xml; charset=utf-8' );
		$site = Settings::get( 'site_name', 'Orbita' );
		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<rss version="2.0"><channel><title>' . e( $site ) . '</title><link>' . e( abs_url( '' ) ) . '</link><description>' . e( Settings::get( 'tagline' ) ) . '</description><language>sk</language>';
		foreach ( Posts::published( 20 ) as $p ) {
			echo '<item><title>' . e( $p['title'] ) . '</title><link>' . e( abs_url( $p['slug'] ) ) . '</link><guid>' . e( abs_url( $p['slug'] ) ) . '</guid><pubDate>' . gmdate( 'r', (int) strtotime( (string) $p['published_at'] . ' UTC' ) ) . '</pubDate><description>' . e( '' !== $p['answer'] ? $p['answer'] : Markdown::plain( (string) $p['body'], 280 ) ) . '</description></item>';
		}
		echo '</channel></rss>';
		return 200;
	}

	private static function sitemap(): int {
		header( 'Content-Type: application/xml; charset=utf-8' );
		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"><url><loc>' . e( abs_url( '' ) ) . '</loc></url>';
		foreach ( Db::all( "SELECT slug, updated_at FROM posts WHERE status = 'published' AND (published_at IS NULL OR published_at <= ?) ORDER BY id DESC LIMIT 5000", array( now() ) ) as $r ) {
			echo '<url><loc>' . e( abs_url( $r['slug'] ) ) . '</loc><lastmod>' . gmdate( 'Y-m-d', (int) strtotime( (string) $r['updated_at'] . ' UTC' ) ) . '</lastmod></url>';
		}
		foreach ( Categories::all() as $c ) {
			if ( (int) $c['n'] > 0 ) {
				echo '<url><loc>' . e( abs_url( 'kategoria/' . $c['slug'] ) ) . '</loc></url>';
			}
		}
		echo '</urlset>';
		return 200;
	}
}
