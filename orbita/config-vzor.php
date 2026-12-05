<?php
// Vyžaduje PHP 8.0+.
// Skopírujte ako config.php a upravte. Zadajte len to, čo chcete zmeniť.
return [
    'site_url' => 'https://orbita.sk/',
    'urls' => [
        'titulky'   => 'https://orbita.sk/subgen/',
        'konvertor' => 'https://orbita.sk/convertor/',
        'stahovac'  => 'https://orbita.sk/download/',
    ],
    // true = nástroj je dostupný, false = sivá karta „Pripravujeme“ bez odkazu
    'available' => [
        'titulky'   => false,
        'konvertor' => false,
        'stahovac'  => true,
    ],
];
