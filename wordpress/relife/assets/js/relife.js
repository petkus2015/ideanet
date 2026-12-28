/**
 * RELIFE – interakcie v prehliadači čitateľa.
 * Všetko (hlas v ankete, nálada, uložené články) sa ukladá len lokálne:
 *   localStorage: relife.vote.<id>, relife.mood, relife.saved
 *   Cache API:    relife-saved-v1 (kópia uložených stránok pre offline)
 */
( function () {
	'use strict';

	var data = window.relifeData || {};
	var i18n = data.i18n || {};
	var CACHE = 'relife-saved-v1';

	function lsGet( key, fallback ) {
		try {
			var v = window.localStorage.getItem( key );
			return v === null ? fallback : v;
		} catch ( e ) {
			return fallback;
		}
	}
	function lsSet( key, value ) {
		try {
			window.localStorage.setItem( key, value );
		} catch ( e ) { /* súkromný režim */ }
	}
	/** Odošle udalosť do Google tagu (ak je načítaný). Meno a parametre neobsahujú osobné údaje. */
	function track( name, params ) {
		try {
			if ( typeof window.gtag === 'function' ) { window.gtag( 'event', name, params || {} ); }
		} catch ( e ) { /* sledovanie nesmie ovplyvniť stránku */ }
	}
	function qs( sel, root ) { return ( root || document ).querySelector( sel ); }
	function qsa( sel, root ) { return Array.prototype.slice.call( ( root || document ).querySelectorAll( sel ) ); }

	/* ---------- Uložené články ---------- */
	function getSaved() {
		try {
			var arr = JSON.parse( lsGet( 'relife.saved', '[]' ) );
			return Array.isArray( arr ) ? arr.map( Number ) : [];
		} catch ( e ) {
			return [];
		}
	}
	function setSaved( list ) {
		lsSet( 'relife.saved', JSON.stringify( list ) );
		updateSavedUI();
	}
	function cacheUrl( url, add ) {
		if ( ! window.caches || ! url ) { return; }
		window.caches.open( CACHE ).then( function ( cache ) {
			return add ? cache.add( url ) : cache.delete( url );
		} ).catch( function () {} );
	}
	function updateSavedUI() {
		var saved = getSaved();
		qsa( '.js-saved-count' ).forEach( function ( el ) { el.textContent = String( saved.length ); } );
		qsa( '.js-save' ).forEach( function ( btn ) {
			var on = saved.indexOf( Number( btn.getAttribute( 'data-id' ) ) ) !== -1;
			btn.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			btn.setAttribute( 'aria-label', on ? ( i18n.unsave || 'Odstrániť z uložených' ) : ( i18n.save || 'Uložiť článok' ) );
		} );
	}
	/* Anonymné počítadlo uložení pre štatistiku v administrácii: len ID článku a smer, bez osobných údajov. */
	function countSave( id, action ) {
		if ( ! data.saveUrl || ! window.fetch ) { return; }
		try {
			fetch( data.saveUrl, {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: JSON.stringify( { id: id, action: action } ),
				keepalive: true,
				credentials: 'omit'
			} ).catch( function () {} );
		} catch ( e ) { /* nič */ }
	}
	document.addEventListener( 'click', function ( ev ) {
		var btn = ev.target.closest ? ev.target.closest( '.js-save' ) : null;
		if ( ! btn ) { return; }
		ev.preventDefault();
		var id = Number( btn.getAttribute( 'data-id' ) );
		var url = btn.getAttribute( 'data-url' );
		var saved = getSaved();
		var idx = saved.indexOf( id );
		if ( idx === -1 ) {
			saved.push( id );
			cacheUrl( url, true );
			track( 'relife_save_article', { article_id: id } );
			countSave( id, 'save' );
		} else {
			saved.splice( idx, 1 );
			cacheUrl( url, false );
			countSave( id, 'unsave' );
		}
		setSaved( saved );
		if ( qs( '.js-saved-list' ) ) { renderSavedPage(); }
	} );

	function esc( s ) {
		var d = document.createElement( 'div' );
		d.textContent = s == null ? '' : String( s );
		return d.innerHTML;
	}
	function renderSavedPage() {
		var list = qs( '.js-saved-list' );
		var empty = qs( '.js-saved-empty' );
		if ( ! list ) { return; }
		var ids = getSaved();
		if ( ! ids.length ) {
			list.innerHTML = '';
			if ( empty ) { empty.hidden = false; }
			return;
		}
		if ( empty ) { empty.hidden = true; }
		var url = data.restUrl + ( data.restUrl.indexOf( '?' ) === -1 ? '?' : '&' ) + 'include=' + ids.join( ',' ) + '&per_page=50&_fields=id,link,title,relife';
		window.fetch( url ).then( function ( r ) { return r.json(); } ).then( function ( posts ) {
			var byId = {};
			( posts || [] ).forEach( function ( p ) { byId[ p.id ] = p; } );
			list.innerHTML = ids.map( function ( id ) {
				var p = byId[ id ];
				if ( ! p ) { return ''; }
				var r = p.relife || {};
				var title = p.title && p.title.rendered ? p.title.rendered : '';
				var media = r.thumbnail ? '<img src="' + esc( r.thumbnail ) + '" alt="" loading="lazy">' : '<span class="rl-card__initial" aria-hidden="true">' + esc( ( r.section || '' ).charAt( 0 ) ) + '</span>';
				return '<div class="rl-card js-card" data-id="' + id + '"><a class="rl-card__link" href="' + esc( p.link ) + '">' +
					'<span class="rl-card__media" style="background:' + esc( r.color || '#3CFFD0' ) + '">' + media + '<span class="rl-tag rl-tag--dark">' + esc( r.section ) + '</span></span>' +
					'<h3 class="rl-card__title">' + title + '</h3>' +
					'<span class="rl-meta">' + esc( ( r.format ? r.format + ' · ' : '' ) + ( r.readTime || 1 ) + ' min' ) + '</span></a>' +
					'<button type="button" class="rl-save js-save" data-id="' + id + '" data-url="' + esc( p.link ) + '" aria-pressed="true" aria-label="' + esc( i18n.unsave ) + '">' +
					'<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h12v18l-6-4-6 4z"/></svg></button></div>';
			} ).join( '' );
			if ( empty && ! list.children.length ) { empty.hidden = false; }
		} ).catch( function () { if ( empty ) { empty.hidden = false; } } );
	}

	/* Lacné letenky: farba odletu sa nastaví z kódu trasy (VIE, BTS, BUD), aj keď karty vykresľuje samostatný plugin. */
	function initFlightsOrigin() {
		var mark = function () {
			qsa( '.ll-card:not([data-origin])' ).forEach( function ( c ) {
				var r = qs( '.ll-route', c );
				var m = r ? /^\s*([A-Z]{3})/.exec( r.textContent ) : null;
				if ( m ) { c.setAttribute( 'data-origin', m[ 1 ] ); }
			} );
		};
		if ( ! qs( '[data-lacne-letenky]' ) ) { return; }
		mark();
		if ( window.MutationObserver ) {
			new MutationObserver( mark ).observe( document.body, { childList: true, subtree: true } );
		}
	}

	/* Interaktívne grafy: animácia pruhov po zobrazení a rozbalenie popisu klepnutím na riadok. */
	function initCharts() {
		var charts = qsa( '.rl-chart' );
		if ( ! charts.length ) { return; }
		charts.forEach( function ( ch ) {
			qsa( 'button.rl-chart__btn', ch ).forEach( function ( b ) {
				b.addEventListener( 'click', function () {
					var d = document.getElementById( b.getAttribute( 'aria-controls' ) );
					var open = b.getAttribute( 'aria-expanded' ) === 'true';
					b.setAttribute( 'aria-expanded', open ? 'false' : 'true' );
					if ( d ) { d.hidden = open; }
				} );
			} );
		} );
		if ( ! window.IntersectionObserver ) { return; }
		var io = new IntersectionObserver( function ( entries ) {
			entries.forEach( function ( en ) {
				if ( en.isIntersecting ) { en.target.classList.add( 'is-in' ); io.unobserve( en.target ); }
			} );
		}, { threshold: 0.25 } );
		charts.forEach( function ( ch ) {
			ch.classList.add( 'is-anim' );
			io.observe( ch );
		} );
	}

	/* ---------- Anketa ---------- */
	function initPoll() {
		var poll = qs( '.js-poll' );
		if ( ! poll ) { return; }
		var key = 'relife.vote.' + poll.getAttribute( 'data-poll' );
		var opts = qsa( '.js-opt', poll );
		var note = qs( '.js-poll-note', poll );

		function show( voted, mine ) {
			poll.classList.toggle( 'is-voted', voted );
			opts.forEach( function ( o, i ) {
				var pct = Number( o.getAttribute( 'data-pct' ) ) || 0;
				var on = voted && i === mine;
				o.classList.toggle( 'is-mine', on );
				o.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
				qs( '.js-pct', o ).textContent = voted ? pct + ' %' : '';
				qs( '.js-bar', o ).style.width = voted ? pct + '%' : '0%';
			} );
			if ( note ) { note.textContent = voted ? ( i18n.thanks || '' ) : ( i18n.beforeVote || '' ); }
		}

		function applyResults( r ) {
			if ( ! r || ! r.pct ) { return; }
			opts.forEach( function ( o, i ) {
				if ( typeof r.pct[ i ] === 'number' ) { o.setAttribute( 'data-pct', String( r.pct[ i ] ) ); }
			} );
		}
		function fetchJson( url, init ) {
			if ( ! window.fetch || ! url ) { return Promise.reject(); }
			return window.fetch( url, init ).then( function ( r ) { if ( ! r.ok ) { throw new Error(); } return r.json(); } );
		}

		var stored = lsGet( key, '' );
		var mine = stored === '' ? -1 : parseInt( stored, 10 );
		show( mine >= 0, mine );
		// Čitateľ už hlasoval: stránka môže byť z cache, preto načítame čerstvé percentá.
		if ( mine >= 0 && data.pollUrl ) {
			fetchJson( data.pollUrl + poll.getAttribute( 'data-poll' ), { credentials: 'omit', cache: 'no-store' } )
				.then( function ( r ) { applyResults( r ); show( true, mine ); } )
				.catch( function () {} );
		}

		opts.forEach( function ( o, i ) {
			o.addEventListener( 'click', function () {
				if ( poll.classList.contains( 'is-voted' ) ) { return; }
				lsSet( key, String( i ) );
				show( true, i );
				track( 'relife_poll_vote', { poll_id: poll.getAttribute( 'data-poll' ), option_index: i } );
				if ( ! data.voteUrl ) { return; }
				fetchJson( data.voteUrl, {
					method: 'POST',
					headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify( { poll: Number( poll.getAttribute( 'data-poll' ) ), option: i } ),
					credentials: 'omit'
				} ).then( function ( r ) { applyResults( r ); show( true, i ); } ).catch( function () {
					// Server neodpovedal (offline): ak zatiaľ nie sú žiadne výsledky, ukážeme aspoň vlastný hlas ako 100 %.
					var any = opts.some( function ( x ) { return Number( x.getAttribute( 'data-pct' ) ) > 0; } );
					if ( ! any ) { o.setAttribute( 'data-pct', '100' ); show( true, i ); }
				} );
			} );
		} );
	}

	/* ---------- Karta: anketa / nálada ---------- */
	function initSidecard() {
		var card = qs( '.js-sidecard' );
		if ( ! card ) { return; }
		var tabPoll = qs( '.js-tab-poll', card );
		var tabMood = qs( '.js-tab-mood', card );
		var pPoll = qs( '.js-panel-poll', card );
		var pMood = qs( '.js-panel-mood', card );
		function tab( mood ) {
			pPoll.hidden = mood;
			pMood.hidden = ! mood;
			tabPoll.classList.toggle( 'is-active', ! mood );
			tabMood.classList.toggle( 'is-active', mood );
			tabPoll.setAttribute( 'aria-selected', mood ? 'false' : 'true' );
			tabMood.setAttribute( 'aria-selected', mood ? 'true' : 'false' );
		}
		tabPoll.addEventListener( 'click', function () { tab( false ); } );
		tabMood.addEventListener( 'click', function () { tab( true ); } );
	}

	/* ---------- Nálada: filtrovanie článkov na úvodnej stránke ---------- */
	function initMood() {
		var grid = qs( '.js-today' );
		var moodBtns = qsa( '.js-mood' );
		if ( ! grid || ! moodBtns.length ) { return; }
		var limit = Number( grid.getAttribute( 'data-limit' ) ) || 4;
		var titleEl = qs( '.js-today-title' );
		var status = qs( '.js-mood-status' );
		var statusText = qs( '.js-mood-text' );
		var emptyEl = qs( '.js-today-empty' );
		var moods = data.moods || [];

		function apply( id ) {
			var mood = moods.filter( function ( m ) { return m.id === id; } )[ 0 ] || null;
			var shown = 0;
			qsa( '.js-card', grid ).forEach( function ( card ) {
				var secs = ( card.getAttribute( 'data-sections' ) || '' ).split( ' ' );
				var match = ! mood || mood.sections.some( function ( s ) { return secs.indexOf( s ) !== -1; } );
				var visible = match && shown < limit;
				if ( visible ) { shown++; }
				card.classList.toggle( 'is-hidden', ! visible );
			} );
			moodBtns.forEach( function ( b ) { b.setAttribute( 'aria-pressed', mood && b.getAttribute( 'data-mood' ) === mood.id ? 'true' : 'false' ); } );
			if ( titleEl ) { titleEl.textContent = mood ? ( titleEl.getAttribute( 'data-mood' ) || 'Pre tvoju náladu' ) : titleEl.getAttribute( 'data-default' ); }
			if ( status ) {
				status.hidden = ! mood;
				if ( mood && statusText ) { statusText.innerHTML = ( i18n.moodNow || '' ) + ' <b>' + esc( mood.label ) + '</b> · ' + esc( mood.sections.join( ' · ' ).toUpperCase() ); }
			}
			if ( emptyEl ) {
				emptyEl.hidden = shown > 0;
				emptyEl.textContent = shown > 0 ? '' : ( i18n.moodNone || '' );
			}
		}

		var current = lsGet( 'relife.mood', '' ) || null;
		apply( current );
		moodBtns.forEach( function ( b ) {
			b.addEventListener( 'click', function () {
				var id = b.getAttribute( 'data-mood' );
				current = current === id ? null : id;
				lsSet( 'relife.mood', current || '' );
				apply( current );
				if ( current ) { track( 'relife_mood_select', { mood: current } ); }
			} );
		} );
		var clear = qs( '.js-mood-clear' );
		if ( clear ) {
			clear.addEventListener( 'click', function () {
				current = null;
				lsSet( 'relife.mood', '' );
				apply( null );
			} );
		}
	}

	/* ---------- Filter starších ankiet ---------- */
	function initPollFilters() {
		var wrap = qs( '.js-poll-filters' );
		if ( ! wrap ) { return; }
		wrap.addEventListener( 'click', function ( ev ) {
			var b = ev.target.closest ? ev.target.closest( '.rl-filter' ) : null;
			if ( ! b ) { return; }
			var f = b.getAttribute( 'data-filter' );
			qsa( '.rl-filter', wrap ).forEach( function ( x ) {
				var on = x === b;
				x.classList.toggle( 'is-active', on );
				x.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			} );
			qsa( '.js-pollcard' ).forEach( function ( c ) {
				c.classList.toggle( 'is-hidden', f !== 'all' && c.getAttribute( 'data-section' ) !== f );
			} );
		} );
	}

	/* ---------- Hľadanie, zdieľanie, progres, spodné menu ---------- */
	function initMisc() {
		var panel = qs( '#rl-search' );
		qsa( '.js-search-toggle' ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				if ( ! panel ) { return; }
				var mp = qs( '#rl-menu' ), mb = qs( '.js-menu-toggle' );
				if ( mp && ! mp.hidden && mb ) { mb.click(); }
				var open = panel.hidden;
				panel.hidden = ! open;
				qsa( '.js-search-toggle' ).forEach( function ( b ) { b.setAttribute( 'aria-expanded', open ? 'true' : 'false' ); } );
				if ( open ) {
					var input = qs( 'input[type="search"]', panel );
					if ( input ) { input.focus(); window.scrollTo( { top: 0, behavior: 'smooth' } ); }
				}
			} );
		} );

		qsa( '.js-share' ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				var payload = { title: btn.getAttribute( 'data-title' ), url: btn.getAttribute( 'data-url' ) };
				if ( navigator.share ) {
					navigator.share( payload ).catch( function () {} );
				} else if ( navigator.clipboard ) {
					navigator.clipboard.writeText( payload.url ).then( function () { btn.textContent = 'Odkaz skopírovaný'; } );
				}
			} );
		} );

		var bar = qs( '.js-progress' );
		var art = qs( '.rl-article__main' );
		if ( bar && art ) {
			var onScroll = function () {
				var r = art.getBoundingClientRect();
				var total = r.height - window.innerHeight * 0.5;
				var pct = Math.min( 100, Math.max( 0, ( -r.top + window.innerHeight * 0.3 ) / total * 100 ) );
				bar.style.width = pct + '%';
			};
			window.addEventListener( 'scroll', onScroll, { passive: true } );
			onScroll();
		}

		/* Plávajúca výzva na ďalší článok: len na mobile, v poslednej tretine čítania článku. */
		var next = qs( '.js-next' );
		var body = qs( '.rl-content' );
		if ( next && body && window.matchMedia ) {
			var mq = window.matchMedia( '(max-width: 760px)' );
			var nkey = 'relife.next.' + next.getAttribute( 'data-post' );
			var closed = false;
			try { closed = window.sessionStorage.getItem( nkey ) === '1'; } catch ( e ) { /* nič */ }
			var shown = false;
			var footer = qs( '.rl-footer' );
			var setNext = function ( on ) {
				if ( on === shown ) { return; }
				shown = on;
				if ( on ) {
					next.hidden = false;
					window.requestAnimationFrame( function () { next.classList.add( 'is-on' ); } );
					track( 'relife_next_shown', { article_id: Number( next.getAttribute( 'data-post' ) ) } );
				} else {
					next.classList.remove( 'is-on' );
					window.setTimeout( function () { if ( ! shown ) { next.hidden = true; } }, 260 );
				}
			};
			var checkNext = function () {
				if ( closed || ! mq.matches ) { setNext( false ); return; }
				var r = body.getBoundingClientRect();
				var vh = window.innerHeight;
				var progress = ( vh - r.top ) / r.height; /* kam až v texte siaha spodok obrazovky */
				var footerVisible = footer && footer.getBoundingClientRect().top < vh;
				setNext( progress >= 0.66 && ! footerVisible );
			};
			window.addEventListener( 'scroll', checkNext, { passive: true } );
			window.addEventListener( 'resize', checkNext );
			next.addEventListener( 'click', function ( ev ) {
				if ( ev.target.closest && ev.target.closest( '.js-next-close' ) ) {
					closed = true;
					try { window.sessionStorage.setItem( nkey, '1' ); } catch ( e ) { /* nič */ }
					setNext( false );
				} else if ( ev.target.closest && ev.target.closest( '.rl-next__link' ) ) {
					track( 'relife_next_click', { article_id: Number( next.getAttribute( 'data-post' ) ) } );
				}
			} );
			checkNext();
		}

		/* Ľavý stĺpec článku: pripne sa len ak sa celý zmestí na obrazovku (bez vnútorného posuvníka). */
		var side = qs( '.rl-sidecol' );
		if ( side ) {
			var fitSide = function () {
				var fits = window.innerWidth > 1100 && side.offsetHeight + 40 <= window.innerHeight;
				side.classList.toggle( 'is-stuck', fits );
			};
			fitSide();
			window.addEventListener( 'resize', fitSide );
			window.addEventListener( 'load', fitSide );
			window.setTimeout( fitSide, 1500 ); /* po dokreslení widgetu (letenky) sa zmení výška */
		}

		var cls = document.body.classList;
		qsa( '.js-tab' ).forEach( function ( a ) {
			var m = a.getAttribute( 'data-match' );
			var active = ( 'home' === m && cls.contains( 'home' ) ) || ( 'saved' === m && cls.contains( 'page-template-template-saved' ) ) || ( 'flights' === m && cls.contains( 'page-template-template-flights' ) ) || ( 'trains' === m && document.body.classList.contains( 'rl-trains-page' ) );
			a.classList.toggle( 'is-active', active );
		} );
	}


	/* ---------- Pridať web na plochu (iOS / Android) ---------- */
	function initInstall() {
		var btn = qs( '.js-install' );
		var sheet = qs( '#rl-install' );
		if ( ! btn || ! sheet ) { return; }
		var standalone = ( window.matchMedia && window.matchMedia( '(display-mode: standalone)' ).matches ) || window.navigator.standalone === true;
		var ua = window.navigator.userAgent || '';
		var isIOS = /iPad|iPhone|iPod/.test( ua ) || ( /Macintosh/.test( ua ) && 'ontouchend' in document );
		var isAndroid = /Android/i.test( ua );
		var deferred = null;
		if ( standalone || ( ! isIOS && ! isAndroid ) ) { return; }   /* už je nainštalované, alebo nejde o mobil */
		btn.hidden = false;
		window.addEventListener( 'beforeinstallprompt', function ( e ) { e.preventDefault(); deferred = e; } );
		window.addEventListener( 'appinstalled', function () { btn.hidden = true; deferred = null; } );
		function setSheet( open ) {
			sheet.hidden = ! open;
			if ( open ) {
				qsa( '.rl-sheet__steps', sheet ).forEach( function ( ol ) { ol.hidden = ol.getAttribute( 'data-os' ) !== ( isIOS ? 'ios' : 'android' ); } );
			}
		}
		function doInstall() {
			if ( deferred ) {   /* Android/Chrome: vlastný inštalačný dialóg prehliadača (jedno ťuknutie) */
				deferred.prompt();
				deferred.userChoice.then( function () { deferred = null; } );
				return;
			}
			setSheet( true );
		}
		btn.addEventListener( 'click', doInstall );

		/* Lišta nad spodným menu: jedno ťuknutie na „Pridať“. Ukáže sa od druhého zobrazenia stránky, po zavretí 30 dní nie. */
		var bar = qs( '.js-installbar' );
		if ( bar ) {
			var KEY = 'rl_inst', now = Date.now(), st = {};
			try { st = JSON.parse( window.localStorage.getItem( KEY ) || '{}' ) || {}; } catch ( e ) { st = {}; }
			st.n = ( st.n || 0 ) + 1;
			try { window.localStorage.setItem( KEY, JSON.stringify( st ) ); } catch ( e ) { /* súkromný režim */ }
			var snoozed = st.until && now < st.until;
			if ( st.n >= 2 && ! snoozed ) {
				window.setTimeout( function () { bar.hidden = false; }, 2500 );
			}
			qs( '.js-installbar-go', bar ).addEventListener( 'click', function () {
				bar.hidden = true;
				st.until = now + 30 * 864e5;
				try { window.localStorage.setItem( KEY, JSON.stringify( st ) ); } catch ( e ) { /* nič */ }
				doInstall();
			} );
			qs( '.js-installbar-x', bar ).addEventListener( 'click', function () {
				bar.hidden = true;
				st.until = now + 30 * 864e5;
				try { window.localStorage.setItem( KEY, JSON.stringify( st ) ); } catch ( e ) { /* nič */ }
			} );
			window.addEventListener( 'appinstalled', function () { bar.hidden = true; } );
		}
		qsa( '.js-install-close', sheet ).forEach( function ( x ) { x.addEventListener( 'click', function () { setSheet( false ); } ); } );
		document.addEventListener( 'keydown', function ( ev ) { if ( ev.key === 'Escape' && ! sheet.hidden ) { setSheet( false ); } } );
	}

	/* ---------- Rozbaľovacie menu Sekcie (mobil) ---------- */
	function initMenu() {
		var btn = qs( '.js-menu-toggle' );
		var panel = qs( '#rl-menu' );
		if ( ! btn || ! panel ) { return; }
		function setOpen( open ) {
			panel.hidden = ! open;
			btn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			btn.classList.toggle( 'is-active', open );
			btn.setAttribute( 'aria-label', btn.getAttribute( open ? 'data-open-label' : 'data-closed-label' ) || '' );
			document.documentElement.classList.toggle( 'rl-lock', open );
			if ( open ) { panel.scrollTop = 0; }
		}
		btn.addEventListener( 'click', function () { setOpen( panel.hidden ); } );
		panel.addEventListener( 'click', function ( ev ) {
			if ( ev.target.closest && ev.target.closest( 'a' ) ) { setOpen( false ); }
		} );
		document.addEventListener( 'keydown', function ( ev ) {
			if ( ev.key === 'Escape' && ! panel.hidden ) { setOpen( false ); btn.focus(); }
		} );
		window.addEventListener( 'resize', function () {
			if ( window.innerWidth > 760 && ! panel.hidden ) { setOpen( false ); }
		} );
	}

	function initShare() {
		var box = document.querySelector( '.js-sharebox' );
		if ( ! box ) { return; }
		var url = box.getAttribute( 'data-url' ) || location.href;
		var title = box.getAttribute( 'data-title' ) || document.title;
		var nat = box.querySelector( '.js-share-native' );
		if ( nat && navigator.share ) {
			nat.hidden = false;
			nat.addEventListener( 'click', function () {
				navigator.share( { title: title, url: url } ).catch( function () {} );
			} );
		}
		var copy = box.querySelector( '.js-share-copy' );
		if ( copy ) {
			copy.addEventListener( 'click', function () {
				var t = copy.querySelector( '.js-share-copy-t' );
				var old = t ? t.textContent : '';
				function done() {
					if ( ! t ) { return; }
					t.textContent = copy.getAttribute( 'data-done' ) || 'OK';
					copy.classList.add( 'is-done' );
					setTimeout( function () { t.textContent = old; copy.classList.remove( 'is-done' ); }, 1800 );
				}
				function legacy() {
					var ta = document.createElement( 'textarea' );
					ta.value = url; ta.setAttribute( 'readonly', '' ); ta.style.position = 'fixed'; ta.style.opacity = '0';
					document.body.appendChild( ta ); ta.select();
					try { if ( document.execCommand( 'copy' ) ) { done(); } } catch ( e ) {}
					document.body.removeChild( ta );
				}
				if ( navigator.clipboard && navigator.clipboard.writeText ) {
					navigator.clipboard.writeText( url ).then( done, legacy );
				} else {
					legacy();
				}
			} );
		}
	}

	/** Tlačidlo „Kopírovať“ pri e-maile (Inzercia). */
	function initCopyMail() {
		qsa( '.js-copy-mail' ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				var txt = btn.getAttribute( 'data-copy' ) || '';
				var t = btn.querySelector( '.js-copy-mail-t' );
				var old = t ? t.textContent : '';
				function done() {
					if ( ! t ) { return; }
					t.textContent = btn.getAttribute( 'data-done' ) || 'OK';
					btn.classList.add( 'is-done' );
					setTimeout( function () { t.textContent = old; btn.classList.remove( 'is-done' ); }, 1800 );
				}
				function legacy() {
					var ta = document.createElement( 'textarea' );
					ta.value = txt; ta.setAttribute( 'readonly', '' ); ta.style.position = 'fixed'; ta.style.opacity = '0';
					document.body.appendChild( ta ); ta.select();
					try { if ( document.execCommand( 'copy' ) ) { done(); } } catch ( e ) {}
					document.body.removeChild( ta );
				}
				if ( navigator.clipboard && navigator.clipboard.writeText ) {
					navigator.clipboard.writeText( txt ).then( done, legacy );
				} else {
					legacy();
				}
			} );
		} );
	}

	function init() {
		updateSavedUI();
		initCopyMail();
		initPoll();
		initSidecard();
		initMood();
		initPollFilters();
		initMisc();
		initMenu();
		initInstall();
		initFlightsOrigin();
		initCharts();
		initShare();
		renderSavedPage();
		document.documentElement.classList.add( 'rl-ready' );
	}
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
