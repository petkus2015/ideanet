=== Meškanie vlakov ===
Tags: vlaky, meškanie, odchody, ŽSR, cestovný poriadok
Requires at least: 6.0
Tested up to: 6.6
Requires PHP: 7.4
Stable tag: 1.6.0
License: GPLv2 or later

Tabuľa odchodov a príchodov s aktuálnym meškaním vlakov na Slovensku.

== Popis ==

Plugin pridá shortcode `[meskanie_vlakov]`, ktorý na stránke zobrazí:

* tabuľu odchodov a príchodov vybranej stanice v štýle letiskovej tabule (plánovaný čas, nový čas, cieľ, stav),
* detail vlaku s trasou a s tým, kde sa vlak práve nachádza,
* prehľad všetkých vlakov na trati, štatistiky podľa druhu vlaku a mapu.

Dáta sťahuje server, nie prehliadač návštevníka:

* poloha a meškanie vlakov z mapa.zsr.sk každé 2 minúty (WP-Cron),
* cestovný poriadok na aktuálny deň z otvorených GTFS dát ŽSR (CC0) raz denne.

Aplikácia beží v Shadow DOM, takže štýly témy ju neovplyvnia a ona neovplyvní tému.

== Inštalácia ==

1. V administrácii: Pluginy → Pridať nový → Nahrať plugin → vyberte `meskanie-vlakov.zip`.
2. Aktivujte plugin. Prvé stiahnutie dát prebehne do 2 minút (alebo ho spustite ručne v Nastavenia → Meškanie vlakov).
3. Vytvorte stránku a vložte do nej shortcode `[meskanie_vlakov]` (blok Shortcode).

Voliteľné parametre:

* `sirka="plna"` – tabuľa na celú šírku okna,
* `stanice="Žilina, Vrútky, Martin"` – vlastné tlačidlá častých staníc.

== Často kladené otázky ==

= Dáta sa neaktualizujú =

WP-Cron sa spúšťa pri návštevách webu. Pri malej návštevnosti nastavte na hostingu systémový cron, ktorý každé 2 minúty otvorí `https://vas-web.sk/wp-cron.php`.

= Cestovný poriadok sa nezostaví =

Ak server ŽSR súbor hostingu nevydá, stiahnite gtfs.zip v prehliadači a nahrajte ho v Nastavenia → Meškanie vlakov. Na serveri musí byť PHP rozšírenie zip a dostatok pamäte (aspoň 256 MB). Chyba sa zobrazí v Nastavenia → Meškanie vlakov.

= Tabuľa sa nezobrazí alebo stále píše „Načítavam…“ =

Vymažte cache optimalizačného pluginu a Cloudflare. Ak to nepomôže, v nastaveniach optimalizačného pluginu vylúčte z odkladania, zlučovania a minifikácie súbor `meskanie-vlakov/assets/meskanie-vlakov.js`.

= Ochrana súkromia =

Písma z Google Fonts sa dajú vypnúť v nastaveniach. Plugin nič neukladá o návštevníkoch; v prehliadači si pamätá len vybranú stanicu a veľkosť písma.

== Changelog ==

= 1.6.0 =
* Počítadlo iPhone widgetov v Nastaveniach: koľko zariadení ich používa dnes, za 7 a 30 dní. Ukladá sa len náhodné číslo zariadenia a dátumy.

= 1.5.3 =
* Tabuľa stanice: vlaky, ktoré ešte nevyrazili, sa zobrazia až 10 minút pred svojím časom. Vlaky na ceste, meškajúce, stojace v stanici a práve odídené sa zobrazujú ako doteraz.
* Cestovný poriadok sa zo servera ŽSR sťahuje každých 6 hodín (predtým raz za 12 hodín) a ukladá sa na server.

= 1.5.2 =
* Rýchlejšie načítanie: dáta (vlaky, cestovný poriadok, história) sa sťahujú naraz a už počas načítania stránky, nie až po skripte v pätičke. Štýly tabule sa prednačítajú.
* Cestovný poriadok (cca 0,5 MB) sa pri opakovanej návšteve stiahne len vtedy, keď sa zmenil.

