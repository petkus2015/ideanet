<?php
// Vyžaduje PHP 8.0+.
// Skopírujte ako config.php a upravte. Zadajte len to, čo chcete zmeniť.
return [
    'site_url' => 'https://orbita.sk/',
    // Jazyk sa vyberá podľa prehliadača návštevníka. Zoznam jazykov (súbory v lang/),
    // základný jazyk (bez hlavičky jazyka) a náhradný jazyk (keď prehliadač žiada iný jazyk).
    'languages'     => ['sk', 'cs', 'en', 'de', 'pl', 'hu', 'es'],
    'default_lang'  => 'sk',
    'fallback_lang' => 'en',
    'urls' => [
        'titulky'   => 'https://orbita.sk/subgen/',
        'konvertor' => 'https://orbita.sk/converter/',
        'stahovac'  => 'https://orbita.sk/download/',
        // odkazy na stiahnutie / kúpu (prázdne = „Čoskoro na stiahnutie“)
        'starcache' => '',
        'cms'       => '',
        'davinci'   => '',
    ],
    // 'Zadarmo', suma ('39 €') alebo predplatné ('4,90 € / rok', „rok“ sa preloží)
    'prices' => [
        'titulky'   => '4,90 € / rok',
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
