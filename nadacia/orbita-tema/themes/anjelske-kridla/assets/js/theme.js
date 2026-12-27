/* ═══════════════════════════════════════════════════════════════
   Téma Anjelské krídla pre Orbita CMS
   Obsah sa vykresľuje na serveri; skript sa stará len o správanie.
   ═══════════════════════════════════════════════════════════════ */
(function () {
	'use strict';

	var $ = function (s, k) { return (k || document).querySelector(s); };
	var $$ = function (s, k) { return Array.prototype.slice.call((k || document).querySelectorAll(s)); };
	var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	/* ── 1) NAVIGÁCIA ─────────────────────────────────────────── */
	(function () {
		var nav = $('#nav'), burger = $('#burger'), links = $('#navLinks'), progress = $('#navProgress');
		if (!nav) return;

		if (burger && links) {
			burger.addEventListener('click', function () {
				var open = nav.classList.toggle('is-open');
				burger.setAttribute('aria-expanded', open ? 'true' : 'false');
				burger.setAttribute('aria-label', open ? 'Zavrieť menu' : 'Otvoriť menu');
			});
			links.addEventListener('click', function (e) {
				if (e.target.closest('a') && nav.classList.contains('is-open')) {
					nav.classList.remove('is-open');
					burger.setAttribute('aria-expanded', 'false');
				}
			});
		}

		var sekcie = $$('section[id]');
		function onScroll() {
			nav.classList.toggle('is-stuck', window.scrollY > 10);
			if (progress) {
				var h = document.documentElement.scrollHeight - window.innerHeight;
				progress.style.transform = 'scaleX(' + (h > 0 ? Math.min(1, window.scrollY / h) : 0) + ')';
			}
			var y = window.scrollY + (nav.offsetHeight || 100) + 40, aktivna = '';
			sekcie.forEach(function (s) { if (s.offsetTop <= y) aktivna = s.id; });
			$$('a[href^="#"]', nav).forEach(function (a) {
				a.classList.toggle('is-active', a.getAttribute('href') === '#' + aktivna);
			});
		}
		onScroll();
		window.addEventListener('scroll', onScroll, { passive: true });
		window.addEventListener('resize', onScroll);

		var top = $('#toTop');
		if (top) {
			window.addEventListener('scroll', function () {
				top.classList.toggle('is-on', window.scrollY > 700);
			}, { passive: true });
			top.addEventListener('click', function () {
				window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' });
			});
		}
	})();

	/* ── 2) ODHAĽOVANIE PRI SCROLLOVANÍ ───────────────────────── */
	(function () {
		var ciele = $$('.reveal');
		if (!ciele.length) return;
		if (reduce || !('IntersectionObserver' in window)) {
			ciele.forEach(function (el) { el.classList.add('is-in'); });
			return;
		}
		var io = new IntersectionObserver(function (zaznamy) {
			zaznamy.forEach(function (z) {
				if (z.isIntersecting) { z.target.classList.add('is-in'); io.unobserve(z.target); }
			});
		}, { rootMargin: '0px 0px -10% 0px', threshold: 0.08 });
		ciele.forEach(function (el) { io.observe(el); });
	})();

	/* ── 3) POČÍTADLÁ ─────────────────────────────────────────── */
	(function () {
		var cisla = $$('[data-count]');
		if (!cisla.length) return;
		function bez(el) {
			var to = parseInt(el.dataset.count, 10) || 0, suf = el.dataset.suffix || '';
			if (reduce) { el.innerHTML = to + suf; return; }
			var t0 = performance.now();
			(function krok(t) {
				var p = Math.min(1, (t - t0) / 1400);
				el.innerHTML = Math.round(to * (1 - Math.pow(1 - p, 3))) + suf;
				if (p < 1) requestAnimationFrame(krok);
			})(t0);
		}
		if (!('IntersectionObserver' in window)) { cisla.forEach(bez); return; }
		var io = new IntersectionObserver(function (z) {
			z.forEach(function (x) { if (x.isIntersecting) { bez(x.target); io.unobserve(x.target); } });
		}, { threshold: 0.4 });
		cisla.forEach(function (el) { io.observe(el); });
	})();

	/* ── 4) HERO: posuvač fotiek a textov ─────────────────────── */
	$$('.hero').forEach(function (hero) {
		var slides = $$('.hero__slide', hero);
		var texty = $$('.hero__text', hero);
		var play = $('[data-hero="play"]', hero);
		if (slides.length < 1) return;

		var dur = parseInt(hero.dataset.dur, 10) || 6500;
		var cur = 0, timer = null, bezi = !reduce && slides.length > 1;
		var ring = play ? $('.hero__ring-fg', play) : null;
		if (play) play.style.setProperty('--ak-ring-dur', (dur / 1000) + 's');
		if (play && slides.length < 2) play.hidden = true;

		function prstenec(odznova) {   // prstenec ukazuje, koľko ostáva do ďalšej snímky
			if (!play) return;
			if (odznova && ring) { ring.style.animation = 'none'; void ring.offsetWidth; ring.style.animation = ''; }
			play.classList.toggle('is-running', bezi && !!timer);
		}

		/* Prstenec a prepnutie snímky majú jedny hodiny: keď prstenec dobehne,
		   posunie sa snímka. Keď prehliadač animácie nekreslí, slúži záložný časovač. */
		var pouzijPrstenec = !!ring && !reduce && typeof ring.getAnimations === 'function';
		if (ring) ring.addEventListener('animationiteration', function () { if (bezi && timer) zobraz(cur + 1); });

		function zobraz(i) {
			i = (i + slides.length) % slides.length;
			[slides, texty].forEach(function (skupina) {
				if (!skupina[cur] || !skupina[i]) return;
				skupina[cur].classList.remove('is-on');
				skupina[i].classList.add('is-on');
				if (skupina === slides) {
					skupina[cur].setAttribute('aria-hidden', 'true');
					skupina[i].setAttribute('aria-hidden', 'false');
				} else {
					skupina[cur].hidden = true;
					skupina[i].hidden = false;
				}
			});
			cur = i;
		}
		function spusti() {
			zastav();
			if (!bezi || slides.length < 2) { prstenec(false); return; }
			timer = pouzijPrstenec
				? true                                   // snímku posúva prstenec cez animationiteration
				: setInterval(function () { zobraz(cur + 1); prstenec(true); }, dur);
			prstenec(true);
		}
		function zastav() { if (timer && timer !== true) clearInterval(timer); timer = null; prstenec(false); }
		function stav() {
			if (!play) return;
			play.classList.toggle('is-paused', !bezi);
			play.setAttribute('aria-pressed', bezi ? 'false' : 'true');
			play.setAttribute('aria-label', bezi ? 'Pozastaviť automatické prehrávanie' : 'Spustiť automatické prehrávanie');
		}

		$$('[data-hero]', hero).forEach(function (btn) {
			btn.addEventListener('click', function () {
				var akcia = btn.dataset.hero;
				if (akcia === 'play') { bezi = !bezi; bezi ? spusti() : zastav(); stav(); return; }
				zobraz(cur + (akcia === 'next' ? 1 : -1));
				if (bezi) spusti();
			});
		});

		var x0 = null;
		var media = $('.hero__media', hero);
		if (media) {
			media.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
			media.addEventListener('touchend', function (e) {
				if (x0 === null) return;
				var d = e.changedTouches[0].clientX - x0;
				if (Math.abs(d) > 40) { zobraz(cur + (d < 0 ? 1 : -1)); if (bezi) spusti(); }
				x0 = null;
			}, { passive: true });
		}

		hero.addEventListener('mouseenter', function () { if (bezi) zastav(); });
		hero.addEventListener('mouseleave', function () { if (bezi) spusti(); });
		document.addEventListener('visibilitychange', function () { document.hidden ? zastav() : (bezi && spusti()); });

		stav();
		spusti();
	});

	/* ── 5) KARUSEL ČLÁNKOV ───────────────────────────────────── */
	$$('[data-posts-track]').forEach(function (track) {
		var sekcia = track.closest('section');
		var karty = $$('.post', track);
		var dots = $('[data-posts-dots]', sekcia);
		if (!karty.length) return;

		var krok = function () {
			return karty.length > 1
				? karty[1].getBoundingClientRect().left - karty[0].getBoundingClientRect().left
				: karty[0].getBoundingClientRect().width;
		};
		var maxScroll = function () { return track.scrollWidth - track.clientWidth; };

		function naStranu(n) { track.scrollTo({ left: n * track.clientWidth, behavior: reduce ? 'auto' : 'smooth' }); }
		function stran() { return Math.max(1, Math.ceil(track.scrollWidth / Math.max(1, track.clientWidth))); }

		function kresliDots() {
			if (!dots) return;
			var p = stran();
			if (p < 2) { dots.innerHTML = ''; return; }
			dots.innerHTML = '';
			for (var i = 0; i < p; i++) {
				var b = document.createElement('button');
				b.className = 'slider__dot';
				b.type = 'button';
				b.setAttribute('role', 'tab');
				b.setAttribute('aria-label', 'Zobraziť články ' + (i + 1) + '. skupiny');
				b.dataset.page = String(i);
				dots.appendChild(b);
			}
			oznac();
		}
		function oznac() {
			if (!dots) return;
			var akt = Math.round(track.scrollLeft / Math.max(1, track.clientWidth));
			$$('.slider__dot', dots).forEach(function (d, i) {
				d.classList.toggle('is-active', i === akt);
				d.setAttribute('aria-selected', i === akt ? 'true' : 'false');
			});
			$$('[data-posts]', sekcia).forEach(function (a) {
				var next = a.dataset.posts === 'next';
				a.disabled = next ? track.scrollLeft >= maxScroll() - 2 : track.scrollLeft <= 2;
			});
		}

		$$('[data-posts]', sekcia).forEach(function (btn) {
			btn.addEventListener('click', function () {
				track.scrollBy({ left: (btn.dataset.posts === 'next' ? 1 : -1) * krok() * 2, behavior: reduce ? 'auto' : 'smooth' });
			});
		});
		if (dots) dots.addEventListener('click', function (e) {
			var d = e.target.closest('.slider__dot');
			if (d) naStranu(parseInt(d.dataset.page, 10));
		});
		track.addEventListener('scroll', function () {
			clearTimeout(track._t);
			track._t = setTimeout(oznac, 80);
		}, { passive: true });
		window.addEventListener('resize', function () { clearTimeout(track._r); track._r = setTimeout(kresliDots, 150); });

		kresliDots();
	});

	/* ── 6) GALÉRIA A LIGHTBOX ────────────────────────────────── */
	(function () {
		var gal = $('[data-gal]');
		var lb = $('#lb');
		if (!gal || !lb) return;
		var polozky = $$('.gal__item', gal);
		var img = $('#lbImg'), cap = $('#lbCap'), count = $('#lbCount');
		var i = 0, poslednyFokus = null;

		function otvor(n) {
			i = (n + polozky.length) % polozky.length;
			var f = polozky[i], o = $('img', f);
			img.src = o.src;
			img.alt = o.alt;
			cap.textContent = o.alt;
			count.textContent = (i + 1) + ' / ' + polozky.length;
			if (lb.hidden) {
				poslednyFokus = document.activeElement;
				lb.hidden = false;
				document.documentElement.classList.add('lb-open');
				$('#lbClose').focus();
			}
		}
		function zavri() {
			lb.hidden = true;
			document.documentElement.classList.remove('lb-open');
			if (poslednyFokus) poslednyFokus.focus();
		}

		gal.addEventListener('click', function (e) {
			var f = e.target.closest('.gal__item');
			if (f) otvor(parseInt(f.dataset.i, 10));
		});
		gal.addEventListener('keydown', function (e) {
			var f = e.target.closest('.gal__item');
			if (f && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); otvor(parseInt(f.dataset.i, 10)); }
		});
		$('#lbClose').addEventListener('click', zavri);
		$('#lbPrev').addEventListener('click', function () { otvor(i - 1); });
		$('#lbNext').addEventListener('click', function () { otvor(i + 1); });
		lb.addEventListener('click', function (e) { if (e.target === lb) zavri(); });
		document.addEventListener('keydown', function (e) {
			if (lb.hidden) return;
			if (e.key === 'Escape') zavri();
			if (e.key === 'ArrowLeft') otvor(i - 1);
			if (e.key === 'ArrowRight') otvor(i + 1);
		});

		var x0 = null;
		lb.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
		lb.addEventListener('touchend', function (e) {
			if (x0 === null) return;
			var d = e.changedTouches[0].clientX - x0;
			if (Math.abs(d) > 40) otvor(i + (d < 0 ? 1 : -1));
			x0 = null;
		}, { passive: true });
	})();

	/* ── 7) OZNAM A KOPÍROVANIE ───────────────────────────────── */
	var toast = $('#toast');
	function oznam(text) {
		if (!toast) return;
		toast.textContent = text;
		toast.classList.add('is-on');
		clearTimeout(toast._t);
		toast._t = setTimeout(function () { toast.classList.remove('is-on'); }, 2600);
	}

	document.addEventListener('click', function (e) {
		var btn = e.target.closest('[data-copy]');
		if (!btn) return;
		var text = btn.dataset.copy;
		function hotovo() {
			btn.classList.add('is-done');
			setTimeout(function () { btn.classList.remove('is-done'); }, 1600);
			oznam('Skopírované do schránky: ' + text);
		}
		if (navigator.clipboard && window.isSecureContext) {
			navigator.clipboard.writeText(text).then(hotovo, function () { oznam('Kopírovanie sa nepodarilo, skopírujte údaj ručne.'); });
		} else {
			var t = document.createElement('textarea');
			t.value = text; t.style.position = 'fixed'; t.style.opacity = '0';
			document.body.appendChild(t); t.select();
			try { document.execCommand('copy'); hotovo(); } catch (err) { oznam('Kopírovanie sa nepodarilo.'); }
			document.body.removeChild(t);
		}
	});

	/* ── 8) TLAČIVÁ BEZ SÚBORU ────────────────────────────────── */
	$$('a[data-doc]').forEach(function (a) {
		a.addEventListener('click', function (e) {
			var href = a.getAttribute('href') || '';
			if (href === '' || href === '#') {
				e.preventDefault();
				oznam('Tlačivo „' + a.dataset.doc + '“ ešte nie je nahraté. Doplňte ho v administrácii.');
			}
		});
	});

	/* ── 9) KONTAKTNÝ FORMULÁR ────────────────────────────────── */
	$$('[data-form]').forEach(function (form) {
		var tema = $('#ftopic', form);
		var vstup = $('#ffile', form);
		var zoznam = $('[data-file-list]', form);
		var hint = $('[data-file-hint]', form);
		var subory = [];

		/* prílohy sa zapínajú v nastavení bloku, nie podľa témy správy */

		if (vstup && zoznam) vstup.addEventListener('change', function () {
			subory = Array.prototype.map.call(vstup.files, function (f) { return f.name; });
			zoznam.innerHTML = '';
			subory.forEach(function (n) {
				var li = document.createElement('li');
				li.textContent = n;
				zoznam.appendChild(li);
			});
			if (hint) hint.hidden = subory.length === 0;
		});

		function chyba(pole, zapni) {
			var em = $('.err[data-for="' + pole.id + '"]', form);
			if (em) em.classList.toggle('is-bad', zapni);
			pole.setAttribute('aria-invalid', zapni ? 'true' : 'false');
		}

		form.addEventListener('submit', function (e) {
			e.preventDefault();
			var meno = $('#fname', form), mail = $('#femail', form), sprava = $('#fmsg', form), gdpr = $('#fgdpr', form);
			var zle = false;
			[[meno, meno.value.trim().length >= 2], [mail, /^[^\s@]+@[^\s@]+\.[a-z]{2,}$/i.test(mail.value.trim())],
			 [sprava, sprava.value.trim().length >= 10], [gdpr, gdpr.checked]].forEach(function (p) {
				chyba(p[0], !p[1]);
				if (!p[1] && !zle) { zle = true; p[0].focus(); }
			});
			if (zle) { oznam('Skontrolujte, prosím, vyznačené polia.'); return; }

			var prijemca = form.dataset.prijemca || '';
			var telo = 'Meno: ' + meno.value.trim() + '\nE-mail: ' + mail.value.trim()
				+ (tema ? '\nTéma: ' + tema.value : '')
				+ '\n\n' + sprava.value.trim()
				+ (subory.length ? '\n\nPrílohy (pripojte ich, prosím, k tomuto e-mailu):\n- ' + subory.join('\n- ') : '');
			var odkaz = 'mailto:' + encodeURIComponent(prijemca)
				+ '?subject=' + encodeURIComponent((tema ? tema.value : 'Správa z webu') + ' — web nadácie')
				+ '&body=' + encodeURIComponent(telo);
			if (!prijemca) { oznam('V administrácii doplňte e-mail pre formulár.'); return; }
			window.location.href = odkaz;
			oznam(subory.length ? 'Otvárame e-mail — nezabudnite pripojiť prílohy.' : 'Otvárame váš e-mailový program.');
		});
	});

	/* ── 12) POTREBUJÚ POMOC ──────────────────────────────────── */
	(function () {
		var sekcia = $('[data-pomoc]');
		if (!sekcia) return;
		var karty = $$('[data-pomoc-karta]', sekcia);
		var hladanie = $('[data-pomoc-hladanie]', sekcia);
		var dalsie = $('[data-pomoc-dalsie]', sekcia);
		var prazdne = $('[data-pomoc-prazdne]', sekcia);
		var okno = $('[data-pomoc-okno]', sekcia);
		var ciel = $('[data-pomoc-ciel]', sekcia);
		var vratFokus = null;

		function filtruj() {
			var q = hladanie ? hladanie.value.trim().toLowerCase() : '';
			var vidno = 0;
			if (q !== '') karty.forEach(function (k) { k.classList.remove('is-skryty'); });
			karty.forEach(function (k) {
				var sedi = q === '' || (k.getAttribute('data-hladat') || '').indexOf(q) !== -1;
				k.hidden = !sedi;
				if (sedi && !k.classList.contains('is-skryty')) vidno++;
			});
			if (dalsie) dalsie.hidden = q !== '' || !sekcia.querySelector('.is-skryty');
			if (prazdne) prazdne.hidden = vidno !== 0;
		}
		if (hladanie) hladanie.addEventListener('input', filtruj);
		if (dalsie) dalsie.addEventListener('click', function () {
			karty.filter(function (k) { return k.classList.contains('is-skryty'); })
				.slice(0, 12).forEach(function (k) { k.classList.remove('is-skryty'); });
			dalsie.hidden = !sekcia.querySelector('.is-skryty');
		});

		function otvor(id) {
			var sablona = $('[data-pomoc-obsah="' + id + '"]', sekcia);
			if (!sablona || !okno || !ciel) return;
			ciel.innerHTML = '';
			ciel.appendChild(sablona.content.cloneNode(true));
			okno.hidden = false;
			document.body.style.overflow = 'hidden';
			var x = $('.pomocm__x', okno);
			if (x) x.focus();
		}
		function zavri() {
			if (!okno || okno.hidden) return;
			okno.hidden = true;
			ciel.innerHTML = '';
			document.body.style.overflow = '';
			if (vratFokus) { vratFokus.focus(); vratFokus = null; }
		}
		sekcia.addEventListener('click', function (e) {
			var tl = e.target.closest('[data-pomoc-otvor]');
			if (tl) { vratFokus = tl; otvor(tl.getAttribute('data-pomoc-otvor')); return; }
			if (e.target.closest('[data-pomoc-zavri]')) zavri();
		});
		document.addEventListener('keydown', function (e) { if (e.key === 'Escape') zavri(); });
	})();

})();