= 1.5.1 =
* Mapa polohy vlakov: ŽSR posiela súradnice stanice posledného hlásenia, takže vlak „stál“ v stanici, z ktorej už odišiel. Poloha sa teraz odhadne podľa cestovného poriadku a meškania na úseku k ďalšej stanici (najviac po ňu).
* Popisok Nové Zámky na mape je vpravo od bodu (predtým pôsobil, akoby patril k Bratislave).

= 1.5.0 =
* Oprava: predvolená adresa na ArcGIS vracala cestovný poriadok MHD Bratislava (DPB), nie vlakov. Plugin ho uložil a použil, takže na tabuli neboli železničné stanice (klik na Trenčín, Žilinu… nič nevybral) a vlakom chýbala cieľová stanica.
* Cestovný poriadok sa teraz sťahuje z oficiálnej dátovej sady ŽSR v Národnom katalógu otvorených dát (data.gov.sk/set/ebeeedf1-aca2-451a-bdc0-35d536714888). Uložená stará adresa ArcGIS sa automaticky nahradí.
* Súbory GTFS bez vlakov sa odmietnu a už uložené sa automaticky odstránia.
* Pribalený nový grafikon platný od 13. 12. 2026 (verzia ŽSR z 11. 12. 2026), prechod prebehne aj bez sťahovania.

= 1.4.9 =
* Oprava: tlačidlá staníc (a ostatné kliknutia v tabuli) nereagovali, keď iný skript na stránke (téma, vložený kód) zachytával a zastavoval kliknutia na úrovni dokumentu. Zastavené kliknutie sa teraz zopakuje priamo vo vnútri tabule.

= 1.4.8 =
* Z predvolených staníc na rýchly výber sa odstránili Nové Zámky.

= 1.4.7 =
* Tabuľa stanice ukazuje aj živé vlaky zo ŽSR, ktoré idú do stanice alebo v nej stoja, hoci sa v cestovnom poriadku nenašli (iné číslo, mimoriadny vlak, náhradný spoj). Čas sa odhadne z polohy vlaku a je označený „čas je odhad“.

= 1.4.6 =
* Oprava párovania živých vlakov ŽSR s cestovným poriadkom: tabuľa stanice teraz páruje rovnako ako zoznam vlakov (aj čísla „612/613“ či „00612“), takže sa zobrazia stavy Načas/Mešká a cieľové stanice.
* Keď ŽSR nepošle číslo vlaku samostatne, zoberie sa z označenia vlaku v názve alebo trase („Os 3309 …“).

= 1.4.5 =
* Výber stanice: chyba v jednej časti stránky už nezablokuje kliknutie na stanicu; namiesto „nič sa nestalo“ sa zobrazí hlásenie s popisom chyby.
* Každá chyba skriptu sa ukáže priamo na stránke (dá sa poslať správcovi).

= 1.4.4 =
* Oprava: stránka čakala na stiahnutie cestovného poriadku zo servera ArcGIS (veľký súbor) a pri pomalom serveri prestala reagovať. Sťahovanie teraz beží len na pozadí cez WP-Cron (najviac raz za 12 hodín), nikdy počas návštevy.
* Po polnoci sa dnešný cestovný poriadok zostaví hneď z uložených súborov (pod sekundu), bez čakania na sťahovanie.
* Tabuľa po kliknutí na stanicu funguje aj vtedy, keď je k dispozícii len včerajší cestovný poriadok; zobrazí pri tom upozornenie.

= 1.4.3 =
* Stanice „Cez“, ktoré sa striedajú (1/2, 2/2), majú pevnú výšku dvoch riadkov, takže riadky tabule a zoznamu pri prepnutí neposkakujú.

= 1.4.2 =
* Vždy sa použije najnovšia verzia cestovného poriadku (feed_version), ktorá platí na dnešok. Starší uložený, stiahnutý alebo nahratý súbor GTFS už neprebije novší, takže časy odchodov zodpovedajú aktuálnemu grafikonu.
* V nastaveniach je vidieť, ktorý súbor a ktorá verzia cestovného poriadku sa používa.

