/* ═══════════════════════════════════════════════
   IDEANET — interakcie

   Obsah neprichádza odtiaľto, ale z WordPressu — videá, texty aj čísla
   kalkulačky sú v objekte window.IDEANET, ktorý téma vypisuje do stránky
   (inc/setup.php → ideanet_js_data). V tomto súbore netreba meniť nič,
   keď sa mení cenník alebo portfólio.
   ═══════════════════════════════════════════════ */
(() => {
  'use strict';

  /* ───────────────────────────────────────────
     1) DÁTA PORTFÓLIA
     Videá sa pridávajú v administrácii: Reels → Pridať nový.
  ─────────────────────────────────────────── */
  const DATA  = window.IDEANET || {};
  const REELS = Array.isArray(DATA.reels) ? DATA.reels : [];
  const HLAS = DATA.hlas || {};

  const T     = DATA.texts || {};
  const t = (key, vars) => {
    let s = T[key] || '';
    if (vars) Object.keys(vars).forEach(k => { s = s.split('{' + k + '}').join(vars[k]); });
    return s;
  };

  /* Texty chodia z databázy — do HTML ich vkladáme len cez escapovanie. */
  const esc = (s) => String(s == null ? '' : s)
    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;').replace(/'/g, '&#39;');

  /* Typ súboru berieme z prípony. Keby sme sa spoliehali na to, do
     ktorého poľa ho niekto vložil, stačí jedno pomýlenie a Safari
     s Firefoxom taký zdroj rovno preskočia. Neznámu príponu radšej
     neoznačíme vôbec — prehliadač si poradí sám. */
  const typSuboru = (url) => {
    const p = (String(url).split('?')[0].split('#')[0].match(/\.([a-z0-9]+)$/i) || [])[1];
    return { mp4:'video/mp4', m4v:'video/mp4', webm:'video/webm', ogv:'video/ogg', ogg:'video/ogg',
             mov:'video/quicktime' }[(p || '').toLowerCase()] || '';
  };
  const zdroj = (url) => {
    if (!url) return '';
    const t = typSuboru(url);
    return `<source src="${esc(url)}"${t ? ` type="${t}"` : ''}>`;
  };

  const $  = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ───────────────────────────────────────────
     2) STAVBA KARIET
  ─────────────────────────────────────────── */
  const rail = $('#rail');
  const dotsWrap = $('#railDots');
  /* Hlavička a pätička sú na každej stránke, portfólio len na úvodnej —
     preto sa všetko okolo pásu zapína až keď je naozaj v stránke. */
  let cards = [], videos = [], dots = [], reelsRail = null;

  const icon = {
    sound:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 5L6 9H3v6h3l5 4z"/><path d="M15.5 8.5a5 5 0 010 7"/></svg>',
    mute :'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 5L6 9H3v6h3l5 4z"/><path d="M22 9l-5 6M17 9l5 6"/></svg>',
    exp  :'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"/></svg>'
  };

  if (rail && REELS.length) {
    /* Čo na videu robil on. Poradie je poradie na karte aj v legende. */
  const ROLY = [
    ['napad',  'Nápad a scenár',  '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9.3 18h5.4M10.2 21h3.6"/><path d="M12 3a6 6 0 0 0-3.6 10.8c.5.4.8 1 .8 1.6v.6h5.6v-.6c0-.6.3-1.2.8-1.6A6 6 0 0 0 12 3Z"/></svg>'],
    ['kamera', 'Kamera',          '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2.5" y="6.5" width="13" height="11" rx="3"/><path d="M15.5 10.4l5-2.6v8.4l-5-2.6z"/></svg>'],
    ['dron',   'Dron',            '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="8.8" y="8.8" width="6.4" height="6.4" rx="2.2"/><path d="M9.4 9.4 6.9 6.9M14.6 9.4l2.5-2.5M9.4 14.6l-2.5 2.5M14.6 14.6l2.5 2.5"/><circle cx="4.9" cy="4.9" r="2.8"/><circle cx="19.1" cy="4.9" r="2.8"/><circle cx="4.9" cy="19.1" r="2.8"/><circle cx="19.1" cy="19.1" r="2.8"/></svg>'],
    ['strih',  'Strih',           '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="6" cy="6.2" r="2.4"/><circle cx="6" cy="17.8" r="2.4"/><path d="M8.1 7.6 20 18M8.1 16.4 20 6"/></svg>'],
    ['post',   'Postprodukcia',   '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 21v-6M5 11V3M12 21v-9M12 8V3M19 21v-5M19 12V3"/><path d="M2.6 13h4.8M9.6 10h4.8M16.6 14h4.8"/></svg>'],
    ['fx',     'FX efekty',       '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M11 3.4l1.7 4.4 4.4 1.7-4.4 1.7L11 15.6 9.3 11.2 4.9 9.5l4.4-1.7z"/><path d="M18.3 15.1l.7 1.8 1.8.7-1.8.7-.7 1.8-.7-1.8-1.8-.7 1.8-.7z"/></svg>'],
    ['ai',     'AI',              '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="6" y="6" width="12" height="12" rx="3.4"/><circle cx="12" cy="12" r="2.6"/><path d="M12 2.8V6M12 18v3.2M2.8 12H6M18 12h3.2"/></svg>'],
  ];

  /* Keď na videu nie je označené nič, riadok ikon nevypisujeme —
     šesť sivých by vyzeralo, že na ňom nerobil vôbec nič. */
  const rolyHTML = (r) => {
    const m = (r && r.roles) || {};
    if (!ROLY.some(([k]) => m[k])) return '';
    return '<span class="roly">' + ROLY.map(([k, nazov, svg]) => {
      const robil = !!m[k];
      return '<span class="rola ' + (robil ? 'is-on' : 'is-off') + '" title="' +
        esc(nazov + (robil ? '' : ' — nerobil som')) + '">' + svg +
        '<span class="screen-reader-text">' + esc(nazov) + ': ' + (robil ? 'áno' : 'nie') +
        '</span></span>';
    }).join('') + '</span>';
  };

  rail.innerHTML = REELS.map((r, i) => `
    <article class="reel" id="${r.id}" data-i="${i}" role="option" aria-selected="false" aria-label="${esc(r.title)}">
      <div class="reel__media">
        ${r.poster ? `<img src="${esc(r.poster)}" alt="${esc(r.title)}" loading="lazy" decoding="async" width="1080" height="1920">` : ''}
        <video preload="${(r.video || r.webm) ? 'metadata' : 'none'}" playsinline muted loop ${r.poster ? `poster="${esc(r.poster)}"` : ''} aria-label="${esc(r.title)}">
          ${zdroj(r.video)}
          ${zdroj(r.webm)}
        </video>
      </div>
      <div class="reel__shade"></div>

      <div class="reel__top">
        <span class="reel__cat">${esc(r.cat)}</span>
        <span class="reel__dur">${esc(r.dur)}</span>
      </div>

      <button class="reel__play" data-act="play" aria-label="${esc(T.play + ' ' + r.title)}"></button>
      <p class="reel__hint${(r.video || r.webm) ? ' reel__hint--error' : ''}">${esc((r.video || r.webm) ? T.badVideo : T.noVideo)}</p>

      <div class="reel__body">
        <h3>${esc(r.title)}</h3>
        ${rolyHTML(r)}
        <div class="reel__tools">
          <button class="tool" data-act="sound" aria-label="${esc(T.soundOn)}">${icon.mute}<span>${esc(T.sound)}</span></button>
          <button class="tool tool--expand" data-act="expand" title="${esc(T.expand)}" aria-label="${esc(T.expand + ' ' + r.title)}">${icon.exp}</button>
        </div>
      </div>
      <span class="reel__line"></span>
    </article>`).join('');

    /* Vysvetlivka pod pásom. Má zmysel len vtedy, keď je čo vysvetľovať. */
    (() => {
      const kam = document.querySelector('#reels');
      if (!kam || kam.querySelector('.legenda')) return;
      if (!REELS.some(r => r && r.roles && ROLY.some(([k]) => r.roles[k]))) return;
      const l = document.createElement('p');
      l.className = 'legenda';
      l.innerHTML =
          ROLY.map(([, nazov, svg]) =>
          '<span class="legenda__polozka">' + svg + esc(nazov) + '</span>').join('');
      kam.insertAdjacentElement('afterend', l);
    })();

    cards  = $$('.reel', rail);
    videos = $$('.reel video', rail);

    /* Dĺžka na karte sa berie z videa, nie z ručne vyplneného poľa —
       prehliadač ju pozná hneď, ako načíta popis súboru. Vyplnená
       hodnota slúži len dovtedy, prípadne keď video chýba. */
    const cas = (sek) => {
      const m = Math.floor(sek / 60), z = Math.round(sek % 60);
      return z === 60 ? (m + 1) + ':00' : m + ':' + String(z).padStart(2, '0');
    };

    /* plagát ako záloha, keď video chýba alebo sa nedá prehrať */
    videos.forEach((v, i) => {
      const bublina = cards[i].querySelector('.reel__dur');
      const ciara   = cards[i].querySelector('.reel__line');

      const dlzkaZnama = () => isFinite(v.duration) && v.duration > 0;
      const ukazDlzku = () => {
        if (!bublina || !dlzkaZnama()) return;
        bublina.textContent = cas(v.duration);
        bublina.classList.remove('is-live');
      };

      v.addEventListener('loadedmetadata', ukazDlzku);
      /* Niektoré súbory oznámia skutočnú dĺžku až dodatočne. */
      v.addEventListener('durationchange', ukazDlzku);
      /* A keď je video už v pamäti prehliadača, dĺžku môže poznať skôr,
         než sa sem dostaneme — vtedy by nám tá udalosť ušla. */
      if (v.readyState >= 1) ukazDlzku();

      /* Chyba na <source> znamená, že prehliadač ten súbor neprijal —
         zlý formát, zablokovaná adresa, nedostupný server. Na karte sa
         potom ukáže, čo sa deje; mlčať by bolo horšie. */
      v.addEventListener('error', () => {
        if (v.networkState === HTMLMediaElement.NETWORK_NO_SOURCE) cards[i].classList.add('no-src');
      }, true);
      v.querySelectorAll('source').forEach(src => {
        src.addEventListener('error', () => {
          if (v.networkState === HTMLMediaElement.NETWORK_NO_SOURCE) cards[i].classList.add('no-src');
        });
      });

      /* Počas prehrávania bublina ukazuje, koľko ešte zostáva. */
      v.addEventListener('timeupdate', () => {
        if (!dlzkaZnama()) return;
        if (ciara) ciara.style.width = (v.currentTime / v.duration * 100) + '%';
        if (!bublina || v.paused) return;
        bublina.textContent = cas(Math.max(0, v.duration - v.currentTime));
        bublina.classList.add('is-live');
      });

      /* Po zastavení sa vráti celková dĺžka. */
      ['pause', 'ended', 'emptied'].forEach(ev => v.addEventListener(ev, ukazDlzku));

      if (!v.querySelector('source')) cards[i].classList.add('no-src');
    });

    /* Niektoré prehliadače preload="metadata" ignorujú — pri šetrení dát
       alebo na pomalom pripojení. Keď je karta na obrazovke a dĺžku stále
       nepoznáme, vypýtame si ju. Raz, nie dookola. */
    const dotiahni = new IntersectionObserver((ents) => {
      ents.forEach(en => {
        const v = en.target.querySelector('video');
        if (!en.isIntersecting || !v) return;
        dotiahni.unobserve(en.target);
        if (v.readyState === 0 && v.querySelector('source')) v.load();
      });
    }, { rootMargin: '200px' });
    cards.forEach(c => dotiahni.observe(c));

    if (dotsWrap) {
      dotsWrap.innerHTML = REELS.map((r, i) =>
        `<button role="tab" data-i="${i}" aria-label="${esc(T.video + ' ' + (i + 1) + ': ' + r.title)}"></button>`).join('');
      dots = $$('button', dotsWrap);
    }
  }

  /* ───────────────────────────────────────────
     3) PREHRÁVANIE
  ─────────────────────────────────────────── */
  function stopAll(except) {
    videos.forEach((v, i) => {
      if (v === except) return;
      v.pause();
      cards[i].classList.remove('is-playing');
    });
  }

  /* Kým sa pás presúva na kliknutú kartu, prechádza cez iné karty
     a „práve čítaná" sa po ceste mení. Zastavovanie videí mimo stredu
     by potom vyplo práve to, ktoré človek pred chvíľou spustil — klik
     by vyzeral, že nerobí vôbec nič. Na čas presunu ho preto chránime. */
  let chcene = -1, chraneneDo = 0;

  function play(i) {
    const v = videos[i], card = cards[i];
    chcene = i;
    chraneneDo = performance.now() + 1200;
    if (v.preload !== 'auto') {
      /* load() by zahodil už načítaný popis aj dĺžku — stačí povoliť
         sťahovanie, zvyšok dotiahne samotné play() */
      v.preload = 'auto';
      if (!v.currentSrc) v.load();
    }
    stopAll(v);
    v.play().then(() => card.classList.add('is-playing'))
            .catch((err) => {
              /* Prerušenie naším vlastným zastavením nie je chyba. */
              if (err && err.name === 'AbortError') return;
              card.classList.add('no-src');
            });
  }

  function toggle(i) {
    const v = videos[i];
    if (v.paused) { center(i); play(i); }
    else { v.pause(); cards[i].classList.remove('is-playing'); }
  }

  /* Čo sa má stať po ťuknutí alebo kliknutí na kartu. Volá sa to
     z dvoch miest, preto je to funkcia. */
  function obsluhaKarty(ciel) {
    const card = ciel && ciel.closest ? ciel.closest('.reel') : null;
    if (!card) return;
    const i = +card.dataset.i;
    const btn = ciel.closest('[data-act]');
    const act = btn ? btn.dataset.act : 'play';

    if (act === 'expand') { openLightbox(i); return; }
    if (act === 'sound') {
      const v = videos[i];
      v.muted = !v.muted;
      btn.innerHTML = (v.muted ? icon.mute : icon.sound) + '<span>' + esc(T.sound) + '</span>';
      btn.setAttribute('aria-label', v.muted ? T.soundOn : T.soundOff);
      if (v.paused) toggle(i);
      return;
    }
    toggle(i);
  }

  /* Na dotyku sa nedá spoľahnúť na „click". Keď sa prst pri ťuknutí
     posunie čo i len o pár desatín milimetra, prehliadač to na
     vodorovnom páse vyhodnotí ako skrolovanie a klik vôbec nepošle —
     ťuknutie na kartu potom nespustí nič. Na telefóne sa prst takmer
     vždy trochu pohne, takže prehrávanie tam prakticky nefungovalo.
     Ťuknutie si preto vyhodnocujeme sami: krátke a bez veľkého posunu
     je ťuknutie, čokoľvek dlhšie je potiahnutie. */
  const TAP_POSUN = 24, TAP_CAS = 600;
  let tapX = 0, tapY = 0, tapOd = 0, tapCiel = null, tapVybavene = 0;

  if (rail) {
    rail.addEventListener('touchstart', (e) => {
      if (e.touches.length !== 1) { tapCiel = null; return; }
      tapX = e.touches[0].clientX;
      tapY = e.touches[0].clientY;
      tapOd = performance.now();
      tapCiel = e.target;
    }, { passive: true });

    rail.addEventListener('touchend', (e) => {
      const ciel = tapCiel;
      tapCiel = null;
      if (!ciel || e.touches.length) return;
      const t = e.changedTouches[0];
      if (!t) return;
      const posun = Math.hypot(t.clientX - tapX, t.clientY - tapY);
      if (posun > TAP_POSUN || performance.now() - tapOd > TAP_CAS) return;
      tapVybavene = performance.now();
      obsluhaKarty(ciel);
    }, { passive: true });

    rail.addEventListener('click', (e) => {
      if (rail.dataset.moved === '1') return;        // klik po ťahaní myšou ignorujeme
      /* Keď prehliadač klik po ťuknutí predsa len pošle, už je vybavený. */
      if (performance.now() - tapVybavene < 700) return;
      obsluhaKarty(e.target);
    });
  }

  /* ───────────────────────────────────────────
     4) POSÚVANIE — ťahanie, šípky, koliesko

     Jedna obsluha pre oba pásy — videá aj vizuály. Pás sa nikdy nehýbe
     dvoma spôsobmi naraz: buď ho ťahá prst (vtedy to rieši prehliadač
     a má vlastnú zotrvačnosť), alebo ho vedie jedna animácia tu v kóde.
     CSS snap sa počas nej vypína, aby sa s ňou nepretláčal.
  ─────────────────────────────────────────── */
  function createRail({ rail, cards, dots, prev, next, bar, onActive }) {
    let active = -1, railW = 0, maxScroll = 0, geo = [];
    const clamp = (n, lo, hi) => Math.min(hi, Math.max(lo, n));

    /* Rozmery kariet čítame raz — nie pri každom snímku animácie.
       Čítanie offsetLeft počas skrolovania si vynucuje prepočet layoutu
       a práve to pás trhalo. */
    function measure() {
      railW = rail.clientWidth;
      maxScroll = rail.scrollWidth - railW;
      geo = cards.map(c => ({
        left: c.offsetLeft,
        width: c.offsetWidth,
        mid: c.offsetLeft + c.offsetWidth / 2,
      }));
      if (bar) bar.style.width = (100 / Math.max(1, cards.length)) + '%';

      /* Keď sa pás nemá kam posúvať — pár kariet na širokej obrazovke —,
         nemá zmysel tváriť sa ako pás: šípky a guličky nič nerobia
         a stmavovať „neaktívne" karty by bolo len na škodu. */
      const obal = rail.parentElement;
      if (obal) obal.classList.toggle('reels--static', maxScroll <= 1);
    }

    const targetFor = (i) => {
      const g = geo[i];
      return g ? clamp(g.left - (railW - g.width) / 2, 0, maxScroll) : 0;
    };

    /* Karta najbližšie k stredu. Rozhoduje geometria, nie poradie — vľavo
       je pás odsadený len na úroveň textu, takže prvé karty sa do stredu
       dostať nedajú a „na kraji je aktívna prvá“ by klamalo. */
    function nearest(scrollLeft = rail.scrollLeft) {
      if (scrollLeft >= maxScroll - 2) return cards.length - 1;
      const mid = scrollLeft + railW / 2;
      let best = 0, bestD = Infinity;
      for (let i = 0; i < geo.length; i++) {
        const d = Math.abs(geo[i].mid - mid);
        if (d < bestD) { bestD = d; best = i; }
      }
      return best;
    }

    /* ── jedna plynulá animácia pásu ───────────
       Poradie tu je dôležitejšie, než sa zdá. CSS snap sa musí vypnúť
       skôr, než sa prvýkrát prečíta pozícia pásu — čítanie si vynúti
       prepočet layoutu a snap v tej chvíli stihne pás šklbnúť na svoju
       stranu. Späť ho pustíme až vtedy, keď pás stojí presne na karte. */
    let glideRaf = null;
    const cancelGlide = () => { if (glideRaf) cancelAnimationFrame(glideRaf); glideRaf = null; };
    const freeze = () => rail.classList.add('is-gliding');
    const settle = () => rail.classList.remove('is-gliding');

    function glideTo(i, dur) {
      cancelGlide();
      freeze();
      const from = rail.scrollLeft, to = targetFor(i), dist = to - from;

      if (reduce || Math.abs(dist) < 1) {
        rail.scrollLeft = to; settle(); updateActive(); return;
      }
      const ms = dur || clamp(Math.abs(dist) * 0.85, 300, 820);

      /* Čas berieme až z prvého snímku. Značka, ktorú requestAnimationFrame
         podá, patrí začiatku práve kresleného snímku a vie byť staršia než
         performance.now() v okamihu naplánovania — rozdiel potom vyjde
         záporný a pás na začiatku animácie cúvol. */
      let t0 = null;
      const frame = (t) => {
        if (t0 === null) t0 = t;
        const p = Math.min(1, Math.max(0, (t - t0) / ms));
        rail.scrollLeft = from + dist * (1 - Math.pow(1 - p, 3));   // easeOutCubic
        if (p < 1) { glideRaf = requestAnimationFrame(frame); return; }
        glideRaf = null; settle(); updateActive();
      };
      glideRaf = requestAnimationFrame(frame);
    }

    function center(i, instant) {
      if (!cards[i]) return;
      if (instant || reduce) {
        cancelGlide(); freeze();
        rail.scrollLeft = targetFor(i);
        settle(); updateActive();
        return;
      }
      glideTo(i);
    }

    /* ── stav pod pásom ────────────────────────── */
    function updateActive() {
      const best = nearest();
      if (best !== active) {
        active = best;
        if (onActive) onActive(active);
        cards.forEach((c, i) => {
          c.classList.toggle('is-active', i === active);
          c.setAttribute('aria-selected', i === active);
        });
        dots.forEach((d, i) => d.classList.toggle('is-active', i === active));
      }
      if (bar) {
        const pct = maxScroll > 0 ? rail.scrollLeft / maxScroll : 0;
        bar.style.transform = `translateX(${pct * (cards.length - 1) * 100}%)`;
      }
      if (prev) prev.disabled = rail.scrollLeft < 4;
      if (next) next.disabled = rail.scrollLeft > maxScroll - 4;
    }

    rail.addEventListener('scroll', () => {
      if (rail._raf) return;
      rail._raf = requestAnimationFrame(() => { rail._raf = null; updateActive(); });
    }, { passive: true });

    /* Posun o kartu, ktorá pásom skutočne pohne. Krajné karty majú cieľovú
       pozíciu orezanú na 0, takže „aktívna + 1“ vedela skončiť na mieste
       a tlačidlo vyzeralo pokazené. */
    function stepCard(dir) {
      const cur = rail.scrollLeft;
      if (dir > 0) {
        for (let i = 0; i < cards.length; i++) if (targetFor(i) > cur + 1) return glideTo(i);
        return glideTo(cards.length - 1);
      }
      for (let i = cards.length - 1; i >= 0; i--) if (targetFor(i) < cur - 1) return glideTo(i);
      return glideTo(0);
    }

    if (prev) prev.addEventListener('click', () => stepCard(-1));
    if (next) next.addEventListener('click', () => stepCard(1));
    dots.forEach(d => d.addEventListener('click', () => center(+d.dataset.i)));

    /* ── ťahanie myšou ─────────────────────────
       Dotyku sa nedotýkame. Prehliadač má pre prst vlastné zotrvačné
       skrolovanie aj snap a čokoľvek, čím by sme ho nahradili, by bolo
       horšie. Myš takú zotrvačnosť nemá, tak ju dorobíme. */
    let down = false, dragging = false, startX = 0, startScroll = 0, lastX = 0, lastT = 0, vel = 0;

    rail.addEventListener('pointerdown', (e) => {
      if (e.pointerType === 'touch') return;
      if (e.pointerType === 'mouse' && e.button !== 0) return;
      cancelGlide(); freeze();
      down = true; dragging = false; vel = 0;
      startX = lastX = e.clientX;
      startScroll = rail.scrollLeft;
      lastT = performance.now();
      rail.dataset.moved = '0';
    });

    rail.addEventListener('pointermove', (e) => {
      if (!down) return;
      const dx = e.clientX - startX;

      if (!dragging) {
        if (Math.abs(dx) <= 6) return;                 // ešte to môže byť klik
        dragging = true;
        rail.dataset.moved = '1';
        rail.classList.add('is-dragging');
        /* zachytenie vie odmietnuť ukazovateľ, ktorý už nie je aktívny */
        try { rail.setPointerCapture(e.pointerId); } catch (_) {}
      }

      rail.scrollLeft = startScroll - dx;

      /* rýchlosť v px/ms, vyhladená — surové hodnoty medzi snímkami skáču */
      const now = performance.now(), dt = now - lastT;
      if (dt > 0) {
        vel = vel * 0.7 + ((lastX - e.clientX) / dt) * 0.3;
        lastX = e.clientX;
        lastT = now;
      }
    });

    function endDrag() {
      if (!down) return;
      down = false;
      if (!dragging) { settle(); return; }        // bol to klik, nie ťahanie
      dragging = false;
      freeze();                                   // snap nesmie dostať ani jeden snímok
      rail.classList.remove('is-dragging');

      /* Kam by pás doletel, keby mal zotrvačnosť — a tam dotiahneme
         najbližšiu kartu. */
      if (performance.now() - lastT > 120) vel = 0;    // pred pustením sa už nehýbal
      const projected = clamp(rail.scrollLeft + vel * 170, 0, maxScroll);
      glideTo(nearest(projected));
      setTimeout(() => { rail.dataset.moved = '0'; }, 0);
    }

    ['pointerup', 'pointercancel', 'lostpointercapture'].forEach(ev =>
      rail.addEventListener(ev, endDrag));

    /* ── koliesko a touchpad ───────────────────
       Kým sa točí, pás ide voľne a snap je vypnutý. Keď sa zastaví,
       dojde na najbližšiu kartu. */
    let wheelTimer = null;

    rail.addEventListener('wheel', (e) => {
      /* Zvislé točenie patrí stránke. Keď sme ho brávali tiež, pás pod
         kurzorom zastavil skrolovanie a odišiel nabok. Hranica nie je
         len „viac do strany ako dole“ — šmyk prstom po touchpade nie je
         nikdy presne vodorovný, takže vodorovná zložka musí prevládať
         zreteľne. Koliesko myši dáva deltaX nulovú, tam teda pásom
         nepohne nič — na to sú šípky, guličky a ťahanie. */
      const d = e.deltaX;
      if (Math.abs(d) < Math.abs(e.deltaY) * 1.3 || Math.abs(d) < 2) return;

      const atEdge = (d < 0 && rail.scrollLeft <= 0) || (d > 0 && rail.scrollLeft >= maxScroll - 1);
      if (atEdge) return;                              // na kraji nech skroluje stránka
      e.preventDefault();

      cancelGlide(); freeze();                         // snap počas pohybu prekáža
      rail.scrollLeft = clamp(rail.scrollLeft + d, 0, maxScroll);

      clearTimeout(wheelTimer);
      wheelTimer = setTimeout(() => glideTo(nearest(), 360), 140);
    }, { passive: false });

    rail.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowRight') { e.preventDefault(); stepCard(1); }
      if (e.key === 'ArrowLeft')  { e.preventDefault(); stepCard(-1); }
    });

    measure();
    requestAnimationFrame(() => { measure(); center(0, true); });

    let resizeTimer = null;
    addEventListener('resize', () => {
      clearTimeout(resizeTimer);
      resizeTimer = setTimeout(() => { measure(); center(0 + Math.max(0, active), true); }, 120);
    });

    return {
      center,
      stepCard,
      get active() { return active; },
    };
  }

  /* ── pás s videami ─────────────────────────── */
  if (rail && cards.length) {
    reelsRail = createRail({
      rail, cards, dots,
      prev: $('#prevReel'), next: $('#nextReel'),   // bez ukazovateľa priebehu — stačia guličky
        onActive: (j) => {
        const chraneny = (chcene >= 0 && performance.now() < chraneneDo) ? chcene : j;
        stopAll(videos[chraneny]);                  // mimo stredu sa neprehráva
      },
    });

    rail.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggle(reelsRail.active); }
    });

    /* mimo obrazovky → pauza */
    new IntersectionObserver(([en]) => { if (!en.isIntersecting) stopAll(); }, { threshold: 0 })
      .observe(rail);
  }
  const center = (i, instant) => { if (reelsRail) reelsRail.center(i, instant); };

  /* ── pás s vizuálmi ────────────────────────── */
  const visRail = $('#visRail');
  if (visRail) {
    createRail({
      rail: visRail,
      cards: $$('.shot', visRail),
      dots: $$('button', $('#visDots')),
      prev: $('#prevVis'), next: $('#nextVis'),   // bez ukazovateľa priebehu — stačia guličky
    });
  }

  /* ── pás s referenciami ────────────────── */
  const citatRail = $('#citatRail');
  if (citatRail) {
    const citatDots = $('#citatDots');
    createRail({
      rail: citatRail,
      cards: $$('.quote', citatRail),
      dots: citatDots ? $$('button', citatDots) : [],
      prev: $('#prevCitat'), next: $('#nextCitat'),   // bez ukazovateľa priebehu — stačia guličky
    });
  }

  /* ── pás s fotosadami ───────────────────── */
  const setRail = $('#setRail');
  if (setRail) {
    const setDots = $('#setDots');
    createRail({
      rail: setRail,
      cards: $$('.set', setRail),
      dots: setDots ? $$('button', setDots) : [],
      prev: $('#prevSet'), next: $('#nextSet'),   // bez ukazovateľa priebehu — stačia guličky
    });
  }

  /* ── pás s ukážkami webov ──────────────────── */
  const webRail = $('#webRail');
  if (webRail) {
    const webDots = $('#webDots');
    createRail({
      rail: webRail,
      cards: $$('.web', webRail),
      dots: webDots ? $$('button', webDots) : [],
      prev: $('#prevWeb'), next: $('#nextWeb'),   // bez ukazovateľa priebehu — stačia guličky
    });
  }

  /* ───────────────────────────────────────────
     5) LIGHTBOX
  ─────────────────────────────────────────── */
  const lb = $('#lightbox'), lbFrame = $('#lbFrame');
  let lbIndex = 0, lastFocus = null;

  function openLightbox(i) {
    if (!lb || !REELS[i]) return;
    lbIndex = i;
    const r = REELS[i];
    stopAll();
    lastFocus = document.activeElement;
    lbFrame.innerHTML =
      `${r.poster ? `<img src="${esc(r.poster)}" alt="${esc(r.title)}">` : ''}
       <video ${r.poster ? `poster="${esc(r.poster)}"` : ''} playsinline controls autoplay loop>
          ${zdroj(r.video)}
          ${zdroj(r.webm)}
       </video>`;
    $('#lbTitle').textContent = r.title;
    $('#lbDesc').textContent  = r.desc;
    $('#lbRoly').innerHTML    = rolyHTML(r);
    lb.hidden = false;
    document.body.classList.add('is-locked');
    $('#lbClose').focus();
    const v = $('video', lbFrame);
    v.addEventListener('error', () => { v.style.display = 'none'; }, true);
    v.play?.().catch(() => {});
  }

  function closeLightbox() {
    lb.hidden = true;
    lbFrame.innerHTML = '';
    document.body.classList.remove('is-locked');
    lastFocus?.focus();
  }

  const step = (d) => openLightbox((lbIndex + d + REELS.length) % REELS.length);

  if (lb) {
    $('#lbClose').addEventListener('click', closeLightbox);
    $('#lbPrev').addEventListener('click', () => step(-1));
    $('#lbNext').addEventListener('click', () => step(1));
    lb.addEventListener('click', (e) => { if (e.target === lb) closeLightbox(); });
  }
  addEventListener('keydown', (e) => {
    if (!lb || lb.hidden) return;
    if (e.key === 'Escape') closeLightbox();
    if (e.key === 'ArrowRight') step(1);
    if (e.key === 'ArrowLeft') step(-1);
  });

  /* ── video v telefóne na úvodnej obrazovke ──
     Je to ozdoba, takže sa prehráva samo a bez zvuku. Kto má vypnuté
     animácie, uvidí prvý obrázok — hýbuce sa video by bolo presne to,
     čomu sa tým nastavením chce vyhnúť. */
  const heroVideo = $('#heroVideo');
  if (heroVideo) {
    if (reduce) {
      heroVideo.autoplay = false;
      heroVideo.removeAttribute('autoplay');
      heroVideo.pause();
    } else {
      /* Safari autoplay niekedy odmietne, keď je karta na pozadí —
         skúsime to znova, až keď je video na obrazovke. */
      const spusti = () => { const p = heroVideo.play(); if (p) p.catch(() => {}); };
      spusti();
      new IntersectionObserver((ents) => {
        ents.forEach(en => { if (en.isIntersecting && heroVideo.paused) spusti(); });
      }, { threshold: .2 }).observe(heroVideo);
    }
  }

  /* ───────────────────────────────────────────
     6) NAVIGÁCIA + MENU
  ─────────────────────────────────────────── */
  const nav = $('#nav'), navLinks = $('#navLinks'), pill = $('#navPill'),
        progress = $('#scrollProgress');
  const links = navLinks ? $$('a', navLinks) : [];

  /* WordPress ukladá do menu celú adresu (https://web.sk/#cennik), kým
     na statickej verzii tam bola len kotva. Zaujíma nás vždy tá časť
     za mriežkou. */
  const hashOf = (a) => {
    const href = a.getAttribute('href') || '';
    const at = href.indexOf('#');
    return at < 0 ? '' : href.slice(at);
  };

  /* ── ukazovateľ priebehu + správanie lišty ──
     Lišta sa skrýva až po prejdení prvej obrazovky, aby hneď na začiatku
     neposkakovala. Pri pohybe hore sa vráti okamžite. */
  let lastY = scrollY, parked = false;

  const onScroll = () => {
    if (!nav || !progress) return;
    const y = scrollY;
    const max = document.documentElement.scrollHeight - innerHeight;
    progress.style.transform = `scaleX(${max > 0 ? Math.min(1, y / max) : 0})`;

    nav.classList.toggle('is-stuck', y > 12);

    if (document.body.classList.contains('is-menu')) { lastY = y; return; }

    const dy = y - lastY;
    if (Math.abs(dy) > 6) {                       // drobné pohyby ignorujeme
      const away = dy > 0 && y > innerHeight * 0.6;
      if (away !== parked) { parked = away; nav.classList.toggle('is-away', away); }
      lastY = y;
    }
  };
  onScroll();
  addEventListener('scroll', onScroll, { passive: true });

  /* ── plávajúca značka pod odkazmi ──────────
     Presúva sa pod kurzor, po odídení myši sa vráti na čítanú sekciu. */
  let activeLink = null;

  const movePill = (el) => {
    if (!pill || !navLinks) return;
    /* offsetWidth, nie offsetParent — ten je pri position:fixed vždy null */
    if (!el || !navLinks.offsetWidth) { pill.style.opacity = '0'; return; }
    pill.style.opacity = '1';
    pill.style.width = el.offsetWidth + 'px';
    pill.style.transform = `translate3d(${el.offsetLeft}px,-50%,0)`;
  };
  const restorePill = () => movePill(activeLink);

  links.forEach(a => {
    a.addEventListener('pointerenter', () => movePill(a));
    a.addEventListener('focus', () => movePill(a));
  });
  if (navLinks) {
    navLinks.addEventListener('pointerleave', restorePill);
    navLinks.addEventListener('focusout', restorePill);
  }

  /* ── spodná lišta na mobile ────────────────
     Vlastná značka, lebo položky sú inak široké než hore a sú to iné
     sekcie — do piatich miest sa všetkých šesť nezmestí. */
  const tabbar = $('#tabbar'), tabPill = $('#tabPill');
  const tabs = tabbar ? $$('a', tabbar) : [];

  const moveTabPill = (el) => {
    if (!tabPill || !tabbar) return;
    if (!el || !tabbar.offsetWidth) { tabPill.style.opacity = '0'; return; }
    tabPill.style.opacity = '1';
    tabPill.style.width = el.offsetWidth + 'px';
    tabPill.style.transform = `translate3d(${el.offsetLeft}px,0,0)`;
  };

  /* ── mobilné menu ──────────────────────────── */
  const moreBtn = $('#moreBtn'), menuClose = $('#menuClose'), menu = $('#mobileMenu');
  const setMenu = (open) => {
    if (!menu || !moreBtn) return;
    menu.hidden = !open;
    document.body.classList.toggle('is-menu', open);
    document.body.classList.toggle('is-locked', open);
    moreBtn.setAttribute('aria-expanded', String(open));
    moreBtn.setAttribute('aria-label', open ? 'Zavrieť ďalšie sekcie' : 'Otvoriť ďalšie sekcie');
    if (open) { nav.classList.remove('is-away'); parked = false; }
    else moreBtn.focus({ preventScroll: true });
  };
  if (moreBtn && menu && menuClose) {
    moreBtn.addEventListener('click', () => setMenu(menu.hidden));
    menuClose.addEventListener('click', () => setMenu(false));
    menu.addEventListener('click', (e) => { if (e.target.closest('a')) setMenu(false); });
    addEventListener('keydown', (e) => { if (e.key === 'Escape' && !menu.hidden) setMenu(false); });
  }
  matchMedia('(min-width: 861px)').addEventListener('change', (e) => {
    if (e.matches) setMenu(false);
    restorePill();
    restoreTabPill();
  });

  /* ── práve čítaná sekcia ─────────────────────
     Spodná lišta nemá všetky sekcie, takže keď je čítaná niektorá
     z chýbajúcich, značka sa schová namiesto toho, aby ukazovala inam. */
  let activeTab = null;
  const restoreTabPill = () => moveTabPill(activeTab);

  const markActive = (id) => {
    links.forEach(a => {
      const on = hashOf(a) === '#' + id;
      a.classList.toggle('is-active', on);
      if (on) activeLink = a;
    });
    activeTab = null;
    tabs.forEach(a => {
      const on = hashOf(a) === '#' + id;
      a.classList.toggle('is-active', on);
      if (on) activeTab = a;
    });
    if (!navLinks || !navLinks.matches(':hover')) restorePill();
    restoreTabPill();
  };

  const sections = links
    .map(a => { const h = hashOf(a); return h.length > 1 ? $(h) : null; })
    .filter(Boolean);
  const spy = new IntersectionObserver((ents) => {
    ents.forEach(en => { if (en.isIntersecting) markActive(en.target.id); });
  }, { rootMargin: '-45% 0px -50%' });
  sections.forEach(s => spy.observe(s));

  /* rozmery položiek sa menia s písmom aj šírkou okna */
  let pillTimer = null;
  const repositionPills = () => { restorePill(); restoreTabPill(); };
  addEventListener('resize', () => {
    clearTimeout(pillTimer);
    pillTimer = setTimeout(repositionPills, 120);
  });
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(repositionPills);

  /* ───────────────────────────────────────────
     7) DROBNOSTI
  ─────────────────────────────────────────── */
  /* reveal pri skrolovaní */
  const io = new IntersectionObserver((ents) => {
    ents.forEach(en => {
      if (!en.isIntersecting) return;
      en.target.classList.add('is-in');
      io.unobserve(en.target);
    });
  }, { threshold: .12, rootMargin: '0px 0px -8%' });
  $$('.reveal').forEach((el, i) => { el.style.transitionDelay = (i % 4) * 70 + 'ms'; io.observe(el); });

  /* ── jemné svetlo pod kurzorom ──────────────
     Pozícia sa k myši len približuje, nekopíruje ju — skok o celý
     rozdiel by pôsobil tvrdo. Kreslí sa raz za snímok, nie pri každom
     pohybe myši, ktorých príde aj niekoľko na snímok. */
  const glow = $('#cursorGlow');
  if (glow && matchMedia('(hover:hover)').matches && !reduce) {
    let gx = innerWidth / 2, gy = innerHeight / 2, tx = gx, ty = gy, raf = null;

    const draw = () => {
      gx += (tx - gx) * 0.12;
      gy += (ty - gy) * 0.12;
      glow.style.transform = `translate3d(${gx}px,${gy}px,0)`;
      raf = (Math.abs(tx - gx) > .5 || Math.abs(ty - gy) > .5) ? requestAnimationFrame(draw) : null;
    };

    addEventListener('pointermove', (e) => {
      if (e.pointerType === 'touch') return;
      tx = e.clientX; ty = e.clientY;
      glow.classList.add('is-on');
      if (!raf) raf = requestAnimationFrame(draw);
    }, { passive: true });

    addEventListener('pointerleave', () => glow.classList.remove('is-on'));
    document.addEventListener('mouseleave', () => glow.classList.remove('is-on'));
  }

  /* ───────────────────────────────────────────
     8) CENNÍK — prepínanie pohľadov
  ─────────────────────────────────────────── */
  const tabBtns = $$('.tabs__btn');
  const showTab = (key, focus) => {
    tabBtns.forEach(b => {
      const on = b.dataset.tab === key;
      b.classList.toggle('is-active', on);
      b.setAttribute('aria-selected', on ? 'true' : 'false');
      b.tabIndex = on ? 0 : -1;
      const panel = $('#panel-' + b.dataset.tab);
      if (panel) {
        panel.hidden = !on;
        panel.classList.toggle('is-active', on);
        /* obsah skrytého panelu observer nezachytí — odkryjeme ho ručne */
        if (on) $$('.reveal', panel).forEach(el => el.classList.add('is-in'));
      }
      if (on && focus) b.focus();
    });
  };

  tabBtns.forEach((btn, i) => {
    btn.addEventListener('click', () => showTab(btn.dataset.tab));
    btn.addEventListener('keydown', (e) => {
      const dir = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0;
      if (!dir) return;
      e.preventDefault();
      showTab(tabBtns[(i + dir + tabBtns.length) % tabBtns.length].dataset.tab, true);
    });
  });

  /* karty služieb otvoria príslušný pohľad v cenníku */
  $$('.lane[data-tab]').forEach(lane => {
    lane.addEventListener('click', () => showTab(lane.dataset.tab));
  });

  /* ───────────────────────────────────────────
     9) KALKULAČKA

     Čísla sem chodia z Prispôsobiť (IDEANET.calc), nie sú napísané tu.
     Cenník stojí na tom, že prvý Reel počíta s natáčaním do dvoch hodín
     a každý ďalší pridá hodinu. Rezervovaný poldeň či celý deň je
     samostatná sadzba — platí sa čas, nie počet videí, takže blok kryje
     svoj počet Reels a ďalšie sa pripočítajú.
  ─────────────────────────────────────────── */
  const calc = $('#calcForm');
  if (calc && DATA.calc) {
    const C = DATA.calc;
    const addons = Array.isArray(C.addons) ? C.addons : [];

    const reels = $('#calcReels'), reelsOut = $('#reelsOut'),
          km = $('#calcKm'), shootHint = $('#shootHint');

    const outTotal = $('#calcTotal'), outUnit = $('#calcUnit'), outPer = $('#calcPer'),
          outRows  = $('#calcRows'),  outTip  = $('#calcTip'), outCta = $('#calcCta');

    const eur = (n) => Math.round(n).toLocaleString('sk-SK') + ' €';
    /* po predložke „do" je genitív: do 1 hodiny, do 2 hodín, do 5 hodín */
    const hodin = (n) => n + (n === 1 ? ' hodiny' : ' hodín');
    /* samostatný počet má iný tvar: 1 hodina, 2 hodiny, 5 hodín */
    const hodinPocet = (n) => n + (n === 1 ? ' hodina' : n < 5 ? ' hodiny' : ' hodín');
    const kusov = (n) => n === 1 ? '1 Reel' : n + ' Reels';

    const boxes = addons.map((a, i) => $('#addon' + i));

    const recalc = () => {
      const n = +reels.value;
      const picked = $('input[name="calcMode"]:checked');
      const mode = picked ? picked.value : 'none';
      const day = mode === 'day', half = mode === 'half';
      reelsOut.textContent = n;

      /* natáčací čas: bez rezervácie prvý Reel do dvoch hodín a každý
         ďalší +1 h, pri rezervácii je čas daný blokom */
      const shoot = day ? C.dayHours : half ? C.halfHours : C.firstHours + (n - 1);
      shootHint.textContent = day
        ? t('calcHintDay', { h: C.dayHours })
        : half
          ? t('calcHintHalf', { h: C.halfHours })
          : t('calcHintNone', { h: hodin(shoot), f: C.firstHours });

      const inc   = day ? C.dayReels : half ? C.halfReels : 1;
      const seed  = day ? C.day : half ? C.half : C.first;
      const extra = Math.max(0, n - inc);
      const base  = seed + extra * C.next;

      const rows = [[
        day  ? t('calcRowDay',  { h: C.dayHours,  n: kusov(Math.min(n, inc)) })
        : half ? t('calcRowHalf', { h: C.halfHours, n: kusov(Math.min(n, inc)) })
        :        t('calcRowFirst', { h: hodin(C.firstHours) }),
        eur(seed), 'is-base']];

      if (extra > 0) rows.push([
        mode === 'none'
          ? t('calcRowExtraTime', { n: extra, t: hodinPocet(extra) })
          : t('calcRowExtra', { n: extra }),
        eur(extra * C.next)]);

      /* doplnky: percento sa počíta zo základu, mesačné sa do
         jednorazovej sumy nesčítava a uvádza sa zvlášť */
      let total = base, mesacne = 0;
      const side = [];

      addons.forEach((a, i) => {
        if (!boxes[i] || !boxes[i].checked) return;
        if (a.kind === 'mesacne') { mesacne += a.amount; side.push([a.label, '+ ' + eur(a.amount) + ' ' + T.monthly]); return; }
        const fee = a.kind === 'percento' ? base * (a.amount / 100) : a.amount;
        /* Pri percentuálnom doplnku pripíšeme aj sadzbu — zo samotnej
           sumy sa nedá zistiť, z čoho vyšla. */
        rows.push([a.kind === 'percento' ? `${a.label} (+${a.amount} %)` : a.label, eur(fee)]);
        total += fee;
      });

      const kmOne  = Math.max(0, +km.value || 0);
      const travel = kmOne * 2 * C.kmRate;
      if (travel) { rows.push([T.travel + ' — ' + (kmOne * 2) + ' km', eur(travel)]); total += travel; }

      outRows.innerHTML =
        rows.map(([l, v, cls]) => `<li class="${cls || ''}"><span>${esc(l)}</span><b>${esc(v)}</b></li>`).join('') +
        side.map(([l, v]) => `<li class="is-side"><span>${esc(l)}</span><b>${esc(v)}</b></li>`).join('');

      outTotal.textContent = Math.round(total).toLocaleString('sk-SK');
      outUnit.textContent  = T.unit || '';
      outPer.innerHTML = n === 1
        ? esc(T.oneReel)
        : (T.perReel || '%s').replace('%s', '<b>' + esc(eur(total / n)) + '</b>');

      /* pri väčšom objeme je mesačná spolupráca rozumnejšia */
      const tip = C.tipFrom > 0 && n >= C.tipFrom && T.tip;
      outTip.hidden = !tip;
      if (tip) outTip.innerHTML = T.tip;

      /* podklad pre dopyt */
      outCta.dataset.package = T.calcPkg || '';
      outCta.dataset.summary = rows.map(([l, v]) => `${l}: ${v}`).join('\n')
        + `\n${T.total}: ${eur(total)}`
        + (mesacne ? `\n${side.map(([l, v]) => l + ': ' + v).join('\n')}` : '');
    };

    /* krokovanie tlačidlami aj ťahaním */
    const nudge = (d) => {
      reels.value = Math.min(+reels.max, Math.max(+reels.min, +reels.value + d));
      recalc();
    };
    const up = $('#reelsUp'), down = $('#reelsDown');
    if (up) up.addEventListener('click', () => nudge(1));
    if (down) down.addEventListener('click', () => nudge(-1));

    calc.addEventListener('input', recalc);
    calc.addEventListener('change', recalc);
    recalc();
  }

  /* ───────────────────────────────────────────
     10) PREDVYPLNENIE A ODOSLANIE DOPYTU
  ─────────────────────────────────────────── */
  const typeSel = $('#type'), msgField = $('#msg');
  const pickOption = (label) => {
    if (!typeSel || !label) return;
    const want = label.trim().toLowerCase();
    const opt = [...typeSel.options].find(o => o.textContent.trim().toLowerCase() === want)
             || [...typeSel.options].find(o => o.textContent.toLowerCase().includes(want.split(' —')[0]));
    if (opt) typeSel.value = opt.value || opt.textContent;
  };

  $$('[data-package]').forEach(el => el.addEventListener('click', () => {
    pickOption(el.dataset.package);
    if (el.dataset.summary && msgField && !msgField.value.trim()) {
      msgField.value = T.calcSum + '\n' + el.dataset.summary + '\n\n';
    }
    if (typeSel) {
      typeSel.classList.add('is-flash');
      setTimeout(() => typeSel.classList.remove('is-flash'), 1200);
    }
  }));

  /* formulár */
  const form = $('#contactForm'), status = $('#formStatus');
  if (form && status) {
    const setErr = (input, msg) => {
      input.closest('.field').classList.toggle('is-err', !!msg);
      const el = $(`.err[data-for="${input.id}"]`);
      if (el) el.textContent = msg || '';
    };

    form.addEventListener('submit', (e) => {
      const name = $('#name'), email = $('#email'), msg = $('#msg');
      let ok = true;
      if (!name.value.trim()) { setErr(name, T.errName); ok = false; } else setErr(name);
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email.value.trim())) { setErr(email, T.errEmail); ok = false; } else setErr(email);
      if (msg.value.trim().length < 10) { setErr(msg, T.errMsg); ok = false; } else setErr(msg);

      if (!ok) { e.preventDefault(); status.textContent = ''; return; }

      /* Bez fetch necháme formulár odísť normálne — WordPress ho
         spracuje cez admin-post.php a vráti sa späť s hláškou. */
      if (!window.fetch || !DATA.ajax) return;

      e.preventDefault();
      const button = form.querySelector('button[type="submit"]');
      status.textContent = T.sending;
      if (button) button.disabled = true;

      fetch(DATA.ajax, { method: 'POST', body: new FormData(form), credentials: 'same-origin' })
        .then(r => r.json())
        .then(res => {
          const payload = res && res.data ? res.data : {};
          status.textContent = payload.message || (res && res.success ? '' : T.formErr);
          if (res && res.success) {
            form.reset();
            [name, email, msg].forEach(f => setErr(f));
          } else if (payload.errors) {
            Object.keys(payload.errors).forEach(key => {
              const field = $('#' + key);
              if (field) setErr(field, payload.errors[key]);
            });
          }
        })
        .catch(() => { status.textContent = T.formErr; })
        .then(() => { if (button) button.disabled = false; });
    });
  }


  /* ═══════════════════════════════════════════════
     VEJÁR REELSOV V ÚVODE
     Tri karty cez seba, predná hrá. Berie prvé tri
     videá z portfólia, takže sa úvod mení sám, keď
     pribudne nová práca — netreba ho nastavovať.

     Karty sa po chvíli prestriedajú: predná ide
     doprava, pravá doľava, ľavá dopredu. Hrá vždy
     len tá vpredu, ostatné stoja na plagáte, aby
     sa v úvode nekrútili tri videá naraz.
     ═══════════════════════════════════════════════ */
  (() => {
    'use strict';

    const miesto = document.querySelector('#vejar');
    if (!miesto) return;

    const zoznam = (Array.isArray(REELS) ? REELS : []).slice(0, 3);

    /* Bez videí nemá vejár čo ukázať — nech po ňom nezostane diera. */
    if (!zoznam.length) {
      const obal = miesto.closest('.hero__visual');
      (obal || miesto).remove();
      return;
    }

    const tichy  = matchMedia('(prefers-reduced-motion: reduce)');
    const MIESTA = ['is-vlavo', 'is-vpredu', 'is-vpravo'];
    const STRIED = 5600;   // ms medzi prestriedaniami

    /* ── karty ───────────────────────────────── */
    const karty = zoznam.map((r, i) => {
      const k = document.createElement('article');
      k.className = 'vk';

      const v = document.createElement('video');
      v.muted = true;
      v.loop = true;
      v.playsInline = true;
      v.preload = i === 0 ? 'auto' : 'metadata';
      if (r.poster) v.poster = r.poster;

      /* Webm je menší, mp4 je istota — poradie rozhodne prehliadač. */
      for (const [src, typ] of [[r.demo, 'video/webm'], [r.video, 'video/mp4']]) {
        if (!src) continue;
        const s = document.createElement('source');
        s.src = src;
        s.type = typ;
        v.appendChild(s);
      }
      k.appendChild(v);

      const st = document.createElement('span');
      st.className = 'vk__st';
      const b = document.createElement('b');
      b.textContent = r.title || '';
      const i2 = document.createElement('i');
      i2.textContent = [r.cat, r.dur].filter(Boolean).join(' · ');
      st.append(b, i2);
      k.appendChild(st);

      miesto.appendChild(k);
      return k;
    });

    /* ── striedanie ──────────────────────────── */
    let vpredu = 0;

    const usad = () => {
      karty.forEach((k, i) => {
        /* Poradie miest je ľavá → predná → pravá, preto +1: karta
           s číslom `vpredu` má sedieť na prostrednom mieste. */
        const m = MIESTA[(i - vpredu + 1 + 6) % 3];
        k.classList.remove('is-vlavo', 'is-vpredu', 'is-vpravo');
        k.classList.add(m);

        const v = k.firstElementChild;
        if (m === 'is-vpredu' && !tichy.matches) {
          const p = v.play();
          if (p) p.catch(() => {});
        } else {
          v.pause();
        }
      });
    };

    let hodiny = 0;
    const vidno = () => !!miesto.offsetParent;

    const spusti = () => {
      if (hodiny || tichy.matches || karty.length < 2) return;
      hodiny = setInterval(() => {
        if (!vidno()) return;
        vpredu = (vpredu + 1) % karty.length;
        usad();
      }, STRIED);
    };

    const zastav = () => {
      clearInterval(hodiny);
      hodiny = 0;
      karty.forEach((k) => k.firstElementChild.pause());
    };

    if ('IntersectionObserver' in window) {
      new IntersectionObserver((z) => {
        if (z.some((x) => x.isIntersecting)) { usad(); spusti(); }
        else zastav();
      }, { threshold: 0 }).observe(miesto);
    }

    if (tichy.addEventListener) {
      tichy.addEventListener('change', () => { zastav(); usad(); spusti(); });
    }

    usad();
    spusti();
  })();

  /* ─────────────────────────────────────────────
     HLASOVÝ ASISTENT
     Tlačidlo v úvode otvorí panel, ktorý nahlas
     povie, čomu sa venujem, alebo odpovie na
     otázku — vyslovenú aj napísanú.

     Beží celý v prehliadači: čítanie zabezpečuje
     speechSynthesis, rozpoznávanie reči
     SpeechRecognition. Žiadny server, žiadny kľúč,
     žiadne náklady za otázku. Odpovede nevymýšľa —
     vyberá z tém pripravených v administrácii.

     Na cenu, ktorá v cenníku nie je, zásadne nehádže
     číslo: pošle človeka na telefón alebo e-mail.
     ───────────────────────────────────────────── */
  (() => {
    const spust = document.querySelector('#hlasCta');
    if (!spust) return;

    const TEMY = Array.isArray(HLAS.temy) ? HLAS.temy : [];
    if (!TEMY.length) { spust.remove(); return; }

    /* ── hľadanie témy ─────────────────────── */
    /* Porovnáva sa bez diakritiky a bez interpunkcie, aby „Koľko to
       stojí?“ našlo to isté čo „kolko to stoji“. */
    const bez = (s) => (s || '')
      .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
      .toLowerCase().replace(/[^a-z0-9\s]/g, ' ').replace(/\s+/g, ' ').trim();

    const PRAH = 2;
    const CENOVE = ['cen', 'kolko', 'stoji', 'stal', 'stat ', 'sadzb', 'rozpoc',
                    'zlav', 'faktur', 'platb', 'euro', 'draho', 'lacno', 'za kolko'];

    const najdi = (otazka) => {
      const q = bez(otazka);
      if (!q) return null;

      let vyber = null, najviac = 0;
      for (const t of TEMY) {
        let skore = 0;
        for (const k of (t.kluce || [])) {
          /* Kľúče sú zámerne kmene — „cen“ nájde cenu aj cenník. */
          const kk = bez(k);
          if (kk && q.includes(kk)) skore += kk.split(' ').length * 2 + kk.length * 0.1;
        }
        if (skore > najviac) { najviac = skore; vyber = t; }
      }
      return najviac >= PRAH ? vyber : null;
    };

    const jeOCene = (otazka) => {
      const q = bez(otazka);
      return CENOVE.some((k) => q.includes(k));
    };

    /* ── panel ─────────────────────────────── */
    const el = (tag, trieda, text) => {
      const e = document.createElement(tag);
      if (trieda) e.className = trieda;
      if (text) e.textContent = text;
      return e;
    };

    const panel = el('div', 'hp');
    panel.hidden = true;
    panel.setAttribute('role', 'dialog');
    panel.setAttribute('aria-modal', 'true');
    panel.setAttribute('aria-label', HLAS.nadpis || 'Hlasový asistent');

    const box = el('div', 'hp__box');
    const zavri = el('button', 'hp__x');
    zavri.type = 'button';
    zavri.setAttribute('aria-label', HLAS.zavri || 'Zavrieť');
    zavri.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';

    const nadpis = el('p', 'hp__nadpis', HLAS.nadpis || 'Hlasový asistent');
    const veta   = el('p', 'hp__veta', HLAS.veta || '');

    const akcie = el('div', 'hp__akcie');

    const mic = el('button', 'btn btn--primary hp__mic');
    mic.type = 'button';
    mic.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3a3 3 0 0 1 3 3v6a3 3 0 0 1-6 0V6a3 3 0 0 1 3-3z" fill="currentColor"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';
    mic.append(el('span', '', HLAS.pytat || 'Spýtať sa hlasom'));

    const omne = el('button', 'btn btn--ghost hp__omne');
    omne.type = 'button';
    omne.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5l11 7-11 7z" fill="currentColor"/></svg>';
    omne.append(el('span', '', HLAS.omne || 'Vypočuť si o mne'));

    akcie.append(mic, omne);

    const form  = el('form', 'hp__form');
    const pole  = el('input', 'hp__pole');
    pole.type = 'text';
    pole.placeholder = HLAS.napis || 'Alebo napíšte otázku…';
    pole.setAttribute('aria-label', HLAS.napis || 'Napíšte otázku');
    const posli = el('button', 'btn btn--ghost btn--sm', HLAS.odpovedz || 'Odpovedať');
    posli.type = 'submit';
    form.append(pole, posli);

    const otazka  = el('p', 'hp__otazka');
    const odpoved = el('p', 'hp__odpoved');
    odpoved.setAttribute('aria-live', 'polite');

    const kontakt = el('div', 'hp__kontakt');
    kontakt.hidden = true;
    if (HLAS.tel) {
      const a = el('a', 'btn btn--primary btn--sm', HLAS.telText || HLAS.tel);
      a.href = 'tel:' + HLAS.tel.replace(/\s/g, '');
      kontakt.append(a);
    }
    if (HLAS.mail) {
      const a = el('a', 'btn btn--ghost btn--sm', HLAS.mail);
      a.href = 'mailto:' + HLAS.mail;
      kontakt.append(a);
    }

    const stav = el('p', 'hp__stav');
    stav.setAttribute('aria-live', 'polite');
    const pozn = el('p', 'hp__pozn', HLAS.pozn || '');

    box.append(zavri, nadpis, veta, akcie, form, otazka, odpoved, kontakt, stav, pozn);
    panel.append(box);
    document.body.append(panel);

    /* ── reč von ───────────────────────────── */
    const maRec = 'speechSynthesis' in window;
    let hlasSk = null;

    const vyberHlas = () => {
      if (!maRec) return;
      const v = speechSynthesis.getVoices();
      hlasSk = v.find((h) => /^sk/i.test(h.lang)) || v.find((h) => /^cs/i.test(h.lang)) || null;
    };
    if (maRec) {
      vyberHlas();
      speechSynthesis.addEventListener('voiceschanged', vyberHlas);
    }

    const povedz = (text) => {
      if (!maRec || !text) return;
      try {
        speechSynthesis.cancel();
        const u = new SpeechSynthesisUtterance(text);
        u.lang = 'sk-SK';
        if (hlasSk) u.voice = hlasSk;
        u.rate = 1;
        speechSynthesis.speak(u);
      } catch (e) { /* čítanie je navyše, bez neho zostane text */ }
    };

    const ticho = () => { if (maRec) { try { speechSynthesis.cancel(); } catch (e) {} } };

    /* ── odpoveď ───────────────────────────── */
    const ukaz = (otazkaText, odpovedText, sKontaktom) => {
      otazka.textContent = otazkaText ? '„' + otazkaText + '“' : '';
      odpoved.textContent = odpovedText;
      kontakt.hidden = !sKontaktom || !kontakt.children.length;
      povedz(odpovedText);
    };

    const odpovedz = (text) => {
      stav.textContent = '';
      const t = najdi(text);

      if (t) {
        ukaz(text, t.odpoved, !!t.kontakt);
        return;
      }
      /* Cenu, ktorú nepoznám, si nevymyslím — pošlem človeka za mnou. */
      ukaz(text, jeOCene(text)
        ? (HLAS.cenaNevie || '')
        : (HLAS.nevie || ''), true);
    };

    /* ── reč dnu ───────────────────────────── */
    const Rozpozn = window.SpeechRecognition || window.webkitSpeechRecognition;
    let rec = null, pocuva = false;

    if (!Rozpozn) {
      mic.hidden = true;
      pozn.textContent = HLAS.bezMic || pozn.textContent;
    }

    const prestan = () => {
      pocuva = false;
      mic.classList.remove('je-pocuva');
      mic.lastElementChild.textContent = HLAS.pytat || 'Spýtať sa hlasom';
    };

    const pocuvaj = () => {
      if (!Rozpozn) return;
      if (pocuva) { try { rec.stop(); } catch (e) {} return; }

      ticho();
      try {
        rec = new Rozpozn();
      } catch (e) {
        stav.textContent = HLAS.chyba || '';
        return;
      }
      rec.lang = 'sk-SK';
      rec.interimResults = false;
      rec.maxAlternatives = 1;

      rec.onstart = () => {
        pocuva = true;
        mic.classList.add('je-pocuva');
        mic.lastElementChild.textContent = HLAS.pocuvam || 'Počúvam…';
        stav.textContent = '';
      };
      rec.onresult = (e) => {
        const text = (e.results[0][0].transcript || '').trim();
        if (text) odpovedz(text);
      };
      rec.onerror = (e) => {
        prestan();
        stav.textContent = e.error === 'not-allowed' || e.error === 'service-not-allowed'
          ? (HLAS.bezPovolenia || '')
          : (HLAS.chyba || '');
      };
      rec.onend = prestan;

      try { rec.start(); } catch (e) { prestan(); stav.textContent = HLAS.chyba || ''; }
    };

    /* ── otváranie ─────────────────────────── */
    let predtym = null;

    const otvor = () => {
      predtym = document.activeElement;
      panel.hidden = false;
      document.body.classList.add('je-hlas');
      (Rozpozn ? mic : pole).focus();
    };

    const zavriPanel = () => {
      ticho();
      if (pocuva && rec) { try { rec.stop(); } catch (e) {} }
      panel.hidden = true;
      document.body.classList.remove('je-hlas');
      if (predtym && predtym.focus) predtym.focus();
    };

    spust.addEventListener('click', otvor);
    zavri.addEventListener('click', zavriPanel);
    panel.addEventListener('click', (e) => { if (e.target === panel) zavriPanel(); });
    addEventListener('keydown', (e) => { if (e.key === 'Escape' && !panel.hidden) zavriPanel(); });

    mic.addEventListener('click', pocuvaj);
    omne.addEventListener('click', () => { ticho(); ukaz('', HLAS.intro || '', false); });
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      const text = pole.value.trim();
      if (!text) return;
      odpovedz(text);
      pole.value = '';
    });
  })();
})();

