/* Orbita – administrácia: editor (formátovanie, náhľad, obrázky) a potvrdenia. Bez knižníc. */
( function () {
	'use strict';

	// Potvrdenie nebezpečných akcií (formulár s data-confirm).
	document.addEventListener( 'submit', function ( e ) {
		var f = e.target;
		if ( f && f.getAttribute && f.getAttribute( 'data-confirm' ) && ! window.confirm( f.getAttribute( 'data-confirm' ) ) ) {
			e.preventDefault();
		}
	} );

	var form = document.querySelector( '.editor' );
	if ( ! form ) { return; }
	var body = document.getElementById( 'f-body' );
	var csrf = form.getAttribute( 'data-csrf' ) || '';

	function wrap( before, after, placeholder ) {
		var s = body.selectionStart, en = body.selectionEnd, v = body.value;
		var sel = v.slice( s, en ) || placeholder;
		body.value = v.slice( 0, s ) + before + sel + after + v.slice( en );
		body.focus();
		body.selectionStart = s + before.length;
		body.selectionEnd = s + before.length + sel.length;
	}
	function lines( prefix ) {
		var s = body.selectionStart, en = body.selectionEnd, v = body.value;
		var a = v.lastIndexOf( '\n', s - 1 ) + 1;
		var b = v.indexOf( '\n', en ); if ( b < 0 ) { b = v.length; }
		var out = v.slice( a, b ).split( '\n' ).map( function ( l ) { return prefix + l; } ).join( '\n' );
		body.value = v.slice( 0, a ) + out + v.slice( b );
		body.focus();
	}
	function insert( text ) {
		var s = body.selectionStart, v = body.value;
		body.value = v.slice( 0, s ) + text + v.slice( body.selectionEnd );
		body.focus();
		body.selectionStart = body.selectionEnd = s + text.length;
	}

	form.querySelectorAll( '[data-md]' ).forEach( function ( b ) {
		if ( b.classList.contains( 'thumb' ) ) { return; }
		b.addEventListener( 'click', function () {
			switch ( b.getAttribute( 'data-md' ) ) {
				case 'bold': wrap( '**', '**', 'tučný text' ); break;
				case 'italic': wrap( '*', '*', 'kurzíva' ); break;
				case 'h2': lines( '## ' ); break;
				case 'h3': lines( '### ' ); break;
				case 'ul': lines( '- ' ); break;
				case 'quote': lines( '> ' ); break;
				case 'link': wrap( '[', '](https://)', 'text odkazu' ); break;
			}
		} );
	} );

	// Náhľad.
	var prev = document.getElementById( 'f-preview' );
	var tog = document.getElementById( 'f-preview-toggle' );
	if ( prev && tog ) {
		tog.addEventListener( 'click', function () {
			if ( ! prev.hidden ) {
				prev.hidden = true; body.hidden = false; tog.textContent = 'Náhľad';
				return;
			}
			var fd = new FormData();
			fd.append( 'body', body.value );
			fd.append( '_csrf', csrf );
			fetch( form.getAttribute( 'data-preview' ), { method: 'POST', body: fd, credentials: 'same-origin' } )
				.then( function ( r ) { return r.text(); } )
				.then( function ( html ) { prev.innerHTML = html; body.hidden = true; prev.hidden = false; tog.textContent = 'Upraviť'; } );
		} );
	}

	// Nahratie obrázka priamo do textu.
	var up = document.getElementById( 'f-upload' );
	if ( up ) {
		up.addEventListener( 'change', function () {
			if ( ! up.files.length ) { return; }
			var fd = new FormData();
			fd.append( 'file', up.files[ 0 ] );
			fetch( form.getAttribute( 'data-upload' ), { method: 'POST', body: fd, headers: { 'X-CSRF-Token': csrf }, credentials: 'same-origin' } )
				.then( function ( r ) { return r.json(); } )
				.then( function ( j ) {
					if ( j.ok ) { insert( '\n![popis obrázka](' + j.url + ')\n' ); } else { window.alert( j.error || 'Nahranie zlyhalo.' ); }
					up.value = '';
				} )
				.catch( function () { window.alert( 'Nahranie zlyhalo.' ); } );
		} );
	}

	// Titulný obrázok: výber z miniatúr (klik) a vloženie do textu (dvojklik).
	var media = document.getElementById( 'f-media' ), feat = document.getElementById( 'f-featured' );
	document.querySelectorAll( '.thumb' ).forEach( function ( t ) {
		t.addEventListener( 'click', function () {
			media.value = t.getAttribute( 'data-id' );
			feat.innerHTML = '';
			var im = document.createElement( 'img' ); im.src = t.getAttribute( 'data-src' ); im.alt = '';
			feat.appendChild( im );
			document.querySelectorAll( '.thumb' ).forEach( function ( x ) { x.classList.remove( 'is-on' ); } );
			t.classList.add( 'is-on' );
		} );
		t.addEventListener( 'dblclick', function () { insert( '\n' + t.getAttribute( 'data-md' ) + '\n' ); } );
	} );
	var clr = document.getElementById( 'f-clear-media' );
	if ( clr ) {
		clr.addEventListener( 'click', function () {
			media.value = '0';
			feat.innerHTML = '<span class="muted small">Žiadny. Vyberte nižšie alebo nahrajte.</span>';
			document.querySelectorAll( '.thumb' ).forEach( function ( x ) { x.classList.remove( 'is-on' ); } );
		} );
	}

	// Upozornenie pri odchode s neuloženými zmenami.
	var dirty = false;
	form.addEventListener( 'input', function () { dirty = true; } );
	form.addEventListener( 'submit', function () { dirty = false; } );
	window.addEventListener( 'beforeunload', function ( e ) { if ( dirty ) { e.preventDefault(); e.returnValue = ''; } } );
}() );
