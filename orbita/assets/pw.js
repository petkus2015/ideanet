/* Orbita – tlačidlo „zobraziť heslo“ pri každom poli hesla. */
( function () {
	'use strict';
	var eye = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>';
	var off = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3l18 18M10.6 5.1A10 10 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4M6.5 6.6C3.7 8.4 2 12 2 12s3.6 7 10 7c1.7 0 3.2-.4 4.5-1M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>';
	document.querySelectorAll( 'input[type="password"]' ).forEach( function ( inp ) {
		var wrap = document.createElement( 'span' );
		wrap.className = 'pw';
		inp.parentNode.insertBefore( wrap, inp );
		wrap.appendChild( inp );
		var b = document.createElement( 'button' );
		b.type = 'button';
		b.className = 'pw__btn';
		b.innerHTML = eye;
		b.setAttribute( 'aria-label', 'Zobraziť heslo' );
		b.setAttribute( 'aria-pressed', 'false' );
		b.addEventListener( 'click', function () {
			var show = inp.type === 'password';
			inp.type = show ? 'text' : 'password';
			b.innerHTML = show ? off : eye;
			b.setAttribute( 'aria-label', show ? 'Skryť heslo' : 'Zobraziť heslo' );
			b.setAttribute( 'aria-pressed', show ? 'true' : 'false' );
			inp.focus();
		} );
		wrap.appendChild( b );
	} );
}() );