/* ═══════════════════════════════════════════════
   WEBDIZAJN — zvislé ukážky webov
   Samostatný blok: keby vyššie niečo spadlo, ukážky
   sa aj tak dajú prehrať. Pás sa dá ťahať, takže sa
   tu rieši to isté, čo pri portfóliu — ťahanie myšou
   nesmie spustiť video a prst, ktorý po karte šmykne,
   tiež nie.
   ═══════════════════════════════════════════════ */
(() => {
  'use strict';

  const pas   = document.querySelector('#webRail');
  const karty = [...document.querySelectorAll('.web')];
  if (!karty.length) return;

  const TAP_POSUN = 24, TAP_CAS = 600;
  let tapX = 0, tapY = 0, tapOd = 0, tapVybavene = 0;

  const tahalo = () => !!pas && pas.dataset.moved === '1';

  const zastav = (okrem) => karty.forEach(k => {
    if (k === okrem) return;
    const v = k.querySelector('video');
    if (v && !v.paused) v.pause();
  });

  function prepni(karta) {
    const video = karta.querySelector('video');
    if (!video) return;

    if (!video.paused) { video.pause(); return; }

    zastav(karta);
    const p = video.play();
    /* Keď prehliadač prehrávanie odmietne, karta sa nesmie tváriť,
       že beží. */
    if (p && p.catch) p.catch(() => karta.classList.remove('is-playing'));
  }

  karty.forEach(karta => {
    const video = karta.querySelector('video');
    if (!video) return;
    video.addEventListener('play',  () => karta.classList.add('is-playing'));
    video.addEventListener('pause', () => karta.classList.remove('is-playing'));
  });

  const kartaZ = (ciel) => ciel && ciel.closest ? ciel.closest('.web') : null;

  document.addEventListener('click', (e) => {
    const media = e.target.closest ? e.target.closest('.web__media') : null;
    if (!media) return;
    if (tahalo()) return;                                  // klik po ťahaní myšou
    if (performance.now() - tapVybavene < 700) return;     // dotyk to už vybavil
    const karta = kartaZ(media);
    if (karta) prepni(karta);
  });

  if (pas) {
    /* Prst, ktorý po karte šmykne, posúva pás — nesmie spustiť video.
       A naopak: krátke klepnutie s malým posunom klik vôbec nevyvolá,
       tak ho vyvoláme sami. */
    pas.addEventListener('touchstart', (e) => {
      const t = e.touches[0];
      tapX = t.clientX; tapY = t.clientY; tapOd = performance.now();
    }, { passive: true });

    pas.addEventListener('touchend', (e) => {
      const t = e.changedTouches[0];
      if (!t) return;
      const media = t.target && t.target.closest ? t.target.closest('.web__media') : null;
      if (!media) return;
      if (Math.hypot(t.clientX - tapX, t.clientY - tapY) > TAP_POSUN) return;
      if (performance.now() - tapOd > TAP_CAS) return;
      tapVybavene = performance.now();
      const karta = kartaZ(media);
      if (karta) prepni(karta);
    }, { passive: true });

    /* Odkaz na živý web nesmie odísť po ťahaní pásu. */
    pas.addEventListener('click', (e) => {
      if (!tahalo()) return;
      const odkaz = e.target.closest ? e.target.closest('a') : null;
      if (odkaz) { e.preventDefault(); e.stopPropagation(); }
    }, true);
  }

  /* Čo odíde z obrazovky, nemá prečo ďalej bežať. */
  if ('IntersectionObserver' in window) {
    const io = new IntersectionObserver((zaznamy) => {
      zaznamy.forEach(z => {
        if (z.isIntersecting) return;
        const v = z.target.querySelector('video');
        if (v && !v.paused) v.pause();
      });
    }, { threshold: .2 });
    karty.forEach(k => io.observe(k));
  }
})();