= 1.4.1 =
* Oprava časov: čas hlásenia zo ŽSR, ktorý prišiel ako miestny čas označený ako UTC, sa už nezobrazí o hodinu posunutý.
* Pôvodný čas pri meškaní sa počíta zo skutočného času mínus meškanie (nie z poľa CasPlan, ktoré nemusí patriť k tej istej stanici).
* Všetky časy (aj „údaje z …“ a grafy) sa zobrazujú v slovenskom čase, aj keď má návštevník v zariadení iné časové pásmo.
* Tabuľa odchodov a príchodov nepoužije cestovný poriadok z iného dňa (napr. ráno po polnoci, kým sa nezostaví nový).

= 1.4.0 =
* Zmena grafikonu: nový cestovný poriadok stiahnutý alebo nahratý pred začiatkom platnosti sa odloží (gtfs-next.zip) a použije sa automaticky od prvého dňa platnosti; dovtedy ostáva starý.
* Vždy sa použije súbor GTFS, ktorý má spoje na dnešný deň (stiahnutý, uložený, odložený nový, pribalený).
* Nastavenia: dátum platnosti cestovného poriadku, pripravený nový grafikon a upozornenie 14 dní pred koncom platnosti.

= 1.3.3 =
* Cestovný poriadok sa sťahuje z dátovej sady ŽSR na ArcGIS (odkaz z data.gov.sk); zsr.sk, uložená kópia a pribalený súbor ostávajú ako záloha.

= 1.3.2 =
* Po aktualizácii pluginu sa stará chyba zabudne a cestovný poriadok sa zostaví hneď (nečaká sa hodinu).
* Na stránke „GTFS info“ ŽSR sa hľadá odkaz na ZIP aj v skriptoch a atribútoch.
* Nastavenia: stará chyba sa neukazuje, ak sa cestovný poriadok medzitým zostavil.

= 1.3.1 =
* Oprava chyby „Cannot read properties of null (reading 'get')“ na tabuli, keď chýba cestovný poriadok.
* Správca webu vidí priamo na stránke dôvod, prečo sa cestovný poriadok nezostavil.

= 1.3.0 =
* Cestovný poriadok ŽSR (GTFS, platí do 12. 12. 2026) je pribalený k pluginu: tabuľa odchodov a príchodov funguje hneď, aj keď sťahovanie zo zsr.sk zlyhá a nič nie je nahraté.
* Aktuálne údaje aj na málo navštevovanom webe: keď sú údaje staršie ako 3 minúty, stránka si vyžiada nové (najviac raz za minútu).

= 1.2.11 =
* Oprava: dátum v hlásení ŽSR (napr. „11.11.2026 14:32“) sa čítal ako čas 11:11.

= 1.2.10 =
* Stĺpec „Cez“ aj bez spárovania s cestovným poriadkom: stanice sa určia z trasy vlaku na mape ŽSR.

= 1.2.9 =
* Stĺpce ako na tabuli v stanici: Čas, Vlak, Dopravca, Cieľová (Východzia) stanica, Cez (Zo smeru), Meškanie s novým časom pod ním.

= 1.2.8 =
* Poradie stĺpcov ako na staniciach: Čas, Vlak („Ex 616 Považan“), Smer, Meškanie (s novým časom menším), Dopravca. Platí pre zoznam aj tabuľu odchodov a príchodov.

= 1.2.7 =
* Graf „Načas za 12 h“ namiesto „Načas za 24 h“.

= 1.2.6 =
* ŽSR na adrese GTFS vracia stránku „GTFS info“: plugin na nej nájde odkaz na ZIP a stiahne ho.
* Odinštalovanie ponechá nahratý gtfs.zip, aby sa po preinštalovaní nemusel nahrávať znova.

= 1.2.5 =
* Pod cieľovou stanicou „Ide cez:“ s dôležitými stanicami po trase (striedajú sa), namiesto „Ide z:“.

= 1.2.4 =
* Cieľová stanica: spoľahlivejšie párovanie vlakov s cestovným poriadkom (aj „612/613“), trasa ŽSR zapísaná bez medzier („Košice-Bratislava hl.st.“), záložne koniec trasy z mapy alebo smer jazdy.
* Nastavenia: počet vlakov spárovaných s cestovným poriadkom a ukážka údajov zo ŽSR na diagnostiku.
* Hlavička bez loga a názvu, len „Aktualizuje sa každé 2 minúty“.
* Zrušený výber druhu vlaku: zobrazujú sa všetky vlaky (štatistiky podľa druhu ostávajú).

