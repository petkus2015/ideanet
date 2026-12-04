<?php
defined( 'ORBITA_ROOT' ) || exit;

// Vytvorí obsah z nadpisov H2 (Orbita im pridáva id) a vloží ho pred text.
Hooks::on(
	'the_content',
	static function ( string $html, array $p ): string {
		if ( 'post' !== ( $p['type'] ?? '' ) || ! preg_match_all( '#<h2 id="([^"]+)">(.*?)</h2>#s', $html, $m, PREG_SET_ORDER ) || count( $m ) < 3 ) {
			return $html;
		}
		$items = '';
		foreach ( $m as $h ) {
			$items .= '<li><a href="#' . $h[1] . '">' . strip_tags( $h[2] ) . '</a></li>';
		}
		return '<nav class="toc" aria-label="Obsah článku"><b>V článku</b><ol>' . $items . '</ol></nav>' . $html;
	}
);

Hooks::on(
	'head',
	static fn(): string => '<style>.toc{border:1px solid rgba(255,255,255,.12);border-radius:14px;padding:14px 20px;margin:0 0 28px}.toc b{font:500 11px/1.4 ui-monospace,monospace;letter-spacing:.16em;text-transform:uppercase;color:#8794A3}.toc ol{margin:8px 0 0;padding-left:20px}.toc a{text-decoration:none}</style>'
);
