/* Vila IDEART — prechádzka riadená skrolovaním
   ------------------------------------------------------------
   Prechádzka je sekvencia snímok (WebP) vykresľovaná do <canvas>.
   Skrolovanie nastavuje CIEĽOVÚ pozíciu, zobrazená pozícia ju dobieha
   so zotrvačnosťou, takže po zastavení skrolovania sa „video“ plynulo dobrzdí.
   Vlastné video: pozri README.md (skript tools/video-na-snimky.sh). */

const WALK = {
  count: 200,                                       // počet snímok v media/walk/
  src: i => `media/walk/${String(i + 1).padStart(4, '0')}.webp`,
  glide: 3.2,     // ako rýchlo obraz dobieha skrolovanie (menej = dlhší dobeh)
  chapters: [
    { at: 0.00, kicker: '01 · Exteriér', title: 'Terasa a bazén', text: 'Dubová terasa nad hladinou plesa. Bazén s prepadovou hranou svieti do súmraku.' },
    { at: 0.36, kicker: '02 · Vstup', title: 'Prah siene', text: 'Ťažké dubové dvere a za nimi sieň presklená až po hrebeň strechy, s levitujúcim schodiskom.' },
    { at: 0.52, kicker: '03 · Obývačka', title: 'Pri krbe', text: 'Kamenný krb, nízke sedenie a výhľad na štíty cez celú presklenú stenu.' },
    { at: 0.72, kicker: '04 · Kuchyňa', title: 'Kamenná veža', text: 'Mramorový ostrov, orechové skrinky a jedálenský stôl pri okne do lesa.' },
    { at: 0.82, kicker: '05 · Knižnica', title: 'Okno do hôr', text: 'Pracovňa medzi knihami. Okno zarámuje štíty a les nad plesom.' },
  ],
};

const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const clamp = (v, a = 0, b = 1) => Math.min(b, Math.max(a, v));
document.documentElement.classList.add('js');

/* ---------- horná lišta a aktívna položka menu ---------- */
const bar = $('#bar');
const navLinks = $$('.links a');
function updateBar() { bar.classList.toggle('solid', scrollY > innerHeight * 0.6); }

const sections = navLinks.map(a => $(a.getAttribute('href'))).filter(Boolean);
const navObserver = new IntersectionObserver(entries => {
  entries.forEach(e => {
    if (!e.isIntersecting) return;
    navLinks.forEach(a => a.classList.toggle('on', a.getAttribute('href') === '#' + e.target.id));
  });
}, { rootMargin: '-45% 0px -50% 0px' });
sections.forEach(s => navObserver.observe(s));

/* ---------- mobilné menu ---------- */
const burger = $('#burger');
const menu = $('#menu');
function setMenu(open) {
  burger.setAttribute('aria-expanded', String(open));
  burger.setAttribute('aria-label', open ? 'Zavrieť menu' : 'Otvoriť menu');
  document.body.style.overflow = open ? 'hidden' : '';
  if (open) {
    menu.hidden = false;
    requestAnimationFrame(() => { menu.classList.add('open'); $('a', menu).focus(); });
    $$('a', menu).forEach((a, i) => { a.style.transitionDelay = reduceMotion ? '0s' : 60 + i * 45 + 'ms'; });
  } else {
    menu.classList.remove('open');
    setTimeout(() => { if (burger.getAttribute('aria-expanded') === 'false') menu.hidden = true; }, reduceMotion ? 0 : 300);
  }
}
burger.addEventListener('click', () => setMenu(burger.getAttribute('aria-expanded') !== 'true'));
menu.addEventListener('click', e => { if (e.target.closest('a')) setMenu(false); });
document.addEventListener('keydown', e => {
  if (e.key === 'Escape' && burger.getAttribute('aria-expanded') === 'true') { setMenu(false); burger.focus(); }
  if (e.key === 'Tab' && !menu.hidden) {           // fokus ostáva v otvorenom menu
    const f = [burger, ...$$('a', menu)];
    const i = f.indexOf(document.activeElement);
    if (e.shiftKey && i <= 0) { e.preventDefault(); f[f.length - 1].focus(); }
    else if (!e.shiftKey && i === f.length - 1) { e.preventDefault(); f[0].focus(); }
  }
});
matchMedia('(min-width: 961px)').addEventListener('change', e => { if (e.matches) setMenu(false); });

