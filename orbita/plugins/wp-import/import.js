/* Import z WordPressu: nahrávanie ZIPu po kúskoch + spracovanie po dávkach s ukazovateľom priebehu. */
( function () {
	'use strict';
	var root = document.getElementById( 'wpi' );
	if ( ! root ) { return; }
	var api = root.getAttribute( 'data-api' ), csrf = root.getAttribute( 'data-csrf' ), chunk = parseInt( root.getAttribute( 'data-chunk' ), 10 ) || 1048576;
	var $ = function ( id ) { return document.getElementById( id ); };
	var form = $( 'wpi-form' ), run = $( 'wpi-run' ), fill = $( 'wpi-fill' ), bar = $( 'wpi-bar' ), log = $( 'wpi-log' );

	function pct( n ) { n = Math.max( 0, Math.min( 100, n ) ); fill.style.width = n + '%'; bar.setAttribute( 'aria-valuenow', Math.round( n ) ); }
	function say( t ) { $( 'wpi-text' ).textContent = t; }
	function addLog( t ) { var li = document.createElement( 'li' ); li.textContent = t; log.appendChild( li ); log.scrollTop = log.scrollHeight; }
	function fail( msg ) { $( 'wpi-title' ).textContent = 'Import sa zastavil'; var e = $( 'wpi-err' ); e.textContent = msg; e.hidden = false; $( 'wpi-again' ).parentNode.hidden = false; $( 'wpi-again' ).previousElementSibling.hidden = true; }
	function mb( n ) { return ( n / 1048576 ).toFixed( 1 ).replace( '.', ',' ) + ' MB'; }

	function post( action, fd ) {
		fd.append( '_csrf', csrf );
		return fetch( api + '?do=' + action, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-CSRF-Token': csrf } } )
			.then( function ( r ) {
				return r.text().then( function ( t ) {
					var j; try { j = JSON.parse( t ); } catch ( e ) { throw new Error( r.status === 419 ? 'Platnosť relácie vypršala, obnovte stránku a prihláste sa znova.' : 'Server vrátil neočakávanú odpoveď (' + r.status + ').' ); }
					if ( ! j.ok ) { throw new Error( j.error || 'Chyba servera.' ); }
					return j;
				} );
			} );
	}

	function rid() { var a = new Uint8Array( 8 ), s = '', i; ( window.crypto || window.msCrypto ).getRandomValues( a ); for ( i = 0; i < a.length; i++ ) { s += ( '0' + a[ i ].toString( 16 ) ).slice( -2 ); } return s; }

	function upload( file ) {
		var id = rid(), n = Math.max( 1, Math.ceil( file.size / chunk ) ), i = 0;
		$( 'wpi-title' ).textContent = 'Nahrávam súbor (' + mb( file.size ) + ')';
		return new Promise( function ( resolve, reject ) {
			( function next() {
				var fd = new FormData();
				fd.append( 'id', id ); fd.append( 'i', i ); fd.append( 'n', n );
				fd.append( 'chunk', file.slice( i * chunk, ( i + 1 ) * chunk ), 'part' );
				post( 'chunk', fd ).then( function ( j ) {
					i++;
					pct( ( i / n ) * 100 );
					say( 'Nahraté ' + mb( Math.min( file.size, i * chunk ) ) + ' z ' + mb( file.size ) );
					if ( i >= n ) { resolve( j.file ); } else { next(); }
				} ).catch( reject );
			}() );
		} );
	}

	function process( fileName ) {
		var fd = new FormData();
		fd.append( 'file', fileName );
		fd.append( 'status', form.querySelector( 'input[name=status]:checked' ).value );
		fd.append( 'existing', form.querySelector( 'input[name=existing]:checked' ).value );
		$( 'wpi-title' ).textContent = 'Kontrolujem export…';
		pct( 0 );
		return post( 'start', fd ).then( function ( s ) {
			addLog( 'Export z webu „' + ( s.site || '?' ) + '“: ' + s.total + ' položiek, ' + s.media + ' obrázkov.' );
			$( 'wpi-title' ).textContent = 'Importujem články';
			return new Promise( function ( resolve, reject ) {
				( function step() {
					var f = new FormData(); f.append( 'job', s.job );
					post( 'step', f ).then( function ( j ) {
						j.lines.forEach( addLog );
						pct( j.total ? ( j.pos / j.total ) * 100 : 100 );
						say( 'Spracované ' + j.pos + ' z ' + j.total + ' · obrázkov: ' + j.rep.images );
						if ( j.done ) { resolve( j ); } else { step(); }
					} ).catch( reject );
				}() );
			} );
		} );
	}

	form.addEventListener( 'submit', function ( e ) {
		e.preventDefault();
		var file = $( 'wpi-file' ).files[ 0 ], ftp = $( 'wpi-ftp' ) ? $( 'wpi-ftp' ).value : '';
		if ( ! file && ! ftp ) { window.alert( 'Vyberte súbor ZIP alebo súbor z priečinka storage/import.' ); return; }
		form.hidden = true; run.hidden = false; log.innerHTML = ''; $( 'wpi-err' ).hidden = true; $( 'wpi-done' ).hidden = true;
		( file ? upload( file ) : Promise.resolve( ftp ) )
			.then( process )
			.then( function ( j ) {
				pct( 100 );
				$( 'wpi-title' ).textContent = 'Import dokončený';
				var r = j.rep;
				say( 'Vytvorených: ' + r.created + ' · aktualizovaných: ' + r.updated + ' · preskočených: ' + r.skipped + ' · obrázkov: ' + r.images + ( r.image_fail ? ' (' + r.image_fail + ' sa nepodarilo)' : '' ) + ' · nových kategórií: ' + r.cats );
				$( 'wpi-done' ).hidden = false; $( 'wpi-done' ).firstElementChild.hidden = false;
			} )
			.catch( function ( err ) { fail( err.message ); } );
	} );
	$( 'wpi-again' ).addEventListener( 'click', function () { run.hidden = true; form.hidden = false; $( 'wpi-file' ).value = ''; } );
}() );
