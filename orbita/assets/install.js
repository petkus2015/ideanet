/* Orbita – inštalátor: zobrazí polia MariaDB len pri tejto voľbe. */
( function () {
	'use strict';
	// Krok 1: overí, že presmerovanie adries (mod_rewrite) funguje.
	var rw = document.getElementById( 'rewrite-test' );
	if ( rw ) {
		var show = function ( ok ) {
			rw.className = ok ? 'ok' : 'warn';
			rw.innerHTML = '<span>' + ( ok ? '✓' : '!' ) + '</span>' + ( ok ? 'Presmerovanie adries funguje' : 'Presmerovanie adries nefunguje (inštalácia pôjde, ale adresy ako /admin nie)' );
			var h = document.getElementById( 'rewrite-help' );
			if ( h ) { h.hidden = ok; }
		};
		fetch( rw.getAttribute( 'data-url' ), { cache: 'no-store' } )
			.then( function ( r ) { return r.text(); } )
			.then( function ( t ) { show( t.trim() === 'orbita-ok' ); } )
			.catch( function () { show( false ); } );
	}
	var box = document.getElementById( 'mysql-fields' );
	if ( ! box ) { return; }
	var radios = document.querySelectorAll( 'input[name="driver"]' );
	function sync() {
		var v = document.querySelector( 'input[name="driver"]:checked' );
		box.classList.toggle( 'is-on', !! v && v.value === 'mysql' );
	}
	radios.forEach( function ( r ) { r.addEventListener( 'change', sync ); } );
	sync();
}() );
