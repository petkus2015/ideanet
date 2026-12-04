/* Orbita – inštalátor: zobrazí polia MariaDB len pri tejto voľbe. */
( function () {
	'use strict';
	var box = document.getElementById( 'mysql-fields' );
	var radios = document.querySelectorAll( 'input[name="driver"]' );
	function sync() {
		var v = document.querySelector( 'input[name="driver"]:checked' );
		box.classList.toggle( 'is-on', !! v && v.value === 'mysql' );
	}
	radios.forEach( function ( r ) { r.addEventListener( 'change', sync ); } );
	sync();
}() );
