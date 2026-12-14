// Vykresľuje stav, ktorý posiela Python (gui.py → jarvisUI.render(view)).
// Smerom späť volá window.pywebview.api: send_text, mic, answer, ready.
'use strict';

const $ = (id) => document.getElementById(id);
const esc = (v) => String(v == null ? '' : v).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

const LOOK = {
  'pokoj':    { label: 'Pripravený', color: '#4fd8ff', orb: { orb: '#ff9b3d', energy: 0.25, spin: 0.6, active: false } },
  'počúva':   { label: 'Počúva',     color: '#4fd8ff', orb: { orb: '#ff8a1e', energy: 1.0,  spin: 1.0, active: false } },
  'rozmýšľa': { label: 'Pracuje',    color: '#ffbd4a', orb: { orb: '#ffbd4a', energy: 0.55, spin: 2.6, active: true } },
  'hovorí':   { label: 'Hovorí',     color: '#ff9b3d', orb: { orb: '#ff9b3d', energy: 0.85, spin: 1.2, active: true } },
};

const orb = new Orb($('orb'));
const app = $('app');
let last = {};

function api() { return window.pywebview && window.pywebview.api; }

function renderLeft(left) {
  if (!left) return '';
  if (left.kind === 'home') {
    return left.items.map((d) => `
      <div class="dev${d.lit ? ' lit' : ''}${d.changed ? ' changed' : ''}">
        <span class="dev-ic">${esc(d.icon)}</span>
        <div class="dev-n"><div>${esc(d.name)}</div><div>${esc(d.sub)}</div></div>
        <div class="dev-s">${esc(d.state)}</div>
      </div>`).join('');
  }
  if (left.kind === 'pc') {
    if (!left.items.length) return '<div class="card"><div class="proc-h">Načítavam…</div></div>';
    return '<div class="card">' + left.items.map((m) => `
      <div class="met">
        <div class="met-h"><span>${esc(m.label)}</span><span>${esc(m.value)}</span></div>
        <div class="bar"><div style="width:${Math.max(0, Math.min(100, +m.pct || 0))}%;background:${esc(m.color)}"></div></div>
      </div>`).join('') + '</div>';
  }
  if (left.kind === 'web') {
    return left.items.map((s) => `
      <div class="src"><div class="src-site">${esc(s.site)}</div><div class="src-t">${esc(s.title)}</div></div>`).join('');
  }
  return '';
}

function renderRight(right) {
  if (!right) return '';
  let html = '';
  if (right.steps && right.steps.length) {
    const mark = { ok: '✓', err: '✕', run: '•' };
    html += '<div class="card">' + right.steps.map((s) => `
      <div class="step ${esc(s.status)}">
        <span class="step-m" aria-label="${s.status === 'ok' ? 'hotovo' : s.status === 'err' ? 'chyba' : 'prebieha'}">${mark[s.status] || '•'}</span>
        <div class="step-b"><div class="step-t">${esc(s.tool)}</div><div class="step-x">${esc(s.text)}</div></div>
      </div>`).join('') + '</div>';
  }
  if (right.procs && right.procs.length) {
    html += '<div class="card"><div class="proc-h">Najväčšie procesy (pamäť)</div>' + right.procs.map((p) => `
      <div class="proc"><span>${esc(p.name)}</span><span style="color:${esc(p.color)}">${esc(p.mem)}</span></div>`).join('') + '</div>';
  }
  return html;
}

function setPanel(side, panel, html) {
  const el = $(side);
  const show = !!(panel && html);
  el.classList.toggle('show', show);
  el.setAttribute('aria-hidden', show ? 'false' : 'true');
  if (panel) {
    $(side + 'Title').textContent = panel.title || '';
    $(side + 'Body').innerHTML = html;
  }
}

function render(v) {
  last = v;
  const look = LOOK[v.state] || LOOK['pokoj'];
  const working = v.state === 'rozmýšľa' || v.state === 'hovorí';
  app.classList.toggle('on', working);
  app.classList.toggle('asking', !!v.confirm);
  app.style.setProperty('--state', look.color);
  orb.set(look.orb);
  $('stateLabel').textContent = look.label;

  $('verified').hidden = !v.verified;
  $('verifiedText').textContent = v.verified ? 'Hlas overený: ' + v.verified : '';

  $('wave').hidden = !(v.state === 'počúva' || v.state === 'hovorí');
  $('heard').hidden = !v.heard;
  $('heard').textContent = v.heard ? '„' + v.heard + '“' : '';
  const mt = $('mainText');
  mt.textContent = v.reply || v.caption || '';
  mt.className = 'mt' + (v.reply ? ' reply' : '') + (v.error ? ' err' : '');

  const mic = $('mic');
  mic.disabled = !v.voice;
  mic.classList.toggle('live', v.state === 'počúva');
  mic.setAttribute('aria-label', v.voice ? (v.state === 'počúva' ? 'Počúvam' : 'Hovoriť') : 'Mikrofón je vypnutý');

  const c = v.confirm;
  $('confirm').hidden = !c;
  if (c) {
    $('confirmQ').textContent = c.question;
    $('confirmBtns').hidden = !c.buttons;
    $('confirmVoice').hidden = !c.voice;
  }

  setPanel('left', v.left, renderLeft(v.left));
  setPanel('right', v.right, renderRight(v.right));
}

// ------------------------------------------------------------ vstupy
$('cmdForm').addEventListener('submit', (e) => {
  e.preventDefault();
  const input = $('cmd');
  const text = input.value.trim();
  if (!text || !api()) return;
  input.value = '';
  api().send_text(text);
});
$('mic').addEventListener('click', () => { if (api()) api().mic(); });
$('confirmBtns').addEventListener('click', (e) => {
  const b = e.target.closest('button[data-answer]');
  if (b && api()) api().answer(b.dataset.answer === '1');
});
document.addEventListener('keydown', (e) => {
  if (!last.confirm || !last.confirm.buttons || !api()) return;
  if (e.key === 'Escape') api().answer(false);
});

// ------------------------------------------------------------ hodiny
const DAYS = ['nedeľa', 'pondelok', 'utorok', 'streda', 'štvrtok', 'piatok', 'sobota'];
function tick() {
  const n = new Date();
  const p = (x) => String(x).padStart(2, '0');
  $('clock').textContent = `${DAYS[n.getDay()]} ${n.getDate()}. ${n.getMonth() + 1}. · ${p(n.getHours())}:${p(n.getMinutes())}`;
}
tick();
setInterval(tick, 10000);

window.jarvisUI = { render };
render({ state: 'pokoj', voice: false });
window.addEventListener('pywebviewready', async () => {
  const v = await api().ready();
  if (v) render(v);
});
