<?php /** @var array $b */ $ucty = ak_rows($b, 'ucty'); $karty = ak_rows($b, 'karty'); ?>
<section class="sec podpora <?= e(ak_section_class($b)) ?>" id="<?= e(ak_anchor($b)) ?>">
  <div class="wrap">
    <?= ak_head($b) ?>
    <div class="give">
      <article class="give__card give__card--main reveal">
        <?php if (ak_f($b, 'karta_nadpis') !== ''): ?><h3><?= e(ak_f($b, 'karta_nadpis')) ?></h3><?php endif; ?>
        <?php if (ak_f($b, 'karta_text') !== ''): ?><p><?= e(ak_f($b, 'karta_text')) ?></p><?php endif; ?>
        <?php foreach ($ucty as $n => $u): $iban = ak_col($u, 1); $pohyby = ak_col($u, 2); $odkaz = ak_col($u, 3); ?>
          <div class="iban<?= $odkaz !== '' ? ' iban--ucet' : '' ?>">
            <span class="iban__label">
              <?php if ($odkaz !== ''): ?><span class="iban__ico" aria-hidden="true"><?= ak_icon('banka') ?></span><?php endif; ?>
              <?= e(ak_col($u, 0)) ?>
            </span>
            <strong><?= e($iban) ?></strong>
            <div class="iban__akcie">
              <button class="copy copy--solid" data-copy="<?= e(str_replace(' ', '', $iban)) ?>" aria-label="Kopírovať <?= e(ak_col($u, 0)) ?>">Kopírovať IBAN</button>
              <?php if ($pohyby !== '' && $odkaz !== ''): ?>
                <a class="iban__odkaz" href="<?= e(ak_link($odkaz)) ?>" target="_blank" rel="noopener"><?= e($pohyby) ?><span aria-hidden="true">→</span></a>
              <?php endif; ?>
            </div>
            <?php if (ak_col($u, 4) !== ''): ?><small class="iban__pozn"><?= e(ak_col($u, 4)) ?></small><?php endif; ?>
          </div>
        <?php endforeach; ?>
        <?php if (ak_f($b, 'poznamka') !== ''): ?><p class="fine"><?= ak_f($b, 'poznamka') ?></p><?php endif; ?>
      </article>
      <?php foreach ($karty as $k): ?>
        <article class="give__card reveal">
          <h3><?= e(ak_col($k, 0)) ?></h3>
          <p><?= e(ak_col($k, 1)) ?></p>
          <?php if (ak_col($k, 2) !== ''): ?><a class="btn btn--ghost" href="<?= e(ak_link(ak_col($k, 3, '#'))) ?>"><?= e(ak_col($k, 2)) ?></a><?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
