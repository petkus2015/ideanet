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
  // Predvolene len hlas: text odpovede sa ukáže, iba ak sú zapnuté titulky, Jarvis nehovorí nahlas, alebo ide o chybu.
  const showReply = v.reply && (v.subtitles || !v.speaks || v.error);
  const mt = $('mainText');
  mt.textContent = showReply ? v.reply : (v.reply ? '' : v.caption || '');
  mt.className = 'mt' + (showReply ? ' reply' : '') + (v.error ? ' err' : '');
  const cc = $('cc');
  cc.setAttribute('aria-pressed', v.subtitles ? 'true' : 'false');
  cc.setAttribute('aria-label', v.subtitles ? 'Skryť text odpovede' : 'Zobraziť text odpovede');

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
  renderEnroll(v.enroll);
  if (v.setup && !setupShown) { setupShown = true; openSettings(); }
}

// ------------------------------------------------------------ nahrávanie hlasu
let setupShown = false;
function renderEnroll(e) {
  const box = $('enroll');
  const visible = !!e && !(e.status === 'cancelled' && enrollDismissed);
  box.hidden = !visible;
  if (!visible) return;
  const ended = ['done', 'error', 'cancelled'].includes(e.status);
  box.classList.toggle('live', e.status === 'listening');
  $('enrollStep').textContent = e.step ? `${e.step} / ${e.total}` : '';
  $('enrollBar').style.width = `${Math.round(100 * (e.status === 'done' ? 1 : Math.max(0, e.step - 1) / e.total))}%`;
  $('enrollMsg').textContent = e.message || '';
  $('enrollSentence').textContent = e.sentence ? '„' + e.sentence + '“' : '';
  $('enrollCancel').hidden = ended;
  $('enrollClose').hidden = !ended || e.status === 'done';
}
let enrollDismissed = false;
$('enrollCancel').addEventListener('click', () => { if (api()) api().cancel_enroll(); });
$('enrollClose').addEventListener('click', () => { $('enroll').hidden = true; enrollDismissed = true; });

