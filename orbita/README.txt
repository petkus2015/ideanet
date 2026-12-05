ORBITA CMS 1.0.0  –  rýchly a bezpečný redakčný systém pre PHP
================================================================

INŠTALÁCIA (cez FTP, približne 4 minúty)
----------------------------------------
1. Rozbaľte orbita-1.0.0.zip na svojom počítači.
2. Nahrajte VŠETKY súbory a priečinky (vrátane skrytých súborov .htaccess)
   cez FTP do priečinka webu (public_html / www / htdocs) alebo do podpriečinka.
3. V hostingu nastavte PHP 8.2 alebo novší (odporúčame najnovšie 8.4).
4. Otvorte vo webovom prehliadači adresu svojho webu. Orbita vás sama
   presmeruje na inštalátor (/install):
     krok 1  kontrola požiadaviek servera
     krok 2  databáza – SQLite (odporúčané, vytvorí sa sama) alebo MariaDB / MySQL
             (databázu vie vytvoriť aj sama, ak má váš používateľ právo CREATE)
     krok 3  názov webu a účet správcu (heslo aspoň 10 znakov)
     krok 4  hotovo – inštalátor sa zamkne
5. Prihláste sa na adrese  vasa-domena.sk/admin  a v Profile si zapnite
   dvojfázové overenie.

SÚBOR .htaccess (skrytý súbor – dôležité najmä na Macu)
-------------------------------------------------------
Súbory, ktoré začínajú bodkou (.htaccess), systém skrýva a pri nahrávaní sa môžu vynechať.
- Mac (Finder): skryté súbory zobrazíte skratkou  Cmd + Shift + .  (bodka). Až potom
  označte všetko (Cmd + A) a nahrajte.
- FTP programy: Cyberduck – menu Zobraziť › Zobraziť skryté súbory; FileZilla – menu
  Server › Vynútiť zobrazenie skrytých súborov; Transmit – Zobraziť › Zobraziť neviditeľné súbory.
- Ak sa .htaccess nenahral, nevadí: inštalátor chýbajúce súbory .htaccess pri otvorení
  sám vytvorí. V krajnom prípade premenujte súbor  htaccess.txt  na  .htaccess.
- Inštalátor si na prvej strane sám overí, či funguje presmerovanie adries.

Ak inštalátor hlási nezapisovateľný priečinok: nastavte v FTP programe práva
755 (ak nepomôže, 775) pre priečinky  storage/  a  uploads/.

POŽIADAVKY
----------
- PHP 8.2+ s rozšíreniami: PDO (pdo_sqlite alebo pdo_mysql), mbstring, json
- odporúčané: GD s WebP (zmenšovanie obrázkov a WebP), sodium/Argon2id
- Apache s mod_rewrite a povoleným .htaccess (štandard na zdieľanom hostingu)
  nginx: pozri nižšie

NGINX
-----
  location / { try_files $uri $uri/ /index.php?$query_string; }
  location ~ ^/(app|storage)/ { deny all; }
  location ~ ^/(plugins|themes)/.+\.php$ { deny all; }
  location ~ ^/uploads/.*\.php$ { deny all; }
  location ~ \.php$ { include fastcgi_params; fastcgi_pass unix:/run/php/php-fpm.sock; fastcgi_param SCRIPT_FILENAME $document_root/index.php; }

ČO ORBITA UMOŽŇUJE
------------------
Články a stránky (Markdown, náhľad, plánovanie, odpoveď v skratke pre SEO a AI),
kategórie, knižnica médií (overenie obrázkov, zmenšenie, WebP), používatelia
s rolami (správca, editor, autor), dvojfázové overenie (TOTP), pluginy,
statická cache stránok, RSS, sitemap.xml, robots.txt, štruktúrované dáta
(schema.org) a záloha databázy jedným klikom (SQLite).