/* ---------- hero: vrstvy s paralaxou a odraz na hladine ---------- */
const stage = $('#stage');
const mirror = $('#mirror');
const copy = stage.cloneNode(true);
copy.removeAttribute('id');
copy.className = 'stage-copy';
copy.querySelectorAll('[id]').forEach(n => n.removeAttribute('id'));
copy.querySelectorAll('img').forEach(i => { i.alt = ''; });
copy.querySelector('h1').outerHTML = `<div class="layer word" aria-hidden="true">${copy.querySelector('h1').innerHTML}</div>`;
mirror.appendChild(copy);
const heroLayers = ['bg', 'word', 'house'].map(k => [k, $$(`.${k}`, stage.parentNode)]);

function updateHero() {
  if (reduceMotion) return;
  const y = Math.min(scrollY, innerHeight);
  const r = y / innerHeight;
  for (const [k, els] of heroLayers) {
    const t = k === 'bg' ? `translate3d(0, ${y * 0.12}px, 0) scale(${1 + r * 0.04})`
      : k === 'word' ? `translate3d(0, ${y * 0.38}px, 0)`
      : `translate3d(0, ${y * 0.06}px, 0) scale(${1 + r * 0.1})`;
    els.forEach(el => { el.style.transform = t; });
  }
}

/* ---------- prechádzka ---------- */
const walk = $('#prechadzka');
const canvas = $('#walkCanvas');
const ctx = canvas.getContext('2d');
const bar2 = $('#walkBar');
const loadNote = $('#walkLoad');
const frames = new Array(WALK.count).fill(null);
let loaded = 0;

// najprv každú 12. snímku (rýchly náhľad celej trasy), potom zvyšok
const order = [];
for (let step of [12, 4, 1]) for (let i = 0; i < WALK.count; i += step) if (!order.includes(i)) order.push(i);
let cursor = 0;
function loadNext() {
  if (cursor >= order.length) return;
  const i = order[cursor++];
  const img = new Image();
  img.decoding = 'async';
  img.onload = () => {
    frames[i] = img; loaded++;
    loadNote.querySelector('b').textContent = Math.round(loaded / WALK.count * 100) + ' %';
    if (loaded >= Math.min(WALK.count, 16)) loadNote.classList.add('done');
    needsDraw = true; loadNext();
  };
  img.onerror = () => { loaded++; loadNext(); };
  img.src = WALK.src(i);
}
for (let k = 0; k < 6; k++) loadNext();

function nearest(i, dir) {
  for (let d = 0; d < WALK.count; d++) {
    const j = i + d * dir;
    if (j < 0 || j >= WALK.count) break;
    if (frames[j]) return j;
  }
  return -1;
}

function sizeCanvas() {
  const dpr = Math.min(devicePixelRatio || 1, 2);
  canvas.width = Math.round(canvas.clientWidth * dpr);
  canvas.height = Math.round(canvas.clientHeight * dpr);
  needsDraw = true;
}

function drawCover(img, alpha) {
  const cw = canvas.width, ch = canvas.height;
  const s = Math.max(cw / img.naturalWidth, ch / img.naturalHeight);
  const w = img.naturalWidth * s, h = img.naturalHeight * s;
  ctx.globalAlpha = alpha;
  ctx.drawImage(img, (cw - w) / 2, (ch - h) / 2, w, h);
}

function drawFrame(p) {
  const f = p * (WALK.count - 1);
  const a = Math.floor(f), frac = f - a;
  const ia = nearest(a, -1) >= 0 ? nearest(a, -1) : nearest(a, 1);
  if (ia < 0) return;
  drawCover(frames[ia], 1);
  // prelínanie susedných snímok — plynulý pohyb aj medzi snímkami
  const ib = nearest(a + 1, 1);
  if (ib > ia && frac > 0.001) {
    const span = ib - ia, local = (f - ia) / span;
    drawCover(frames[ib], clamp(local));
  }
  ctx.globalAlpha = 1;
}

