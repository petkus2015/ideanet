/* Správa blokov témy: opakovateľné riadky, záložky, presúvanie myšou. */
(function () {
	'use strict';

	/* ── záložky Obsah / Štýl ─────────────────────────────────────────── */
	document.querySelectorAll('.ak-tabs').forEach(function (tabs) {
		tabs.addEventListener('click', function (e) {
			var b = e.target.closest('button[data-tab]');
			if (!b) return;
			e.preventDefault();
			tabs.querySelectorAll('button').forEach(function (x) { x.classList.toggle('on', x === b); });
			document.querySelectorAll('.ak-pane').forEach(function (p) { p.hidden = p.dataset.pane !== b.dataset.tab; });
		});
	});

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

	document.querySelectorAll('[data-repeater]').forEach(function (rep) {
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

	/* ── presúvanie blokov myšou ──────────────────────────────────────── */
	var list = document.getElementById('ak-blocks');
	if (!list) return;
	var dragged = null;

	list.querySelectorAll('.ak-block').forEach(function (el) {
		el.addEventListener('dragstart', function (e) {
			dragged = el; el.classList.add('drag');
			e.dataTransfer.effectAllowed = 'move';
			try { e.dataTransfer.setData('text/plain', el.dataset.id); } catch (err) {}
		});
		el.addEventListener('dragend', function () {
			el.classList.remove('drag');
			list.querySelectorAll('.over').forEach(function (x) { x.classList.remove('over'); });
			if (dragged) ulozPoradie();
			dragged = null;
		});
		el.addEventListener('dragover', function (e) {
			if (!dragged || dragged === el) return;
			e.preventDefault();
			el.classList.add('over');
			var r = el.getBoundingClientRect();
			list.insertBefore(dragged, (e.clientY - r.top) / r.height > .5 ? el.nextSibling : el);
		});
		el.addEventListener('dragleave', function () { el.classList.remove('over'); });
	});

	function ulozPoradie() {
		var ids = [].map.call(list.querySelectorAll('.ak-block'), function (x) { return x.dataset.id; });
		var f = document.getElementById('ak-order');
		if (!f) return;
		f.querySelector('input[name="poradie"]').value = ids.join(',');
		f.submit();
	}
})();