// ------------------------------------------------------------ nastavenia
let settingsFocus = null;
async function openSettings() {
  if (!api()) return;
  const s = await api().get_settings();
  $('setName').value = s.name || '';
  const brain = $('setBrain');
  brain.className = 'small ' + (s.brain === 'claude_code' ? 'ok' : s.brain ? '' : 'bad');
  brain.textContent = s.brain === 'claude_code'
    ? 'Používam Claude Code s vaším predplatným – bez plateného API. Smiem vyhľadávať na webe, pracovať na projektoch a používať nástroje Jarvisa.'
    : s.brain === 'api' ? 'Používam platené API s kľúčom. Pre predplatné nainštalujte Claude Code.'
    : 'Claude Code som nenašiel. V Termináli spustite: curl -fsSL https://claude.ai/install.sh | bash – potom príkaz claude a prihláste sa vaším účtom Claude. Nakoniec Uložiť a reštartovať.';
  $('setApi').open = false;
  $('setCode').hidden = s.brain !== 'claude_code';
  $('setCodeTools').checked = !!s.code_tools;
  $('setWorkDir').value = s.work_dir || '';
  $('setConfirmEdits').checked = !!s.confirm_edits;
  $('setUserMcp').checked = !!s.user_mcp;
  const sel = $('setPreset');
  sel.innerHTML = '';
  for (const p of s.voice_presets || []) sel.add(new Option(p.label, p.id, false, p.id === s.voice_preset));
  if (!s.voice_preset) sel.add(new Option('Vlastné (config.toml)', '', true, true));
  $('setKey').value = '';
  $('setKeyHint').textContent = s.api_key_from_env ? 'Používam kľúč z premennej ANTHROPIC_API_KEY.'
    : s.has_api_key ? (s.keychain ? 'Kľúč je uložený v Kľúčenke. Nový zadajte len ak ho chcete zmeniť.' : 'Kľúč je uložený. Nový zadajte len ak ho chcete zmeniť.')
    : 'Kľúč získate na console.anthropic.com → API Keys.' + (s.keychain ? ' Uložím ho do Kľúčenky.' : '');
  $('setHaUrl').value = s.ha_url || '';
  $('setHaToken').value = '';
  $('setHaStatus').textContent = '';
  $('setHaStatus').className = 'small';
  $('setHaHint').textContent = s.has_ha_token ? 'Token je uložený. Nový zadajte len ak ho chcete zmeniť.' : '';
  $('setSpeaker').checked = !!s.speaker_enabled;
  $('setVoiceState').textContent = s.enrolled ? 'Hlasový odtlačok je nahratý.' : 'Hlasový odtlačok ešte nie je nahratý.';
  $('setEnroll').textContent = s.enrolled ? 'Nahrať znova' : 'Nahrať hlas';
  $('setEnroll').disabled = !s.can_enroll;
  $('setPaths').textContent = 'Nastavenia: ' + s.data_dir + (s.log ? ' · Záznam: ' + s.log : '');
  $('setError').hidden = true;
  settingsFocus = document.activeElement;
  $('settings').hidden = false;
  $('setName').focus();
}
function closeSettings() {
  $('settings').hidden = true;
  if (settingsFocus && settingsFocus.focus) settingsFocus.focus();
}
$('gear').addEventListener('click', openSettings);
$('cc').addEventListener('click', () => {
  if (!api()) return;
  last.subtitles = !last.subtitles;
  render(last);
  api().set_subtitles(last.subtitles);
});
function haStatus(text, cls) { $('setHaStatus').textContent = text; $('setHaStatus').className = 'small ' + (cls || ''); }
$('setHaFind').addEventListener('click', async () => {
  if (!api()) return;
  const b = $('setHaFind');
  b.disabled = true; b.textContent = 'Hľadám…';
  haStatus('Hľadám Home Assistant v sieti (do pol minúty)…');
  try {
    const r = await api().find_ha();
    const urls = (r && r.urls) || [];
    $('haFound').innerHTML = urls.map((u) => `<option value="${esc(u)}"></option>`).join('');
    if (urls.length) { $('setHaUrl').value = urls[0]; haStatus('Našiel som: ' + urls.join(', '), 'ok'); }
    else haStatus('V sieti som Home Assistant nenašiel. Zadajte adresu ručne (napr. http://192.168.1.20:8123).', 'bad');
  } finally { b.disabled = false; b.textContent = 'Nájsť v sieti'; }
});
$('setHaTest').addEventListener('click', async () => {
  if (!api()) return;
  haStatus('Skúšam pripojenie…');
  const r = await api().test_ha($('setHaUrl').value, $('setHaToken').value);
  haStatus(r.message, r.ok ? 'ok' : 'bad');
});
$('setHaTokenLink').addEventListener('click', () => {
  const url = $('setHaUrl').value.trim().replace(/\/+$/, '');
  if (!url) { haStatus('Najprv zadajte adresu alebo kliknite na Nájsť v sieti.', 'bad'); return; }
  if (api()) api().open_url(url + '/profile/security');
  haStatus('V prehliadači: dole „Dlhodobé prístupové tokeny“ → Vytvoriť token → skopírujte ho sem.');
});
$('setPreview').addEventListener('click', () => { if (api() && $('setPreset').value) api().preview_voice($('setPreset').value); });
$('setCancel').addEventListener('click', closeSettings);
$('settings').addEventListener('click', (e) => { if (e.target === $('settings')) closeSettings(); });
$('setEnroll').addEventListener('click', () => {
  closeSettings();
  enrollDismissed = false;
  if (api()) api().start_enroll();
});
$('settingsForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const res = await api().save_settings({
    name: $('setName').value, api_key: $('setKey').value, ha_url: $('setHaUrl').value,
    ha_token: $('setHaToken').value, speaker_enabled: $('setSpeaker').checked, voice_preset: $('setPreset').value,
    code_tools: $('setCodeTools').checked, work_dir: $('setWorkDir').value, confirm_edits: $('setConfirmEdits').checked, user_mcp: $('setUserMcp').checked,
  });
  if (res && res.ok) {
    $('settingsForm').querySelector('.btn-yes').textContent = 'Reštartujem…';
  } else {
    $('setError').textContent = 'Nepodarilo sa uložiť: ' + ((res && res.error) || 'neznáma chyba');
    $('setError').hidden = false;
  }
});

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
  if (e.key !== 'Escape') return;
  if (!$('settings').hidden) { closeSettings(); return; }
  if (last.confirm && last.confirm.buttons && api()) api().answer(false);
});

// Pásik pod okom kopíruje rovnakú úroveň hlasu ako oko.
const bars = Array.from(document.querySelectorAll('#wave span'));
const shape = [0.55, 0.85, 1, 0.8, 0.6];
(function wave() {
  requestAnimationFrame(wave);
  const lv = orb.level;
  $('wave').classList.toggle('live', lv != null);
  if (lv == null) return;
  const t = performance.now() / 1000;
  bars.forEach((b, i) => {
    const jitter = 0.75 + 0.25 * Math.sin(t * 9 + i * 1.7);
    b.style.height = (5 + 19 * Math.min(1, lv * shape[i] * jitter * 1.3)).toFixed(1) + 'px';
  });
})();
window.jarvisUI = { render, speak: (env, fps) => orb.speak(env, fps), listen: (x) => orb.listen(x) };
render({ state: 'pokoj', voice: false });
window.addEventListener('pywebviewready', async () => {
  const v = await api().ready();
  if (v) render(v);
});