// kapitoly + bočná lišta
const chaptersEl = $('#chapters');
const rail = $('#rail');
WALK.chapters.forEach((c, i) => {
  const d = document.createElement('div');
  d.className = 'chapter';
  d.innerHTML = `<p class="kicker">${c.kicker}</p><h2>${c.title}</h2><p>${c.text}</p>`;
  chaptersEl.appendChild(d);
  const li = document.createElement('li');
  li.innerHTML = `<button type="button"><span>${c.title}</span></button>`;
  li.firstChild.setAttribute('aria-label', `Prejsť na: ${c.title}`);
  li.firstChild.addEventListener('click', () => {
    const top = walk.offsetTop + (c.at + (i ? 0.03 : 0)) * (walk.offsetHeight - innerHeight);
    scrollTo({ top, behavior: reduceMotion ? 'auto' : 'smooth' });
  });
  rail.appendChild(li);
});
const chapterEls = $$('.chapter', chaptersEl);
const railBtns = $$('button', rail);
let activeChapter = -1;
function setChapter(p) {
  let idx = 0;
  WALK.chapters.forEach((c, i) => { if (p >= c.at) idx = i; });
  if (idx === activeChapter) return;
  activeChapter = idx;
  chapterEls.forEach((el, i) => el.classList.toggle('on', i === idx));
  railBtns.forEach((b, i) => { b.classList.toggle('on', i === idx); b.setAttribute('aria-current', i === idx ? 'step' : 'false'); });
  canvas.setAttribute('aria-label', 'Prechádzka vilou: ' + WALK.chapters[idx].title);
}

let target = 0, shown = 0, needsDraw = true, last = performance.now();
function walkTarget() {
  const r = walk.getBoundingClientRect();
  return clamp(-r.top / (r.height - innerHeight));
}

function tick(now) {
  const dt = Math.min(0.1, (now - last) / 1000); last = now;
  target = walkTarget();
  const prev = shown;
  if (reduceMotion) shown = target;
  else {
    shown += (target - shown) * (1 - Math.exp(-dt * WALK.glide));   // zotrvačnosť nezávislá od FPS
    if (Math.abs(target - shown) < 0.00005) shown = target;
  }
  const visible = walk.getBoundingClientRect().bottom > 0 && walk.getBoundingClientRect().top < innerHeight;
  if (visible && (needsDraw || shown !== prev)) {
    drawFrame(shown);
    bar2.style.transform = `scaleX(${shown})`;
    setChapter(shown);
    needsDraw = false;
  }
  requestAnimationFrame(tick);
}

/* ---------- čísla ---------- */
const statsObs = new IntersectionObserver(entries => {
  entries.forEach(e => {
    if (!e.isIntersecting) return;
    statsObs.disconnect();
    $$('b[data-to]', e.target).forEach(b => {
      const to = parseFloat(b.dataset.to), dec = +(b.dataset.dec || 0);
      const fmt = v => v.toLocaleString('sk-SK', { minimumFractionDigits: dec, maximumFractionDigits: dec });
      if (reduceMotion) { b.textContent = fmt(to); return; }
      const t0 = performance.now(), dur = 1400;
      const step = t => {
        const k = clamp((t - t0) / dur), v = to * (1 - Math.pow(1 - k, 3));
        b.textContent = fmt(v);
        if (k < 1) requestAnimationFrame(step);
      };
      requestAnimationFrame(step);
    });
  });
}, { threshold: 0.4 });
statsObs.observe($('#stats'));

