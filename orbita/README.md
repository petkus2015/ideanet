# Orbita CMS

Malé CMS v PHP 8.1+ (bez frameworku, bez build kroku). Návrh: artefakt „RELIFE Orbita CMS“.

## Inštalácia
1. Nahrajte obsah priečinka `orbita/` na hosting (Apache s `mod_rewrite`; PHP 8.1+, rozšírenia pdo, mbstring, intl, dom, curl).
2. Otvorte `https://vasa-domena/install.php` a prejdite 4 krokmi (požiadavky → databáza → správca → hotovo).
   Inštalátor vytvorí databázu a tabuľky, účet správcu a `storage/config.php`, potom sa zamkne.
3. Lokálne vyskúšanie: `php -S localhost:8080 -t orbita orbita/router.php`.

Databáza: SQLite (predvolená, jeden súbor), MariaDB/MySQL alebo PostgreSQL.
Priečinky `storage/` a `src/` majú zákaz prístupu cez web (`.htaccess`). Na nginx ich zakážte v konfigurácii.

## Import z WordPressu
Administrácia → **Import z WordPressu**. Nahrajte export z WordPressu (Nástroje → Exportovať → Všetok obsah, `.xml`).
Prenesie články, stránky, médiá (stiahnu sa z pôvodného webu), kategórie, štítky, titulné obrázky a alt texty;
obrázky v texte prepíše na nové adresy. Opakovaný import duplicity nevytvorí. Pri veľkom exporte zvýšte `upload_max_filesize` a `post_max_size`.

## Roly
Správca, Editor, Autor, Prispievateľ (nemôže publikovať, len posielať na schválenie).

## Pluginy
Priečinok `plugins/<názov>/` s `plugin.json` a `plugin.php`; hooky cez `add_hook()`. Príklad: `plugins/seo`.
