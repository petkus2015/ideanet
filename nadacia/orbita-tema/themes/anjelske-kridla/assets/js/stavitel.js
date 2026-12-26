/* Náhľad v stavidle: výber blokov klikom a ohlasovanie panelu v administrácii. */
(function () {
	'use strict';
	if (window.top === window.self) return;      // len vo vnútri stavidla
	document.documentElement.classList.add('ak-stavitel');

	var bloky = [].slice.call(document.querySelectorAll('.ak-bb'));
	var vybrany = null;

	bloky.forEach(function (el) {
		var s = document.createElement('div');
		s.className = 'ak-bb__stitok';
		s.innerHTML = '<span>' + (el.dataset.akNazov || 'Blok') + '</span><button type="button">Upraviť</button>';
		el.insertBefore(s, el.firstChild);
		el.addEventListener('click', function (e) {
			e.preventDefault();
			e.stopPropagation();
			posli(el.dataset.akBlok);
		});
	});

	/* odkazy a formuláre v náhľade nikam nevedú */
	document.addEventListener('click', function (e) {
		var a = e.target.closest('a');
		if (a) e.preventDefault();
	}, true);
	document.addEventListener('submit', function (e) { e.preventDefault(); }, true);

	function posli(id) {
		oznac(id);
		parent.postMessage({ ak: 'vybrany', id: id }, '*');
	}
	function oznac(id) {
		if (vybrany) vybrany.classList.remove('is-vybrany');
		vybrany = bloky.filter(function (b) { return b.dataset.akBlok === id; })[0] || null;
		if (vybrany) vybrany.classList.add('is-vybrany');
	}

	window.addEventListener('message', function (e) {
		var d = e.data || {};
		if (d.ak !== 'ukaz') return;
		oznac(d.id);
		if (vybrany) vybrany.scrollIntoView({ behavior: 'smooth', block: 'center' });
	});

	parent.postMessage({ ak: 'pripraveny', pocet: bloky.length }, '*');
})();