/* ═══════════════════════════════════════════════
   FARBA LIŠTY PREHLIADAČA
   Na mobile prehliadač zafarbí stavový riadok podľa meta theme-color.
   Hore ladí s farebným úvodom, po odskrolovaní s tmavým pozadím —
   čierny pruh nad stránkou tak zmizne a pôsobí to ako aplikácia.
   ═══════════════════════════════════════════════ */
(() => {
  'use strict';

  /* Metiek je viac — jedna pre tmavý režim telefónu, jedna pre ostatné.
     Prepínať treba všetky, inak by sa polovica zasekla na starej farbe. */
  const mety = [...document.querySelectorAll('meta[name="theme-color"]')];
  if (!mety.length) return;
  const meta = mety[0];

  const HORE = meta.dataset.top || meta.getAttribute('content');
  const DOLE = meta.dataset.scrolled || HORE;
  if (HORE === DOLE) return;

  const uvod = document.querySelector('.hero, .offer');
  let teraz = meta.getAttribute('content');

  const nastav = (farba) => {
    if (farba === teraz) return;
    teraz = farba;
    mety.forEach(m => m.setAttribute('content', farba));
    /* Tou istou farbou je vyfarbená plocha nad stránkou — telefón si ju
       berie z podkladu stránky, nie z meta. Musia ísť spolu. */
    document.documentElement.style.setProperty('--vrch', farba);
  };

  /* Stránka bez farebného úvodu (404, výpis príspevkov) má tmavú lištu. */
  if (!uvod) { nastav(DOLE); return; }

  /* Prepína sa tam, kde sa farebná žiara pod úvodom stráca. */
  let prah = 0;
  const zmeraj = () => { prah = uvod.offsetTop + uvod.offsetHeight * 0.55; };
  const prepni = () => nastav(scrollY < prah ? HORE : DOLE);

  zmeraj(); prepni();
  addEventListener('scroll', prepni, { passive: true });
  addEventListener('resize', () => { zmeraj(); prepni(); }, { passive: true });
})();


