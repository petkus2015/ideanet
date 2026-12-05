ORBITA – SERVER ŠTATISTÍK INŠTALÁCIÍ
====================================
Malý samostatný skript, ktorý spočíta inštalácie Orbity. Nahrajte priečinok na vlastný hosting (PHP 8+, SQLite),
napr. na https://stats.vasadomena.sk/orbita-stats/

1. Skopírujte config.sample.php na config.php a nastavte dlhý náhodný kľúč.
2. V Orbite (Nastavenia -> Štatistika inštalácií) zadajte:
   - Adresa servera štatistík: https://stats.vasadomena.sk/orbita-stats
   - E-mail, ktorý vidí celkový počet inštalácií: váš prihlasovací e-mail
   - Kľúč servera: ten istý kľúč ako v config.php
   Na prehľade (dashboarde) tohto používateľa pribudne karta „Inštalácie Orbity na svete“.
3. Aby sa počítali aj cudzie inštalácie, zapíšte adresu do konštanty ORBITA_STATS_URL v app/bootstrap.php PRED
   zostavením balíka (build.py). Každá inštalácia potom raz denne odošle len: náhodné ID, verziu Orbity a PHP, typ DB.
   Používateľ to môže vypnúť pri inštalácii alebo v Nastaveniach. Ukladá sa bez IP adresy, domény a e-mailu.

Ochrana: počet vráti len požiadavka so správnym kľúčom; priečinok data/ je zakázaný cez .htaccess (pri nginx ho zakážte).
