# Čo sa v téme menilo

Čísla verzií idú zdola nahor. Verziu nainštalovanej témy nájdete
v administrácii: **IDEANET → Kde čo upraviť → Verzia témy …**, alebo vo
**Vzhľad → Témy** pod názvom témy.

Pri nahrávaní novej témy cez Vzhľad → Témy → Pridať novú → Nahrať tému
WordPress ukáže obe čísla vedľa seba — súčasné a nahrávané —, takže je
vidieť, čo sa čím nahrádza.

## 1.40.0

- **Nový hlasový asistent.** V úvode pribudlo tlačidlo *Spýtať sa
  hlasom*. Otvorí panel, ktorý nahlas povie, čomu sa venujete, alebo
  odpovie na otázku — vyslovenú aj napísanú.
- Beží celý v prehliadači návštevníka: žiadny server, žiadny API kľúč,
  žiadny plugin a jedna otázka nič nestojí.
- **Odpovede si nevymýšľa.** Vyberá z tém, ktoré nájdete v IDEANET →
  **Hlasový asistent**. Nasadených je šestnásť — od toho, čomu sa
  venujete, cez balíky, same-day, revízie a dopravu až po neziskovky.
- **Cenu mimo cenníka nikdy nepovie.** Spozná, že otázka je o cene,
  a pošle človeka na telefón alebo e-mail.
- Texty panela sú v *Prispôsobiť → IDEANET → 5b · Hlasový asistent*.
- Rozpoznávanie reči funguje v Chrome a Edge; vo Firefoxe sa mikrofón
  skryje a otázka sa napíše. Pri vypnutých animáciách panel nepulzuje.

## 1.39.0

- **Do textov pribudol neziskový sektor.** V sekcii *Pre koho* sú teraz
  medzi odbormi aj neziskovky, občianske združenia a komunitné projekty
  — s vetou, že zbierka, dobrovoľnícka výzva či správa pre darcov majú
  iné zadanie než reklama.
- Úvodná veta sa rozšírila z „video priamo pomáha predávať“ na
  „pomáha — predať aj získať podporu“, aby nevylučovala tých, čo
  nepredávajú.
- **Neziskovky** pribudli aj do bežiaceho pásu odborov pod úvodom.
- Na podstránke s redizajnom: *Firmy a neziskovky, ktoré web majú
  a potrebujú ho zmodernizovať*.

## 1.38.0

- **V úvode je vejár reelsov.** Tri karty cez seba, predná hrá; po pár
  sekundách sa prestriedajú. Berú sa prvé tri videá z portfólia, takže
  sa úvod mení sám, keď pridáte novú prácu.
- Pod prednou kartou je názov videa, pod ním kategória a dĺžka.
- **Zvyšok videa v úvode je preč.** Polia *Video v oku (MP4)*, *WebM*
  a *Prvý obrázok videa* sa zrušili — úvod si berie videá z Reels,
  takže sa už nikde nenastavuje zvlášť. Nahrané súbory zostávajú
  v knižnici médií, nič sa nemaže.
- Keď žiadne Reels nemáte, pravý blok sa nevykreslí a úvod zostane
  jednostĺpcový.

## 1.37.0

- **Z troch prstencov je reaktorové jadro.** Guľa z tisícky iskier,
  okolo nej tri gyroskopické prstence s ryskami, z vnútra šľahajú lúče
  a v strede horí biely bod s krížom odlesku.
- Farby sú **jantárové ako v Iron Mane**. Na ružové v brandových
  farbách sa prepnú jedným slovom v `assets/js/app.js` — riadok
  `const PALETA = PALETY.jarvis;`, `jarvis` → `znacka`.
- Hýbe tým tá istá nepravidelná obálka ako doteraz: iskry dýchajú,
  lúče menia dĺžku, jadro pulzuje. Mikrofón sa nepoužíva, ide o dojem.
- Kreslí sa do plátna, bez knižnice a bez sťahovania. Jedna snímka
  stojí okolo 2 ms, mimo obrazovky sa kreslenie zastaví a pri vypnutých
  animáciách zostane jedna pokojná snímka.

## 1.36.0

- **Oko bolo priveľmi oko.** Namiesto gule s dúhovkou sa v úvode vlnia
  tri prstence okolo svietiaceho jadra — akoby počuli zvuk.
- Vlnenie je **nepravidelné**: nie jeden sínus, ale šesť vĺn
  s nesúdeliteľnými rýchlosťami, ktorými hýbe obálka s náhodnými
  nárazmi — rýchly nábeh, pomalé doznievanie, ako slabiky v reči.
  Nikdy sa to neopakuje rovnako. Mikrofón sa nepoužíva, ide o dojem.
- **Štítky okolo (9:16, Titulky, Hudba…) sú preč**, aj pole
  *Štítky okolo oka* v Prispôsobiť. Úvod je tým pokojnejší.