BEZPEČNOSŤ
----------
- heslá: Argon2id (alebo bcrypt, ak Argon2id nie je dostupné)
- všetky formuláre chránené tokenom CSRF; obmedzenie počtu prihlasovacích pokusov
- databázové dotazy len ako pripravené (PDO), výstup sa vždy escapuje
- HTML z Markdownu sa nikdy neprenáša (escapuje sa), nebezpečné adresy sa odstránia
- nahrávanie: len skutočné obrázky (overené podľa obsahu), náhodné názvy,
  v priečinku uploads/ sa nespúšťa PHP
- priečinky app/ a storage/ (konfigurácia, databáza, relácie) sú zatvorené
- administrácia posiela hlavičky CSP a X-Frame-Options
- po inštalácii sa inštalátor zamkne (storage/installed.lock)
Vždy používajte HTTPS (certifikát zapnete v hostingu).

ZÁLOHA
------
SQLite: v administrácii Nastavenia – Stiahnuť zálohu databázy, a cez FTP stiahnite
priečinok uploads/. MariaDB: zálohujte nástrojmi hostingu.

PLUGINY
-------
Plugin je priečinok  plugins/<nazov>/  s dvoma súbormi:
  plugin.json   {"name":"…","version":"1.0","author":"…","description":"…","permissions":["…"]}
  plugin.php    začína  defined('ORBITA_ROOT') || exit;
Háky:
  Hooks::on('the_content', fn(string $html, array $post) => $html);  // úprava textu článku
  Hooks::on('head',   fn() => '<meta …>');                            // do <head>
  Hooks::on('footer', fn() => '<script …></script>');                 // pred </body>
  Hooks::on('post_meta', fn(array $post) => ' · text');               // pod nadpisom článku
  Hooks::on('post_saved', fn(int $id) => …);                          // po uložení
Vlastná stránka v administrácii (menu ROZŠÍRENIA, adresa /admin/p/<slug>):
  Admin::register_page('moj-plugin', 'Názov', fn(array $user): string => '<h1>HTML</h1>');
Nahrajte cez FTP a zapnite v administrácii (Pluginy). Pluginy sú PHP kód – inštalujte
len tie, ktorým dôverujete.

ŠTATISTIKA INŠTALÁCIÍ
---------------------
Orbita môže raz denne anonymne ohlásiť inštaláciu (náhodné ID, verzia Orbity a PHP, typ DB) na server štatistík
(priložený balík orbita-stats-server). Vypnúť sa dá pri inštalácii aj v Nastaveniach. Počet inštalácií na svete vidí
na prehľade len používateľ, ktorého e-mail je zadaný v Nastavenia -> Štatistika inštalácií.

TÉMY
----
Téma je priečinok themes/<nazov>/ s layout.php (+ home.php, post.php, page.php, 404.php, theme.css,
theme.json). Chýbajúcu šablónu doplní základná téma „orbita“. Prepnutie: Nastavenia -> Vzhľad (téma).
Téma RELIFE je v balíku orbita-tema-relife-*.zip (rozbaliť do themes/) alebo predvolená v orbita-relife-*.zip.

IMPORT Z WORDPRESSU
-------------------
1. Vo WordPresse nainštalujte plugin „Orbita Export“ (orbita-wp-export-1.0.0.zip) a v
   Nástroje → Export do Orbity stiahnite ZIP (články, stránky, kategórie, náhľadové obrázky).
2. V Orbite zapnite Pluginy → „Import z WordPressu“ a v menu ROZŠÍRENIA → Import z WP nahrajte ZIP.
Limit nahrávania určuje server (upload_max_filesize); veľké weby exportujte po častiach.

PRESŤAHOVANIE / ODINŠTALOVANIE
------------------------------
Presun: skopírujte celý priečinok vrátane storage/ a uploads/ (cesta k SQLite je relatívna).
Inštalácia odznova: zmažte storage/config.php, storage/installed.lock a storage/db/.