/* ---------- výkresy (SVG generované z rozmerov domu) ---------- */
const NS = 'http://www.w3.org/2000/svg';
function el(tag, attrs, parent) {
  const n = document.createElementNS(NS, tag);
  for (const k in attrs) n.setAttribute(k, attrs[k]);
  if (parent) parent.appendChild(n);
  return n;
}
// rozmery v metroch (rovnaké ako 3D model zástupných snímok)
const FH = 6.2, RIDGE = 4.05, TH = 8.2;
function houseEdges(dy = { hall: 0, tower: 0, roof: 0, upper: 0 }) {
  const E = [];
  const boxE = (x0, x1, y0, y1, z0, z1, off) => {
    const P = [[x0, y0, z0], [x1, y0, z0], [x1, y0, z1], [x0, y0, z1], [x0, y1, z0], [x1, y1, z0], [x1, y1, z1], [x0, y1, z1]].map(p => [p[0], p[1] + off, p[2]]);
    [[0, 1], [1, 2], [2, 3], [3, 0], [4, 5], [5, 6], [6, 7], [7, 4], [0, 4], [1, 5], [2, 6], [3, 7]].forEach(([a, b]) => E.push([P[a], P[b]]));
  };
  boxE(-9, 5, 0, FH, -6, 6, dy.hall);                       // sieň
  // sedlová strecha
  const r = dy.roof, y = FH + r;
  E.push([[-9, y, 6], [-2, y + RIDGE, 6]], [[5, y, 6], [-2, y + RIDGE, 6]], [[-9, y, -6], [-2, y + RIDGE, -6]], [[5, y, -6], [-2, y + RIDGE, -6]], [[-2, y + RIDGE, -6], [-2, y + RIDGE, 6]]);
  if (r) E.push([[-9, y, -6], [5, y, -6]], [[-9, y, 6], [5, y, 6]], [[-9, y, 6], [-9, y, -6]], [[5, y, 6], [5, y, -6]]);
  // presklenie čela siene
  for (let x = -5; x <= 5; x += 1.37) if (Math.abs(x) > 0.8) E.push([[x, dy.hall, 6], [x, FH + dy.hall, 6]]);
  E.push([[-5, 3.4 + dy.hall, 6], [5, 3.4 + dy.hall, 6]]);
  boxE(5, 11, 0, TH, -5, 5, dy.tower);                      // veža
  E.push([[6.2, 1.4 + dy.tower, 5], [9.8, 1.4 + dy.tower, 5]], [[6.2, 3.9 + dy.tower, 5], [9.8, 3.9 + dy.tower, 5]], [[6.2, 1.4 + dy.tower, 5], [6.2, 3.9 + dy.tower, 5]], [[9.8, 1.4 + dy.tower, 5], [9.8, 3.9 + dy.tower, 5]]);
  const u = dy.upper;
  E.push([[6.2, 4.9 + u, 5], [9.8, 4.9 + u, 5]], [[6.2, 7.7 + u, 5], [9.8, 7.7 + u, 5]], [[6.2, 4.9 + u, 5], [6.2, 7.7 + u, 5]], [[9.8, 4.9 + u, 5], [9.8, 7.7 + u, 5]]);
  // terasa a bazén
  boxE(-11, 11, -0.3, 0, 6, 16, 0);
  E.push([[-7, 0, 10.6], [7, 0, 10.6]], [[7, 0, 10.6], [7, 0, 15.8]], [[7, 0, 15.8], [-7, 0, 15.8]], [[-7, 0, 15.8], [-7, 0, 10.6]]);
  return E;
}
function drawIso(svg, edges, { scale = 9, ox = 200, oy = 270 } = {}) {
  const c = Math.cos(Math.PI / 6), s = Math.sin(Math.PI / 6);
  const pr = ([x, y, z]) => [ox + (x - z) * c * scale, oy - y * scale + (x + z) * s * scale];
  const g = el('g', { fill: 'none', stroke: 'currentColor', 'stroke-width': 1.1, 'stroke-linecap': 'round' }, svg);
  edges.forEach(([a, b]) => {
    const [x1, y1] = pr(a), [x2, y2] = pr(b);
    const len = Math.hypot(x2 - x1, y2 - y1);
    const l = el('line', { x1, y1, x2, y2, class: 'draw' }, g);
    l.style.setProperty('--len', len.toFixed(1));
  });
  return pr;
}
function fitView(svg, pad = 14) {          // výrez podľa skutočného obsahu
  const b = svg.getBBox();
  svg.setAttribute('viewBox', `${b.x - pad} ${b.y - pad} ${b.width + pad * 2} ${b.height + pad * 2}`);
}
const iso = $('#iso');
drawIso(iso, houseEdges(), { scale: 8.6, ox: 190, oy: 250 });
const isoX = $('#isoExploded');
const prX = drawIso(isoX, houseEdges({ hall: 0, tower: 0, roof: 9, upper: 5 }), { scale: 7.6, ox: 190, oy: 300 });
// prerušované spojnice rozloženia
[[-9, 6], [5, 6], [5, -6]].forEach(([x, z]) => {
  const [x1, y1] = prX([x, FH, z]), [x2, y2] = prX([x, FH + 9, z]);
  el('line', { x1, y1, x2, y2, stroke: 'currentColor', 'stroke-dasharray': '3 4', opacity: .6 }, isoX);
});
const isoObs = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { e.target.classList.add('seen'); isoObs.unobserve(e.target); } }), { threshold: 0.15 });
[iso, isoX].forEach(s => { fitView(s); isoObs.observe(s); });

