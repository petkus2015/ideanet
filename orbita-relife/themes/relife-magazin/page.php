<?php /** @var array $p @var string $html */ ?>
<article class="rl-wrap rl-article">
	<header class="rl-article__head"><h1 class="rl-article__title"><?= e( $p['title'] ) ?></h1></header>
	<div class="rl-article__main"><div class="rl-content"><?= $html // phpcs:ignore ?></div></div>
</article>
