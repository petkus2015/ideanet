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
    // Jazyky stránky (súbory v lang/). Jazyk sa vyberie podľa nastavenia prehliadača
    // návštevníka; ak jeho jazyk nie je v zozname, zobrazí sa 'fallback_lang'.
    'languages'     => ['sk', 'cs', 'en', 'de', 'pl', 'hu', 'es'],
    'default_lang'  => 'sk',
    'fallback_lang' => 'en',
    // Adresy jednotlivých nástrojov (relatívne alebo celé URL).
    'urls' => [
        'titulky'   => '/subgen/',
        'konvertor' => '/converter/',
        'stahovac'  => '/download/',
        // Pluginy a šablóny: odkaz na stiahnutie alebo kúpu (prázdne = „Čoskoro“).
        'starcache' => '',
        'cms'       => '',
        'davinci'   => '',
        // pluginy pre CMS Orbita
        'cms-starcache' => '',
        'cms-code'      => '',
        'cms-cas'       => '',
        'cms-obsah'     => '',
        'cms-import'    => '',
    ],
    // Cena na karte: 'Zadarmo', suma ('39 €') alebo predplatné ('4,90 € / rok', „rok“ sa preloží).
    'prices' => [
        'titulky'   => '4,90 € / rok',
        'konvertor' => 'Zadarmo',
        'stahovac'  => 'Zadarmo',
        'starcache' => 'Zadarmo',
        'cms'       => 'Zadarmo',
        'davinci'   => '39 €',
        'cms-starcache' => 'Zadarmo',
        'cms-code'      => 'Zadarmo',
        'cms-cas'       => 'Zadarmo',
        'cms-obsah'     => 'Zadarmo',
        'cms-import'    => 'Zadarmo',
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

// Vzhľad služieb; texty sú v lang/<jazyk>.php pod 'svc'.
$services = [
    'titulky'   => ['group' => 'web', 'rgb' => '138,180,255', 'icon' => '<path d="M7 11h10M8.5 15h7"/>'],
    'konvertor' => ['group' => 'web', 'rgb' => '94,234,212',  'icon' => '<path d="M7.5 10h9l-2.5-2.5M16.5 14h-9l2.5 2.5"/>'],
    'stahovac'  => ['group' => 'web', 'rgb' => '255,176,92',  'icon' => '<path d="M12 6.5v8M8.5 11.5 12 15l3.5-3.5M8 17.5h8"/>'],
    'starcache' => ['group' => 'plugin', 'rgb' => '196,181,253', 'icon' => '<path d="M12 6.8l1.5 3.2 3.5.4-2.6 2.4.7 3.5L12 14.6l-3.1 1.7.7-3.5L7 10.4l3.5-.4z"/>'],
    'cms'       => ['group' => 'cms', 'rgb' => '242,244,248', 'icon' => '<rect x="6.3" y="7.3" width="11.4" height="9.4" rx="1.3"/><path d="M6.3 9.9h11.4M9.6 9.9v6.8M11.6 12.2h4.1M11.6 14.4h2.6"/>'],
    'davinci'   => ['group' => 'plugin', 'rgb' => '255,143,177', 'icon' => '<path d="M7.2 8h9.6a1.2 1.2 0 0 1 1.2 1.2v5.6a1.2 1.2 0 0 1-1.2 1.2h-6.3L8 18v-2h-.8A1.2 1.2 0 0 1 6 14.8V9.2A1.2 1.2 0 0 1 7.2 8z"/><path d="M8.5 11.2h2.2M12.3 11.2h3.2M8.5 13.6h4.8M14.8 13.6h.7"/>'],
    'cms-starcache' => ['group' => 'cms', 'rgb' => '242,244,248', 'icon' => '<path d="M12 6.8l1.5 3.2 3.5.4-2.6 2.4.7 3.5L12 14.6l-3.1 1.7.7-3.5L7 10.4l3.5-.4z"/>'],
    'cms-code'      => ['group' => 'cms', 'rgb' => '242,244,248', 'icon' => '<path d="M9.5 9 7 12l2.5 3M14.5 9 17 12l-2.5 3M12.8 8.5l-1.6 7"/>'],
    'cms-cas'       => ['group' => 'cms', 'rgb' => '242,244,248', 'icon' => '<circle cx="12" cy="12" r="5"/><path d="M12 9.5V12l1.8 1.2"/>'],
    'cms-obsah'     => ['group' => 'cms', 'rgb' => '242,244,248', 'icon' => '<path d="M10.2 9h6.3M10.2 12h6.3M10.2 15h6.3M7.6 9h.1M7.6 12h.1M7.6 15h.1"/>'],
    'cms-import'    => ['group' => 'cms', 'rgb' => '242,244,248', 'icon' => '<path d="M12 7v6.5M9.5 11 12 13.5 14.5 11M7.5 14.5v2h9v-2"/>'],
];

/* ---------- Jazyk ----------
 * Poradie: ?lang=xx (návštevník si vybral, uloží sa do cookie) → cookie → hlavička
 * Accept-Language z prehliadača → 'fallback_lang' (bez hlavičky 'default_lang').
 */
$langs = array_values(array_filter(
    array_map(static fn($l): string => strtolower(trim((string) $l)), (array) $config['languages']),
    static fn(string $l): bool => preg_match('/^[a-z]{2}$/', $l) === 1 && is_file(__DIR__ . "/lang/$l.php")
));
if ($langs === []) {
    $langs = ['sk'];
}
$defaultLang = in_array($config['default_lang'], $langs, true) ? (string) $config['default_lang'] : $langs[0];
$fallbackLang = in_array($config['fallback_lang'], $langs, true) ? (string) $config['fallback_lang'] : $defaultLang;

function pick_lang(string $header, array $langs): ?string
{
    $best = null;
    $bestQ = 0.0;
    foreach (explode(',', $header) as $i => $part) {
        $bits = explode(';', trim($part));
        $code = strtolower(substr(trim($bits[0]), 0, 2));
        $q = 1.0;
        foreach (array_slice($bits, 1) as $b) {
            if (preg_match('/^\s*q=([0-9.]+)/i', $b, $m)) {
                $q = (float) $m[1];
            }
        }
        $q -= $i * 0.0001; // pri rovnakej váhe vyhráva skorší jazyk
        if ($q > $bestQ && in_array($code, $langs, true)) {
            $best = $code;
            $bestQ = $q;
        }
    }
    return $best;
}

$lang = null;
$asked = strtolower((string) ($_GET['lang'] ?? ''));
if (in_array($asked, $langs, true)) {
    $lang = $asked;
    setcookie('orbita_lang', $lang, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
} elseif (in_array($_COOKIE['orbita_lang'] ?? '', $langs, true)) {
    $lang = (string) $_COOKIE['orbita_lang'];
} else {
    $accept = (string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '');
    $lang = $accept === '' ? $defaultLang : (pick_lang($accept, $langs) ?? $fallbackLang);
}

$base = require __DIR__ . "/lang/$defaultLang.php";
$T = $lang === $defaultLang ? $base : array_replace_recursive($base, require __DIR__ . "/lang/$lang.php");
foreach ($services as $k => $sv) {
    $services[$k] += $T['svc'][$k];
}
// Vlastný titulok/popis z config.php platí len pre základný jazyk.
$metaTitle = ($lang === $defaultLang && !empty($config['title'])) ? (string) $config['title'] : $T['title'];
$metaDesc = ($lang === $defaultLang && !empty($config['description'])) ? (string) $config['description'] : $T['description'];

$groups = [
    'web'    => ['id' => 'nastroje', 'lbl' => $T['grp_web_lbl'], 'h' => $T['grp_web_h']],
    'plugin' => ['id' => 'pluginy',  'lbl' => $T['grp_plugin_lbl'], 'h' => $T['grp_plugin_h']],
    'cms'    => ['id' => 'cms',      'lbl' => $T['grp_cms_lbl'], 'h' => $T['grp_cms_h']],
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
$price = static function (string $key) use ($config, $T): string {
    $p = trim((string) ($config['prices'][$key] ?? ''));
    // „/ rok“ (ročné predplatné) sa zobrazí v jazyku návštevníka
    return (string) preg_replace('~\s*/\s*(rok|year)$~iu', ' / ' . $T['per_year'], $p);
};
$isFree = static fn(string $p): bool => in_array(mb_strtolower($p), ['zadarmo', 'free', '0', '0 €'], true);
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
header('Vary: Accept-Language, Cookie');
header('Content-Language: ' . $lang);
?>
<!doctype html>
<html lang="<?= e($lang) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($metaTitle) ?></title>
<meta name="description" content="<?= e($metaDesc) ?>">
<meta name="theme-color" content="#05060A">
<meta name="color-scheme" content="dark">
<?php if ($siteUrl !== ''): ?>
<link rel="canonical" href="<?= e($siteUrl . ($lang === $defaultLang ? '' : '?lang=' . $lang)) ?>">
<meta property="og:url" content="<?= e($siteUrl . ($lang === $defaultLang ? '' : '?lang=' . $lang)) ?>">
<?php foreach ($langs as $l): ?>
<link rel="alternate" hreflang="<?= e($l) ?>" href="<?= e($siteUrl . '?lang=' . $l) ?>">
<?php endforeach; ?>
<link rel="alternate" hreflang="x-default" href="<?= e($siteUrl) ?>">
<meta property="og:image" content="<?= e(rtrim($siteUrl, '/') . '/assets/og.png') ?>">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image">
<?php endif; ?>
<meta property="og:type" content="website">
<meta property="og:locale" content="<?= e($T['locale']) ?>">
<meta property="og:title" content="<?= e($metaTitle) ?>">
<meta property="og:description" content="<?= e($metaDesc) ?>">
<link rel="icon" href="<?= e($asset('assets/favicon.svg')) ?>" type="image/svg+xml">
<link rel="preload" href="assets/fonts/barlow-latin-500-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="assets/fonts/inter-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e($asset('assets/orbita.css')) ?>">
</head>
<body>
<a class="skip" href="#obsah"><?= e($T['skip']) ?></a>
<div class="page">
  <div class="arc" aria-hidden="true"></div>

  <header class="wrap top">
    <a class="brand" href="#obsah" aria-label="<?= e($T['brand_aria']) ?>">
      <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#F2F4F8" stroke-width="1.5" aria-hidden="true"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="2.4" fill="#F2F4F8" stroke="none"/><circle cx="19.07" cy="4.93" r="1.8" fill="#F2F4F8" stroke="#05060A" stroke-width="2"/></svg>
      <span class="disp">ORBITA</span>
    </a>
    <nav class="nav" aria-label="<?= e($T['nav_aria']) ?>">
      <ul>
        <li><a href="#nastroje"><?= e($T['nav_tools']) ?></a></li>
        <li><a href="#pluginy"><?= e($T['nav_plugins']) ?></a></li>
        <li><a href="#cms"><?= e($T['nav_cms']) ?></a></li>
        <li><a href="#postup"><?= e($T['nav_how']) ?></a></li>
        <li><a href="#preco"><?= e($T['nav_why']) ?></a></li>
      </ul>
    </nav>
    <a class="btn btn-g btn-sm" href="#nastroje"><span class="only-wide"><?= e($T['btn_pick']) ?></span><span class="only-narrow"><?= e($T['nav_tools']) ?></span></a>
  </header>

  <main id="obsah">
    <section class="wrap hero" aria-labelledby="hero-h">
      <div class="hero-text">
        <span class="lbl"><?= e($T['hero_lbl']) ?></span>
        <h1 id="hero-h" class="disp"><?= e($T['hero_h']) ?></h1>
        <p><?= e($T['hero_p']) ?></p>
        <div class="actions">
          <a class="btn btn-p" href="#nastroje"><?= e($T['btn_pick']) ?></a>
          <a class="btn btn-g" href="#postup"><?= e($T['nav_how']) ?></a>
        </div>
      </div>
      <div class="orbits">
        <svg viewBox="0 0 520 520" role="img" aria-label="<?= e($T['orbits_aria']) ?>">
          <circle cx="260" cy="260" r="90" fill="none" stroke="rgba(255,255,255,.14)"/>
          <circle cx="260" cy="260" r="150" fill="none" stroke="rgba(255,255,255,.14)"/>
          <circle cx="260" cy="260" r="210" fill="none" stroke="rgba(255,255,255,.14)"/>
          <circle cx="260" cy="260" r="30" fill="#0B0D13" stroke="rgba(255,255,255,.2)"/>
          <circle cx="260" cy="260" r="5" fill="#F2F4F8"/>
          <g class="planet"><circle class="halo" cx="395" cy="99" r="22" fill="#8AB4FF" opacity=".18"/><circle cx="395" cy="99" r="8" fill="#8AB4FF"/></g>
          <g class="planet"><circle class="halo" cx="130" cy="335" r="22" fill="#5EEAD4" opacity=".18"/><circle cx="130" cy="335" r="8" fill="#5EEAD4"/></g>
          <g class="planet"><circle class="halo" cx="329" cy="318" r="22" fill="#FFB05C" opacity=".18"/><circle cx="329" cy="318" r="8" fill="#FFB05C"/></g>
          <text x="413" y="86" text-anchor="start"><?= e(mb_strtoupper($services['titulky']['name'])) ?></text>
          <text x="112" y="372" text-anchor="middle"><?= e(mb_strtoupper($services['konvertor']['name'])) ?></text>
          <text x="346" y="346" text-anchor="start"><?= e(mb_strtoupper($services['stahovac']['name'])) ?></text>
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
        <article class="card svc t-<?= e($key) ?><?= $on ? '' : ' is-off' ?>"<?= $on ? ' style="--a:' . e($s['rgb']) . '"' : '' ?> aria-labelledby="svc-<?= e($key) ?>">
          <div class="svc-top">
            <div class="tile"><?= service_icon($s) ?></div>
<?php if ($p !== ''): ?>
            <span class="price <?= $isFree($p) ? 'is-free' : 'is-paid' ?>"><?= e($isFree($p) ? $T['free'] : $p) ?></span>
<?php endif; ?>
          </div>
          <div class="svc-head">
            <span class="lbl"><?= e($s['kind']) ?></span>
            <h3 id="svc-<?= e($key) ?>" class="disp"><?= e($s['name']) ?><?php if (!$on): ?> <span class="soon"><?= e($T['soon']) ?></span><?php endif; ?></h3>
          </div>
          <div class="svc-body"><p><?= e($s['text']) ?></p></div>
          <ul class="chips" aria-label="<?= e($T['chips_aria']) ?>">
<?php foreach ($s['chips'] as $chip): ?>
            <li><?= e($chip) ?></li>
<?php endforeach; ?>
          </ul>
<?php if ($on): ?>
          <a class="btn btn-g" href="<?= e($url($key)) ?>"><?= e($s['cta']) ?></a>
<?php else: ?>
          <span class="btn btn-g is-disabled" aria-disabled="true"><?= e($isOn($key) ? $T['soon_dl'] : $T['unavailable']) ?></span>
<?php endif; ?>
        </article>
<?php endforeach; ?>
      </div>
    </section>
<?php endforeach; ?>

    <section id="postup" class="wrap sec" aria-labelledby="postup-h">
      <div class="sec-head">
        <span class="lbl"><?= e($T['steps_lbl']) ?></span>
        <h2 id="postup-h" class="disp"><?= e($T['steps_h']) ?></h2>
      </div>
      <ol class="steps">
<?php foreach ($T['steps'] as $i => [$st, $sd]): ?>
        <li><span class="mono">0<?= $i + 1 ?></span><strong><?= e($st) ?></strong><span><?= e($sd) ?></span></li>
<?php endforeach; ?>
      </ol>
    </section>

    <section id="preco" class="wrap sec" aria-labelledby="preco-h">
      <div class="sec-head">
        <span class="lbl"><?= e($T['why_lbl']) ?></span>
        <h2 id="preco-h" class="disp"><?= e($T['why_h']) ?></h2>
      </div>
      <div class="grid grid-why">
        <div class="card why why-accent t-titulky"><svg class="why-icon" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="10.5" width="14" height="10" rx="2.5"/><path d="M8.5 10.5V8a3.5 3.5 0 0 1 7 0v2.5"/><circle cx="12" cy="15.5" r="1.2" fill="currentColor" stroke="none"/></svg><h3><?= e($T['why'][0][0]) ?></h3><p><?= e($T['why'][0][1]) ?></p></div>
<?php foreach (array_slice($T['why'], 1) as [$wh, $wp]): ?>
        <div class="card why"><h3><?= e($wh) ?></h3><p><?= e($wp) ?></p></div>
<?php endforeach; ?>
      </div>
    </section>

    <section class="wrap sec" aria-labelledby="cta-h">
      <div class="card cta">
        <h2 id="cta-h" class="disp"><?= e($T['cta_h']) ?></h2>
        <p><?= e($T['cta_p']) ?></p>
        <div class="actions">
<?php foreach ($services as $key => $s): if ($s['group'] !== 'web') { continue; } ?>
<?php if ($isOn($key)): ?>
          <a class="btn btn-p t-<?= e($key) ?>" href="<?= e($url($key)) ?>"><?= e($s['name']) ?></a>
<?php else: ?>
          <span class="btn btn-g is-disabled" aria-disabled="true"><?= e($s['name']) ?> · <?= e($T['cta_soon']) ?></span>
<?php endif; ?>
<?php endforeach; ?>
        </div>
      </div>
    </section>
  </main>

  <footer class="wrap foot">
    <span class="disp">ORBITA</span>
    <p>© <?= date('Y') ?> · <?= e($T['foot']) ?></p>
<?php if (count($langs) > 1): ?>
    <nav class="langs" aria-label="<?= e($T['lang_aria']) ?>">
      <ul>
<?php foreach ($langs as $l): $ln = (require __DIR__ . "/lang/$l.php")['name'] ?? $l; ?>
        <li><a href="<?= e('?lang=' . $l) ?>" hreflang="<?= e($l) ?>" lang="<?= e($l) ?>"<?= $l === $lang ? ' aria-current="true"' : '' ?>><?= e($ln) ?></a></li>
<?php endforeach; ?>
      </ul>
    </nav>
<?php endif; ?>
  </footer>
</div>
</body>
</html>