/* ═══════════════════════════════════════════════
   FOTKY — prehliadač sád
   Karta nesie svoje fotky v data-fotky. Prehliadač
   vznikne až pri prvom otvorení, aby stránka nenosila
   markup, ktorý väčšina návštevníkov nikdy neuvidí.
   ═══════════════════════════════════════════════ */
(() => {
  'use strict';

  const karty = [...document.querySelectorAll('.set[data-fotky]')];
  if (!karty.length) return;

  /* Pás sa dá ťahať a karta je tlačidlo, takže ťahanie myšou skončí
     klikom. Ten sadu otvoriť nesmie. */
  const pasSad = document.querySelector('#setRail');
  const tahalo = () => !!pasSad && pasSad.dataset.moved === '1';

  const IKONA = {
    zavri: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>',
    vlavo: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
    vpravo: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>'
  };

  let obal = null, obraz = null, pas = null, titulok = null;
  let fotky = [], kde = 0, odkial = null;

  function postav() {
    obal = document.createElement('div');
    obal.className = 'gal';
    obal.hidden = true;
    obal.setAttribute('role', 'dialog');
    obal.setAttribute('aria-modal', 'true');
    obal.innerHTML =
      '<div class="gal__top">' +
        '<p class="gal__title"></p>' +
        '<button type="button" class="gal__close" aria-label="Zavrieť">' + IKONA.zavri + '</button>' +
      '</div>' +
      '<div class="gal__stage">' +
        '<button type="button" class="gal__nav gal__nav--prev" aria-label="Predchádzajúca fotka">' + IKONA.vlavo + '</button>' +
        '<img alt="">' +
        '<button type="button" class="gal__nav gal__nav--next" aria-label="Ďalšia fotka">' + IKONA.vpravo + '</button>' +
      '</div>' +
      '<div class="gal__strip" role="tablist" aria-label="Fotky v sade"></div>';
    document.body.appendChild(obal);

    obraz   = obal.querySelector('.gal__stage img');
    pas     = obal.querySelector('.gal__strip');
    titulok = obal.querySelector('.gal__title');

    obal.querySelector('.gal__close').addEventListener('click', zavri);
    obal.querySelector('.gal__nav--prev').addEventListener('click', () => krok(-1));
    obal.querySelector('.gal__nav--next').addEventListener('click', () => krok(1));
    obal.addEventListener('click', (e) => { if (e.target === obal) zavri(); });

    /* Potiahnutie prstom po fotke listuje. */
    let x0 = 0, y0 = 0;
    const stage = obal.querySelector('.gal__stage');
    stage.addEventListener('touchstart', (e) => { x0 = e.touches[0].clientX; y0 = e.touches[0].clientY; }, { passive: true });
    stage.addEventListener('touchend', (e) => {
      const t = e.changedTouches[0];
      if (!t) return;
      const dx = t.clientX - x0;
      if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(t.clientY - y0)) krok(dx < 0 ? 1 : -1);
    }, { passive: true });
  }

  function ukaz(i) {
    if (!fotky.length) return;
    kde = (i + fotky.length) % fotky.length;
    const f = fotky[kde];
    obraz.src = f.full;
    obraz.alt = f.alt || '';
    titulok.innerHTML = '';
    titulok.append(titulok.dataset.nazov || '');
    const pod = document.createElement('span');
    pod.textContent = (kde + 1) + ' / ' + fotky.length;
    titulok.appendChild(pod);
    [...pas.children].forEach((b, j) => {
      b.classList.toggle('is-active', j === kde);
      b.setAttribute('aria-selected', j === kde ? 'true' : 'false');
    });
    const akt = pas.children[kde];
    if (akt && akt.scrollIntoView) akt.scrollIntoView({ block: 'nearest', inline: 'center', behavior: 'smooth' });
  }

  const krok = (o) => ukaz(kde + o);

  function otvor(karta) {
    let data;
    try { data = JSON.parse(karta.dataset.fotky || '[]'); } catch (e) { return; }
    if (!Array.isArray(data) || !data.length) return;

    if (!obal) postav();
    fotky = data;
    odkial = karta;
    titulok.dataset.nazov = karta.dataset.nazov || '';

    pas.innerHTML = '';
    fotky.forEach((f, i) => {
      const b = document.createElement('button');
      b.type = 'button';
      b.setAttribute('role', 'tab');
      b.innerHTML = '<img src="' + f.thumb + '" alt="" loading="lazy">';
      b.addEventListener('click', () => ukaz(i));
      pas.appendChild(b);
    });

    obal.hidden = false;
    document.body.classList.add('is-locked');
    ukaz(0);
    obal.querySelector('.gal__close').focus();
  }

  function zavri() {
    if (!obal) return;
    obal.hidden = true;
    obraz.removeAttribute('src');
    document.body.classList.remove('is-locked');
    if (odkial) odkial.focus();
  }

  karty.forEach(karta => karta.addEventListener('click', () => {
    if (tahalo()) return;
    otvor(karta);
  }));

  addEventListener('keydown', (e) => {
    if (!obal || obal.hidden) return;
    if (e.key === 'Escape') { e.preventDefault(); zavri(); }
    if (e.key === 'ArrowRight') { e.preventDefault(); krok(1); }
    if (e.key === 'ArrowLeft') { e.preventDefault(); krok(-1); }
  });
})();