= 1.2.3 =
* Poradie ako na staničnej tabuli: čas, cieľová stanica (so zastávkami), vlak, stav.
* Cieľ vlaku na trati sa berie z cestovného poriadku (posledná zastávka), nie z textu ŽSR, ktorý môže obsahovať len názov vlaku.

= 1.2.2 =
* Najväčšie meškanie za posledných 24 hodín: vlak, trasa a čas, kedy meškal najviac.

= 1.2.1 =
* Štatistiky podľa druhu vlaku za posledných 24 hodín celej siete (každá jazda raz, posledné a najväčšie meškanie). Súhrn hore je označený „Teraz na trati“.

= 1.2.0 =
* Zastávky vlaku sa na tabuli striedajú po skupinách ako na staničnej tabuli („Zastavuje: …“), aj v zozname vlakov na trati.
* Veľké číslice ukazujú pôvodný čas; nový čas je menším písmom pod meškaním.
* Cestovný poriadok ŽSR: názvy vlakov (Tatran, Považan…), náhradná autobusová doprava, railjety ÖBB (rj, rjx) medzi medzinárodnými, RRR medzi regionálnymi.

= 1.1.11 =
* Pri meškajúcom vlaku v zozname: skutočný čas posledného odchodu a pôvodný čas podľa cestovného poriadku.

= 1.1.10 =
* Namiesto „čas neznámy“ sa ukáže čas, kedy bola poloha vlaku zistená.

= 1.1.9 =
* Desktop: obsah vycentrovaný v strednom stĺpci (najviac 1280 px).

= 1.1.8 =
* Mobil: tabuľa od kraja po kraj, bez bielych okrajov témy.
* Záložky Odchody / Príchody pri stanici vždy, aj bez cestovného poriadku (vlaky na trati smerom k stanici).
* Správca webu vidí pri chýbajúcom cestovnom poriadku odkaz na jeho nahratie.

= 1.1.7 =
* Cieľová stanica bežným čitateľným písmom (malé písmená, tučné) namiesto preklápacích písmen; čas zostáva v dlaždiciach.

= 1.1.6 =
* Zoznam vlakov na trati v štýle letiskovej tabule: čas posledného hlásenia a cieľ v preklápacích písmenách.

= 1.1.5 =
* Dopravcovia skrátene: „Železničná spoločnosť Slovensko, a.s.“ ako ZSSK, bez právnej formy (a.s., s.r.o.).

= 1.1.4 =
* Oprava: „Cannot read properties of null (reading 'get')“, keď chýba cestovný poriadok a ŽSR pošle ďalšiu stanicu ako číslo.

= 1.1.3 =
* Cieľová stanica na tabuli ako preklápacie písmená (biele), rovnako ako čas.
* Chyba v jednej časti stránky už nezastaví ostatné; hlásenie pomenuje časť, ktorá zlyhala.

= 1.1.2 =
* Tabuľa sa spustí aj s optimalizačnými pluginmi (WP Rocket, LiteSpeed Cache, Autoptimize, SiteGround Optimizer, Jetpack Boost, Cloudflare Rocket Loader).
* Jeden skript namiesto dvoch; spustenie až po načítaní obsahu stránky.
* Pri chybe sa zobrazí jej popis namiesto trvalého „Načítavam…“.

= 1.1.1 =
* Cestovný poriadok sa sťahuje ako z prehliadača a pred spracovaním sa overí, že ide o ZIP; chyba ukáže, čo server vrátil.
* Ručné nahratie súboru gtfs.zip v nastaveniach a záloha posledného platného súboru.
* Po neúspešnom stiahnutí cestovného poriadku ďalší pokus až o hodinu.

= 1.1.0 =
* Aktualizácia dát každé 2 minúty.
* Ďalšia stanica sa zobrazuje názvom (ŽSR niekedy posiela len číslo stanice).
* Fluidný dizajn pre desktop.

= 1.0.0 =
* Prvá verzia.
