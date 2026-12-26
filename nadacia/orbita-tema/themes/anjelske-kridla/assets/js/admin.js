/* Stavidlo úvodnej stránky: panel s blokmi vľavo, živý náhľad vpravo. */
(function () {
	'use strict';

	/* ── záložky Obsah / Štýl ─────────────────────────────────────────── */
	function zalozky(kde) {
		kde.querySelectorAll('.ak-tabs').forEach(function (tabs) {
			tabs.addEventListener('click', function (e) {
				var b = e.target.closest('button[data-tab]');
				if (!b) return;
				e.preventDefault();
				tabs.querySelectorAll('button').forEach(function (x) { x.classList.toggle('on', x === b); });
				tabs.parentNode.querySelectorAll('.ak-pane').forEach(function (p) { p.hidden = p.dataset.pane !== b.dataset.tab; });
			});
		});
	}

	/* ── opakovateľné položky (riadky s poliami) ──────────────────────── */
	function syncRepeater(rep) {
		var out = [];
		rep.querySelectorAll('.ak-row').forEach(function (row) {
			var vals = [];
			row.querySelectorAll('input').forEach(function (i) { vals.push(i.value.replace(/\|/g, '/').trim()); });
			while (vals.length && vals[vals.length - 1] === '') vals.pop();
			if (vals.join('') !== '') out.push(vals.join(' | '));
		});
		rep.parentNode.querySelector('textarea').value = out.join('\n');
	}

	function makeRow(rep, values) {
		var cols = JSON.parse(rep.dataset.cols);
		var row = document.createElement('div');
		row.className = 'ak-row';
		var inner = '<div class="ak-cols">';
		cols.forEach(function (c, i) {
			var v = (values && values[i] ? values[i] : '').replace(/"/g, '&quot;');
			inner += '<div><span class="ak-lab">' + c + '</span><input type="text" value="' + v + '"></div>';
		});
		inner += '</div><div class="ak-rowacts">'
			+ '<button type="button" class="ak-ib" data-m="up" title="Posunúť vyššie">↑</button>'
			+ '<button type="button" class="ak-ib" data-m="down" title="Posunúť nižšie">↓</button>'
			+ '<button type="button" class="ak-ib d" data-m="del" title="Odobrať položku">✕</button></div>';
		row.innerHTML = inner;
		return row;
	}

	function opakovace(kde) {
		kde.querySelectorAll('[data-repeater]').forEach(function (rep) {
			if (rep.dataset.hotovo) return;
			rep.dataset.hotovo = '1';
			var ta = rep.parentNode.querySelector('textarea');
			ta.hidden = true;
			(ta.value ? ta.value.split(/\r?\n/) : []).forEach(function (line) {
				if (line.trim() !== '') rep.appendChild(makeRow(rep, line.split('|').map(function (s) { return s.trim(); })));
			});
			rep.addEventListener('click', function (e) {
				var b = e.target.closest('button[data-m]');
				if (!b) return;
				var row = b.closest('.ak-row');
				if (b.dataset.m === 'del') { row.remove(); }
				else if (b.dataset.m === 'up' && row.previousElementSibling) { rep.insertBefore(row, row.previousElementSibling); }
				else if (b.dataset.m === 'down' && row.nextElementSibling) { rep.insertBefore(row.nextElementSibling, row); }
				syncRepeater(rep);
			});
			rep.addEventListener('input', function () { syncRepeater(rep); });
			var add = rep.parentNode.querySelector('[data-add]');
			if (add) add.addEventListener('click', function () {
				rep.appendChild(makeRow(rep, []));
				rep.lastElementChild.querySelector('input').focus();
				syncRepeater(rep);
			});
		});
	}

	zalozky(document);
	opakovace(document);

	/* ── stavidlo ─────────────────────────────────────────────────────── */
	var build = document.getElementById('ak-build');
	if (!build) return;

	var panel = document.getElementById('ak-panel');
	var ramec = document.getElementById('ak-ramec');
	var stav = document.getElementById('ak-stav');
	var zaklad = build.dataset.zaklad;
	var vybrany = build.dataset.blok || '';
	var pripraveny = false;

	function hlas(text, zle) {
		stav.textContent = text || '';
		stav.classList.toggle('zle', !!zle);
		if (text) setTimeout(function () { if (stav.textContent === text) stav.textContent = ''; }, 2600);
	}

	function nacitaj(cast, blok) {
		var u = zaklad + (zaklad.indexOf('?') > -1 ? '&' : '?') + 'cast=' + cast + (blok ? '&b=' + encodeURIComponent(blok) : '');
		return fetch(u, { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (html) {
			panel.innerHTML = html;
			zalozky(panel);
			opakovace(panel);
			oznacVZozname();
			return html;
		});
	}

	function obnovNahlad(blok) {
		pripraveny = false;
		var u = ramec.src.split('#')[0];
		ramec.src = u + (u.indexOf('ak_t=') > -1 ? '' : (u.indexOf('?') > -1 ? '&' : '?') + 'ak_t=') + Date.now();
		if (blok) vybrany = blok;
	}

	function oznacVZozname() {
		panel.querySelectorAll('.ak-block').forEach(function (el) {
			el.classList.toggle('on', el.dataset.id === vybrany);
		});
	}

	function posli(form) {
		var data = new FormData(form);
		return fetch(zaklad, { method: 'POST', body: data, credentials: 'same-origin', headers: { 'X-AK': '1' } })
			.then(function (r) { return r.json(); })
			.catch(function () { return { ok: false, sprava: 'Zmenu sa nepodarilo uložiť.' }; });
	}

	/* kliky v paneli */
	panel.addEventListener('click', function (e) {
		var otvor = e.target.closest('[data-otvor]');
		if (otvor) { vybrany = otvor.dataset.otvor; nacitaj('blok', vybrany); ukazVNahlade(vybrany); return; }
		if (e.target.closest('[data-pridat]')) { nacitaj('pridat'); return; }
		if (e.target.closest('[data-spat]')) { nacitaj('zoznam'); return; }
	});

	/* formuláre v paneli idú cez fetch, stránka sa neobnovuje */
	panel.addEventListener('submit', function (e) {
		var form = e.target.closest('form[data-ak]');
		if (!form) return;
		e.preventDefault();
		var btn = e.submitter || form.querySelector('button');
		if (btn && btn.dataset.potvrd && !confirm(btn.dataset.potvrd)) return;
		if (btn && btn.name) { var h = document.createElement('input'); h.type = 'hidden'; h.name = btn.name; h.value = btn.value || '1'; form.appendChild(h); }
		hlas('Ukladám…');
		posli(form).then(function (r) {
			hlas(r.sprava || (r.ok ? 'Uložené.' : 'Nepodarilo sa.'), !r.ok);
			if (r.blok) vybrany = r.blok;          // pridaný, zduplikovaný alebo uložený blok ostane otvorený
			obnovNahlad();
			return nacitaj(r.blok ? 'blok' : 'zoznam', r.blok || vybrany);
		});
	});

	/* presúvanie blokov myšou */
	var tiahnuty = null;
	panel.addEventListener('dragstart', function (e) {
		var el = e.target.closest('.ak-block');
		if (!el) return;
		tiahnuty = el; el.classList.add('drag');
		e.dataTransfer.effectAllowed = 'move';
		try { e.dataTransfer.setData('text/plain', el.dataset.id); } catch (err) {}
	});
	panel.addEventListener('dragover', function (e) {
		var el = e.target.closest('.ak-block');
		if (!tiahnuty || !el || el === tiahnuty) return;
		e.preventDefault();
		var r = el.getBoundingClientRect();
		el.parentNode.insertBefore(tiahnuty, (e.clientY - r.top) / r.height > .5 ? el.nextSibling : el);
	});
	panel.addEventListener('dragend', function () {
		if (!tiahnuty) return;
		tiahnuty.classList.remove('drag');
		tiahnuty = null;
		var zoznam = panel.querySelector('#ak-blocks');
		var f = panel.querySelector('#ak-order');
		if (!zoznam || !f) return;
		f.querySelector('input[name="poradie"]').value = [].map.call(zoznam.querySelectorAll('.ak-block'), function (x) { return x.dataset.id; }).join(',');
		hlas('Ukladám poradie…');
		posli(f).then(function (r) { hlas(r.sprava, !r.ok); obnovNahlad(); });
	});

	/* náhľad: výber bloku klikom priamo na stránke */
	window.addEventListener('message', function (e) {
		var d = e.data || {};
		if (d.ak === 'pripraveny') {
			pripraveny = true;
			if (vybrany) ukazVNahlade(vybrany);
			return;
		}
		if (d.ak === 'vybrany' && d.id) {
			vybrany = d.id;
			nacitaj('blok', d.id);
		}
	});

	function ukazVNahlade(id) {
		if (!pripraveny || !ramec.contentWindow) return;
		ramec.contentWindow.postMessage({ ak: 'ukaz', id: id }, '*');
	}

	/* šírka náhľadu a obnovenie */
	build.querySelectorAll('[data-sirka]').forEach(function (b) {
		b.addEventListener('click', function () {
			build.querySelectorAll('[data-sirka]').forEach(function (x) { x.classList.toggle('on', x === b); });
			ramec.style.maxWidth = b.dataset.sirka ? b.dataset.sirka + 'px' : '';
		});
	});
	document.getElementById('ak-obnovit').addEventListener('click', function () { obnovNahlad(); });

	if (vybrany) nacitaj('blok', vybrany);
})();
