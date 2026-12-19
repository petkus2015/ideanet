(() => {
  'use strict';

  const $ = (id) => document.getElementById(id);
  // preklady (i18n.js): jazyk podľa prehliadača; srv() preloží hlášku zo servera
  const I = window.I18N || { lang: 'sk', t: (k) => k, srv: (m) => m };
  const t = I.t, srv = I.srv;
  const el = {
    url: $('url'), clear: $('clear'), paste: $('paste'), fetch: $('fetch'),
    notice: $('notice'), loading: $('loading'), result: $('result'),
    thumb: $('thumb'), badge: $('platformBadge'), duration: $('duration'),
    title: $('title'), uploader: $('uploader'), dims: $('dims'), options: $('options'),
    convertRow: $('convertRow'), convert: $('convert'),
    progress: $('progress'), pLabel: $('progressLabel'), pPct: $('progressPct'),
    pBar: $('progressBar'), pSub: $('progressSub'),
    download: $('download'), cancel: $('cancel'),
    historyWrap: $('historyWrap'), history: $('history'), clearHistory: $('clearHistory'),
    toast: $('toast'),
    openSignin: $('openSignin'), signinSheet: $('signinSheet'), signinBackdrop: $('signinBackdrop'),
    signinClose: $('signinClose'), cookieText: $('cookieText'), signinState: $('signinState'),
    signinDot: $('signinDot'), cookieSave: $('cookieSave'), cookieClear: $('cookieClear'),
  };

  // Python server: /api/…  ·  PHP hosting (FTP): index.html nastaví window.STAHOVAC_API = 'api.php'
  const API_BASE = window.STAHOVAC_API || document.querySelector('meta[name="stahovac-api"]')?.content || null;
  const apiUrl = (path) => (API_BASE ? `${API_BASE}?r=${encodeURIComponent(path)}` : `/api/${path}`);

  const PLATFORM_NAMES = { tiktok: 'TikTok', instagram: 'Instagram', youtube: 'YouTube', facebook: 'Facebook', x: 'X', reddit: 'Reddit', other: 'Web' };
  const PATTERNS = {
    tiktok: /(^|\.)tiktok\.com$/i,
    instagram: /(^|\.)(instagram\.com|instagr\.am)$/i,
    youtube: /(^|\.)(youtube\.com|youtu\.be|youtube-nocookie\.com)$/i,
    facebook: /(^|\.)(facebook\.com|fb\.watch|fb\.com)$/i,
    x: /(^|\.)(x\.com|twitter\.com|t\.co)$/i,
    reddit: /(^|\.)(reddit\.com|redd\.it)$/i,
  };

  let current = null;     // údaje o nájdenom videu
  let selected = null;    // zvolená možnosť
  let job = null;         // { id, timer }

  // ------------------------------------------------------------------ pomocné
  const fmtBytes = (n) => {
    if (!n) return '';
    const u = ['B', 'kB', 'MB', 'GB'];
    let i = 0;
    while (n >= 1024 && i < u.length - 1) { n /= 1024; i++; }
    return `${n.toFixed(n < 10 && i > 1 ? 1 : 0)} ${u[i]}`;
  };
  const fmtDur = (s) => {
    if (!s && s !== 0) return '';
    s = Math.round(s);
    const h = Math.floor(s / 3600), m = Math.floor((s % 3600) / 60), r = s % 60;
    return (h ? `${h}:${String(m).padStart(2, '0')}` : m) + ':' + String(r).padStart(2, '0');
  };
  // nájde odkaz aj v dlhšom texte; doplní https:// keď chýba (napr. „facebook.com/reel/…“)
  const extractUrl = (text) => {
    const t = text || '';
    const m = t.match(/https?:\/\/[^\s<>"']+/i)
      || t.match(/(?:^|\s)((?:[\w-]+\.)*(?:tiktok\.com|instagram\.com|instagr\.am|youtube\.com|youtu\.be|facebook\.com|fb\.watch|fb\.com|x\.com|twitter\.com|t\.co|reddit\.com|redd\.it)\/[^\s<>"']*)/i);
    if (!m) return t.trim();
    const u = m[1] || m[0];
    return /^https?:\/\//i.test(u) ? u : `https://${u}`;
  };
  const platformOf = (text) => {
    try {
      const host = new URL(extractUrl(text)).hostname;
      return Object.keys(PATTERNS).find((k) => PATTERNS[k].test(host)) || null;
    } catch { return null; }
  };
  const store = {
    get(k, d) { try { return JSON.parse(localStorage.getItem(k)) ?? d; } catch { return d; } },
    set(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch { /* súkromné okno */ } },
  };
  let toastTimer;
  const toast = (msg) => {
    el.toast.textContent = msg;
    el.toast.classList.add('show');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => el.toast.classList.remove('show'), 2600);
  };
  const vibrate = (ms) => { try { navigator.vibrate && navigator.vibrate(ms); } catch { /* */ } };

  async function api(path, opts = {}, retried = false) {
    const res = await fetch(path, {
      ...opts,
      headers: { 'Content-Type': 'application/json', ...(opts.headers || {}) },
    });
    let data = {};
    try { data = await res.json(); } catch { /* */ }
    if (res.status === 401 && data.code === 'verify' && !retried) {   // priepustka vypršala: overíme znova
      store.set('passUntil', 0);
      await ensureHuman(true);
      return api(path, opts, true);
    }
    if (!res.ok) throw new Error(data.error ? srv(data.error) : t('serverDown'));
    return data;
  }

  // ------------------------------------------------------------------ overenie proti robotom
  // Prehliadač na pozadí vyrieši výpočtovú úlohu (proof-of-work, ~1 s) a server mu dá priepustku
  // na 12 hodín. Človek nič nerobí; robot by musel za každú požiadavku zaplatiť výpočtovým výkonom.
  let humanPromise = null;
  function ensureHuman(force = false) {
    if (!API_BASE) return Promise.resolve(true);            // Python server overenie nepoužíva
    if (!force && store.get('passUntil', 0) > Date.now() + 60000) return Promise.resolve(true);
    if (humanPromise && !force) return humanPromise;
    humanPromise = (async () => {
      const ch = await fetch(apiUrl('challenge'), { cache: 'no-store' }).then((r) => {
        if (!r.ok) throw new Error('challenge');
        return r.json();
      });
      const number = await solvePow(ch);
      const res = await fetch(apiUrl('verify'), {
        method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ ...ch, number }),
      });
      if (!res.ok) throw new Error('verify');
      store.set('passUntil', Date.now() + 11.5 * 3600 * 1000);
      return true;
    })().catch((err) => {
      humanPromise = null;
      throw new Error(t('verifyFail'));
    });
    return humanPromise;
  }

  function solvePow(ch) {
    return new Promise((resolve, reject) => {
      let w;
      try { w = new Worker('pow-worker.js'); } catch (e) { reject(e); return; }
      w.onmessage = (e) => { w.terminate(); e.data && Number.isInteger(e.data.number) ? resolve(e.data.number) : reject(new Error('pow')); };
      w.onerror = () => { w.terminate(); reject(new Error('pow')); };
      w.postMessage({ salt: ch.salt, challenge: ch.challenge, maxnumber: ch.maxnumber });
    });
  }

  // ------------------------------------------------------------------ vstup
  function onInput() {
    const p = platformOf(el.url.value);
    document.querySelectorAll('.chip').forEach((c) => c.classList.toggle('on', c.dataset.p === p));
    el.clear.hidden = !el.url.value;
  }
  el.url.addEventListener('input', onInput);
  el.url.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); findVideo(); } });
  el.clear.addEventListener('click', () => { el.url.value = ''; onInput(); el.url.focus(); });

  el.paste.addEventListener('click', async () => {
    try {
      const text = await navigator.clipboard.readText();
      if (!text) { toast(t('clipEmpty')); return; }
      el.url.value = extractUrl(text);
      onInput();
      findVideo();
    } catch {
      el.url.focus();
      toast(t('clipHint'));
    }
  });
  el.fetch.addEventListener('click', findVideo);

  function showError(msg) {
    el.notice.textContent = '';
    el.notice.append(document.createTextNode(msg));
    if (/cookies|prihlás|přihláš|robot|sign.?in|bejelentkez|logowan|anmeld/i.test(msg)) {
      const a = document.createElement('button');
      a.type = 'button'; a.className = 'notice-action'; a.textContent = t('signin');
      a.addEventListener('click', openSignin);
      el.notice.append(' ', a);
    }
    el.notice.hidden = false;
    vibrate([30, 40, 30]);
  }

  // ------------------------------------------------------------------ prihlásenie (cookies)
  let cookiesPresent = false;
  function paintSignin() {
    el.signinDot.hidden = !cookiesPresent;
    el.cookieClear.hidden = !cookiesPresent;
    el.signinState.textContent = cookiesPresent ? t('signinSet') : t('signinNone');
    el.signinState.classList.toggle('on', cookiesPresent);
  }
  async function loadSigninState() {
    if (!API_BASE) { el.openSignin.hidden = true; return; }   // Python server: cookies rieši start.sh
    try { cookiesPresent = !!(await api(apiUrl('cookies'))).present; paintSignin(); } catch { /* */ }
  }
  function openSignin() {
    el.signinSheet.hidden = false;
    paintSignin();
    setTimeout(() => el.cookieText.focus(), 50);
  }
  function closeSignin() { el.signinSheet.hidden = true; el.cookieText.value = ''; }
  el.openSignin.addEventListener('click', openSignin);
  el.signinClose.addEventListener('click', closeSignin);
  el.signinBackdrop.addEventListener('click', closeSignin);
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !el.signinSheet.hidden) closeSignin(); });

  el.cookieSave.addEventListener('click', async () => {
    const text = el.cookieText.value.trim();
    if (!text) { toast(t('signinEmpty')); el.cookieText.focus(); return; }
    el.cookieSave.disabled = true;
    try {
      await ensureHuman();
      cookiesPresent = !!(await api(apiUrl('cookies'), { method: 'POST', body: JSON.stringify({ text }) })).present;
      paintSignin();
      el.cookieText.value = '';
      toast(t('signinSaved'));
      closeSignin();
    } catch (err) {
      showError(err.message);
    } finally {
      el.cookieSave.disabled = false;
    }
  });
  el.cookieClear.addEventListener('click', async () => {
    el.cookieClear.disabled = true;
    try {
      await ensureHuman();
      cookiesPresent = !!(await api(apiUrl('cookies'), { method: 'POST', body: JSON.stringify({ clear: true }) })).present;
      paintSignin();
      toast(t('signinRemoved'));
    } catch (err) {
      showError(err.message);
    } finally {
      el.cookieClear.disabled = false;
    }
  });

  // ------------------------------------------------------------------ hľadanie videa
  async function findVideo() {
    const url = extractUrl(el.url.value);
    el.url.value = url;
    onInput();
    el.notice.hidden = true;
    if (!url) { showError(srv('Vložte odkaz na video.')); return; }
    if (platformOf(url) === 'youtube') { showError(srv('Sťahovanie z YouTube je dočasne vypnuté. Funguje TikTok, Instagram, Facebook, X a Reddit.')); return; }
    if (!platformOf(url)) { showError(srv('Podporované sú odkazy z TikToku, Instagramu, Facebooku, X a Redditu.')); return; }

    stopJob(true);
    el.result.hidden = true;
    el.loading.hidden = false;
    el.fetch.disabled = true;
    el.url.blur();
    try {
      await ensureHuman();
      current = await api(apiUrl('info'), { method: 'POST', body: JSON.stringify({ url }) });
      renderResult();
      addHistory(current);
    } catch (err) {
      showError(err.message);
    } finally {
      el.loading.hidden = true;
      el.fetch.disabled = false;
    }
  }

  function renderResult() {
    const v = current;
    const media = el.thumb.parentElement;
    media.classList.toggle('noimg', !v.thumbnail);
    el.thumb.onerror = () => media.classList.add('noimg');
    if (v.thumbnail) el.thumb.src = v.thumbnail; else el.thumb.removeAttribute('src');
    el.badge.textContent = PLATFORM_NAMES[v.platform] || '';
    el.duration.textContent = fmtDur(v.duration);
    el.duration.hidden = !v.duration;
    el.title.textContent = v.title;
    // @prezývka (TikTok) vs. meno stránky so medzerami (Facebook)
    el.uploader.textContent = v.uploader ? (/\s/.test(v.uploader) ? String(v.uploader) : `@${String(v.uploader).replace(/^@/, '')}`) : '';
    el.uploader.hidden = !v.uploader;
    el.dims.textContent = v.width && v.height
      ? t('dims', { w: v.width, h: v.height }) + (v.width < v.height ? t('portrait') : '') : '';

    el.options.innerHTML = '';
    v.options.forEach((o, i) => {
      const b = document.createElement('button');
      b.type = 'button';
      b.className = 'option';
      b.setAttribute('role', 'radio');
      b.setAttribute('aria-checked', i === 0 ? 'true' : 'false');
      const res = o.width && o.height ? `${o.width}×${o.height}` : '';
      const sub = [res, o.fps && o.fps > 30 ? `${o.fps} fps` : '', o.codec, srv(o.hint)].filter(Boolean).join(' · ');
      b.innerHTML = `<span class="radio"></span>
        <span class="txt"><span class="name"></span><span class="sub"></span></span>
        <span class="size"></span>`;
      b.querySelector('.name').textContent = srv(o.label);
      if (o.id === 'original') {
        const tag = document.createElement('span'); tag.className = 'tag'; tag.textContent = t('best');
        b.querySelector('.name').appendChild(tag);
      }
      b.querySelector('.sub').textContent = sub;
      b.querySelector('.size').textContent = o.size ? `~${fmtBytes(o.size)}` : '';
      b.addEventListener('click', () => {
        if (job) return;
        el.options.querySelectorAll('.option').forEach((x) => x.setAttribute('aria-checked', 'false'));
        b.setAttribute('aria-checked', 'true');
        selected = o;
        updateConvert();
        resetDownloadButton();
      });
      el.options.appendChild(b);
    });
    selected = v.options[0];
    updateConvert();
    resetDownloadButton();
    el.progress.hidden = true;
    el.result.hidden = false;
    requestAnimationFrame(() => el.result.scrollIntoView({ behavior: 'smooth', block: 'start' }));
  }

  // ------------------------------------------------------------------ prevod do H.264
  // VP9 / AV1 / H.265 neprehrá každé zariadenie ani strihový program – server ich vie prekódovať.
  const needsH264 = (o) => !!(o && !o.audio && o.codec && !/^H\.264/.test(o.codec));
  function updateConvert() {
    const show = !!(current && current.h264 && needsH264(selected));
    el.convertRow.hidden = !show;
    if (show) el.convert.checked = store.get('h264', true) !== false;
  }
  el.convert.addEventListener('change', () => store.set('h264', el.convert.checked));

  // ------------------------------------------------------------------ sťahovanie
  function resetDownloadButton() {
    el.download.disabled = false;
    el.convert.disabled = false;
    el.download.classList.remove('done');
    el.download.querySelector('span').textContent = t('download');
    el.download.onclick = startDownload;
    el.cancel.hidden = true;
  }

  async function startDownload() {
    if (!current || !selected || job) return;
    el.notice.hidden = true;
    el.download.disabled = true;
    el.download.querySelector('span').textContent = t('downloading');
    el.convert.disabled = true;
    el.progress.hidden = false;
    setProgress(t('preparing'), null, '');
    try {
      await ensureHuman();
      const { id } = await api(apiUrl('download'), {
        method: 'POST',
        body: JSON.stringify({
          url: current.url, spec: selected.spec, audio: !!selected.audio,
          aformat: selected.client ? 'best' : (selected.aformat || 'best'),
          h264: !el.convertRow.hidden && el.convert.checked,
        }),
      });
      job = { id, timer: null };
      el.cancel.hidden = false;
      poll();
    } catch (err) {
      el.progress.hidden = true;
      resetDownloadButton();
      showError(err.message);
    }
  }

  function setProgress(label, pct, sub) {
    el.pLabel.textContent = label;
    const bar = el.pBar.parentElement;
    if (pct == null) {
      bar.classList.add('indeterminate');
      el.pPct.textContent = '';
    } else {
      bar.classList.remove('indeterminate');
      el.pBar.style.width = `${pct}%`;
      el.pPct.textContent = `${Math.floor(pct)} %`;
    }
    el.pSub.textContent = sub || '';
  }

  async function poll() {
    if (!job) return;
    const id = job.id;
    let s;
    try {
      s = await api(apiUrl(`jobs/${id}`));
    } catch {
      if (job && job.id === id) job.timer = setTimeout(poll, 1500);
      return;
    }
    if (!job || job.id !== id) return;

    if (s.status === 'queued') {
      setProgress(t('queued'), null, '');
    } else if (s.status === 'downloading') {
      const label = selected.audio ? t('dlAudio') : (s.stream > 1 ? t('dlTrack') : t('dlVideo'));
      const sub = [
        s.total ? t('of', { a: fmtBytes(s.downloaded), b: fmtBytes(s.total) }) : fmtBytes(s.downloaded),
        s.speed ? `${fmtBytes(s.speed)}/s` : '',
        s.eta ? t('left', { t: fmtDur(s.eta) }) : '',
      ].filter(Boolean).join(' · ');
      setProgress(label, s.percent, sub);
    } else if (s.status === 'converting') {
      setProgress(t('toH264'), s.percent, t('toH264Sub'));
    } else if (s.status === 'processing') {
      setProgress(t('merging'), null, t('mergingSub'));
    } else if (s.status === 'done') {
      finishJob(id, s);
      return;
    } else if (s.status === 'error' || s.status === 'cancelled') {
      stopJob();
      el.progress.hidden = true;
      if (s.status === 'error') showError(s.error ? srv(s.error) : t('failed'));
      return;
    }
    job.timer = setTimeout(poll, 700);
  }

  function finishJob(id, s) {
    job = null; el.convert.disabled = false;
    el.cancel.hidden = true;
    const href = apiUrl(`jobs/${id}/file`);
    if (selected && selected.client) { finishClientConvert(href, s, selected.aformat); return; }
    setProgress(t('done'), 100, `${s.filename} · ${fmtBytes(s.size)}`);
    triggerSave(href, s.filename);
    vibrate(40);
    toast(t('savingVideo'));
    el.download.disabled = false;
    el.download.classList.add('done');
    el.download.querySelector('span').textContent = t('saveAgain');
    el.download.onclick = () => triggerSave(href, s.filename);
  }

  // ------------------------------------------------------------------ prevod zvuku v prehliadači
  // Keď server nemá ffmpeg (bežný PHP hosting), stiahne pôvodný zvuk a do MP3/WAV ho prevedie prehliadač.
  async function finishClientConvert(href, s, fmt) {
    const label = fmt === 'mp3' ? t('toMp3') : t('toWav');
    el.download.disabled = true;
    el.download.querySelector('span').textContent = label;
    setProgress(label, null, t('inBrowser'));
    try {
      const res = await fetch(href);
      if (!res.ok) throw new Error('download');
      const audio = await decodeAudio(await res.arrayBuffer());
      const blob = fmt === 'mp3'
        ? await encodeMp3(audio, (p) => setProgress(label, p * 100, t('inBrowser')))
        : encodeWav(audio);
      const name = (s.filename || 'zvuk').replace(/\.[^.]+$/, '') + '.' + fmt;
      const url = URL.createObjectURL(blob);
      setProgress(t('done'), 100, `${name} · ${fmtBytes(blob.size)}`);
      triggerSave(url, name);
      vibrate(40);
      toast(t('savingAudio'));
      el.download.disabled = false;
      el.download.classList.add('done');
      el.download.querySelector('span').textContent = t('saveAgain');
      el.download.onclick = () => triggerSave(url, name);
    } catch (err) {
      el.progress.hidden = true;
      resetDownloadButton();
      showError(err && err.message === 'download'
        ? t('audioDlFail')
        : t('audioConvFail'));
    }
  }

  function decodeAudio(buf) {
    const Ctx = window.AudioContext || window.webkitAudioContext;
    if (!Ctx) return Promise.reject(new Error('noaudio'));
    const ctx = new Ctx();
    return new Promise((resolve, reject) => ctx.decodeAudioData(buf, resolve, reject))
      .finally(() => { try { ctx.close(); } catch { /* */ } });
  }

  function encodeWav(audio) {   // 16-bit PCM, bezstratový
    const ch = Math.min(2, audio.numberOfChannels), len = audio.length, rate = audio.sampleRate;
    const data = new DataView(new ArrayBuffer(44 + len * ch * 2));
    const str = (o, t) => { for (let i = 0; i < t.length; i++) data.setUint8(o + i, t.charCodeAt(i)); };
    str(0, 'RIFF'); data.setUint32(4, 36 + len * ch * 2, true); str(8, 'WAVE'); str(12, 'fmt ');
    data.setUint32(16, 16, true); data.setUint16(20, 1, true); data.setUint16(22, ch, true);
    data.setUint32(24, rate, true); data.setUint32(28, rate * ch * 2, true); data.setUint16(32, ch * 2, true);
    data.setUint16(34, 16, true); str(36, 'data'); data.setUint32(40, len * ch * 2, true);
    const chans = Array.from({ length: ch }, (_, c) => audio.getChannelData(c));
    let o = 44;
    for (let i = 0; i < len; i++) {
      for (let c = 0; c < ch; c++) {
        const v = Math.max(-1, Math.min(1, chans[c][i]));
        data.setInt16(o, v < 0 ? v * 0x8000 : v * 0x7fff, true); o += 2;
      }
    }
    return new Blob([data], { type: 'audio/wav' });
  }

  let lamePromise;
  function loadLame() {
    return (lamePromise ??= new Promise((resolve, reject) => {
      if (window.lamejs) { resolve(window.lamejs); return; }
      const sc = document.createElement('script');
      sc.src = 'vendor/lame.min.js';
      sc.onload = () => (window.lamejs ? resolve(window.lamejs) : reject(new Error('lame')));
      sc.onerror = () => { lamePromise = null; reject(new Error('lame')); };
      document.head.appendChild(sc);
    }));
  }

  async function encodeMp3(audio, onProgress) {   // MP3 320 kbps
    const lame = await loadLame();
    const ch = Math.min(2, audio.numberOfChannels);
    const enc = new lame.Mp3Encoder(ch, audio.sampleRate, 320);
    const toInt16 = (f) => { const o = new Int16Array(f.length); for (let i = 0; i < f.length; i++) { const v = Math.max(-1, Math.min(1, f[i])); o[i] = v < 0 ? v * 0x8000 : v * 0x7fff; } return o; };
    const left = toInt16(audio.getChannelData(0));
    const right = ch > 1 ? toInt16(audio.getChannelData(1)) : null;
    const parts = [], block = 1152 * 20;
    for (let i = 0; i < left.length; i += block) {
      const l = left.subarray(i, i + block);
      const out = right ? enc.encodeBuffer(l, right.subarray(i, i + block)) : enc.encodeBuffer(l);
      if (out.length) parts.push(new Uint8Array(out));
      if ((i / block) % 10 === 0) { onProgress(i / left.length); await new Promise((r) => setTimeout(r)); }
    }
    const end = enc.flush();
    if (end.length) parts.push(new Uint8Array(end));
    onProgress(1);
    return new Blob(parts, { type: 'audio/mpeg' });
  }

  function triggerSave(href, name) {
    const a = document.createElement('a');
    a.href = href;
    a.download = name || '';
    document.body.appendChild(a);
    a.click();
    a.remove();
  }

  function stopJob(silent) {
    if (job) {
      clearTimeout(job.timer);
      if (!silent) { /* */ }
      fetch(apiUrl(`jobs/${job.id}/cancel`), { method: 'POST' }).catch(() => {});
      job = null; el.convert.disabled = false;
    }
    resetDownloadButton();
  }
  el.cancel.addEventListener('click', () => {
    stopJob();
    el.progress.hidden = true;
    toast(t('cancelled'));
  });

  // ------------------------------------------------------------------ história
  function addHistory(v) {
    const list = store.get('history', []).filter((h) => h.url !== v.url);
    list.unshift({ url: v.url, title: v.title, thumb: v.thumbnail, platform: v.platform, at: Date.now() });
    store.set('history', list.slice(0, 12));
    renderHistory();
  }
  function renderHistory() {
    const list = store.get('history', []);
    el.historyWrap.hidden = !list.length;
    el.history.innerHTML = '';
    list.forEach((h) => {
      const li = document.createElement('li');
      const b = document.createElement('button');
      b.type = 'button';
      const img = document.createElement(h.thumb ? 'img' : 'span');
      if (h.thumb) {
        img.src = h.thumb; img.alt = ''; img.referrerPolicy = 'no-referrer'; img.loading = 'lazy';
        img.onerror = () => { const ph = document.createElement('span'); ph.className = 'ph'; img.replaceWith(ph); };
      } else img.className = 'ph';
      const txt = document.createElement('span');
      txt.className = 'h-txt';
      txt.innerHTML = '<div class="h-title"></div><div class="h-sub"></div>';
      txt.querySelector('.h-title').textContent = h.title;
      txt.querySelector('.h-sub').textContent = `${PLATFORM_NAMES[h.platform] || ''} · ${new Date(h.at).toLocaleDateString(I.lang)}`;
      b.append(img, txt);
      b.addEventListener('click', () => { el.url.value = h.url; onInput(); findVideo(); });
      li.appendChild(b);
      el.history.appendChild(li);
    });
  }
  el.clearHistory.addEventListener('click', () => { store.set('history', []); renderHistory(); });

  // ------------------------------------------------------------------ štart
  // Podpora „Zdieľať do aplikácie“ (PWA share target) a ?url= v adrese
  const params = new URLSearchParams(location.search);
  const shared = params.get('url') || params.get('text') || params.get('title');
  renderHistory();
  loadSigninState();
  ensureHuman().catch(() => { /* zopakuje sa pri prvom hľadaní */ });
  if (shared) {
    el.url.value = extractUrl(shared);
    onInput();
    history.replaceState(null, '', location.pathname);
    findVideo();
  }
  if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('sw.js').catch(() => {});
  }
})();
