<?php
/**
 * ORBITA — landing page pre služby Titulky, Konvertor a Sťahovač.
 * Návrh: canvas „Jednotný dizajn služieb“ (Landing page — desktop / mobil).
 *
 * Adresy nástrojov a údaje stránky sa nastavujú v config.php
 * (vzor: config-vzor.php). Bez config.php platia predvolené hodnoty nižšie.
 */

declare(strict_types=1);

if (PHP_VERSION_ID < 80000) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    exit('ORBITA vyžaduje PHP 8.0 alebo novšie (na serveri je ' . PHP_VERSION . '). Zmeňte verziu PHP v administrácii hostingu.');
}

$config = [
    // Verejná adresa stránky (pre canonical a Open Graph), napr. https://orbita.sk/
    'site_url' => 'https://orbita.sk/',
    'title'    => 'ORBITA — titulky, konvertor zvuku a obrázkov, sťahovač videí',
    'description' => 'Orbita prepíše reč na titulky, prevedie súbory medzi formátmi a stiahne video. Tri nástroje s rovnakým ovládaním, priamo v prehliadači. Video na titulky sa nikam neposiela. Pluginy pre WordPress a animované titulky pre DaVinci Resolve.',
    // Adresy jednotlivých nástrojov (relatívne alebo celé URL).
    'urls' => [
        'titulky'   => '/subgen/',
        'konvertor' => '/converter/',
        'stahovac'  => '/download/',
        // Pluginy a šablóny: odkaz na stiahnutie alebo kúpu (prázdne = „Čoskoro“).
        'starcache' => '',
        'cms'       => '',
        'davinci'   => '',
    ],
    // Cena na karte: 'Zadarmo' (zelené označenie) alebo suma, napr. '39 €'.
    'prices' => [
        'titulky'   => 'Platené',
        'konvertor' => 'Zadarmo',
        'stahovac'  => 'Zadarmo',
        'starcache' => 'Zadarmo',
        'cms'       => 'Zadarmo',
        'davinci'   => '39 €',
    ],
    // Dostupnosť nástrojov: false = sivá karta „Pripravujeme“ bez odkazu.
    'available' => [
        'titulky'   => true,
        'konvertor' => true,
        'stahovac'  => true,
    ],
];

if (is_file(__DIR__ . '/config.php')) {
    $local = require __DIR__ . '/config.php';
    if (is_array($local)) {
        $config = array_replace_recursive($config, $local);
    }
}