// pôdorys
(function plan() {
  const svg = $('#plan');
  const S = 18, OX = 200 - 1 * S, OY = 150;       // stred pôdorysu
  const X = x => OX + x * S, Y = z => OY + z * S;
  const zones = [
    { n: 'Obývačka s krbom', c: '#e7c9a3', r: [-9, -2.6, -3, 4.4] },
    { n: 'Knižnica a pracovňa', c: '#c7dcd6', r: [-9, 5, -6, -3] },
    { n: 'Kuchyňa', c: '#f0e1c8', r: [-2.6, 11, -3, 1.2] },
    { n: 'Jedáleň', c: '#d9c2a8', r: [5, 11, 1.2, 5] },
    { n: 'Vstupná hala', c: '#e9eef0', r: [-2.6, 5, 1.2, 6] },
  ];
  zones.forEach(z => {
    const [x0, x1, z0, z1] = z.r;
    el('rect', { x: X(x0), y: Y(z0), width: (x1 - x0) * S, height: (z1 - z0) * S, fill: z.c }, svg);
  });
  const wall = { fill: 'none', stroke: '#12303a', 'stroke-width': 3, 'stroke-linejoin': 'miter' };
  el('path', { d: `M${X(-0.9)} ${Y(6)} H${X(-9)} V${Y(-6)} H${X(5)} V${Y(-5)} H${X(11)} V${Y(5)} H${X(5)} V${Y(6)} H${X(0.9)}`, ...wall }, svg);
  // presklenie
  el('line', { x1: X(-5), y1: Y(6), x2: X(5), y2: Y(6), stroke: '#12303a', 'stroke-width': 1, 'stroke-dasharray': '6 2' }, svg);
  el('line', { x1: X(-6), y1: Y(-6), x2: X(0), y2: Y(-6), stroke: '#ffffff', 'stroke-width': 2 }, svg);
  // dvere
  el('path', { d: `M${X(-0.9)} ${Y(6)} A ${1.8 * S} ${1.8 * S} 0 0 1 ${X(0.9)} ${Y(6) + 0.0001}`, fill: 'none', stroke: '#12303a', 'stroke-width': 1 }, svg);
  // krb, ostrov, stôl, schody
  const furn = { fill: 'none', stroke: '#12303a', 'stroke-width': 1.2 };
  el('rect', { x: X(-9), y: Y(-2.8), width: 0.6 * S, height: 3.6 * S, fill: '#12303a' }, svg);
  el('rect', { x: X(0.6), y: Y(-1.2), width: 3.6 * S, height: 1.2 * S, ...furn }, svg);
  el('rect', { x: X(6.2), y: Y(2.0), width: 3.2 * S, height: 1.2 * S, ...furn }, svg);
  for (let i = 0; i < 8; i++) el('line', { x1: X(5.2), y1: Y(4.2 - i * 0.42), x2: X(6.3), y2: Y(4.2 - i * 0.42), stroke: '#12303a', 'stroke-width': .8 }, svg);
  // sever
  const n = el('g', { transform: `translate(${X(-8)},${Y(5.2)})` }, svg);
  el('path', { d: 'M0 -10 L5 6 L0 2 L-5 6Z', fill: '#12303a' }, n);
  el('text', { x: 0, y: -14, 'text-anchor': 'middle', 'font-size': 10, 'font-weight': 700, fill: '#12303a' }, n).textContent = 'S';
  // legenda
  const leg = $('#legend');
  zones.forEach(z => { const li = document.createElement('li'); li.innerHTML = `<i style="--c:${z.c}"></i>${z.n}`; leg.appendChild(li); });
})();

