// Oko Jarvisa: pokojový modrý HUD ⇄ aktívna oranžová 3D guľa (kreslené na <canvas>).
'use strict';
class Orb {
  constructor(canvas) {
    this.canvas = canvas;
    this._t0 = performance.now();
    this._still = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    this._orb = { orb: '#ff9b3d', energy: 0.25, spin: 0.6, active: false };
    const loop = (now) => { requestAnimationFrame(loop); this.drawOrb(now); };
    requestAnimationFrame(loop);
  }
  set(look) { this._orb = look; }
  // Hlas Jarvisa: obálka hlasitosti (0–1) po krokoch 1/fps s, prehrá sa synchrónne so zvukom.
  speak(env, fps) { this._env = env; this._fps = fps || 30; this._envT = performance.now(); }
  // Mikrofón počas počúvania: aktuálna úroveň 0–1 (~12× za sekundu).
  listen(x) { this._mic = x; this._micT = performance.now(); }
  // Okamžitá úroveň hlasu (0–1) alebo null, ak práve nič neznie.
  _target(now) {
    if (this._env) {
      const f = Math.max(0, (now - this._envT) / 1000 * this._fps);
      if (f < this._env.length) {
        const i = Math.floor(f), u = f - i;
        return this._env[i] * (1 - u) + (this._env[Math.min(i + 1, this._env.length - 1)] || 0) * u;
      }
      this._env = null;
    }
    if (this._micT && now - this._micT < 350) return this._mic;
    return null;
  }
  // Vyhladená úroveň: rýchly nábeh, pomalší dozvuk. live = hlas práve riadi oko.
  _voice(now) {
    const x = this._target(now);
    const lv = this._lv || 0, goal = x == null ? 0 : x;
    this._lv = lv + (goal - lv) * (goal > lv ? 0.5 : 0.22);
    if (!isFinite(this._lv)) this._lv = 0;
    if (x != null) this._liveT = now;
    this._live = this._liveT != null && now - this._liveT < 400;
    return this._lv;
  }
  get level() { return this._live ? this._lv : null; }
  drawOrb(now) {
    const cv = this.canvas;
    if (!cv) return;
    const g = cv.getContext('2d');
    // plátno má okraj 1/4 z každej strany, aby sa HUD pri priblížení ani guľa nikdy neorezali
    const F = cv.width, W = F / 1.5, off = (F - W) / 2;
    g.globalCompositeOperation = 'source-over';
    g.globalAlpha = 1;
    g.clearRect(0, 0, F, F);
    g.save();
    g.translate(off, off);
    this.drawScene(g, W, now);
    g.restore();
  }
  drawScene(g, W, now) {
    const cx = W / 2, cy = W / 2, R = W * 0.25, S = W / 600;
    const o = this._orb || { orb: '#ff9b3d', energy: 0.25, spin: 0.6 };
    const n = parseInt(o.orb.slice(1), 16), cr = n >> 16, cg = (n >> 8) & 255, cb = n & 255;
    const col = (a) => 'rgba(' + cr + ',' + cg + ',' + cb + ',' + a.toFixed(3) + ')';
    const t = (now - this._t0) / 1000 * (this._still ? 0.1 : 1);
    this._e = this._e == null ? o.energy : this._e + (o.energy - this._e) * 0.05;
    this._s = this._s == null ? o.spin : this._s + (o.spin - this._s) * 0.05;
    this._a = (this._a || 0) + 0.006 * this._s * (this._still ? 0.1 : 1);
    const e = this._e;
    const lv = this._voice(now);
    const k = this._still ? 0.3 : 1;
    // amplitúda podľa skutočného hlasu; bez neho pokojné „dýchanie“
    const amp = this._live ? e * (0.12 + 1.25 * lv * k) + 0.18 * lv * k
      : e * (0.45 + 0.55 * Math.abs(Math.sin(t * 3.1) * Math.sin(t * 1.7 + 1)));
    this._amp = amp;
    g.globalCompositeOperation = 'lighter';
    // p: priebeh prechodu 0 = pokojový HUD → 1 = aktívna guľa (1,2 s, obojsmerne)
    const dt = Math.min(0.05, (now - (this._last || now)) / 1000);
    this._last = now;
    const dir = o.active ? 1 : -1;
    this._p = Math.max(0, Math.min(1, (this._p == null ? (o.active ? 1 : 0) : this._p) + dir * dt / 1.2));
    const p = this._p;
    const sm = (a, b, x) => { const u = Math.max(0, Math.min(1, (x - a) / (b - a))); return u * u * (3 - 2 * u); };
    const hudA = 1 - sm(0.3, 0.8, p), orbIn = sm(0.35, 1, p);
    if (hudA > 0.01) { g.globalAlpha = hudA; this.drawHud(g, W, t, p, this._live ? lv * k : 0); }
    if (p > 0.12 && p < 0.88) {  // rázová vlna, keď sa HUD mení na guľu
      const q = (p - 0.12) / 0.76;
      g.globalAlpha = Math.sin(q * Math.PI) * 0.85;
      g.strokeStyle = col(1);
      g.lineWidth = (2 + 12 * (1 - q)) * S;
      g.beginPath(); g.arc(cx, cy, R * (0.95 + 1.0 * q), 0, Math.PI * 2); g.stroke();
      const fl = g.createRadialGradient(cx, cy, 0, cx, cy, R * 0.9);
      fl.addColorStop(0, 'rgba(255,240,215,' + (0.6 * Math.sin(q * Math.PI)).toFixed(3) + ')');
      fl.addColorStop(1, 'rgba(255,160,60,0)');
      g.fillStyle = fl;
      g.fillRect(-W / 4, -W / 4, W * 1.5, W * 1.5);
    }
    if (orbIn < 0.01) { g.globalAlpha = 1; return; }
    g.globalAlpha = orbIn;
    const zk = 1 + 0.9 * (1 - orbIn);  // častice sa zbiehajú z prstenca HUD do gule
    const glow = g.createRadialGradient(cx, cy, 0, cx, cy, R * 1.9);
    glow.addColorStop(0, col(0.28 + 0.22 * amp));
    glow.addColorStop(1, col(0));
    g.fillStyle = glow;
    g.fillRect(-W / 4, -W / 4, W * 1.5, W * 1.5);
    const ay = this._a, ax = 0.42 + 0.12 * Math.sin(t * 0.3);
    const cY = Math.cos(ay), sY = Math.sin(ay), cX = Math.cos(ax), sX = Math.sin(ax);
    const proj = (x, y, z) => {
      const x1 = x * cY + z * sY, z1 = -x * sY + z * cY;
      const y1 = y * cX - z1 * sX, z2 = y * sX + z1 * cX;
      const p = 700 * S / (700 * S + z2);
      return [cx + x1 * p, cy + y1 * p, z2, p];
    };
    if (!this._pts) {
      this._pts = [];
      const N = 900, gold = Math.PI * (3 - Math.sqrt(5));
      for (let i = 0; i < N; i++) {
        const y = 1 - (i / (N - 1)) * 2, rad = Math.sqrt(1 - y * y), th = gold * i;
        this._pts.push([Math.cos(th) * rad, y, Math.sin(th) * rad, Math.random()]);
      }
      this._rays = [];
      for (let i = 0; i < 26; i++) {
        const u = Math.random() * 2 - 1, th = Math.random() * Math.PI * 2, rad = Math.sqrt(1 - u * u);
        this._rays.push([Math.cos(th) * rad, u, Math.sin(th) * rad, Math.random() * 6, 1.5 + Math.random() * 3]);
      }
    }
    for (const p of this._pts) {
      const wave = Math.sin(p[1] * 7 + t * 4) * Math.cos(p[0] * 5 - t * 3);
      const rr = R * (1 + 0.16 * amp * wave + 0.05 * e * (p[3] - 0.5)) * zk;
      const q = proj(p[0] * rr, p[1] * rr, p[2] * rr);
      const front = 1 - (q[2] / rr + 1) / 2;
      g.fillStyle = col(0.18 + 0.7 * front);
      const sz = (1.4 + 1.6 * front) * q[3] * S;
      g.fillRect(q[0] - sz / 2, q[1] - sz / 2, sz, sz);
    }
    g.lineWidth = 2.2 * S;
    for (let k = 0; k < 3; k++) {
      const tilt = [0.25, 1.15, -0.95][k], twist = k * 0.9, rad = R * (1.22 + 0.11 * k) * (2.4 - 1.4 * orbIn), spin = t * (0.5 + 0.35 * k) * (k % 2 ? -1 : 1);
      const ct = Math.cos(tilt), st = Math.sin(tilt), cw = Math.cos(twist), sw = Math.sin(twist);
      let prev = null;
      for (let i = 0; i <= 120; i++) {
        const a = spin + (i / 120) * Math.PI * 2;
        let x = Math.cos(a) * rad, y = 0, z = Math.sin(a) * rad;
        const y2 = y * ct - z * st, z2 = y * st + z * ct;
        const x3 = x * cw - y2 * sw, y3 = x * sw + y2 * cw;
        const q = proj(x3, y3, z2);
        if (prev && (i % 12) < 8) {
          g.strokeStyle = col(0.25 + 0.45 * (1 - (q[2] / rad + 1) / 2));
          g.beginPath(); g.moveTo(prev[0], prev[1]); g.lineTo(q[0], q[1]); g.stroke();
        }
        prev = q;
      }
    }
    g.lineWidth = 1.6 * S;
    for (const r of this._rays) {
      const flick = this._live ? 0.35 + 0.65 * Math.abs(Math.sin(t * r[4] + r[3])) : 0.5 + 0.5 * Math.sin(t * r[4] + r[3]);
      const len = R * (0.55 + 1.45 * (this._live ? 0.4 * e + 1.1 * lv * k : e) * flick) * orbIn;
      const a = proj(r[0] * R * 0.2, r[1] * R * 0.2, r[2] * R * 0.2);
      const b = proj(r[0] * len, r[1] * len, r[2] * len);
      const lg = g.createLinearGradient(a[0], a[1], b[0], b[1]);
      lg.addColorStop(0, col(0.8));
      lg.addColorStop(1, col(0));
      g.strokeStyle = lg;
      g.beginPath(); g.moveTo(a[0], a[1]); g.lineTo(b[0], b[1]); g.stroke();
    }
    const core = g.createRadialGradient(cx, cy, 0, cx, cy, R * (0.42 + 0.18 * amp));
    core.addColorStop(0, 'rgba(255,248,230,0.95)');
    core.addColorStop(0.25, col(0.9));
    core.addColorStop(1, col(0));
    g.fillStyle = core;
    g.beginPath(); g.arc(cx, cy, R * (0.42 + 0.18 * amp), 0, Math.PI * 2); g.fill();
    g.globalAlpha = 1;
  }
  drawHud(g, Wc, t, p, lv) {
    p = p || 0;
    lv = lv || 0;  // váš hlas počas počúvania: HUD pulzuje a zjasní
    g.save();
    g.scale(Wc / 600, Wc / 600);
    const W = 600;
    const cx = W / 2, cy = W / 2, TAU = Math.PI * 2;
    const sm2 = (u) => u * u * (3 - 2 * u);
    const cm = sm2(Math.min(1, p / 0.45));  // farba HUD: modrá → oranžová
    const lift = 1 + 0.65 * Math.sin(cm * Math.PI);  // v strede prechodu HUD zasvieti nabielo
    const mx = (a, b) => Math.min(255, Math.round((a + (b - a) * cm) * lift));
    const C = mx(90, 255) + ',' + mx(200, 150) + ',' + mx(250, 50);
    const B = mx(70, 235) + ',' + mx(160, 115) + ',' + mx(225, 35);
    const cyan = (a) => 'rgba(' + C + ',' + a.toFixed(3) + ')';
    const gold = (a) => 'rgba(245,197,66,' + a.toFixed(3) + ')';
    const arc = (r, a0, a1, w, color) => { g.strokeStyle = color; g.lineWidth = w; g.beginPath(); g.arc(cx, cy, r, a0, a1); g.stroke(); };
    const ray = (a, r0, r1) => { g.beginPath(); g.moveTo(cx + Math.cos(a) * r0, cy + Math.sin(a) * r0); g.lineTo(cx + Math.cos(a) * r1, cy + Math.sin(a) * r1); g.stroke(); };
    const br = 0.85 + 0.15 * Math.sin(t * 1.6) + 0.6 * lv;
    g.globalCompositeOperation = 'source-over';
    const ez = sm2(p);
    g.save();
    g.translate(cx, cy);
    g.scale(1 + 0.35 * ez + 0.07 * lv, 1 + 0.35 * ez + 0.07 * lv);
    g.rotate(ez * 1.6);
    g.translate(-cx, -cy);
    const gl = g.createRadialGradient(cx, cy, 60, cx, cy, 300);
    gl.addColorStop(0, cyan(0.12 * br));
    gl.addColorStop(1, cyan(0));
    g.fillStyle = gl;
    g.fillRect(0, 0, W, W);
    const ro = t * 0.08;
    for (let i = 0; i < 6; i++) { const a = ro + i * TAU / 6; arc(284, a, a + TAU / 6 - 0.2, 3, cyan(0.55)); }
    arc(268, 0, TAU, 1.2, cyan(0.3));
    arc(258, -0.4 - ro * 0.5, 0.5 - ro * 0.5, 4, cyan(0.75));
    const rt = -t * 0.05;
    for (let i = 0; i < 120; i++) {
      const long = i % 5 === 0;
      g.strokeStyle = cyan(long ? 0.85 : 0.4);
      g.lineWidth = long ? 2.4 : 1.6;
      ray(rt + i * TAU / 120, long ? 234 : 242, 252);
    }
    const b0 = -Math.PI * 0.95 + Math.sin(t * 0.4) * 0.05, b1 = -Math.PI * 0.08;
    arc(200, b0, b1, 40, 'rgba(' + B + ',' + (0.5 * br).toFixed(3) + ')');
    arc(200, b1, b1 + 0.7, 40, 'rgba(' + B + ',0.12)');
    g.strokeStyle = 'rgba(4,10,18,0.55)';
    g.lineWidth = 1.5;
    for (let a = b0 + 0.05; a < b1; a += 0.055) ray(a, 181, 219);
    arc(221, b0, b1, 2, cyan(0.9));
    arc(179, b0, b1, 1.5, cyan(0.6));
    arc(165, Math.PI * 0.6, Math.PI * 1.06, 4, gold(0.95));
    for (let k = 0; k < 4; k++) {
      const a = -Math.PI * 0.64 + k * 0.17;
      g.fillStyle = gold(0.55 + 0.45 * Math.abs(Math.sin(t * 2 + k)));
      g.beginPath(); g.arc(cx + Math.cos(a) * 228, cy + Math.sin(a) * 228, 4, 0, TAU); g.fill();
    }
    arc(150, 0, TAU, 7, cyan(0.95));
    arc(138, 0, TAU, 1.5, cyan(0.4));
    g.setLineDash([6, 8]);
    g.lineDashOffset = -t * 20;
    arc(120, 0, TAU, 4, cyan(0.2));
    g.setLineDash([]);
    g.restore();
    // nápis sa pri prechode len zmenšuje (odzoomuje), neotáča sa s HUD
    g.save();
    const ts = 1 - 0.5 * ez;
    g.translate(cx, cy);
    g.scale(ts, ts);
    g.translate(-cx, -cy);
    g.font = "600 40px 'Space Grotesk', Inter, sans-serif";
    if ('letterSpacing' in g) g.letterSpacing = '3px';
    g.textAlign = 'center';
    g.textBaseline = 'middle';
    g.shadowColor = cyan(0.9);
    g.shadowBlur = 18 * br;
    g.fillStyle = '#eaf8ff';
    g.fillText('J.A.R.V.I.S.', cx, cy + 2);
    g.shadowBlur = 0;
    if ('letterSpacing' in g) g.letterSpacing = '0px';
    g.restore();
    g.restore();
    g.globalCompositeOperation = 'lighter';
  }
}
