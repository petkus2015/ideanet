# Počítadlo inštalácií Orbita CMS

Nahrajte `count.php` na server (predvolená adresa v CMS je `https://ideanet.sk/orbita/count.php`). PHP 8.1+ s PDO SQLite; priečinok `count-data/` si súbor vytvorí sám (je chránený cez `.htaccess`).

- Ukladá sa len náhodné ID inštalácie, verzia a čas (žiadna adresa webu, e-mail ani IP).
- Inštalátor Orbity pošle započítanie (dá sa vypnúť), Nastavenia zobrazia celkový počet.
- Používateľ sa môže z počítadla odhlásiť v Nastaveniach, ID sa tým zo servera odstráni.
