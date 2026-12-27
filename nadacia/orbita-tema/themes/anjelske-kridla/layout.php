<?php
/** Šablóna celej stránky. Jadro Orbity sem posiela:
 *  @var string $title @var string $pageTitle @var string $content @var string $desc
 *  @var string $head @var string $css @var string $themeCss @var string $site @var string $tagline
 *  @var string $bodyStart @var string $bodyEnd */
require_once __DIR__ . '/functions.php';
$head      = $head      ?? ($extraHead ?? '');
$pageTitle = $pageTitle ?? ($title === $site ? $site : "$title – $site");
$themeCss  = $themeCss  ?? '<link rel="stylesheet" href="' . e(theme_url('style.css')) . '">';
$bodyStart = $bodyStart ?? '';
$bodyEnd   = $bodyEnd   ?? '';
$stavitel  = ak_je_stavitel();
if ($stavitel) {            // náhľad v stavidle beží v ráme administrácie na tej istej adrese
    header('X-Frame-Options: SAMEORIGIN');
    foreach (headers_list() as $hlavicka)
        if (stripos($hlavicka, 'Content-Security-Policy:') === 0)
            header(str_ireplace("frame-ancestors 'none'", "frame-ancestors 'self'", $hlavicka), true);
}
$telo      = ak_telo($content);
$logo = ak_opt('logo');
$logoPata = ak_opt('logo_pata') !== '' ? ak_opt('logo_pata') : $logo;
$menu = ak_menu('main');          // položky menu sa berú výhradne zo stránky Menu v administrácii
$menuMobil = ak_menu('mobile');   // prázdne = na mobile sa použije hlavné menu
$pataOdkazy = [];
foreach (preg_split('/\R/', ak_opt('pata_odkazy')) as $riadok) {
    if (trim($riadok) === '') continue;
    $c = array_map('trim', explode('|', $riadok));
    $pataOdkazy[] = [$c[0] ?? '', $c[1] ?? '#'];
}
if (!$pataOdkazy) foreach ($menu as $p) $pataOdkazy[] = [$p['label'], $p['url']];
$domov = url('');
?><!doctype html>
<html lang="sk" class="js">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($pageTitle) ?></title>
<?= $desc !== '' ? '<meta name="description" content="' . e($desc) . '">' : '' ?>
<meta name="theme-color" content="#28afc3">
<?= ak_favicon_tagy() ?>
<?php if (!empty($GLOBALS['ak_zakladne_css']) && !empty($css)): ?><style><?= $css ?></style><?php endif; ?>
<?= $themeCss ?>
<?php if ($stavitel): ?><link rel="stylesheet" href="<?= e(theme_url('assets/css/stavitel.css')) ?>"><?php endif; ?>
<?= $head ?>
</head>
<body>
<?= $bodyStart ?>
<a class="skip" href="#hlavny">Preskočiť na obsah</a>

<header class="nav" id="nav">
  <div class="wrap nav__in">
    <a class="brand<?= $logo !== '' ? ' brand--logo' : '' ?>" href="<?= e($domov) ?>" aria-label="<?= e($site) ?> — domov">
      <?php if ($logo !== ''): ?>
        <span class="brand__mark brand__mark--cele" style="height:<?= (int)(ak_opt('logo_vyska', '84') ?: 84) ?>px">
          <img class="brand__logo" src="<?= e(ak_img($logo)) ?>" alt="" style="height:<?= (int)(ak_opt('logo_vyska', '84') ?: 84) ?>px">
        </span>
      <?php else: ?>
        <span class="brand__mark" aria-hidden="true">
          <svg viewBox="0 0 48 32" fill="none"><path d="M24 27c-3.6-1.4-7.2-3.6-9.6-6.4-2.6-3-3-6.6-.6-8.6 2.4-2 6-1.2 8 1.4l2.2 2.8 2.2-2.8c2-2.6 5.6-3.4 8-1.4 2.4 2 2 5.6-.6 8.6C31.2 23.4 27.6 25.6 24 27z" fill="currentColor"/></svg>
        </span>
        <span class="brand__txt"><?= e($site) ?><small>nadácia</small></span>
      <?php endif; ?>
    </a>

    <nav class="nav__links" id="navLinks" aria-label="Hlavná navigácia">
      <span class="nav__skupina nav__skupina--pc"><?= ak_menu_html($menu) ?></span>
      <span class="nav__skupina nav__skupina--mobil"><?= ak_menu_html($menuMobil ?: $menu, true) ?></span>
      <?php if (ak_opt('cta_text', 'Podporiť') !== ''): ?>
        <a class="btn btn--primary nav__cta" href="<?= e(ak_link(ak_opt('cta_odkaz', '#podpora'))) ?>"><?= e(ak_opt('cta_text', 'Podporiť')) ?></a>
      <?php endif; ?>
    </nav>

    <button class="burger" id="burger" aria-label="Otvoriť menu" aria-expanded="false" aria-controls="navLinks">
      <span></span><span></span><span></span>
    </button>
  </div>
  <div class="nav__progress" id="navProgress" aria-hidden="true"></div>
