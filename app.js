/* ═══════════════════════════════════════════════
   IDEANET — interakcie
   ═══════════════════════════════════════════════ */
(() => {
  'use strict';

  /* ───────────────────────────────────────────
     1) DÁTA PORTFÓLIA
     Vlastné video pridáte tak, že do assets/videos/
     nahráte .mp4 (9:16) a doplníte cestu do "video".
     Ak súbor neexistuje, karta zostane na plagáte.
  ─────────────────────────────────────────── */
  const REELS = [
    { id:'r1', cat:'Gastro',   title:'Ranná káva',        desc:'Brand film pre mestskú kaviareň — jeden natáčací deň, šesť reels.',      dur:'0:18', poster:'assets/posters/reel-01.svg', video:'assets/videos/reel-01.mp4', demo:'assets/videos/reel-01.webm', roles:{ napad:true, kamera:true, dron:false, strih:true, post:true, fx:false, ai:false } },
    { id:'r2', cat:'Fitness',  title:'Séria pre klub',     desc:'Dvanásť tréningových reels natočených počas jedného popoludnia.',        dur:'0:22', poster:'assets/posters/reel-02.svg', video:'assets/videos/reel-02.mp4', demo:'assets/videos/reel-02.webm', roles:{ napad:false, kamera:true, dron:false, strih:true, post:false, fx:false, ai:false } },
    { id:'r3', cat:'Produkt',  title:'Detail chuti',       desc:'Makro produktové zábery pre e-shop s pralinkami.',                        dur:'0:15', poster:'assets/posters/reel-03.svg', video:'assets/videos/reel-03.mp4', demo:'assets/videos/reel-03.webm', roles:{ napad:true, kamera:true, dron:false, strih:true, post:true, fx:true, ai:false } },
    { id:'r4', cat:'Reality',  title:'Prehliadka bytu',    desc:'Plynulá gimbal prehliadka novostavby pre realitnú kanceláriu.',          dur:'0:29', poster:'assets/posters/reel-04.svg', video:'assets/videos/reel-04.mp4', demo:'assets/videos/reel-04.webm', roles:{ napad:false, kamera:true, dron:true, strih:true, post:true, fx:false, ai:false } },
    { id:'r5', cat:'Event',    title:'Aftermovie',         desc:'Zostrih z firemnej konferencie dodaný do 24 hodín.',                      dur:'0:34', poster:'assets/posters/reel-05.svg', video:'assets/videos/reel-05.mp4', demo:'assets/videos/reel-05.webm', roles:{ napad:false, kamera:true, dron:true, strih:true, post:true, fx:false, ai:true } },
    { id:'r6', cat:'Fashion',  title:'Lookbook jeseň',     desc:'Vertikálny lookbook pre lokálnu módnu značku.',                           dur:'0:20', poster:'assets/posters/reel-06.svg', video:'assets/videos/reel-06.mp4', demo:'assets/videos/reel-06.webm', roles:{ napad:true, kamera:false, dron:false, strih:true, post:true, fx:true, ai:true } },
    { id:'r7', cat:'Beauty',   title:'Pred a po',          desc:'Premenový formát pre kadernícky salón, kompletne na kľúč.',              dur:'0:24', poster:'assets/posters/reel-07.svg', video:'assets/videos/reel-07.mp4', demo:'assets/videos/reel-07.webm', roles:{ napad:true, kamera:true, dron:false, strih:true, post:true, fx:false, ai:false } },
    { id:'r8', cat:'Startup',  title:'Ako to funguje',     desc:'Vysvetľovacie video k aplikácii — scenár, natáčanie, motion.',            dur:'0:31', poster:'assets/posters/reel-08.svg', video:'assets/videos/reel-08.mp4', demo:'assets/videos/reel-08.webm', roles:{ napad:true, kamera:false, dron:false, strih:true, post:true, fx:true, ai:true } },
  ];

  const HLAS = {
    "nadpis": "Hlasový asistent",
    "veta": "Spýtajte sa na čokoľvek o mojej práci — hlasom alebo napíšte. Odpoviem z toho, čo je na tomto webe.",
    "pytat": "Spýtať sa hlasom",
    "pocuvam": "Počúvam…",
    "omne": "Vypočuť si o mne",
    "napis": "Alebo napíšte otázku…",
    "odpovedz": "Odpovedať",
    "zavri": "Zavrieť",
    "intro": "Volám sa Peter Miškus, som freelancer z Bratislavy. Točím a fotím eventy a prvé veci sú vonku ešte v ten deň, kým o nich má kto hovoriť. Ku kampani dorobím vizuály aj posty a značke postavím web, ktorý nájde Google a odporučí aj umelá inteligencia. Pracujem v Bratislave, Žiline a Brne. Keď chcete vedieť cenu alebo termín, pokojne sa ma spýtajte.",
    "nevie": "Na toto nemám pripravenú odpoveď. Napíšte mi alebo zavolajte a rád to vysvetlím.",
    "cenaNevie": "Túto cenu v cenníku nemám, závisí od rozsahu — a hádať ju nebudem. Zavolajte mi alebo napíšte a poviem vám ju priamo.",
    "bezMic": "Rozpoznávanie reči tento prehliadač nepodporuje — otázku môžete napísať. Funguje v Chrome a Edge.",
    "bezPovolenia": "Mikrofón je zamietnutý. Povoľte ho v nastaveniach stránky, alebo otázku napíšte.",
    "chyba": "Nepočul som to. Skúste to znova alebo otázku napíšte.",
    "pozn": "Rozpoznávanie reči spracúva váš prehliadač; v Chrome sa zvuk posiela na servery Google.",
    "tel": "+421 900 000 000",
    "telText": "Zavolať +421 900 000 000",
    "mail": "ahoj@ideanet.sk",
    "temy": [
      {
        "nazov": "Čomu sa venujem",
        "kluce": [
          "natacate",
          "nafotite",
          "co robite",
          "comu sa venujete",
          "sluzb",
          "portfolio",
          "kto ste"
        ],
        "odpoved": "Som Peter Miškus, freelancer z Bratislavy. Točím a fotím eventy, strihám vertikálne videá pre sociálne siete, pripravujem vizuály a grafiku pre kampane a staviam weby na WordPresse. Všetko robím sám, od nápadu po dodanie."
      },
      {
        "nazov": "Mesačné balíky pre firmy",
        "kluce": [
          "balik",
          "mesacn",
          "pravideln",
          "start",
          "grow",
          "pro",
          "predplatn"
        ],
        "odpoved": "Mesačne mám tri balíky. START je tristodeväťdesiat eur, jedno natáčanie do dvoch hodín a tri hotové reels. GROW je šesťstodeväťdesiat eur, natáčanie do troch hodín a šesť reels. PRO je deväťstodeväťdesiat eur, dve natáčania a desať reels. V každom balíku je strih, color, titulky, hudba aj jedno kolo revízií."
      },
      {
        "nazov": "Jednorazová tvorba",
        "kluce": [
          "jednorazov",
          "jeden reel",
          "jedno video",
          "bez zmluvy",
          "skusobne"
        ],
        "odpoved": "Jednorazovo vyjde jeden reel na stošesťdesiat eur a tri reels na tristopäťdesiat eur. Nie je v tom žiadna viazanosť, pokojne si to vyskúšajte na jednej sérii."
      },
      {
        "nazov": "Same-day dodanie",
        "kluce": [
          "same day",
          "sameday",
          "v ten isty den",
          "este dnes",
          "do vecera",
          "priplatok 30"
        ],
        "odpoved": "Same-day znamená, že hotové video máte ešte v deň natáčania. Je to príplatok tridsať percent — napríklad z tristodeväťdesiat eur je päťstosedem. Treba to dohodnúť dopredu, lebo si na ten deň nechávam voľný strihací blok."
      },
      {
        "nazov": "Dodacia lehota",
        "kluce": [
          "kedy to bude",
          "ako dlho",
          "ako rychlo",
          "rychlo",
          "doda",
          "lehot",
          "cakat",
          "do 24",
          "hned"
        ],
        "odpoved": "Video dodávam do dvadsiatich štyroch hodín od natáčania. Grafika a weby majú vlastné termíny, podľa rozsahu od troch do desiatich pracovných dní."
      },
      {
        "nazov": "Revízie a úpravy",
        "kluce": [
          "reviz",
          "upravy",
          "upravu",
          "zmeny",
          "pripomienk",
          "prerobit"
        ],
        "odpoved": "V cene je jedno kolo revízií, pri grafike dve. Ďalšie úpravy sú tridsaťpäť eur na hodinu. Pripomienky stačí poslať naraz v jednom e-maile."
      },
      {
        "nazov": "Kde pôsobím a doprava",
        "kluce": [
          "kde posob",
          "odkial ste",
          "dopravu",
          "cestovn",
          "kilometr",
          "bratislav",
          "zilin",
          "brno",
          "prideti"
        ],
        "odpoved": "Pôsobím v Bratislave, Žiline a Brne — tam je doprava v cene. Mimo týchto miest účtujem štyridsať centov za kilometer tam aj späť, alebo sa dohodneme."
      },
      {
        "nazov": "Fotenie a fotoreportáže",
        "kluce": [
          "fot",
          "snimky",
          "portret"
        ],
        "odpoved": "Fotím priamo pri natáčaní, takže z jedného dňa máte video aj fotky. Robím fotoreportáže z eventov, otvorení prevádzok aj z natáčacích dní. Celá sada je na webe v sekcii Fotoreportáže."
      },
      {
        "nazov": "Grafika a vizuály",
        "kluce": [
          "grafik",
          "vizual",
          "identit",
          "logo",
          "sablon",
          "branding",
          "dizajn"
        ],
        "odpoved": "Pripravujem vizuály pre kampane a šablóny pre sociálne siete. Sada šablón stojí dvestoosemdesiat eur, celá vizuálna identita aj s logom, paletou a manuálom šesťstodeväťdesiat eur. Pri grafike sú v cene dve kolá revízií."
      },
      {
        "nazov": "Weby a vibe coding",
        "kluce": [
          "web",
          "stranku",
          "wordpress",
          "kodujete",
          "vibe coding",
          "eshop",
          "redizajn"
        ],
        "odpoved": "Staviam weby na WordPresse a píšem ich vibe codingom — s umelou inteligenciou priamo v kóde, takže z nápadu je hotová stránka za dni. Redizajn existujúceho webu má fixnú cenu, väčšie weby a e-shopy nacením na mieru podľa rozsahu."
      },
      {
        "nazov": "Umelá inteligencia v práci",
        "kluce": [
          "ai",
          "umel",
          "inteligenc",
          "automatizac",
          "nastroje"
        ],
        "odpoved": "Umelú inteligenciu používam na prípravu a rutinu — námety, prepisy, triedenie záberov, pomocné nástroje si píšem sám. Zábery a fotky nie sú generované, tie sú vždy skutočné."
      },
      {
        "nazov": "Pre agentúry",
        "kluce": [
          "agentur",
          "white label",
          "subdodav",
          "pre kolegov"
        ],
        "odpoved": "Pre agentúry robím white-label produkciu. S klientom komunikujete vy, faktúru dostávate odo mňa. Ďalšie úpravy nad rámec sú tridsaťpäť eur na hodinu."
      },
      {
        "nazov": "Neziskový sektor",
        "kluce": [
          "neziskov",
          "zdruzeni",
          "nadaci",
          "dobrovoln",
          "zbierk",
          "komunit",
          "darcov"
        ],
        "odpoved": "Robím aj pre neziskovky, občianske združenia a komunitné projekty. Zbierka, dobrovoľnícka výzva či správa pre darcov majú iné zadanie než reklama a počítam s tým. Konkrétne podmienky dohodneme podľa projektu — ozvite sa.",
        "kontakt": true
      },
      {
        "nazov": "Dlhodobá spolupráca",
        "kluce": [
          "kontrakt",
          "dlhodob",
          "uvazok",
          "polovicny",
          "stale",
          "kazdy mesiac",
          "fix"
        ],
        "odpoved": "Keď potrebujete video stále a nie len po kampaniach, dohodneme pevný rozsah hodín v mesiaci. Ja ich držím voľné a vy neriešite zakaždým termín ani novú ponuku. Rozsah aj cenu dohodneme podľa potreby.",
        "kontakt": true
      },
      {
        "nazov": "Storno a platba",
        "kluce": [
          "storno",
          "zrusit",
          "zrusen",
          "platba",
          "zaloh",
          "splatnost"
        ],
        "odpoved": "Zrušenie nad štyridsaťosem hodín je zadarmo, medzi dvadsiatimi štyrmi a štyridsiatimi ôsmimi hodinami tridsať percent, pod dvadsaťštyri hodín päťdesiat percent. Platí sa polovica vopred a polovica po dodaní, pri pravidelnej spolupráci faktúrou so splatnosťou štrnásť dní."
      },
      {
        "nazov": "Voľné termíny a kontakt",
        "kluce": [
          "volny termin",
          "kedy mozete",
          "objednat",
          "kontakt",
          "zavolat",
          "napisat",
          "dohodnut",
          "stretnut"
        ],
        "odpoved": "Najrýchlejšie je zavolať alebo napísať — termín si dohodneme priamo.",
        "kontakt": true
      }
    ]
  };

  const $  = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ───────────────────────────────────────────
     2) STAVBA KARIET
  ─────────────────────────────────────────── */
  const rail = $('#rail');
  const dotsWrap = $('#railDots');

  const icon = {
    sound:'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 5L6 9H3v6h3l5 4z"/><path d="M15.5 8.5a5 5 0 010 7"/></svg>',
    mute :'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 5L6 9H3v6h3l5 4z"/><path d="M22 9l-5 6M17 9l5 6"/></svg>',
    exp  :'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7"/></svg>'
  };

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
        nazov + (robil ? '' : ' — nerobil som') + '">' + svg +
        '<span class="screen-reader-text">' + nazov + ': ' + (robil ? 'áno' : 'nie') +
        '</span></span>';
    }).join('') + '</span>';
  };

  rail.innerHTML = REELS.map((r, i) => `
    <article class="reel" id="${r.id}" data-i="${i}" role="option" aria-selected="false" aria-label="${r.title}">
      <div class="reel__media">
        <img src="${r.poster}" alt="Náhľad videa ${r.title}" loading="lazy" decoding="async" width="1080" height="1920">
        <video preload="none" playsinline muted loop poster="${r.poster}" aria-label="${r.title}">
          <source src="${r.video}" type="video/mp4">
          <source src="${r.demo}" type="video/webm">
        </video>
      </div>
      <div class="reel__shade"></div>

      <div class="reel__top">
        <span class="reel__cat">${r.cat}</span>
        <span class="reel__dur">${r.dur}</span>
      </div>

      <button class="reel__play" data-act="play" aria-label="Prehrať ukážku ${r.title}"></button>
      <p class="reel__hint">Video sem doplníte do assets/videos/</p>

      <div class="reel__body">
        <h3>${r.title}</h3>
        ${rolyHTML(r)}
        <div class="reel__tools">
          <button class="tool" data-act="sound" aria-label="Zapnúť zvuk">${icon.mute}<span>Zvuk</span></button>
          <button class="tool tool--expand" data-act="expand" title="Rozbaliť" aria-label="Rozbaliť ${r.title}">${icon.exp}</button>
        </div>
      </div>
      <span class="reel__line"></span>
    </article>`).join('');

  /* Vysvetlivka pod pásom. Má zmysel len vtedy, keď je čo vysvetľovať. */
  (() => {
    const kam = document.querySelector('#reels');
    if (!kam || !REELS.some(r => r && r.roles && ROLY.some(([k]) => r.roles[k]))) return;
    const l = document.createElement('p');
    l.className = 'legenda';
    l.innerHTML =
      ROLY.map(([, nazov, svg]) =>
        '<span class="legenda__polozka">' + svg + nazov + '</span>').join('');
    kam.insertAdjacentElement('afterend', l);
  })();

  const cards  = $$('.reel', rail);
  const videos = $$('.reel video', rail);

  /* plagát ako fallback, keď video súbor chýba */
  videos.forEach((v, i) => {
    v.addEventListener('error', () => {
      if (v.networkState === HTMLMediaElement.NETWORK_NO_SOURCE) cards[i].classList.add('no-src');
    }, true);
    v.addEventListener('timeupdate', () => {
      if (!v.duration) return;
      cards[i].querySelector('.reel__line').style.width = (v.currentTime / v.duration * 100) + '%';
    });
  });

  /* bodky */
  dotsWrap.innerHTML = REELS.map((r, i) =>
    `<button role="tab" data-i="${i}" aria-label="Video ${i + 1}: ${r.title}"></button>`).join('');
  const dots = $$('button', dotsWrap);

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
    if (v.preload === 'none') { v.preload = 'auto'; v.load(); }
    stopAll(v);
    v.play().then(() => card.classList.add('is-playing'))
            .catch(() => { if (!v.currentSrc) card.classList.add('no-src'); });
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
      btn.innerHTML = (v.muted ? icon.mute : icon.sound) + '<span>Zvuk</span>';
      btn.setAttribute('aria-label', v.muted ? 'Zapnúť zvuk' : 'Vypnúť zvuk');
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
    if (rail.dataset.moved === '1') return;          // klik po ťahaní myšou ignorujeme
    /* Keď prehliadač klik po ťuknutí predsa len pošle, už je vybavený. */
    if (performance.now() - tapVybavene < 700) return;
    obsluhaKarty(e.target);
  });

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
  const reelsRail = createRail({
    rail, cards, dots,
    prev: $('#prevReel'), next: $('#nextReel'),   // bez ukazovateľa priebehu — stačia guličky
      onActive: (j) => {
        const chraneny = (chcene >= 0 && performance.now() < chraneneDo) ? chcene : j;
        stopAll(videos[chraneny]);                  // mimo stredu sa neprehráva
      },
  });
  const center = (i, instant) => reelsRail.center(i, instant);

  rail.addEventListener('keydown', (e) => {
    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggle(reelsRail.active); }
  });

  /* mimo obrazovky → pauza */
  new IntersectionObserver(([en]) => { if (!en.isIntersecting) stopAll(); }, { threshold: 0 })
    .observe(rail);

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
    lbIndex = i;
    const r = REELS[i];
    stopAll();
    lastFocus = document.activeElement;
    lbFrame.innerHTML =
      `<img src="${r.poster}" alt="Náhľad videa ${r.title}">
       <video poster="${r.poster}" playsinline controls autoplay loop>
          <source src="${r.video}" type="video/mp4">
          <source src="${r.demo}" type="video/webm">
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

  $('#lbClose').addEventListener('click', closeLightbox);
  $('#lbPrev').addEventListener('click', () => step(-1));
  $('#lbNext').addEventListener('click', () => step(1));
  lb.addEventListener('click', (e) => { if (e.target === lb) closeLightbox(); });
  addEventListener('keydown', (e) => {
    if (lb.hidden) return;
    if (e.key === 'Escape') closeLightbox();
    if (e.key === 'ArrowRight') step(1);
    if (e.key === 'ArrowLeft') step(-1);
  });

  /* ───────────────────────────────────────────
     6) NAVIGÁCIA + MENU
  ─────────────────────────────────────────── */
  const nav = $('#nav'), navLinks = $('#navLinks'), pill = $('#navPill'),
        progress = $('#scrollProgress');
  const links = $$('a', navLinks);

  /* ── ukazovateľ priebehu + správanie lišty ──
     Lišta sa skrýva až po prejdení prvej obrazovky, aby hneď na začiatku
     neposkakovala. Pri pohybe hore sa vráti okamžite. */
  let lastY = scrollY, parked = false;

  const onScroll = () => {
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
  navLinks.addEventListener('pointerleave', restorePill);
  navLinks.addEventListener('focusout', restorePill);

  /* ── spodná lišta na mobile ────────────────
     Vlastná značka, lebo položky sú inak široké než hore a sú to iné
     sekcie — do piatich miest sa všetkých šesť nezmestí. */
  const tabbar = $('#tabbar'), tabPill = $('#tabPill');
  const tabs = $$('a', tabbar);

  const moveTabPill = (el) => {
    if (!el || !tabbar.offsetWidth) { tabPill.style.opacity = '0'; return; }
    tabPill.style.opacity = '1';
    tabPill.style.width = el.offsetWidth + 'px';
    tabPill.style.transform = `translate3d(${el.offsetLeft}px,0,0)`;
  };

  /* ── mobilné menu ──────────────────────────── */
  const moreBtn = $('#moreBtn'), menuClose = $('#menuClose'), menu = $('#mobileMenu');
  const setMenu = (open) => {
    menu.hidden = !open;
    document.body.classList.toggle('is-menu', open);
    document.body.classList.toggle('is-locked', open);
    moreBtn.setAttribute('aria-expanded', String(open));
    moreBtn.setAttribute('aria-label', open ? 'Zavrieť ďalšie sekcie' : 'Otvoriť ďalšie sekcie');
    if (open) { nav.classList.remove('is-away'); parked = false; }
    else moreBtn.focus({ preventScroll: true });
  };
  moreBtn.addEventListener('click', () => setMenu(menu.hidden));
  menuClose.addEventListener('click', () => setMenu(false));
  menu.addEventListener('click', (e) => { if (e.target.closest('a')) setMenu(false); });
  addEventListener('keydown', (e) => { if (e.key === 'Escape' && !menu.hidden) setMenu(false); });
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
      const on = a.getAttribute('href') === '#' + id;
      a.classList.toggle('is-active', on);
      if (on) activeLink = a;
    });
    activeTab = null;
    tabs.forEach(a => {
      const on = a.getAttribute('href') === '#' + id;
      a.classList.toggle('is-active', on);
      if (on) activeTab = a;
    });
    if (!navLinks.matches(':hover')) restorePill();
    restoreTabPill();
  };

  /* V menu je aj odkaz na podstránku, nie len kotva — querySelector by
     na takej adrese spadol, tak berieme len to, čo začína mriežkou. */
  const sections = links
    .map(a => { const h = a.getAttribute('href') || ''; return h.startsWith('#') && h.length > 1 ? $(h) : null; })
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

     Cenník stojí na tom, že prvý Reel počíta s natáčaním do dvoch hodín
     a každý ďalší pridá hodinu. Prírastok 95 € za Reel je odvodený
     z cenníka: 1 Reel 160 €, 3 Reels 350 €.

     Celodenná účasť je samostatná sadzba — platí sa deň, nie počet
     videí, takže 420 € kryje tri Reels a ďalšie sa pripočítajú.
  ─────────────────────────────────────────── */
  const calc = $('#calcForm');
  if (calc) {
    const FIRST = 160, NEXT = 95,
          HALF = 280, HALF_REELS = 2, DAY = 420, DAY_REELS = 3,
          KM_RATE = .4, RAW = 20, RUSH = .3;

    const reels  = $('#calcReels'), reelsOut = $('#reelsOut'),
          rushBox = $('#calcSameDay'),
          rawBox = $('#calcRaw'), km = $('#calcKm'),
          shootHint = $('#shootHint');

    const outTotal = $('#calcTotal'), outUnit = $('#calcUnit'), outPer = $('#calcPer'),
          outRows  = $('#calcRows'),  outTip  = $('#calcTip'), outCta = $('#calcCta');

    const eur = (n) => Math.round(n).toLocaleString('sk-SK') + ' €';
    /* po predložke „do" je genitív: do 1 hodiny, do 2 hodín, do 5 hodín */
    const hodin = (n) => n + (n === 1 ? ' hodiny' : ' hodín');
    /* samostatný počet má iný tvar: 1 hodina, 2 hodiny, 5 hodín */
    const hodinPocet = (n) => n + (n === 1 ? ' hodina' : n < 5 ? ' hodiny' : ' hodín');
    const kusov = (n) => n === 1 ? '1 Reel' : n < 5 ? n + ' Reels' : n + ' Reels';

    const recalc = () => {
      const n = +reels.value;
      const mode = ($('input[name="calcMode"]:checked') || {}).value || 'none';
      const day = mode === 'day', half = mode === 'half';
      reelsOut.textContent = n;

      /* natáčací čas: bez rezervácie prvý Reel do 2 h a každý ďalší +1 h,
         pri rezervácii je čas daný blokom */
      const shoot = day ? 8 : half ? 4 : 2 + (n - 1);
      shootHint.textContent = day
        ? 'Celý deň — som u vás do 8 hodín.'
        : half
          ? 'Poldeň — som u vás do 4 hodín.'
          : `Natáčanie do ${hodin(shoot)} — prvý Reel do 2 hodín, každý ďalší pridá hodinu.`;

      /* základ: rezervovaný blok kryje svoj počet Reels, zvyšok sa pripočíta */
      const inc  = day ? DAY_REELS : half ? HALF_REELS : 1;
      const seed = day ? DAY : half ? HALF : FIRST;
      const extra = Math.max(0, n - inc);
      const base = seed + extra * NEXT;

      /* základ kryje prvý Reel (alebo celý deň a tri Reels), zvyšok ide
         do samostatného riadku, nech je vidieť, z čoho sa cena skladá */
      const rows = [[
        day  ? `Celý deň do 8 hodín · ${kusov(Math.min(n, inc))}`
        : half ? `Poldeň do 4 hodín · ${kusov(Math.min(n, inc))}`
        :        `Prvý Reel · natáčanie do ${hodin(2)}`,
        eur(seed), 'is-base']];
      if (extra > 0) rows.push([
        mode === 'none'
          ? `${extra}× Reel navyše · natáčanie +${hodinPocet(extra)}`
          : `${extra}× Reel navyše`,
        eur(extra * NEXT)]);

      const rushFee = rushBox.checked ? base * RUSH : 0;
      if (rushFee) rows.push(['Same-day dodanie (+30 %)', eur(rushFee)]);

      const rawFee = rawBox.checked ? RAW : 0;
      if (rawFee) rows.push(['RAW materiál', eur(rawFee)]);

      const kmOne = Math.max(0, +km.value || 0);
      const travel = kmOne * 2 * KM_RATE;
      if (travel) rows.push([`Doprava — ${kmOne * 2} km`, eur(travel)]);

      const total = base + rushFee + rawFee + travel;

      outRows.innerHTML = rows
        .map(([l, v, cls]) => `<li class="${cls || ''}"><span>${l}</span><b>${v}</b></li>`)
        .join('');

      outTotal.textContent = Math.round(total).toLocaleString('sk-SK');
      outUnit.textContent  = 'konečná cena';
      outPer.innerHTML = n === 1
        ? 'Jeden Reel od natočenia po dodanie.'
        : `Vychádza to na <b>${eur(total / n)}</b> za jeden Reel.`;

      /* pri väčšom objeme je mesačná spolupráca rozumnejšia */
      const tip = n >= 4;
      outTip.hidden = !tip;
      if (tip) outTip.innerHTML =
        'Pri takomto objeme sa oplatí pozrieť <a href="#cennik">mesačný balík</a> — ' +
        'okrem videí je v ňom aj návrh tém a rezervovaný termín každý mesiac.';

      /* podklad pre dopyt */
      outCta.dataset.package = 'Vlastná zostava podľa kalkulačky';
      outCta.dataset.summary = rows.map(([l, v]) => `${l}: ${v}`).join('\n')
        + `\nSpolu (orientačne): ${eur(total)}`;
    };

    /* krokovanie tlačidlami aj ťahaním */
    const nudge = (d) => {
      reels.value = Math.min(+reels.max, Math.max(+reels.min, +reels.value + d));
      recalc();
    };
    $('#reelsUp').addEventListener('click', () => nudge(1));
    $('#reelsDown').addEventListener('click', () => nudge(-1));

    calc.addEventListener('input', recalc);
    calc.addEventListener('change', recalc);
    recalc();
  }

  /* ───────────────────────────────────────────
     10) PREDVYPLNENIE DOPYTU
  ─────────────────────────────────────────── */
  const typeSel = $('#type'), msgField = $('#msg');
  const pickOption = (label) => {
    if (!typeSel || !label) return;
    const opt = [...typeSel.options].find(o => o.textContent.trim() === label.trim())
             || [...typeSel.options].find(o => o.textContent.toLowerCase().includes(label.toLowerCase().split(' —')[0]));
    if (opt) typeSel.value = opt.value || opt.textContent;
  };

  $$('[data-package]').forEach(el => el.addEventListener('click', () => {
    pickOption(el.dataset.package);
    if (el.dataset.summary && msgField && !msgField.value.trim()) {
      msgField.value = 'Rozpočet podľa kalkulačky:\n' + el.dataset.summary + '\n\n';
    }
    if (typeSel) {
      typeSel.classList.add('is-flash');
      setTimeout(() => typeSel.classList.remove('is-flash'), 1200);
    }
  }));

  /* formulár */
  const form = $('#contactForm'), status = $('#formStatus');
  const setErr = (input, msg) => {
    input.closest('.field').classList.toggle('is-err', !!msg);
    const el = $(`.err[data-for="${input.id}"]`);
    if (el) el.textContent = msg || '';
  };
  form.addEventListener('submit', (e) => {
    e.preventDefault();
    const name = $('#name'), email = $('#email'), msg = $('#msg');
    let ok = true;
    if (!name.value.trim()) { setErr(name, 'Doplňte meno alebo názov značky.'); ok = false; } else setErr(name);
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email.value.trim())) { setErr(email, 'Zadajte platný e-mail.'); ok = false; } else setErr(email);
    if (msg.value.trim().length < 10) { setErr(msg, 'Napíšte aspoň pár viet o projekte.'); ok = false; } else setErr(msg);
    if (!ok) { status.textContent = ''; return; }

    /* Bez backendu otvoríme e-mailového klienta.
       Pri nasadení sem doplňte volanie na váš formulárový endpoint. */
    const body = encodeURIComponent(
      `Meno: ${name.value}\nE-mail: ${email.value}\nTyp: ${$('#type').value}\n\n${msg.value}`);
    status.textContent = 'Ďakujem! Otváram e-mail s vaším dopytom…';
    location.href = `mailto:ahoj@ideanet.sk?subject=${encodeURIComponent('Dopyt z webu — ' + name.value)}&body=${body}`;
    form.reset();
  });

  $('#year').textContent = new Date().getFullYear();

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
