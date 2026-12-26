<?php /** @var array $b */ $udaje = ak_rows($b, 'udaje'); $siete = ak_rows($b, 'siete'); ?>
<section class="sec kontakt <?= e(ak_section_class($b)) ?>" id="<?= e(ak_anchor($b)) ?>">
  <div class="wrap kontakt__grid">
    <div class="kontakt__info reveal">
      <?php if (ak_f($b, 'nadpisik') !== ''): ?><p class="eyebrow"><?= e(ak_f($b, 'nadpisik')) ?></p><?php endif; ?>
      <?php if (ak_f($b, 'nadpis') !== ''): ?><h2><?= e(ak_f($b, 'nadpis')) ?></h2><?php endif; ?>
      <div class="lead"><?= ak_para(ak_f($b, 'text')) ?></div>

      <?php if ($udaje): ?>
        <ul class="contacts">
          <?php foreach ($udaje as $u): $hod = ak_col($u, 2); $odkaz = ak_col($u, 3); ?>
            <li>
              <span class="ci" aria-hidden="true"><?= ak_icon(ak_col($u, 0, 'miesto')) ?></span>
              <div><b><?= e(ak_col($u, 1)) ?></b><?= $odkaz !== ''
                ? '<a href="' . e(ak_link($odkaz)) . '">' . e($hod) . '</a>'
                : '<span>' . e($hod) . '</span>' ?></div>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>

      <?php if ($siete): ?>
        <div class="socials">
          <?php foreach ($siete as $s): $sit = strtolower(ak_col($s, 0)); ?>
            <a href="<?= e(ak_link(ak_col($s, 1, '#'))) ?>" target="_blank" rel="noopener" aria-label="<?= e(ucfirst($sit)) ?>"><?= ak_soc($sit) ?></a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <?php if (ak_f($b, 'formular', '1') === '1'): ?>
      <form class="form reveal" data-form novalidate data-prijemca="<?= e(ak_f($b, 'prijemca')) ?>">
        <div class="f">
          <label for="fname">Meno a priezvisko</label>
          <input id="fname" name="meno" type="text" required autocomplete="name" placeholder="Jana Nováková">
          <em class="err" data-for="fname">Vyplňte, prosím, svoje meno.</em>
        </div>
        <div class="f">
          <label for="femail">E-mail</label>
          <input id="femail" name="email" type="email" required autocomplete="email" placeholder="jana@email.sk">
          <em class="err" data-for="femail">Zadajte platnú e-mailovú adresu.</em>
        </div>
        <div class="f">
          <label for="ftopic">Čoho sa správa týka</label>
          <select id="ftopic" name="tema">
            <option>Žiadosť o pomoc</option>
            <option>Chcem darovať</option>
            <option>2 % z dane</option>
            <option>Dobrovoľníctvo</option>
            <option>Firemné partnerstvo</option>
            <option>Iné</option>
          </select>
        </div>
        <div class="f">
          <label for="fmsg">Správa</label>
          <textarea id="fmsg" name="sprava" rows="5" required placeholder="Napíšte nám, ako vám vieme pomôcť alebo ako chcete pomôcť vy."></textarea>
          <em class="err" data-for="fmsg">Napíšte, prosím, krátku správu.</em>
        </div>
        <div class="f f--file" data-file-wrap hidden>
          <label for="ffile">Prílohy k žiadosti</label>
          <label class="drop" for="ffile">
            <span class="drop__ico" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4"/><path d="M8 8l4-4 4 4"/><path d="M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/></svg>
            </span>
            <span class="drop__txt"><b>Vybrať súbory</b><small>Vyplnené tlačivá alebo doklady — PDF, DOC, JPG, PNG</small></span>
          </label>
          <input id="ffile" name="priloha" type="file" multiple accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
          <ul class="files" data-file-list></ul>
          <em class="hint" data-file-hint hidden>Súbory pripojte k e-mailu, ktorý sa o chvíľu otvorí — ich mená sme do správy už doplnili.</em>
        </div>

        <label class="check">
          <input type="checkbox" id="fgdpr" required>
          <span>Súhlasím so spracovaním osobných údajov na účel vybavenia mojej správy.</span>
        </label>
        <em class="err" data-for="fgdpr">Bez súhlasu vám, žiaľ, nevieme odpovedať.</em>
        <button class="btn btn--primary btn--full" type="submit">Odoslať správu</button>
        <p class="fine">Formulár otvorí váš e-mailový klient s pripravenou správou.</p>
      </form>
    <?php endif; ?>
  </div>
</section>
