/* RELIFE Magazín: vyhľadávanie, uložené články (localStorage), zdieľanie. Bez knižníc. */
( function () {
	'use strict';
	var KEY = 'relife_saved_v1';
	function load() { try { var v = JSON.parse( localStorage.getItem( KEY ) || '[]' ); return Array.isArray( v ) ? v : []; } catch ( e ) { return []; } }
	function store( v ) { try { localStorage.setItem( KEY, JSON.stringify( v ) ); } catch ( e ) {} }
	function root() { var l = document.querySelector( 'link[href*="theme.css"]' ); return l ? l.getAttribute( 'href' ).replace( /themes\/.*$/, '' ) : '/'; }
	var base = root();

	function paint() {
		var list = load(), slugs = list.map( function ( x ) { return x.slug; } );
		document.querySelectorAll( '.js-saved-count' ).forEach( function ( n ) { n.textContent = list.length; } );
		document.querySelectorAll( '.js-save' ).forEach( function ( b ) {
			var on = slugs.indexOf( b.getAttribute( 'data-slug' ) ) > -1;
			b.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			b.setAttribute( 'aria-label', on ? 'Odstrániť z uložených' : 'Uložiť článok' );
		} );
	}
	document.addEventListener( 'click', function ( e ) {
		var b = e.target.closest ? e.target.closest( '.js-save' ) : null;
		if ( ! b ) { return; }
		e.preventDefault();
		var list = load(), s = b.getAttribute( 'data-slug' ), i = list.map( function ( x ) { return x.slug; } ).indexOf( s );
		if ( i > -1 ) { list.splice( i, 1 ); } else { list.push( { slug: s, title: b.getAttribute( 'data-title' ), img: b.getAttribute( 'data-img' ), cat: b.getAttribute( 'data-cat' ) } ); }
		store( list ); paint(); renderSaved();
	} );

	function renderSaved() {
		var box = document.getElementById( 'rl-saved-list' ); if ( ! box ) { return; }
		var list = load(), empty = document.getElementById( 'rl-saved-empty' );
		if ( empty ) { empty.hidden = list.length > 0; }
		box.innerHTML = '';
		list.forEach( function ( x ) {
			var d = document.createElement( 'div' ); d.className = 'rl-card';
			var a = document.createElement( 'a' ); a.className = 'rl-card__link'; a.href = base + x.slug;
			var m = document.createElement( 'span' ); m.className = 'rl-card__media'; m.style.background = '#1F1F1F';
			if ( x.img ) { var im = document.createElement( 'img' ); im.src = base + x.img; im.alt = ''; im.loading = 'lazy'; m.appendChild( im ); }
			var h = document.createElement( 'h3' ); h.className = 'rl-card__title'; h.textContent = x.title;
			var c = document.createElement( 'span' ); c.className = 'rl-meta'; c.textContent = x.cat || '';
			a.appendChild( m ); a.appendChild( h ); a.appendChild( c ); d.appendChild( a );
			var btn = document.createElement( 'button' ); btn.type = 'button'; btn.className = 'rl-save js-save'; btn.setAttribute( 'data-slug', x.slug ); btn.setAttribute( 'data-title', x.title ); btn.setAttribute( 'aria-pressed', 'true' ); btn.setAttribute( 'aria-label', 'Odstrániť z uložených' );
			btn.innerHTML = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h12v18l-6-4-6 4z"/></svg>';
			d.appendChild( btn ); box.appendChild( d );
		} );
	}

	// Vyhľadávanie.
	var tg = document.querySelector( '.js-search-toggle' ), panel = document.getElementById( 'rl-search' );
	if ( tg && panel ) {
		tg.addEventListener( 'click', function () {
			var open = panel.hidden;
			panel.hidden = ! open; tg.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			if ( open ) { var i = panel.querySelector( 'input' ); if ( i ) { i.focus(); } }
		} );
	}

	// Zdieľanie.
	document.querySelectorAll( '.js-sharebox' ).forEach( function ( box ) {
		var url = box.getAttribute( 'data-url' ), title = box.getAttribute( 'data-title' );
		var nat = box.querySelector( '.js-share-native' ), cp = box.querySelector( '.js-share-copy' );
		if ( nat && navigator.share ) { nat.hidden = false; nat.addEventListener( 'click', function () { navigator.share( { title: title, url: url } ).catch( function () {} ); } ); }
		if ( cp ) {
			cp.addEventListener( 'click', function () {
				var t = cp.querySelector( '.js-share-copy-t' ), old = t ? t.textContent : '';
				function done() { if ( t ) { t.textContent = cp.getAttribute( 'data-done' ) || 'Skopírované'; setTimeout( function () { t.textContent = old; }, 1800 ); } }
				if ( navigator.clipboard ) { navigator.clipboard.writeText( url ).then( done ).catch( function () {} ); }
				else { var ta = document.createElement( 'textarea' ); ta.value = url; document.body.appendChild( ta ); ta.select(); try { document.execCommand( 'copy' ); done(); } catch ( e ) {} document.body.removeChild( ta ); }
			} );
		}
	} );

	paint(); renderSaved();
}() );