- Video z úvodu beží ďalej, teraz v jadre uprostred prstencov.

## 1.35.0

- **Namiesto telefónu je v úvode oko.** Guľa z rovnobežiek a poludníkov,
  okolo rovníka krivka ako na osciloskope, v strede dúhovka so zrenicou.
  Povrch sa vlní, celé to dýcha a pozerá sa za kurzorom.
- Kreslí sa do plátna priamo v prehliadači — žiadny obrázok, žiadna
  knižnica, nič sa nedoťahuje zo siete. Mimo obrazovky sa zastaví, komu
  má systém vypnuté animácie, ten uvidí jednu statickú snímku.
- **Video z úvodu sa nestratilo** — beží v dúhovke oka, orezané do
  kruhu. Polia ostávajú tam, kde boli, len sa volajú *Video v oku*.
- Pole *Text na obrazovke telefónu* je preč; pod okom nie je kde ho
  ukázať.
- Na mobile (pod 860 px) sa úvodná ozdoba neukazuje tak ako doteraz.

## 1.34.0

- **Revízie majú jedno pravidlo pre všetkých.** V cene je jedno kolo,
  pri grafike dve. Ďalšie úpravy sú 35 € / h — rovnako pre firmy aj
  agentúry; doterajších 40 € / h pre firmy padá.
- Výnimka pri **PRO** ide preč. Karta PRO má jedno kolo revízií ako
  START a GROW, nie dve.
- Oboje sú príspevky, takže sa prepíšu aj na už bežiacom webe — ale
  len tam, kde ostalo znenie nasadené témou. Kto si podmienku alebo
  kartu prepísal, nechá si svoje.

## 1.33.0

- Sekcia webov sa volá **Webdizajn a vibe coding** a veta pod nadpisom
  hovorí, čo to v praxi znamená — AI priamo v kóde, hotová stránka za
  dni.
- Sekcia *Video, ktoré prináša zákazníkov* už nemá deväť dlaždíc
  s odbormi. Je to **jedna až dve vety**; povedia to isté a nezaberú
  pol obrazovky.
- Pole *Odbory* v Prispôsobiť je podľa toho text, nie zoznam. Komu
  v ňom ostali predvolené odbory, dostane novú vetu sám. Kto si zoznam
  prepísal, tomu sa z jeho riadkov veta poskladá, aby o svoje odbory
  neprišiel — a vie si ju potom doladiť.

## 1.32.0

- Sekcia *Fotosady od klientov* sa volá **Fotoreportáže**. Je to
  zavedený výraz pre fotenie akcie od začiatku do konca a pokrýva aj
  otvorenia, prevádzky a natáčacie dni — nie len eventy.
- Veta pod nadpisom je podľa toho: *Z eventov, otvorení a natáčacích
  dní. Jedna karta je jedna zákazka — klik otvorí celú sadu.*
- Typ obsahu v administrácii sa volá **Fotoreportáže** (bol *Fotky —
  sady klientov*).
- Keď ste si nadpis alebo vetu už prepísali, zmena sa vás netýka,
  ostáva vaše. Zmeniť ich viete v *Prispôsobiť → IDEANET → Nadpisy
  sekcií → Fotky*.

## 1.31.0

- Nadpis v úvodnej obrazovke je **v jednej farbe** — posledná časť už
  nemá farebný prechod.
- **Bodka na konci sa nedopĺňa.** Keď ju chcete, napíšte si ju rovno
  do poľa *Nadpis — koniec druhého riadku* v Prispôsobiť. Doterajší
  nadpis bez nej teda ostane bez nej.
- Pole sa volalo *Nadpis — farebná časť*; farebné už nie je nič, tak
  sa volá podľa toho, kde sedí.

## 1.30.0

- Siedma ikona — **Dron**. Je hneď za kamerou, je to tiež natáčanie.
  Zaškrtáva sa rovnako ako ostatné, pri každom videu zvlášť.
- Ikony sú o kúsok menšie (24 namiesto 26 px), aby sa všetkých sedem
  zmestilo do šírky karty aj na úzkom displeji.

## 1.29.1

- Na karte reelu zostal len **nadpis a ikony** — popis pod nadpisom je
  preč. Z videa je tým pádom vidieť viac.
- Popis zostáva vo veľkom prehrávači, keď sa video rozbalí, a vypĺňa
  sa ďalej cez *Výpis* pri videu.

## 1.29.0

- **Štítky pri reelsoch (Brand film, Grading, Zvuk…) sú preč** — ich
  prácu prevzali ikony rolí. Zmizlo aj pole *Štítky* pri videu
  v administrácii, nebolo už kam ho vypisovať. Čo ste do neho
  napísali, zostáva v databáze, len sa nezobrazuje.
