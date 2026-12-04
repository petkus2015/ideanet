<?php /** @var array $p @var string $html */ ?>
<article class="single">
	<header><h1><?= e( $p['title'] ) ?></h1></header>
	<div class="prose"><?= $html // phpcs:ignore ?></div>
</article>
