<?php /** @var array $b */ $kroky = ak_rows($b, 'kroky'); $udaje = ak_rows($b, 'udaje'); $tlacivo = ak_f($b, 'tlacivo'); ?>
<section class="sec dve <?= e(ak_section_class($b)) ?>" id="<?= e(ak_anchor($b)) ?>">
  <div class="wrap dve__grid">
    <div class="dve__copy reveal">
      <?php if (ak_f($b, 'nadpisik') !== ''): ?><p class="eyebrow"><?= e(ak_f($b, 'nadpisik')) ?></p><?php endif; ?>
      <?php if (ak_f($b, 'nadpis') !== ''): ?><h2><?= e(ak_f($b, 'nadpis')) ?></h2><?php endif; ?>
      <div class="lead"><?= ak_para(ak_f($b, 'text')) ?></div>
      <?php if ($kroky): ?>
        <ol class="steps">
          <?php foreach ($kroky as $i => $k): ?>
            <li><b><?= e(ak_col($k, 0)) ?></b><span><?= e(ak_col($k, 1)) ?></span><?php
              if ($i === 1 && $tlacivo !== '') echo '<a class="btn btn--primary btn--file" href="' . e(ak_link($tlacivo)) . '" download data-doc="Vyhlásenie o poukázaní podielu zaplatenej dane"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12"/><path d="M7.5 10.5L12 15l4.5-4.5"/><path d="M4 20h16"/></svg>' . 'Stiahnuť vyhlásenie</a>';
            ?></li>
          <?php endforeach; ?>
        </ol>
      <?php endif; ?>
    </div>
    <?php if ($udaje): ?>
      <div class="dve__box reveal">
        <h3>Údaje pre vyhlásenie</h3>
        <dl class="data">
          <?php foreach ($udaje as $u): ?>
            <div>
              <dt><?= e(ak_col($u, 0)) ?></dt>
              <dd><span><?= e(ak_col($u, 1)) ?></span><?php
                if (strtolower(ak_col($u, 2)) === 'ano')
                    echo '<button class="copy" data-copy="' . e(ak_col($u, 1)) . '" aria-label="Kopírovať: ' . e(ak_col($u, 0)) . '">Kopírovať</button>';
              ?></dd>
            </div>
          <?php endforeach; ?>
        </dl>
        <?php if (ak_f($b, 'poznamka') !== ''): ?><p class="fine"><?= ak_f($b, 'poznamka') ?></p><?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