- Vo veľkom prehrávači sú teraz namiesto štítkov tie isté ikony ako
  na karte.
- V legende pod pásom zostali len ikony s názvami. Veta „Biela ikona
  = robil som to ja, sivá = nie" je preč.

## 1.28.0

- **Referencie sú posúvací pás**, nie mriežka — ako vizuály, fotosady
  a weby. Šípky, guličky, ťahanie myšou aj prstom.
- Karty v páse majú rovnakú výšku. Citáty sú rôzne dlhé a bez toho by
  pás pri listovaní poskakoval nahor a nadol; meno a rola preto sedia
  pri spodnom okraji karty.
- Pás má vlastnú farbu, tmavoružovú — každý pás na webe sa odlišuje
  farbou ovládania.

## 1.27.0

- Pri každom reelse je rad šiestich ikon — **nápad a scenár, kamera,
  strih, postprodukcia, FX efekty, AI**. Biela znamená, že ste to
  robili vy, sivá že nie. Pod pásom pribudla vysvetlivka.
- Zaškrtáva sa to pri každom videu zvlášť v IDEANET → Reels, v boxe
  pod popisom. Keď nezaškrtnete nič, riadok ikon sa pri tom videu
  nezobrazí — existujúcim videám sa teda nič nezmení, kým ich
  neoznačíte.
- Rozdiel nie je len vo farbe: vypnutá ikona má aj tenšiu čiaru
  a nižšiu krytie, a čítačky obrazovky pri každej prečítajú áno alebo
  nie.

## 1.26.0

- Dve referencie navyše — na **web stavaný vibe codingom** a na
  **riešenie na mieru**. Doterajšie tri hovorili len o videu, hoci na
  webe sú aj weby a vlastné riešenia. Sú to ukážkové texty ako tie
  ostatné, nahraďte ich tým, čo vám klienti naozaj napísali.
- Pridajú sa aj na už bežiacom webe, ale len ak tam pod svojím názvom
  ešte nie sú. Kto si ich medzitým založil alebo zmazal, o svoje
  nepríde.
- Citáty majú širšie stĺpce — na obrazovku sa zmestia tri, nie štyri.
  V úzkom páse sa citát láme a číta horšie, a piata referencia by
  zostala sama v riadku.

## 1.25.1

- Žiara po okrajoch webu je preč. Vráti sa tým vzhľad spred verzie
  1.25.0.

## 1.25.0

- Nová **žiara po okrajoch webu** — farebný rám pri okraji okna, ako
  keď na telefóne počúva Siri. Dve vrstvy sa točia proti sebe rôznou
  rýchlosťou, takže farby neprebiehajú rovnomerne dokola, ale dýchajú.
  Je na celom webe vrátane podstránok a stránky 404.
- Hrúbka a sila sa ladia dvoma hodnotami v štýloch (--pas a --sila
  pri .aura), prípadne cez Prispôsobiť → Doplnkové CSS. Vypnúť sa dá
  jediným riadkom: .aura{display:none}.
- Kto má v systéme vypnutý pohyb, dostane žiaru bez točenia.

## 1.24.2

- Menšia medzera medzi sekciami s posúvacím pásom (Portfólio, Fotky,
  Vizuály, Webdizajn). Pás si nesie vlastné odsadenie, aby sa žiara
  aktívnej karty neorezala, a plné odsadenie sekcie navrch z toho
  robilo priepasť — na počítači vyše 200 px medzi poslednou kartou
  a ďalším nadpisom. Teraz je to okolo 140 px.
- Sekcií bez pásu sa to netýka, takže prechod z portfólia do služieb
  zostáva výraznejší.

## 1.24.1

- Ďalší pokus o čiernu lištu nad stránkou na iPhone. Téma posielala
  **meta color-scheme: dark** — telefón v tmavom režime podľa neho
  prefarbí lištu na čiernu a farbu z theme-color zahodí. Statická
  verzia webu ten tag nemá a lišta tam farbu má, takže to sedí. Tag je
  preč; tmavý vzhľad si web určuje sám v štýloch.
- Farba lišty sa posiela dvakrát — raz bežne, raz s podmienkou pre
  tmavý režim telefónu. Telefón si vyberie tú svoju.

## 1.24.0

- Na mobile ide pozadie od samého vrchu, aj pod hodinami a batériou.
  Telefón si tú plochu vyfarbí podkladom stránky, a ten niesol body
  a bol takmer čierny — nad farebným úvodom tak zostával tmavý pruh.
  Podklad teraz nesie html a má farbu lišty prehliadača; pri
  odskrolovaní stmavne spolu s ňou.
- Celostránkové pozadie presahuje hore o bezpečnú zónu telefónu, aby
  pod stavovým riadkom nezostal holý podklad.

