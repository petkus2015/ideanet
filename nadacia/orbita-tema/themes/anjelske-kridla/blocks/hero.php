<?php /** @var array $b */ $snimky = ak_rows($b, 'snimky'); if (!$snimky) return; ?>
<section class="hero" id="<?= e(ak_anchor($b)) ?>" aria-roledescription="carousel" aria-label="Predstavenie nadácie" data-dur="<?= max(2000, (int)ak_f($b, 'rychlost', '6500')) ?>">
  <div class="wrap hero__grid">
    <div class="hero__side">
      <div class="hero__copy" data-hero-copy aria-live="polite">
        <?php foreach ($snimky as $i => $s): ?>
          <div class="hero__text<?= $i === 0 ? ' is-on' : '' ?>"<?= $i ? ' hidden' : '' ?>>
            <?php if (ak_col($s, 0) !== ''): ?><p class="eyebrow"><?= e(ak_col($s, 0)) ?></p><?php endif; ?>
            <h1><?= e(ak_col($s, 1)) ?></h1>
            <?php if (ak_col($s, 2) !== ''): ?><p><?= e(ak_col($s, 2)) ?></p><?php endif; ?>
            <div class="row">
              <?php if (ak_col($s, 3) !== ''): ?><a class="btn btn--primary" href="<?= e(ak_link(ak_col($s, 4, '#'))) ?>"><?= e(ak_col($s, 3)) ?></a><?php endif; ?>
              <?php if (ak_col($s, 5) !== ''): ?><a class="btn btn--ghost" href="<?= e(ak_link(ak_col($s, 6, '#'))) ?>"><?= e(ak_col($s, 5)) ?></a><?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="hero__ui">
        <button class="hero__arrow" data-hero="prev" aria-label="Predchádzajúca snímka"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 5l-7 7 7 7"/></svg></button>
        <button class="hero__arrow" data-hero="next" aria-label="Nasledujúca snímka"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 5l7 7-7 7"/></svg></button>
        <button class="hero__play" data-hero="play" aria-label="Pozastaviť automatické prehrávanie" aria-pressed="false"><svg class="hero__ring" viewBox="0 0 48 48" aria-hidden="true"><circle class="hero__ring-bg" cx="24" cy="24" r="22"/><circle class="hero__ring-fg" cx="24" cy="24" r="22"/></svg><span class="hero__play-ic" aria-hidden="true"></span></button>
      </div>
    </div>
    <div class="hero__media">
      <span class="hero__blob" aria-hidden="true"></span>
      <div class="hero__frame" data-hero-slides>
        <?php foreach ($snimky as $i => $s): ?>
          <div class="hero__slide<?= $i === 0 ? ' is-on' : '' ?>" aria-hidden="<?= $i ? 'true' : 'false' ?>">
            <img src="<?= e(ak_img(ak_col($s, 7))) ?>" alt="<?= e(ak_col($s, 1)) ?>"<?= $i ? ' loading="lazy"' : ' fetchpriority="high"' ?> decoding="async">
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
