<?php
defined( 'ORBITA_ROOT' ) || exit;

// Pridá „· 4 min čítania“ k údajom pod nadpisom článku.
Hooks::on(
	'post_meta',
	static function ( array $p ): string {
		return ' · ' . Posts::reading_minutes( (string) $p['body'] ) . ' min čítania';
	}
);