/* ═══════════════════════════════════════════════
   FOTKA NA STRED
   Klik na fotku v značke ju prenesie doprostred
   obrazovky, prstenec odpočíta päť sekúnd a fotka
   sa vráti na svoje miesto.

   Letí jeden prvok, nie dva: cieľová poloha sa
   nastaví rovno a začiatok sa dorobí transformom
   späť na miniatúru. Preto sa aj pri zmene veľkosti
   okna trafí tam, kde fotka naozaj je.
   ═══════════════════════════════════════════════ */
(() => {
  'use strict';

  const znacky = [...document.querySelectorAll('.brand__mark')];
  if (!znacky.length) return;
  if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  const CAS = 5000;          /* koľko fotka vydrží na strede */
  const PRESTAVBA = 700;     /* poistka, keby transitionend neprišiel */

  let vrstva = null, figura = null, obraz = null;
  let zdroj = null, casovac = null, poistka = null, otvorene = false;

  function postav() {
    vrstva = document.createElement('div');
    vrstva.className = 'foto-vrstva';
    vrstva.hidden = true;
    vrstva.innerHTML =
      '<figure class="foto">' +
        '<img alt="">' +
        '<svg class="foto__prstenec" viewBox="0 0 100 100" aria-hidden="true">' +
          '<circle class="foto__draha" cx="50" cy="50" r="48"></circle>' +
          '<circle class="foto__cas" cx="50" cy="50" r="48"></circle>' +
        '</svg>' +
      '</figure>';
    document.body.appendChild(vrstva);
    figura = vrstva.querySelector('.foto');
    obraz = vrstva.querySelector('img');
    vrstva.addEventListener('click', zavri);
  }

  /* Kam fotka letí a aký transform ju vráti na miniatúru. */
  function geometria() {
    const r = zdroj.getBoundingClientRect();
    /* clientWidth, nie innerWidth: innerWidth ráta aj posuvník, takže
       na počítači by fotka sedela o pár pixelov vpravo od stredu. */
    const doska = document.documentElement;
    const W = doska.clientWidth || innerWidth;
    const H = doska.clientHeight || innerHeight;
    const S = Math.round(Math.min(W * 0.62, H * 0.52, 320));
    const tx = Math.round((W - S) / 2);
    const ty = Math.round((H - S) / 2);
    const naMiniaturu = 'translate(' + (r.left - tx) + 'px,' + (r.top - ty) + 'px) scale(' + (r.width / S) + ')';
    return { S: S, tx: tx, ty: ty, naMiniaturu: naMiniaturu };
  }

  /* Prvý transitionend transformu, inak poistka. */
  function poPrelete(co) {
    let hotovo = false;
    const raz = (e) => {
      if (e && e.propertyName !== 'transform') return;
      if (hotovo) return;
      hotovo = true;
      figura.removeEventListener('transitionend', raz);
      clearTimeout(poistka);
      co();
    };
    figura.addEventListener('transitionend', raz);
    clearTimeout(poistka);
    poistka = setTimeout(raz, PRESTAVBA);
  }

  function otvor(mark) {
    if (otvorene) return;
    if (!vrstva) postav();

    const img = mark.querySelector('img');
    if (!img) return;

    otvorene = true;
    zdroj = mark;
    obraz.src = img.currentSrc || img.src;
    obraz.alt = img.alt || '';

    const g = geometria();
    figura.style.width = g.S + 'px';
    figura.style.height = g.S + 'px';
    /* Prstenec obchádza fotku o 18 px. Veľkosť mu dávame v pixeloch —
       z percent si ju SVG dopočíta nespoľahlivo. */
    figura.style.setProperty('--prstenec', (g.S + 36) + 'px');
    figura.style.left = g.tx + 'px';
    figura.style.top = g.ty + 'px';

    /* Posadiť na miniatúru bez animácie a až potom pustiť prechod. */
    figura.classList.remove('is-max');
    figura.style.transition = 'none';
    figura.style.transform = g.naMiniaturu;
    vrstva.hidden = false;
    void figura.offsetWidth;

    mark.style.visibility = 'hidden';

    requestAnimationFrame(() => {
      vrstva.classList.add('is-in');
      figura.style.transition = '';
      figura.style.transform = 'none';
      poPrelete(() => {
        figura.classList.add('is-max');     /* spustí prstenec */
        casovac = setTimeout(zavri, CAS);
      });
    });
  }

  function zavri() {
    if (!otvorene) return;
    otvorene = false;
    clearTimeout(casovac);

    figura.classList.remove('is-max');
    /* Medzitým sa mohlo skrolovať, tak sa pýtame nanovo. */
    figura.style.transform = geometria().naMiniaturu;
    vrstva.classList.add('is-out');
    vrstva.classList.remove('is-in');

    poPrelete(() => {
      vrstva.hidden = true;
      vrstva.classList.remove('is-out');
      obraz.removeAttribute('src');
      if (zdroj) zdroj.style.visibility = '';
      zdroj = null;
    });
  }

  znacky.forEach(mark => {
    mark.style.cursor = 'pointer';
    mark.addEventListener('click', (e) => {
      e.preventDefault();      /* značka je odkaz — klik na fotku ho nesmie otvoriť */
      e.stopPropagation();
      otvor(mark);
    });
  });

  addEventListener('keydown', (e) => { if (e.key === 'Escape') zavri(); });
  addEventListener('scroll', zavri, { passive: true });
  addEventListener('resize', zavri);
})();