function e(mixed $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

$services = [
    'titulky' => [
        'name'  => 'Titulky',
        'text'  => 'Prepis reči na titulky priamo vo vašom prehliadači. Video sa nikam neposiela, stiahne sa iba model na rozpoznávanie reči. Titulky potom upravíte v editore po riadkoch.',
        'chips' => ['Video zostáva u vás', 'Prepis', 'Editor'],
        'rgb'   => '138,180,255',
        'icon'  => '<path d="M7 11h10M8.5 15h7"/>',
    ],
    'konvertor' => [
        'name'  => 'Konvertor',
        'text'  => 'Prevod zvuku a obrázkov medzi formátmi. Beží vo vašom prehliadači.',
        'chips' => ['Zvuk', 'Obrázky', 'WebP'],
        'rgb'   => '94,234,212',
        'icon'  => '<path d="M7.5 10h9l-2.5-2.5M16.5 14h-9l2.5 2.5"/>',
    ],
    'stahovac' => [
        'name'  => 'Sťahovač',
        'text'  => 'Videá v pôvodnej kvalite. Vložíte odkaz a vyberiete z dostupných verzií.',
        'chips' => ['TikTok', 'Instagram', 'YouTube', 'Facebook', 'X (Twitter)'],
        'rgb'   => '255,176,92',
        'icon'  => '<path d="M12 6.5v8M8.5 11.5 12 15l3.5-3.5M8 17.5h8"/>',
    ],
    'starcache' => [
        'group' => 'plugin',
        'kind'  => 'Plugin pre WordPress',
        'name'  => 'StarCache',
        'text'  => 'Rýchlejší web na WordPresse. Stránky sa ukladajú do cache a návštevníkom sa načítajú hneď.',
        'chips' => ['WordPress', 'Cache', 'Rýchlosť'],
        'rgb'   => '196,181,253',
        'icon'  => '<path d="M12 6.8l1.5 3.2 3.5.4-2.6 2.4.7 3.5L12 14.6l-3.1 1.7.7-3.5L7 10.4l3.5-.4z"/>',
        'cta'   => 'Stiahnuť plugin',
    ],
    'cms' => [
        'group' => 'plugin',
        'kind'  => 'Redakčný systém',
        'name'  => 'CMS Orbita',
        'text'  => 'Ľahký redakčný systém na vlastný hosting. Články, stránky, médiá a používatelia, prechod z WordPressu jedným importom.',
        'chips' => ['Import z WordPressu', 'Články', '2FA'],
        'rgb'   => '242,244,248',
        'icon'  => '<path d="M7.5 8.5h9M7.5 12h9M7.5 15.5h5"/>',
        'cta'   => 'Stiahnuť CMS',
    ],
    'davinci' => [
        'group' => 'plugin',
        'kind'  => 'Šablóny pre DaVinci Resolve',
        'name'  => 'Animované titulky',
        'text'  => 'Hotové animované titulky pre DaVinci Resolve. Vložíte na časovú os, prepíšete text a hotovo.',
        'chips' => ['DaVinci Resolve', 'Animácie', 'Titulky'],
        'rgb'   => '255,143,177',
        'icon'  => '<path d="M8 8.5h8M12 8.5v8M15 13.5l2.5 1.5L15 16.5z"/>',
        'cta'   => 'Kúpiť šablóny',
    ],
];
foreach ($services as $k => $sv) {
    $services[$k] += ['group' => 'web', 'kind' => 'Webová aplikácia', 'cta' => 'Otvoriť ' . $sv['name']];
}
$groups = [
    'web'    => ['id' => 'nastroje', 'lbl' => 'Webové nástroje', 'h' => 'Vyberte, čo potrebujete'],
    'plugin' => ['id' => 'pluginy',  'lbl' => 'Pluginy a šablóny', 'h' => 'Pre WordPress a DaVinci'],
];

/** Ikona služby: kruh dráhy, symbol a planéta vo farbe služby. */
function service_icon(array $s): string
{
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . '<circle cx="12" cy="12" r="10"/>' . $s['icon']
        . '<circle cx="19.07" cy="4.93" r="1.8" fill="rgb(' . $s['rgb'] . ')" stroke="#11141C" stroke-width="2"/></svg>';
}

$isOn = static fn(string $key): bool => (bool) ($config['available'][$key] ?? true);
$url = static fn(string $key): string => (string) ($config['urls'][$key] ?? '');
$price = static fn(string $key): string => trim((string) ($config['prices'][$key] ?? ''));
$isFree = static fn(string $p): bool => mb_strtolower($p) === 'zadarmo';
$siteUrl = trim((string) $config['site_url']);
$asset = static function (string $path): string {
    $file = __DIR__ . '/' . $path;
    return $path . (is_file($file) ? '?v=' . filemtime($file) : '');
};

header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
// Stránka sa neukladá do vyrovnávacej pamäte (prehliadač, proxy, LiteSpeed/hosting cache),
// aby sa zmeny odkazov prejavili hneď po nahratí.
header('Cache-Control: no-cache, no-store, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
header('X-LiteSpeed-Cache-Control: no-cache');
?>
<!doctype html>
<html lang="sk">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($config['title']) ?></title>
<meta name="description" content="<?= e($config['description']) ?>">
<meta name="theme-color" content="#05060A">
<meta name="color-scheme" content="dark">
<?php if ($siteUrl !== ''): ?>
<link rel="canonical" href="<?= e($siteUrl) ?>">
<meta property="og:url" content="<?= e($siteUrl) ?>">
<meta property="og:image" content="<?= e(rtrim($siteUrl, '/') . '/assets/og.png') ?>">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image">
<?php endif; ?>
<meta property="og:type" content="website">
<meta property="og:locale" content="sk_SK">
<meta property="og:title" content="<?= e($config['title']) ?>">
<meta property="og:description" content="<?= e($config['description']) ?>">
<link rel="icon" href="<?= e($asset('assets/favicon.svg')) ?>" type="image/svg+xml">
<link rel="preload" href="assets/fonts/barlow-latin-500-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="assets/fonts/inter-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e($asset('assets/orbita.css')) ?>">
</head>
<body>
<a class="skip" href="#obsah">Preskočiť na obsah</a>
<div class="page">
  <div class="arc" aria-hidden="true"></div>

  <header class="wrap top">
    <a class="brand" href="#obsah" aria-label="ORBITA — na začiatok">
      <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#F2F4F8" stroke-width="1.5" aria-hidden="true"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="2.4" fill="#F2F4F8" stroke="none"/><circle cx="19.07" cy="4.93" r="1.8" fill="#F2F4F8" stroke="#05060A" stroke-width="2"/></svg>
      <span class="disp">ORBITA</span>
    </a>
    <nav class="nav" aria-label="Sekcie">
      <ul>
        <li><a href="#nastroje">Nástroje</a></li>
        <li><a href="#pluginy">Pluginy</a></li>
        <li><a href="#postup">Ako to funguje</a></li>
        <li><a href="#preco">Prečo Orbita</a></li>
      </ul>
    </nav>
    <a class="btn btn-g btn-sm" href="#nastroje"><span class="only-wide">Vybrať nástroj</span><span class="only-narrow">Nástroje</span></a>
  </header>

  <main id="obsah">
    <section class="wrap hero" aria-labelledby="hero-h">
      <div class="hero-text">
        <span class="lbl">Webové nástroje</span>
        <h1 id="hero-h" class="disp">Video, zvuk, obrázky, titulky</h1>
        <p>Orbita prepíše reč na titulky, prevedie súbory medzi formátmi a stiahne video. Tri nástroje s rovnakým ovládaním, priamo v prehliadači.</p>
        <div class="actions">
          <a class="btn btn-p" href="#nastroje">Vybrať nástroj</a>
          <a class="btn btn-g" href="#postup">Ako to funguje</a>
        </div>
      </div>
      <div class="orbits">
        <svg viewBox="0 0 520 520" role="img" aria-label="Tri obežné dráhy s planétami Titulky, Konvertor a Sťahovač">
          <circle cx="260" cy="260" r="90" fill="none" stroke="rgba(255,255,255,.14)"/>
          <circle cx="260" cy="260" r="150" fill="none" stroke="rgba(255,255,255,.14)"/>
          <circle cx="260" cy="260" r="210" fill="none" stroke="rgba(255,255,255,.14)"/>
          <circle cx="260" cy="260" r="30" fill="#0B0D13" stroke="rgba(255,255,255,.2)"/>
          <circle cx="260" cy="260" r="5" fill="#F2F4F8"/>
          <g class="planet"><circle class="halo" cx="395" cy="99" r="22" fill="#8AB4FF" opacity=".18"/><circle cx="395" cy="99" r="8" fill="#8AB4FF"/></g>
          <g class="planet"><circle class="halo" cx="130" cy="335" r="22" fill="#5EEAD4" opacity=".18"/><circle cx="130" cy="335" r="8" fill="#5EEAD4"/></g>
          <g class="planet"><circle class="halo" cx="329" cy="318" r="22" fill="#FFB05C" opacity=".18"/><circle cx="329" cy="318" r="8" fill="#FFB05C"/></g>
          <text x="413" y="86" text-anchor="start">TITULKY</text>
          <text x="112" y="372" text-anchor="middle">KONVERTOR</text>
          <text x="346" y="346" text-anchor="start">SŤAHOVAČ</text>
        </svg>
      </div>
    </section>

<?php foreach ($groups as $gKey => $g): ?>
    <section id="<?= e($g['id']) ?>" class="wrap sec" aria-labelledby="<?= e($g['id']) ?>-h">
      <div class="sec-head">
        <span class="lbl"><?= e($g['lbl']) ?></span>
        <h2 id="<?= e($g['id']) ?>-h" class="disp"><?= e($g['h']) ?></h2>
      </div>
      <div class="grid grid-svc">
<?php foreach ($services as $key => $s): if ($s['group'] !== $gKey) { continue; } ?>
<?php $on = $isOn($key) && $url($key) !== ''; $p = $price($key); ?>
        <article class="card svc t-<?= e($key) ?><?= $isOn($key) ? '' : ' is-off' ?>" style="--a:<?= e($s['rgb']) ?>" aria-labelledby="svc-<?= e($key) ?>">
          <div class="svc-top">
            <div class="tile"><?= service_icon($s) ?></div>
<?php if ($p !== ''): ?>
            <span class="price <?= $isFree($p) ? 'is-free' : 'is-paid' ?>"><?= e($p) ?></span>
<?php endif; ?>
          </div>
          <div class="svc-head">
            <span class="lbl"><?= e($s['kind']) ?></span>
            <h3 id="svc-<?= e($key) ?>" class="disp"><?= e($s['name']) ?><?php if (!$isOn($key)): ?> <span class="soon">Pripravujeme</span><?php endif; ?></h3>
          </div>
          <div class="svc-body"><p><?= e($s['text']) ?></p></div>
          <ul class="chips" aria-label="Možnosti">
<?php foreach ($s['chips'] as $chip): ?>
            <li><?= e($chip) ?></li>
<?php endforeach; ?>
          </ul>
<?php if ($on): ?>
          <a class="btn btn-g" href="<?= e($url($key)) ?>"><?= e($s['cta']) ?></a>
<?php else: ?>
          <span class="btn btn-g is-disabled" aria-disabled="true"><?= $isOn($key) ? 'Čoskoro na stiahnutie' : 'Zatiaľ nedostupné' ?></span>
<?php endif; ?>
        </article>
<?php endforeach; ?>
      </div>
    </section>
<?php endforeach; ?>

    <section id="postup" class="wrap sec" aria-labelledby="postup-h">
      <div class="sec-head">
        <span class="lbl">Postup</span>
        <h2 id="postup-h" class="disp">Tri kroky, vždy rovnaké</h2>
      </div>
      <ol class="steps">
        <li><span class="mono">01</span><strong>Vyberte nástroj</strong><span>Titulky, Konvertor alebo Sťahovač. Medzi nimi sa prepnete z hornej lišty.</span></li>
        <li><span class="mono">02</span><strong>Pridajte súbor alebo odkaz</strong><span>Jedno pole, jedno tlačidlo. Priebeh vidíte ako svetlo na aktuálnom kroku.</span></li>
        <li><span class="mono">03</span><strong>Stiahnite výsledok</strong><span>Hotový súbor ide priamo do vášho zariadenia.</span></li>
      </ol>
    </section>

    <section id="preco" class="wrap sec" aria-labelledby="preco-h">
      <div class="sec-head">
        <span class="lbl">Prečo Orbita</span>
        <h2 id="preco-h" class="disp">Viac súkromia</h2>
      </div>
      <div class="grid grid-why">
        <div class="card why why-accent t-titulky"><svg class="why-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="10.5" width="14" height="10" rx="2.5"/><path d="M8.5 10.5V8a3.5 3.5 0 0 1 7 0v2.5"/><circle cx="12" cy="15.5" r="1.2" fill="currentColor" stroke="none"/></svg><h3>Súkromie pri titulkoch</h3><p>Video sa nikam nenahráva. Otvorí sa vo vašom prehliadači, zo servera sa stiahne iba model na rozpoznávanie reči a prepis aj úpravy prebiehajú u vás.</p></div>
        <div class="card why"><h3>Jedno ovládanie</h3><p>Rovnaké rozloženie, tlačidlá a farby vo všetkých troch nástrojoch. Čo sa naučíte raz, platí všade.</p></div>
        <div class="card why"><h3>Bez inštalácie</h3><p>Všetko beží vo webovom prehliadači, na počítači aj v telefóne.</p></div>
        <div class="card why"><h3>Čitateľné za tmy</h3><p>Čierne pozadie, vysoký kontrast a svetlo len tam, kde sa niečo deje.</p></div>
      </div>
    </section>

    <section class="wrap sec" aria-labelledby="cta-h">
      <div class="card cta">
        <h2 id="cta-h" class="disp">Začnite tým, čo máte pri ruke</h2>
        <p>Video na prepis, súbor na prevod alebo odkaz na stiahnutie.</p>
        <div class="actions">
<?php foreach ($services as $key => $s): if ($s['group'] !== 'web') { continue; } ?>
<?php if ($isOn($key)): ?>
          <a class="btn btn-p t-<?= e($key) ?>" href="<?= e($url($key)) ?>"><?= e($s['name']) ?></a>
<?php else: ?>
          <span class="btn btn-g is-disabled" aria-disabled="true"><?= e($s['name']) ?> · čoskoro</span>
<?php endif; ?>
<?php endforeach; ?>
        </div>
      </div>
    </section>
  </main>

  <footer class="wrap foot">
    <span class="disp">ORBITA</span>
    <p>© <?= date('Y') ?> · Sťahujte len videá, ku ktorým máte práva, alebo na osobné použitie v súlade s podmienkami platformy.</p>
  </footer>
</div>
</body>
</html>
