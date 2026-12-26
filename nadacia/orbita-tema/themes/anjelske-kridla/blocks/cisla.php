<?php /** @var array $b */ $polozky = ak_rows($b, 'polozky'); if (!$polozky) return; ?>
<section class="stats <?= e(ak_section_class($b)) ?>" id="<?= e(ak_anchor($b)) ?>" aria-label="Nadácia v číslach">
  <div class="wrap stats__grid">
    <?php foreach ($polozky as $p): $hod = ak_col($p, 0);
      $cislo = preg_match('/^(\d+)(.*)$/u', $hod, $m) ? $m : null;
      $pocitat = $cislo && (int)$cislo[1] > 0 && (int)$cislo[1] < 1900;
    ?>
      <div class="stat">
        <?php if ($pocitat): ?>
          <b data-count="<?= (int)$cislo[1] ?>" data-suffix="<?= e(trim($cislo[2])) !== '' ? '&nbsp;' . e(trim($cislo[2])) : '' ?>">0</b>
        <?php else: ?>
          <b><?= e($hod) ?></b>
        <?php endif; ?>
        <span><?= e(ak_col($p, 1)) ?></span>
      </div>
    <?php endforeach; ?>
  </div>
</section>
