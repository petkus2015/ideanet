/**
 * RELIFE – kalkulačka objednávky publikácie: cena podľa výberu, odoslanie a presmerovanie na Stripe.
 */
( function () {
	'use strict';

	var form = document.querySelector( '.js-ord' );
	if ( ! form ) { return; }

	var cfg = {};
	try { cfg = JSON.parse( form.getAttribute( 'data-cfg' ) || '{}' ); } catch ( e ) { cfg = {}; }
	var t0 = Date.now();
	var fmt = function ( v ) {
		try { return new Intl.NumberFormat( 'sk-SK', { style: 'currency', currency: 'EUR', minimumFractionDigits: ( v % 1 ? 2 : 0 ), maximumFractionDigits: 2 } ).format( v ); } catch ( e ) { return v + ' €'; }
	};
	var $ = function ( sel ) { return form.querySelector( sel ); };
	var names = { 1: 'Jeden článok', 3: 'Balík 3 články', 10: 'Balík 10 článkov' };

	var elTotal = $( '.js-ord-total' ), elLine = $( '.js-ord-line' ), red = $( '.js-ord-red' );
	var article = $( '.js-ord-article' ), images = $( '.js-ord-images' ), pkgnote = $( '.js-ord-pkgnote' );
	var note = $( '.js-ord-note' ), noteLabel = $( '.js-ord-note-label' ), title = $( '.js-ord-materials-title' );
	var imgFile = $( '.js-ord-imgfile' ), go = $( '.js-ord-go' ), goT = $( '.js-ord-go-t' );
	var errEl = $( '.js-ord-err' ), okEl = $( '.js-ord-ok' ), fileLabel = $( '.js-ord-file-label' );

	function pkg() {
		var r = form.querySelector( 'input[name="package"]:checked' );
		return r ? parseInt( r.value, 10 ) : 1;
	}
	function total( n, withRed ) {
		var base = ( cfg.prices && cfg.prices[ n ] ) || 0;
		var extra = withRed ? ( cfg.surcharge || 0 ) * ( cfg.mode === 'per_article' ? n : 1 ) : 0;
		return base + extra;
	}
	function show( el, on ) { if ( el ) { el.hidden = ! on; } }

	function update() {
		var n = pkg(), r = !! ( red && red.checked );
		if ( elTotal ) { elTotal.textContent = fmt( total( n, r ) ); }
		if ( elLine ) { elLine.textContent = ( names[ n ] || '' ) + ( r ? ' + článok píše redakcia' : '' ); }
		var single = n === 1;
		show( article, single );
		show( images, single );
		show( note, single );
		show( pkgnote, ! single );
		if ( title ) { title.textContent = single ? ( r ? 'Zadanie a podklady' : 'Pošlite článok' ) : 'Ako budete čerpať balík'; }
		if ( noteLabel ) { noteLabel.textContent = r ? 'Zadanie: o čom má článok byť (povinné)' : 'Poznámka (voliteľné)'; }
		if ( fileLabel ) {
			fileLabel.textContent = r ? 'Podklady k zadaniu (voliteľné): Word, PDF alebo textový súbor, do 10 MB' : 'Príloha: Word (.docx, .doc), OpenDocument, RTF, PDF alebo textový súbor (.txt, .md), do 10 MB';
		}
		var send = form.querySelector( 'input[name="images"]:checked' );
		show( imgFile, single && !! send && send.value === 'send' );
		var key = n + ( r ? 'r' : '' );
		if ( goT ) { goT.textContent = ( cfg.links && cfg.links[ key ] ) ? 'Pokračovať na platbu' : 'Odoslať objednávku'; }
	}

	function showErr( msg ) {
		if ( errEl ) { errEl.textContent = msg; errEl.hidden = false; errEl.scrollIntoView( { block: 'center', behavior: 'smooth' } ); }
		if ( okEl ) { okEl.hidden = true; }
	}

	form.addEventListener( 'change', update );
	form.addEventListener( 'input', function ( e ) { if ( e.target && e.target.name === 'package' ) { update(); } } );

	form.addEventListener( 'submit', function ( e ) {
		e.preventDefault();
		if ( errEl ) { errEl.hidden = true; }
		var n = pkg(), r = !! ( red && red.checked );
		if ( ! form.reportValidity() ) { return; }
		var fd = new FormData( form );
		var artFile = form.querySelector( 'input[name="article"]' );
		var hasFile = artFile && artFile.files && artFile.files.length > 0;
		var text = ( form.querySelector( 'textarea[name="text"]' ) || {} ).value || '';
		var noteVal = ( form.querySelector( 'textarea[name="note"]' ) || {} ).value || '';
		if ( n === 1 && ! r && ! hasFile && ! text.trim() ) { showErr( 'Priložte článok (Word alebo textový súbor) alebo vložte jeho text.' ); return; }
		if ( n === 1 && r && ! noteVal.trim() ) { showErr( 'Napíšte zadanie: o čom má článok byť.' ); return; }
		if ( hasFile && artFile.files[ 0 ].size > 10 * 1048576 ) { showErr( 'Príloha je príliš veľká (max. 10 MB).' ); return; }
		var send = form.querySelector( 'input[name="images"]:checked' );
		var imgInput = form.querySelector( 'input[name="images[]"]' );
		if ( n !== 1 ) { fd.delete( 'article' ); fd.delete( 'text' ); fd.delete( 'note' ); fd.delete( 'images[]' ); }
		if ( n === 1 && ( ! send || send.value !== 'send' ) ) { fd.delete( 'images[]' ); }
		if ( n === 1 && send && send.value === 'send' && imgInput && imgInput.files ) {
			if ( imgInput.files.length > 8 ) { showErr( 'Obrázkov môže byť najviac 8.' ); return; }
			for ( var i = 0; i < imgInput.files.length; i++ ) {
				if ( imgInput.files[ i ].size > 8 * 1048576 ) { showErr( 'Obrázok „' + imgInput.files[ i ].name + '“ je príliš veľký (max. 8 MB).' ); return; }
			}
		}
		fd.set( 'redakcia', r ? '1' : '0' );
		fd.set( 'elapsed', String( Math.round( ( Date.now() - t0 ) / 1000 ) ) );

		go.disabled = true;
		var old = goT.textContent;
		goT.textContent = 'Odosielam…';
		fetch( cfg.rest, { method: 'POST', body: fd } )
			.then( function ( res ) { return res.json().catch( function () { return {}; } ).then( function ( j ) { return { ok: res.ok, j: j }; } ); } )
			.then( function ( x ) {
				if ( ! x.ok || ! x.j || ! x.j.ok ) {
					go.disabled = false; goT.textContent = old;
					showErr( ( x.j && x.j.message ) || 'Objednávku sa nepodarilo odoslať. Skúste to znova.' );
					return;
				}
				if ( x.j.redirect ) {
					okEl.textContent = 'Objednávka #' + x.j.order + ' je uložená. Presmerúvame vás na zabezpečenú platbu…';
					okEl.hidden = false;
					window.location.assign( x.j.redirect );
					return;
				}
				okEl.textContent = 'Ďakujeme, objednávka #' + x.j.order + ' je prijatá. Platobný odkaz vám pošleme e-mailom.';
				okEl.hidden = false;
				goT.textContent = 'Odoslané';
			} )
			.catch( function () {
				go.disabled = false; goT.textContent = old;
				showErr( 'Spojenie zlyhalo. Skontrolujte pripojenie a skúste to znova.' );
			} );
	} );

	update();
}() );
