<?php
ob_start(); ?>
<section class="chyba">
  <div class="wrap">
    <h1>404</h1>
    <h2>Takú stránku tu nemáme</h2>
    <p class="lead">Možno sa presunula alebo je v odkaze preklep. Skúste úvodnú stránku.</p>
    <p class="row" style="justify-content:center"><a class="btn btn--primary" href="<?= e(url('')) ?>">Na úvod</a></p>
  </div>
</section>
<?php
front_layout('Stránka sa nenašla', ob_get_clean());
