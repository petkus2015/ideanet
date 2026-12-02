<?php
// Subgen sa presťahoval na https://orbit.sk/subgen/
// Trvalé presmerovanie (301) so zachovaním cesty a parametrov, napr. návrat zo Stripe ?platba=…, odkaz ?reset=…
$uri = $_SERVER['REQUEST_URI'] ?? '/';
if ($uri === '' || $uri[0] !== '/') $uri = '/' . $uri;
header('Location: https://orbit.sk/subgen' . $uri, true, 301);
header('Cache-Control: max-age=86400');
echo 'Subgen sa presťahoval na https://orbit.sk/subgen/';
