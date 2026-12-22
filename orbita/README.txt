ORBITA — landing page
=====================

Úvodná stránka pre služby Titulky, Konvertor a Sťahovač podľa návrhu
„Landing page — desktop / mobil“ (canvas Jednotný dizajn služieb).

Nahratie na hosting (PHP 8.0 alebo novšie):
1. Nahrajte obsah priečinka orbita/ cez FTP (index.php, assets/, lang/).
2. Ak nástroje nebežia na orbita.sk/subgen/ (Titulky), /converter/ (Konvertor) a /download/ (Sťahovač)
   skopírujte config-vzor.php ako config.php a vpíšte adresy.

Písma Barlow, Inter a JetBrains Mono sú na serveri (assets/fonts, licencia OFL),
stránka nenačítava nič z cudzích serverov.

Nástroj dočasne vypnete v index.php v časti 'available' (false = sivá karta „Pripravujeme“).

Jazyky
------
Stránka sa zobrazí v jazyku, ktorý má návštevník nastavený v prehliadači
(slovenčina, čeština, angličtina, nemčina, poľština, maďarčina, španielčina).
Iný jazyk prehliadača → angličtina. Návštevník si jazyk môže zmeniť v pätičke
(voľba sa zapamätá v cookie orbita_lang). Priamy odkaz: orbita.sk/?lang=de

Texty sú v lang/<kód>.php. Nový jazyk: skopírujte lang/en.php napr. ako
lang/fr.php, preložte texty a pridajte 'fr' do 'languages' v config.php.
Chýbajúce texty sa doplnia zo slovenčiny.
