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

/* ═══════════════════════════════════════════════
   JADRO V ÚVODE
   Guľa z tisícky iskier, okolo nej gyroskopické
   prstence s ryskami, z vnútra šľahajú lúče a
   v strede horí biely bod s krížom odlesku.

   Všetko hýbe jedna obálka, ktorá sa tvári ako
   zvuk: výchylku nedáva jeden sínus — to by bolo
   pravidelné ako metronóm —, ale šesť vĺn
   s nesúdeliteľnými rýchlosťami, ktorými lomcujú
   náhodné nárazy: rýchly nábeh, pomalé doznievanie,
   ako slabiky v reči. Preto sa to nikdy neopakuje
   rovnako.

   Kreslí sa do plátna, bez knižnice. Mikrofón nikto
   nepotrebuje, ide o dojem.
   ═══════════════════════════════════════════════ */
(() => {
  'use strict';

  const plocha = document.querySelector('.osc__plocha');
  if (!plocha || !plocha.getContext) return;

  const ctx = plocha.getContext('2d');
  const osc = plocha.closest('.osc');
  if (!ctx || !osc) return;

  const tichy = matchMedia('(prefers-reduced-motion: reduce)');

  /* ── farby ───────────────────────────────── */
  /* Prepnutie na ružové jadro v brandových farbách: PALETA = PALETY.znacka. */
  const PALETY = {
    jarvis: { jadro: '255,236,200', ziara: '255,132,18',  iskra: '255,170,60',  prstenec: '255,150,40', prstenec2: '255,208,110', luc: '255,186,80' },
    znacka: { jadro: '255,226,244', ziara: '255,45,148', iskra: '255,120,190', prstenec: '255,45,148', prstenec2: '42,212,230', luc: '255,150,205' },
  };
  const PALETA = PALETY.jarvis;

  const KAMERA = 14;   // takmer bez perspektívy, inak sa guľa posunie nadol
  const LUCE   = 22;   // lúče z jadra
  const RYSKY  = 44;   // rysky na prstenci

  let W = 0, H = 0, R = 0, ISKIER = 0;
  let cas = 0, posledny = 0, beh = 0, vidno = true;

  /* ── obálka „zvuku“ ──────────────────────── */
  let hlasitost = 0, cielHlasitost = 0.4, doNarazu = 0.25;

  const VLNY = [
    { n: 4,  a: 0, cielA: 0.5, v:  0.21, f: 0 },
    { n: 7,  a: 0, cielA: 0.4, v: -0.33, f: 1.3 },
    { n: 11, a: 0, cielA: 0.3, v:  0.47, f: 2.1 },
    { n: 16, a: 0, cielA: 0.2, v: -0.62, f: 0.7 },
    { n: 23, a: 0, cielA: 0.1, v:  0.85, f: 3.4 },
    { n: 31, a: 0, cielA: 0.1, v: -1.10, f: 5.2 },
  ];

  const naraz = () => {
    cielHlasitost = 0.3 + Math.random() * 0.7;
    doNarazu = 0.1 + Math.random() * 0.45;

    const sklon = Math.random();
    for (let i = 0; i < VLNY.length; i++) {
      const v = VLNY[i];
      v.cielA = (0.15 + Math.random()) * Math.pow(sklon + 0.25, i * 0.45) / (1 + i * 0.5);
    }
  };

  const posunObalku = (d) => {
    doNarazu -= d;
    if (doNarazu <= 0) naraz();

    const k = cielHlasitost > hlasitost ? 1 - Math.pow(0.02, d) : 1 - Math.pow(0.35, d);
    hlasitost += (cielHlasitost - hlasitost) * k;
    cielHlasitost *= 1 - Math.min(d * 1.6, 0.9);

    for (const v of VLNY) {
      v.a += (v.cielA - v.a) * (1 - Math.pow(0.08, d));
      v.f += v.v * d;
    }
  };

  /* Výchylka na danom mieste, −1 až +1. Delíme súčtom amplitúd,
     inak by sa vlny sčítali a z kruhu by bola kaňka. */
  let sucet = 1;
  const vychylka = (phi) => {
    let s = 0;
    for (const v of VLNY) s += v.a * Math.sin(v.n * phi + v.f);
    return (s / sucet) * hlasitost;
  };

  /* ── iskra ako obrázok ───────────────────── */
  /* Tisíc tieňov za snímku by plátno položilo. Raz si nakreslíme
     bodku so žiarou a potom ju už len kopírujeme. */
  const iskra = (farba, mocne) => {
    const c = document.createElement('canvas');
    c.width = c.height = 32;
    const g = c.getContext('2d');
    const gr = g.createRadialGradient(16, 16, 0, 16, 16, 16);
    gr.addColorStop(0,   'rgba(' + farba + ',1)');
    gr.addColorStop(mocne ? 0.18 : 0.1, 'rgba(' + farba + ',.65)');
    gr.addColorStop(0.5, 'rgba(' + farba + ',.16)');
    gr.addColorStop(1,   'rgba(' + farba + ',0)');
    g.fillStyle = gr;
    g.fillRect(0, 0, 32, 32);
    return c;
  };
  const ISKRY = [ iskra(PALETA.ziara, false), iskra(PALETA.iskra, false), iskra(PALETA.jadro, true) ];

  /* ── body na guli ────────────────────────── */
  /* Fibonacciho mriežka — body sedia rovnomerne, bez zhlukov pri
     póloch, aké by vyšli z pravidelných rovnobežiek. */
  let BODY = [];
  const rozlozBody = (n) => {
    BODY = new Array(n);
    const zlaty = Math.PI * (3 - Math.sqrt(5));
    for (let i = 0; i < n; i++) {
      const y = 1 - (i / (n - 1)) * 2;
      const r = Math.sqrt(Math.max(0, 1 - y * y));
      const t = zlaty * i;
      BODY[i] = [ Math.cos(t) * r, y, Math.sin(t) * r, Math.random() * 6.28, 0.6 + Math.random() * 0.8 ];
    }
  };

  /* ── rozmery ─────────────────────────────── */
  const rozmer = () => {
    const r = plocha.getBoundingClientRect();
    if (!r.width || !r.height) return;

    const dpr = Math.min(devicePixelRatio || 1, 2);
    W = r.width;
    H = r.height;
    plocha.width  = Math.round(W * dpr);
    plocha.height = Math.round(H * dpr);
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    R = Math.min(W, H) * 0.33;

    /* na menšom plátne netreba toľko iskier */
    const chce = Math.round(Math.min(W, H) * 3.7);
    if (chce !== ISKIER) { ISKIER = chce; rozlozBody(ISKIER); }
  };

  /* ── otáčanie ────────────────────────────── */
  let cy = 1, sy = 0, cx = 1, sx = 0;
  const nastavOtocenie = (t) => {
    const uy = t * 0.16;
    const ux = 0.34 + 0.1 * Math.sin(t * 0.13);
    cy = Math.cos(uy); sy = Math.sin(uy);
    cx = Math.cos(ux); sx = Math.sin(ux);
  };

  /* svet → plátno */
  const premietni = (x, y, z) => {
    const x1 =  x * cy + z * sy;
    const z1 = -x * sy + z * cy;
    const y2 =  y * cx - z1 * sx;
    const z2 =  y * sx + z1 * cx;
    const k  = (KAMERA * R) / (KAMERA * R - z2);
    return [ W / 2 + x1 * k, H / 2 + y2 * k, z2, k ];
  };

  /* ── čiara dopredu a dozadu ──────────────── */
  const ciara = (body, farba, vpredu, vzadu, hrubka) => {
    ctx.lineWidth = hrubka;

    ctx.strokeStyle = farba + vzadu + ')';
    ctx.beginPath();
    for (let i = 0; i < body.length; i++) {
      const p = body[i];
      i ? ctx.lineTo(p[0], p[1]) : ctx.moveTo(p[0], p[1]);
    }
    ctx.stroke();

    ctx.strokeStyle = farba + vpredu + ')';
    ctx.beginPath();
    let zdvihnuté = true;
    for (let i = 0; i < body.length; i++) {
      const p = body[i];
      if (p[2] > 0) {
        if (zdvihnuté) { ctx.moveTo(p[0], p[1]); zdvihnuté = false; }
        else ctx.lineTo(p[0], p[1]);
      } else {
        zdvihnuté = true;
      }
    }
    ctx.stroke();
  };

  /* ── prstenec s ryskami ──────────────────── */
  const prstenec = (polomer, sklon, nato, amp, posun, farba, hrubka) => {
    const cs = Math.cos(sklon), ss = Math.sin(sklon);
    const cn = Math.cos(nato),  sn = Math.sin(nato);

    /* bod prstenca v priestore */
    const bod = (phi, mierka) => {
      const r  = polomer * mierka * (1 + vychylka(phi + posun) * amp);
      const x0 = r * Math.cos(phi);
      const y0 = r * Math.sin(phi);
      const y1 = y0 * cs;
      const z1 = y0 * ss;
      return premietni(x0 * cn + z1 * sn, y1, -x0 * sn + z1 * cn);
    };

    const krivka = [];
    for (let j = 0; j <= 150; j++) krivka.push(bod(2 * Math.PI * j / 150, 1));
    ciara(krivka, farba, '.8', '.16', hrubka);

    /* rysky — krátke priečky, každá štvrtá dlhšia */
    ctx.lineWidth = 1;
    for (let j = 0; j < RYSKY; j++) {
      const phi = 2 * Math.PI * j / RYSKY;
      const dlha = j % 4 === 0;
      const a = bod(phi, 1);
      const b = bod(phi, dlha ? 1.075 : 1.04);
      ctx.strokeStyle = farba + (a[2] > 0 ? (dlha ? '.75' : '.4') : '.12') + ')';
      ctx.beginPath();
      ctx.moveTo(a[0], a[1]);
      ctx.lineTo(b[0], b[1]);
      ctx.stroke();
    }
  };

  /* ── jedna snímka ────────────────────────── */
  const kresli = (t) => {
    if (!R) return;

    ctx.globalCompositeOperation = 'source-over';
    ctx.clearRect(0, 0, W, H);
    ctx.lineJoin = 'round';
    ctx.lineCap  = 'round';

    sucet = 0;
    for (const v of VLNY) sucet += v.a;
    sucet = Math.max(sucet, 0.001);

    nastavOtocenie(t);
    osc.style.setProperty('--hlas', (0.84 + 0.3 * hlasitost).toFixed(3));

    /* ── iskry ──────────────────────────────── */
    /* Sčítavame svetlo, nie farby — tam, kde sa iskry prekryjú,
       vzniká biely okraj gule sám od seba. */
    ctx.globalCompositeOperation = 'lighter';

    for (let i = 0; i < BODY.length; i++) {
      const b = BODY[i];
      const dych = 1 + 0.085 * Math.sin(b[3] + t * 2.1) * (0.4 + hlasitost);
      const p = premietni(b[0] * R * dych, b[1] * R * dych, b[2] * R * dych);

      /* vzadu tlmíme, vpredu svietia naplno */
      const hlbka = (p[2] / R + 1) / 2;
      const sila  = (0.2 + 0.8 * hlbka * hlbka) * b[4] * (0.65 + 0.5 * hlasitost);
      if (sila < 0.04) continue;

      const obr = ISKRY[hlbka > 0.86 ? 2 : hlbka > 0.5 ? 1 : 0];
      const d   = (1.7 + 2.9 * hlbka) * b[4];

      ctx.globalAlpha = Math.min(sila, 1);
      ctx.drawImage(obr, p[0] - d, p[1] - d, d * 2, d * 2);
    }
    ctx.globalAlpha = 1;

    /* ── lúče z jadra ───────────────────────── */
    for (let i = 0; i < LUCE; i++) {
      const phi   = 2 * Math.PI * i / LUCE;
      const sila  = Math.max(0, 0.35 + vychylka(phi * 2.3 + i));
      const dlzka = R * (0.95 + 1.15 * sila);

      /* smer v priestore: po obvode, s miernym naklonením */
      const nak = Math.sin(i * 2.4) * 0.55;
      const x = Math.cos(phi) * Math.cos(nak);
      const y = Math.sin(nak);
      const z = Math.sin(phi) * Math.cos(nak);

      const a = premietni(x * R * 0.3, y * R * 0.3, z * R * 0.3);
      const b = premietni(x * dlzka, y * dlzka, z * dlzka);

      const g = ctx.createLinearGradient(a[0], a[1], b[0], b[1]);
      g.addColorStop(0,    'rgba(' + PALETA.jadro + ',' + (0.85 * sila + 0.12).toFixed(3) + ')');
      g.addColorStop(0.3,  'rgba(' + PALETA.luc   + ',' + (0.5 * sila).toFixed(3) + ')');
      g.addColorStop(0.72, 'rgba(' + PALETA.ziara + ',' + (0.14 * sila).toFixed(3) + ')');
      g.addColorStop(1,    'rgba(' + PALETA.ziara + ',0)');
      ctx.strokeStyle = g;
      ctx.lineWidth = b[2] > 0 ? 1.3 : 0.8;
      ctx.beginPath();
      ctx.moveTo(a[0], a[1]);
      ctx.lineTo(b[0], b[1]);
      ctx.stroke();
    }

    /* ── prstence ───────────────────────────── */
    ctx.globalCompositeOperation = 'source-over';
    prstenec(R * 1.30, 0.30 + 0.16 * Math.sin(t * 0.11), -0.55 + 0.22 * Math.sin(t * 0.09), 0.018, 2.2, 'rgba(' + PALETA.prstenec2 + ',', 1);
    prstenec(R * 1.14, -0.72 + 0.20 * Math.sin(t * 0.23), 0.62 + 0.28 * Math.sin(t * 0.17), 0.022, 1.1, 'rgba(' + PALETA.prstenec + ',', 1.2);
    prstenec(R * 1.46, 0.52 + 0.18 * Math.sin(t * 0.19), 0.26 * Math.sin(t * 0.13), 0.014, 0, 'rgba(' + PALETA.prstenec + ',', 1);

    /* ── kríž odlesku v strede ──────────────── */
    ctx.globalCompositeOperation = 'lighter';
    const dlzkaK = R * (0.78 + 0.55 * hlasitost);
    const uhlyK  = [ 0, Math.PI / 2, Math.PI / 4, -Math.PI / 4 ];
    for (let i = 0; i < uhlyK.length; i++) {
      const u = uhlyK[i] + 0.12 * Math.sin(t * 0.3);
      const d = dlzkaK * (i < 2 ? 1 : 0.4);
      const g = ctx.createLinearGradient(W / 2 - Math.cos(u) * d, H / 2 - Math.sin(u) * d,
                                         W / 2 + Math.cos(u) * d, H / 2 + Math.sin(u) * d);
      /* Krátke a horúce: od okraja nič, v strede biele. */
      g.addColorStop(0,    'rgba(' + PALETA.ziara + ',0)');
      g.addColorStop(0.34, 'rgba(' + PALETA.ziara + ',' + (i < 2 ? 0.2 : 0.12) + ')');
      g.addColorStop(0.5,  'rgba(255,255,255,' + (i < 2 ? 0.95 : 0.6) + ')');
      g.addColorStop(0.66, 'rgba(' + PALETA.ziara + ',' + (i < 2 ? 0.2 : 0.12) + ')');
      g.addColorStop(1,    'rgba(' + PALETA.ziara + ',0)');
      ctx.strokeStyle = g;
      ctx.lineWidth = i < 2 ? 2 : 1.2;
      ctx.beginPath();
      ctx.moveTo(W / 2 - Math.cos(u) * d, H / 2 - Math.sin(u) * d);
      ctx.lineTo(W / 2 + Math.cos(u) * d, H / 2 + Math.sin(u) * d);
      ctx.stroke();
    }

    ctx.globalCompositeOperation = 'source-over';
  };

  /* ── beh ─────────────────────────────────── */
  const snimka = (teraz) => {
    beh = 0;
    if (!vidno) return;

    const delta = posledny ? Math.min((teraz - posledny) / 1000, 0.05) : 0.016;
    posledny = teraz;
    cas += delta;

    posunObalku(delta);
    kresli(cas);
    beh = requestAnimationFrame(snimka);
  };

  const spusti = () => {
    if (beh || !vidno || tichy.matches) return;
    posledny = 0;
    beh = requestAnimationFrame(snimka);
  };

  const zastav = () => {
    if (beh) cancelAnimationFrame(beh);
    beh = 0;
  };

  /* ── obsluha ─────────────────────────────── */
  addEventListener('resize', () => { rozmer(); if (!beh) kresli(cas); });

  if ('IntersectionObserver' in window) {
    new IntersectionObserver((zaznamy) => {
      vidno = zaznamy.some((z) => z.isIntersecting);
      vidno ? spusti() : zastav();
    }, { threshold: 0 }).observe(osc);
  }

  const start = () => {
    osc.style.setProperty('--jadro', PALETA.jadro);
    osc.style.setProperty('--ziara', PALETA.ziara);
    rozmer();

    if (tichy.matches) {
      hlasitost = 0.5;
      for (const v of VLNY) v.a = v.cielA;
      kresli(0.6);
      return;
    }
    naraz();
    spusti();
  };

  if (tichy.addEventListener) {
    tichy.addEventListener('change', () => { zastav(); start(); });
  }

  start();
})();
