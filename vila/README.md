# Vila IDEART — prechádzka nehnuteľnosťou riadená skrolovaním

Ukážkový web pre luxusnú nehnuteľnosť. Bez build kroku, čisté HTML, CSS a JavaScript.

```bash
python3 -m http.server 8000   # z koreňa repozitára
# otvorte http://localhost:8000/vila/
```

## Čo stránka robí

| Časť | Ako funguje |
|---|---|
| **Úvod** | Tri vrstvy: pozadie → obrovský nápis → dom (PNG/WebP s priehľadnosťou). Dom zakrýva časť nápisu, pod ním je odraz na hladine. Pri skrolovaní sa vrstvy posúvajú rôznou rýchlosťou. |
| **Prechádzka** | Sekvencia snímok v `media/walk/` sa kreslí do `<canvas>`. Skrolovanie určí cieľovú snímku a obraz ju dobieha so zotrvačnosťou, takže po zastavení skrolovania sa „video“ plynulo dobrzdí (asi 1 s). Susedné snímky sa prelínajú, pohyb je plynulý aj medzi nimi. |
| **Menu** | Pevná horná lišta, na mobile celoobrazovkové menu (Esc ho zavrie). Bočná lišta v prechádzke skočí na zvolenú miestnosť. |
| **Analýza** | Šikmé panely, animované čísla, axonometria, pôdorys a pohľad so slnkom. Výkresy sa generujú v `app.js` z rozmerov domu. |

Pri zapnutom „obmedziť pohyb“ v systéme sa vypne paralaxa aj zotrvačnosť.

## Výmena zástupných vizuálov

Fotky a video prechádzky sú vygenerované cez Higgsfield (GPT Image 2.6 a Seedance 2.5).
Pôvodné zástupné snímky z 3D modelu sa dajú znova vyrenderovať cez `tools/scene.html`.

**Vlastné video prechádzky** (dron, gimbal, AI video):

```bash
vila/tools/video-na-snimky.sh moje-video.mp4 180
```

Potom v `app.js` nastavte `WALK.count` na počet snímok a upravte `WALK.chapters`
(`at` = kde v prechádzke kapitola začína, 0 až 1). `WALK.glide` mení dĺžku dobehu.

**Úvod:** `media/hero-bg.webp` (pozadie bez domu) a `media/hero-house.webp`
(dom s priehľadným pozadím, rovnaký výrez). Dom sa dá vystrihnúť z fotky
ľubovoľným nástrojom na odstránenie pozadia.

**Kontakt:** e-mail v tlačidle obhliadky je v `index.html` (`obhliadka@example.com`).

## Prerenderovanie zástupných snímok

```bash
cd vila/tools && npm i three@0.170.0
python3 -m http.server 8765 &
node render.js frames ../media/walk 180 1280 720
node render.js layers out 1 1920 1080   # vrstvy úvodu, potom orezať na 1920×900
```