// pohľad od juhu s dráhou slnka
(function elevation() {
  const svg = $('#elev');
  const S = 13, OX = 200 + 0 * S, GY = 200;
  const X = x => OX + x * S, Y = y => GY - y * S;
  el('line', { x1: 0, y1: GY, x2: 400, y2: GY, stroke: '#12303a', 'stroke-width': 1.4 }, svg);
  // stromy
  for (const [x, h] of [[-14, 5], [-12.5, 7], [14, 6], [15.6, 8], [-15.8, 6]]) {
    el('path', { d: `M${X(x) - 14} ${GY} L${X(x)} ${Y(h)} L${X(x) + 14} ${GY}Z`, fill: 'none', stroke: '#12303a', 'stroke-width': 1 }, svg);
  }
  const ln = { fill: 'none', stroke: '#12303a', 'stroke-width': 1.4, 'stroke-linejoin': 'round' };
  el('path', { d: `M${X(-9)} ${Y(0)} V${Y(FH)} L${X(-2)} ${Y(FH + RIDGE)} L${X(5)} ${Y(FH)} V${Y(0)}`, ...ln }, svg);
  el('rect', { x: X(5), y: Y(TH), width: 6 * S, height: TH * S, ...ln }, svg);
  for (let x = -5; x <= 5; x += 1.37) if (Math.abs(x) > 0.8) el('line', { x1: X(x), y1: Y(0), x2: X(x), y2: Y(FH), stroke: '#12303a', 'stroke-width': .6 }, svg);
  el('rect', { x: X(6.2), y: Y(3.9), width: 3.6 * S, height: 2.5 * S, fill: '#ffc27a', stroke: '#12303a', 'stroke-width': .8 }, svg);
  el('rect', { x: X(6.2), y: Y(7.7), width: 3.6 * S, height: 2.8 * S, fill: '#ffc27a', stroke: '#12303a', 'stroke-width': .8 }, svg);
  // dráhy slnka
  const arc = (h, label, lx) => {
    el('path', { d: `M20 ${GY - 10} Q200 ${GY - h * 2} 380 ${GY - 10}`, fill: 'none', stroke: '#a7845f', 'stroke-width': 1.2, 'stroke-dasharray': '4 4' }, svg);
    const t = (lx - 20) / 360, cy = GY - 10 - 2 * t * (1 - t) * (h * 2 - 10);   // bod na kvadratickej krivke
    el('circle', { cx: lx, cy, r: 7, fill: '#ffc27a', stroke: '#a7845f' }, svg);
    el('text', { x: lx + 12, y: cy - 8, 'font-size': 10, fill: '#12303a' }, svg).textContent = label;
  };
  arc(95, 'leto 63°', 280);
  arc(60, 'zima 18°', 92);
})();

// situácia
(function site() {
  const svg = $('#siteMap');
  for (let i = 0; i < 5; i++) {
    el('path', { d: `M0 ${30 + i * 16} C 80 ${10 + i * 18}, 200 ${50 + i * 14}, 320 ${22 + i * 16}`, fill: 'none', stroke: '#12303a', opacity: .25, 'stroke-width': .8 }, svg);
  }
  el('ellipse', { cx: 160, cy: 160, rx: 120, ry: 30, fill: '#9fcad3', stroke: '#12303a', 'stroke-width': .8 }, svg);
  el('text', { x: 160, y: 166, 'text-anchor': 'middle', 'font-size': 11, 'font-weight': 700, fill: '#12303a', 'letter-spacing': 2 }, svg).textContent = 'PLESO';
  el('rect', { x: 140, y: 96, width: 28, height: 22, fill: '#12303a' }, svg);
  el('rect', { x: 168, y: 98, width: 12, height: 18, fill: '#a7845f' }, svg);
  el('rect', { x: 146, y: 120, width: 26, height: 8, fill: '#19b6d8' }, svg);
  let s = 3;
  const r = () => (s = (s * 16807) % 2147483647) / 2147483647;
  for (let i = 0; i < 70; i++) {
    const x = r() * 320, y = r() * 110;
    if (x > 120 && x < 200 && y > 84) continue;
    el('path', { d: `M${x} ${y - 5} L${x + 4} ${y + 3} L${x - 4} ${y + 3}Z`, fill: '#12303a', opacity: .55 }, svg);
  }
})();

/* ---------- štart ---------- */
function onScroll() { updateBar(); updateHero(); }
addEventListener('scroll', onScroll, { passive: true });
addEventListener('resize', () => { sizeCanvas(); onScroll(); });
sizeCanvas();
onScroll();
shown = target = walkTarget();
requestAnimationFrame(tick);