</header>

<main id="hlavny"><?= $telo ?></main>

<footer class="foot">
  <div class="wrap foot__in">
    <div class="foot__brand">
      <?php if ($logoPata !== ''): ?>
        <span class="brand__mark brand__mark--full"><img class="brand__logo" src="<?= e(ak_img($logoPata)) ?>" alt=""></span>
      <?php endif; ?>
      <p><?php if ($logoPata === ''): ?><b><?= e($site) ?></b><br><?php endif; ?><?= nl2br(e(ak_opt('pata_text', setting('tagline')))) ?></p>
    </div>
    <nav class="foot__nav" aria-label="Pätová navigácia">
      <?php foreach ($pataOdkazy as [$nazov, $odkaz]): ?>
        <a href="<?= e(ak_link($odkaz)) ?>"><?= e($nazov) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="foot__meta">
      <?php foreach (preg_split('/\R/', ak_opt('pata_udaje')) as $riadok): if (trim($riadok) === '') continue; ?>
        <p><?= e(trim($riadok)) ?></p>
      <?php endforeach; ?>
    </div>
  </div>
  <?php
    $registracia = trim(ak_opt('pata_registracia', ak_registracia_def()));
    $registraciaOdkaz = trim(ak_opt('pata_registracia_odkaz', ak_registracia_def('odkaz')));
  ?>
  <?php if ($registracia !== ''): ?>
    <div class="wrap foot__pravne">
      <p><?= e($registracia) ?><?php if ($registraciaOdkaz !== ''): ?>
        <a href="<?= e($registraciaOdkaz) ?>" target="_blank" rel="noopener">Register mimovládnych neziskových organizácií<span aria-hidden="true"> ↗</span></a><?php endif; ?></p>
    </div>
  <?php endif; ?>
  <div class="wrap foot__bottom">
    <small>© <?= date('Y') ?> <?= e($site) ?></small>
    <small><a href="<?= e(url('admin')) ?>">Správa obsahu</a></small>
  </div>
</footer>

<button class="totop" id="toTop" aria-label="Späť hore">
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
</button>

<div class="lb" id="lb" role="dialog" aria-modal="true" aria-label="Zväčšený obrázok" hidden>
  <button class="lb__close" id="lbClose" aria-label="Zavrieť"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
  <button class="lb__nav lb__nav--prev" id="lbPrev" aria-label="Predchádzajúci"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg></button>
  <figure class="lb__fig"><img id="lbImg" alt=""><figcaption><span id="lbCap"></span><b id="lbCount"></b></figcaption></figure>
  <button class="lb__nav lb__nav--next" id="lbNext" aria-label="Nasledujúci"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5l7 7-7 7"/></svg></button>
</div>

<div class="toast" id="toast" role="status" aria-live="polite"></div>
<script src="<?= e(theme_url('assets/js/theme.js')) ?>" defer></script>
<?= $bodyEnd ?>
<?php if ($stavitel): ?><script src="<?= e(theme_url('assets/js/stavitel.js')) ?>" defer></script><?php endif; ?>
</body>
</html>