## 1.23.2

- Telefón v úvode sa naozaj prispôsobí videu. V téme zostalo staršie
  pravidlo, ktoré držalo telo na pomere 9:18,5 a video sadalo hore
  v 9:16 — pripájalo sa za spoločné štýly, takže ich prebíjalo. Video
  teraz vypĺňa celý displej a telo je presne displej plus rámik.
- Titulok pod telefónom zmizne aj tomu, kto si ho v Prispôsobiť
  prepísal na vlastný. Prázdna predvolená hodnota na to nestačila —
  uložený text ju prebíjal. **Váš text sa pri aktualizácii zmaže**;
  keď ho chcete späť, vyplňte pole v Prispôsobiť → 2 · Úvodná
  obrazovka znova.

## 1.23.1

- Nový nadpis v úvode: **Vy podnikáte a ja sa postarám, aby to bolo
  vidieť.**
- Titulok pod telefónom („natáčam · strihám · dodávam") je preč.
  Pole zostalo v Prispôsobiť → 2 · Úvodná obrazovka, len je prázdne;
  keď ho vyplníte, text sa vráti a ukazovateľ prehrávania mu uhne.
- Ostrovček na displeji je užší — zodpovedá iPhonu 18 Pro, kde je
  oproti sedemnástke asi o tretinu užší. Predtým mal proporcie
  sedemnástky.

## 1.23.0

- Telefón v úvodnej obrazovke sa prispôsobí videu, ktoré v ňom beží.
  Pomer strán držal displej napevno na 9:19,5, takže video na výšku
  sa orezávalo a na šírku by sa stratilo úplne. Teraz pomer určuje
  samotné video; bez videa zostáva telefón taký, aký bol.
- Hore na displeji pribudol ostrovček s okom kamery, ako majú novšie
  iPhony.
- Video v telefóne nemalo v štýloch nič a riadilo sa vlastnou
  veľkosťou — teraz vypĺňa displej.
- Ozdoby v úvode (naklápanie telefónu, poskakovanie štítkov, bežiaci
  pás odvetví, ukazovateľ prehrávania) sa zastavia tomu, kto má
  v systéme vypnutý pohyb.

## 1.22.2

- Ikony pri kontakte (e-mail, telefón, Instagram) boli znaky z písma
  a každý mal inú veľkosť aj ťažisko — obálka pôsobila menšia než
  zvyšok. Sú z nich kreslené ikony, všetky 18 × 18 px s rovnakou
  hrúbkou čiary. Platí aj na podstránke redizajnu.

## 1.22.1

- Prstenec okolo fotky na strede bol sploštený a posunutý nabok.
  Reštart má pre obrázky max-width:100 %, čo prstencu zrezalo šírku na
  šírku fotky, zatiaľ čo výška zostala väčšia — z kruhu sa stal ovál
  a vykreslil sa mimo stredu. Teraz je fotka aj prstenec presne na
  sebe, s rovnakou medzerou dookola.
- Fotka sa centruje podľa šírky plochy bez posuvníka, nie podľa šírky
  okna. Na počítači sedela o niekoľko pixelov vpravo od stredu.

## 1.22.0

- Klik na fotku v značke ju prenesie doprostred obrazovky. Prstenec
  okolo nej odpočíta päť sekúnd a fotka sa animáciou vráti späť na
  svoje miesto. Zavrieť sa dá aj skôr — klikom, klávesom Esc alebo
  odskrolovaním.
- Funguje v hlavičke aj v pätičke, na mobile aj na počítači. Kto má
  v systéme vypnuté animácie, tomu sa nespustí a klik na značku ho
  ako doteraz vezme na úvod.

## 1.21.3

- Aktívna karta v pásoch (reels, vizuály, fotosady, weby) už nemá
  farebný rám. Svetlá čiara okolo boxu bila do očí viac než samotná
  karta. Žiara aj zväčšenie zostávajú — tie kartu označia dosť.

## 1.21.2

- Úvodná obrazovka je prepísaná ako osobná prezentácia, nie zoznam
  služieb. Text stojí na tom, že obsah má krátku trvanlivosť, a končí
  na hranici, kde AI pomáha a kde nie.
- Nadpis je **Natočím, nafotím, zostrihám aj postavím.** Doterajší
  sľuboval len video, hoci pod ním sa hovorí aj o fotení, vizuáloch
  a weboch.
- Riadok nad nadpisom už nezačína slovom „Som", aby sa neopakoval
  s vetou pod ním.

## 1.21.1

- Nový text v úvodnej obrazovke. Doterajší sľuboval len mesačnú tvorbu
  Reels, hoci na webe je aj fotenie, vizuály a weby — kto prišiel kvôli
  webu, z prvej obrazovky sa o ňom nedozvedel nič.
- Riadok nad nadpisom hovorí *videotvorca, fotograf, grafik
  a webdizajnér*.
- Z textu zmizlo „nechcú obsah vygenerovaný cez AI". Nahradila ho veta,
  že AI je v postupe, nie vo výsledku — inak by si to s prácou, do
  ktorej AI zapájate, protirečilo.

## 1.21.0

- Pod menom v hlavičke aj v pätičke je **Freelancer** namiesto
  IDEANET. Obchodné meno **Peter Miškus — Ideanet** sa presunulo tam,
  kam patrí — do údajov v pätičke.
- Nový blok **Kontaktné a fakturačné údaje** v pätičke: obchodné meno,
  adresa, IČO, DIČ, e-mail, telefón a riadok o DPH. Adresa, IČO a DIČ
  sú prázdne, vyplňte ich v Prispôsobiť → IDEANET → 11 · Pätička.
  Prázdne pole sa nevypíše. E-mail a telefón sa berú z *Kontakt
  a siete*, aby neboli uložené dvakrát.
- Z copyrightu v pätičke zmizlo „— IDEANET", meno firmy je o riadok
  nižšie.
- **Vlna pri kliknutí je preč.** Rozbiehala sa pri každom kliknutí
  kdekoľvek na stránke, aj pri obyčajnom kliku do prázdna.

## 1.20.0

- Štvrtá cesta spolupráce — **Kontrakt**. Pre klientov, ktorí nechcú
  video po kampaniach, ale priebežne; rozsah sa dohaduje, preto karta
  vedie rovno na kontakt, nie do cenníka.
- **Ceny z kariet služieb sú preč.** Patria do cenníka a karty naň aj
  tak odkazujú; dve ceny na jednej stránke sa rozchádzajú hneď, ako sa
  jedna z nich zmení. Pole *Cena* vystriedal *Riadok pod odrážkami* —
  krátka veta na spodku karty, napríklad *Polovičný úväzok alebo
  dohodou*. Ceny, ktoré nasadila téma, sa pri aktualizácii zmažú;
  čo ste si tam napísali sami, zostane v databáze, len sa už
  nezobrazí.
- Nadpis sekcie hovoril o troch cestách a o tom, že každá má vlastný
  cenník. Oboje sa opravilo — ak ste si text neprepísali.
- V odrážke *NDA za 30 €* bola tiež cena, je z nej *NDA na požiadanie*.
- Pole *Otvorí v cenníku* ponúkalo tri záložky, ktoré v cenníku už
  nie sú. Zostal výber **Cenník** alebo **Kontakt**.

## 1.19.4

- Skrolovanie stránky cez pás už pásom nepohýba. Keď kurzor prešiel
  cez reels, vizuály, weby alebo fotosady, pás si zvislé točenie
  zobral pre seba — stránka zastala a pás odišiel nabok. Teraz sa
  pás hne jedine gestom do strán.
- Kolieskom myši sa pás už neposunie vôbec; na to sú šípky po
  stranách, guličky pod pásom a ťahanie myšou. Na touchpade
  a dotykovom displeji funguje šmyk do strán ako predtým.

## 1.19.3

- Sekcia **Fotky** je posúvací pás ako vizuály a weby, nie mriežka
  dlaždíc. Karta má pomer 4:5 a názov, popis aj štítok ležia na nej;
  klik ju otvorí, ale ťahanie pásu už nie.
- Počet fotiek na karte sa už skloňuje — *1 fotka*, *3 fotky*,
  *10 fotiek*. Predtým to slovo dopĺňalo CSS, ktoré počet nevie
  prečítať, takže tam stálo aj „3 fotiek“.
- Popis na karte sa nad dva riadky oreže, aby dlhý text kartu
  nerozbil.
- Vo vete pod nadpisom sekcie bol preklep „zakázke“.

## 1.19.2

- Ukážky v sekcii **Webdizajn** majú rovnaký tvar ako ukážky vizuálov:
  pomer 4:5 a názov, popis aj tlačidlo položené priamo na karte, nie
  pod ňou. Zvislé karty 9:16 boli dvakrát také vysoké ako široké
  a z pásu sa tým stal stĺp.
- Popis na karte sa nad dva riadky oreže, aby dlhý text kartu
  nerozbil. Celý text má zákazník na webe za tlačidlom.
- Veta pod nadpisom sekcie hovorila „tlačidlom pod ňou"; tlačidlo je
  teraz na karte. Kto si vetu prepísal, tomu zostane jeho.

## 1.19.1

- Ukážky v sekcii **Webdizajn** sú menšie. Pomer 9:16 z nich robil karty
  dvakrát také vysoké ako široké, takže na obrazovku sa zmestili sotva
  dve; teraz sú vidieť všetky štyri naraz.
- Štítok kategórie na ukážke má tmavé pozadie. Ležal na screenshote
  webu, a ten býva svetlý — fialová na fialovej sa naň strácala.

## 1.19.0

- Nová sekcia **Fotky** pod Reels: dlaždice so sadami fotiek od
  klientov. Jedna dlaždica je jedna zákazka, klik otvorí celú sadu
  v prehliadači so šípkami, miniatúrami, klávesnicou a listovaním
  prstom.
- Nový typ obsahu **Fotky — sady klientov**. Fotky sa vyberajú naraz
  v knižnici médií, poradie sa mení potiahnutím miniatúry a krížikom sa
  fotka zo sady vyhodí (z knižnice sa nezmaže).
- Dve ukážkové sady sa doplnia aj na weboch, ktoré tému mali zapnutú
  skôr. Sú to len farebné výplne — nahraďte ich vlastnými fotkami.
- Nadpis sekcie sa mení v Prispôsobiť → Nadpisy sekcií, dá sa tam aj
  vypnúť. Kým nie je založená ani jedna sada, sekcia sa nezobrazí.

## 1.18.0

- Ukážky webov sú listovací pás, nie mriežka — šípky, guličky, ťahanie
  myšou aj prstom, rovnako ako pri videách a vizuáloch. Ťahanie pásu
  už nespustí video ani neotvorí odkaz na web klienta.
- Pri pár kartách na širokej obrazovke, kde nie je čo listovať, sa
  ovládanie skryje a karty sa vycentrujú. Platí pre všetky tri pásy.
- Ukážkové weby sú štyri (kaviareň, fitness, klinika, stavebná firma),
  aby bolo na páse čo listovať.
- Na mobile sa zafarbí lišta prehliadača podľa webu — hore podľa úvodu,
  po odskrolovaní tmavo. Obe farby sa dajú zmeniť v Prispôsobiť →
  1 · Značka a hlavička. Doteraz tam bol čierny pruh.
- Z CSS vypadol duplicitný blok so štýlmi vizuálov. Bol tam dvakrát
  znak po znaku rovnaký, takže úprava jednej kópie by sa tichým
  prepísaním stratila.

## 1.17.0

- Nová sekcia **Webdizajn** na úvodnej stránke, hneď pod vizuálmi.
  Zvislé ukážky 9:16: klik spustí video prejdenia webu, pod ním je
  tlačidlo na živý náhľad. Ukážky sa pridávajú v IDEANET → Webdizajn —
  ukážky; kým tam nič nie je, sekcia sa nezobrazí.
- Dve ukážkové videá sú v téme a doplnia sa aj na weboch, ktoré tému
  mali zapnutú skôr. Odkaz na živý web v nich mieri na vašu domovskú
  stránku — nahraďte ho adresou klienta.
- Nadpis, vetu aj text tlačidla nájdete v Prispôsobiť → IDEANET →
  Nadpisy sekcií; sekciu sa dá tam aj vypnúť.

## 1.16.0

- Z ponuky redizajnu vypadol limit na počet podstránok. Veta v „Čo
  dostanete" aj v „Pre koho ponuka je" sa skrátila a pole „Koľko
  podstránok je v cene" zmizlo aj so zástupným {podstranok}.
- Na weboch, ktoré podstránku už mali, sa obe vety prepíšu samy — ale
  len ak ste ich nemenili. Vlastný text zostáva.
- Počet voľných miest sa na takom webe nastaví na 4 z 10. Ak ste
  s číslom už hýbali, nechá sa tak; na čerstvej inštalácii zostáva 10.

## 1.15.0

- Úvodná obrazovka má farebné pozadie — magenta, fialová a modrá sa
  prelínajú okolo nadpisu a smerom nadol sa strácajú, takže zvyšok webu
  zostáva tmavý. To isté má aj úvod podstránky s ponukou redizajnu.
- Oprava: na podstránkach, kde je v hlavičke len značka a jedno
  tlačidlo, tlačidlo lepilo na logo namiesto toho, aby bolo vpravo.

## 1.14.0

- Stránka 404 je poriadna: okrem nadpisu má hľadanie, odkazy na hlavné
  sekcie (berú sa z horného menu) a kontakt. Doteraz na nej bola len
  jedna veta a tlačidlo na úvod.
- Jej texty sa upravujú v Prispôsobiť → IDEANET → 10 · Stránka 404.
  Ostatné sekcie sa posunuli o jednu — pätička je teraz 11.

## 1.13.0

- Ukážka, ktorá má vyplnený odkaz na web, má pod textom tlačidlo, ktoré
  ten web otvorí v novom okne. Názov tlačidla sa mení pri stránke
  v boxe „Ukážky klientov"; predvolene je to „Pozrieť web".
- Názov ukážky už nie je odkaz — odkazom je to tlačidlo.

## 1.12.0

- Sekcia s ukážkami už neukazuje pôvodný web, len hotový. Volá sa
  „Ukážky klientov" a každá ukážka má jednu snímku namiesto dvojice.
- Typ obsahu sa premenoval na „Redizajn — ukážky klientov" a zostalo mu
  jedno pole na obrázok. Pri existujúcich ukážkach sa snímka hotového
  webu presunie do nového poľa sama, tá pôvodná sa odpojí. V knižnici
  médií zostávajú oba obrázky.
- Nadpis sekcie sa prepíše len vtedy, keď ste ho nemenili. Vlastný text
  zostáva.

## 1.11.0

- Texty podstránky s ponukou redizajnu sa upravujú priamo pri stránke
  v Stránky → Redizajn webov, v boxoch rozdelených po sekciách, nie
  v Prispôsobiť. Sekcie 11 a 11a z Prispôsobiť zmizli.
- Čo ste mali v Prispôsobiť prepísané, sa pri aktualizácii prekopíruje
  k stránke, takže sa nič nestratí.
- Tá jedna stránka sa otvára v klasickom editore — blokový editor dáva
  takéto boxy do zasunutej lišty na spodku obrazovky.
- Prázdne pole znamená predvolený text z témy; pri niektorých poliach
  skryje celú sekciu.

## 1.10.0

- Oprava: podstránka s ponukou redizajnu vznikala len pri úplne prvej
  aktivácii témy. Na weboch, ktoré tému mali zapnutú skôr, sa teda
  nevytvorila nikdy — a keďže nebola, nepribudol ani odkaz v menu.
  Teraz sa stránka, jedna ukážka aj odkazy v menu dorobia pri prvom
  otvorení administrácie po aktualizácii.
- Podstránka sa hľadá podľa šablóny, nie podľa adresy, takže sa dá
  premenovať bez toho, aby sa stratila.
- V IDEANET → Kde čo upraviť pribudol priamy odkaz na úpravu tej
  podstránky.

## 1.9.0

- Podstránka s ponukou redizajnu pribudla do horného menu (ako
  „Redizajn") a do rozbaľovacieho menu na mobile pod tlačidlom Viac
  (ako „Redizajn webov"). V oboch je hneď za cenníkom.
- Na weboch, ktoré tému mali zapnutú skôr, sa odkaz doplní sám pri
  prvom otvorení administrácie. Kto ho tam nechce, vyhodí ho vo
  Vzhľad → Menu a späť sa už nepridá.

## 1.8.0

- V ponuke redizajnu zmizli dlhé pomlčky, vety sú prepísané na bodky,
  čiarky a zátvorky.
- Zo zoznamu „Čo dostanete" vypadol bod o zachovaných pozíciách
  v Google. Otázka o pozíciách zostáva medzi častými otázkami.
- Ukážka pred a po je pri aktivácii len jedna a je na celú šírku, takže
  sa na snímkach dá naozaj niečo porovnať.

## 1.7.0

- Ponuky na jednu stranu („Ponuka pre firmy" a „Ponuka pre agentúry")
  sú preč — cenník aj podmienky sú na úvodnej stránke a dve kópie tých
  istých čísel sa len rozchádzali. Zmizol odkaz na ne pod podmienkami,
  šablóna stránky aj box, v ktorom sa vyberal cenník.
- Stránky, ktoré tú šablónu používali, sa pri prvom otvorení
  administrácie presunú do koša. Ak ich chcete späť, sú v Stránky → Kôš.
- V Prispôsobiť zmizla sekcia „8 · Podmienky — pätka" a štyri polia
  s odkazmi na ponuky v sekcii cenníka. Ostatné sekcie sa prečíslovali,
  redizajn webov je teraz 11 a 11a.
- Z viet pri cenníku a podmienkach vypadlo „Podrobnosti sú v ponuke na
  stiahnutie".

## 1.6.0

- Pribudla podstránka **Ponuka redizajnu webov** — akčná ponuka na
  redizajn prezentačného webu s cenou, termínom, počtom voľných miest,
  ukážkami pred/po, častými otázkami a formulárom. Pri aktivácii sa
  stránka založí sama a odkaz na ňu pribudne do pätičky.
- Nový typ obsahu **Redizajn — ukážky**: dvojica obrázkov pred a po
  s jednou vetou o výsledku.
- Cena, termín a počty na tej podstránke sú uložené raz a do textov sa
  dopĺňajú cez {cena}, {cena_pred}, {termin}, {miest}, {volnych},
  {podstranok} a {dni}, takže sa úvod a cenník nemajú ako rozísť.
- Vo výbere „o čo máte záujem" pribudla voľba pre redizajn webu
  a na podstránke je prednastavená.
- Formulár je teraz samostatná časť šablóny, používa ho úvodná stránka
  aj nová podstránka.

## 1.5.0

- Riadok nad nadpisom v úvode znie „Som videotvorca, grafik a content
  creator · BA · ZA · Brno".

## 1.4.0

- Nadpis sekcie s podmienkami je „Férové podmienky".
- V kontakte vypadol sľub „Odpisujem do 24 hodín" a pribudla možnosť
  ozvať sa na Instagrame (@petermiskus). Prezývka pri kontakte aj ikona
  Instagramu vedú na ten profil; TikTok, YouTube a Facebook sú stále
  zástupné.

## 1.3.0

- Príplatok za dodanie v deň natáčania je 30 % namiesto 50 %. Zmenené
  všade, kde sa spomínal — v kalkulačke, v podmienkach aj v príklade
  (z 390 € je tak 507 €, nie 585 €).

## 1.2.0

**Kalkulačka**

- Pod sumou je „konečná cena" namiesto „jednorazovo, bez DPH".
- RAW materiál z natáčania stojí 20 € namiesto 80 €.
- Z doplnkov vypadli grafika na event, vizuály pre siete a správa
  sociálnych sietí. Zostali same-day dodanie a RAW materiál.
- Veta nad kalkulačkou hovorila o cenách bez DPH, čo si s „konečnou
  cenou" odporovalo — teraz hovorí, že sa k cene nič nepripočítava.

## 1.1.0

Prvé číslované vydanie. Verzia 1.0.0 bola rozpracovaná a nosila to isté
číslo cez viacero vydaní, preto sa nedalo rozlíšiť, čo je novšie. Od
tohto vydania sa číslo mení pri každej zmene.

**Úvodná obrazovka**

- Do telefónu sa dá nahrať vertikálne video (MP4, voliteľne WebM, prvý
  obrázok). Prehráva sa samo a stlmene; pri vypnutých animáciách stojí
  na prvom obrázku. Bez nahratého videa zostáva pôvodná animovaná
  obrazovka.
- Telefón sa videu prispôsobí: video sedí hore v pomere 9:16, celé
  a neorezané, dole zostane voľný pás s popisom.
- Na mobile (do 860 px) sa pravý blok úvodu nezobrazuje, nadpis je tak
  hneď v prvej obrazovke.

**Portfólio**

- Dĺžka videa na karte sa číta zo súboru, nevypĺňa sa ručne. Počas
  prehrávania odpočítava zostávajúci čas.
- Klik na kartu, ktorá nie je v strede, video spustil a presun pásu ho
  hneď zase vypol. Opravené.
- Na dotyku sa ťuknutie vyhodnocuje priamo z dotykových udalostí.
  Prehliadač pri ťuknutí s posunom prsta na vodorovnom páse klik vôbec
  nepošle, takže prehrávanie na telefóne nefungovalo.
- Rozbalenie na celú výšku je samá ikona pri pravom okraji karty.
- Keď sa video nedá prehrať, karta to napíše a poradí formát. Predtým
  tvrdila, že video treba doplniť, hoci tam bolo.
- Typ súboru sa určuje z prípony, nie z poľa, do ktorého sa vložil.
- Adresy súborov na vlastnej doméne sa zrovnajú so schémou webu, aby ich
  prehliadač na https stránke nezablokoval.

**Cenník**

- Sekcia Férové ceny obsahuje kalkulačku namiesto balíkov. Balíky
  zostávajú v administrácii — plnia výber vo formulári aj ponuku na
  jednu stranu.
- Kalkulačka prestala byť samostatná sekcia; kotva `#kalkulacka`
  zostala. V menu tým zanikla zdvojená položka.

**Úpravy obsahu**

- V náhľade v Prispôsobiť je pri každom texte ceruzka, ktorá otvorí
  práve to pole. 41 miest.
- Rozcestník v administrácii vypíše všetky sekcie aj typy obsahu
  s priamym odkazom; Kontakt a Formulár sú aj v ľavom stĺpci.
- Skratky v hornej lište na webe — Reels, Vizuály, Balíky, Menu, Dopyty.

**Vzhľad**

- Odbory v sekcii Pre koho sú bez emoji.
- Karty sa pri prejdení myšou neprefarbujú po okraji, len nadvihnú
  a rozsvietia.
- Sekcia s vizuálmi má prehodený nadpis a riadok nad ním.
- Menší odstup medzi sekciami.

**Aktualizácie**

- Téma sa aktualizuje priamo vo WordPresse z vydaní v repozitári
  (hlavička `Update URI`). Nové vydanie sa ukáže vo Vzhľad → Témy.

## 1.0.0

Prvá podoba témy: celý obsah, menu, videá, obrázky, ceny aj formulár sa
upravujú vo WordPresse, bez zásahu do kódu a bez ďalších pluginov.
