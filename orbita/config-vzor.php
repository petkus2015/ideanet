<?php
// Vyžaduje PHP 8.0+.
// Skopírujte ako config.php a upravte. Zadajte len to, čo chcete zmeniť.
return [
    'site_url' => 'https://orbita.sk/',
    'urls' => [
        'titulky'   => 'https://orbita.sk/subgen/',
        'konvertor' => 'https://orbita.sk/converter/',
        'stahovac'  => 'https://orbita.sk/download/',
        // odkazy na stiahnutie / kúpu (prázdne = „Čoskoro na stiahnutie“)
        'starcache' => '',
        'cms'       => '',
        'davinci'   => '',
    ],
    // 'Zadarmo' alebo suma, napr. '39 €'
    'prices' => [
        'titulky'   => 'Platené',
        'konvertor' => 'Zadarmo',
        'stahovac'  => 'Zadarmo',
        'starcache' => 'Zadarmo',
        'cms'       => 'Zadarmo',
        'davinci'   => '39 €',
    ],
    // true = nástroj je dostupný, false = sivá karta „Pripravujeme“ bez odkazu
    'available' => [
        'titulky'   => true,
        'konvertor' => true,
        'stahovac'  => true,
    ],
];
