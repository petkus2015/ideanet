# J.A.R.V.I.S. — hlasový asistent

Osobný asistent, ktorý beží **na vašom počítači**, počúva na „**Hey Jarvis**“,
**reaguje iba na váš hlas**, rozmýšľa cez **Claude** a ovláda **Home Assistant** aj **počítač**.

```
mikrofón → „Hey Jarvis“ (openWakeWord) → nahratie vety
        → overenie hlasu (ECAPA odtlačok)  ✗ cudzí hlas → odmietne
        → prepis reči (Whisper, slovenčina)
        → Claude Code s vaším predplatným (bez plateného API) + nástroje: Home Assistant · PC · web
        → odpoveď nahlas (sk-SK hlas, čísla v správnom páde), veta po vete
```

## Čo vie

| Oblasť | Príklady |
|---|---|
| Domácnosť (Home Assistant) | „zhasni v obývačke“, „svetlá v spálni na 30 % a teplú bielu“, „nastav kúrenie na 21“, „sú zamknuté dvere?“, „spusti scénu kino“ |
| TV a hudba | „zapni televízor a pusti Netflix“, „hlasitosť na 20“, „prepni na HDMI 2“, „stlm reproduktor v kuchyni“ |
| Projekty | „v projekte web oprav prihlasovanie a spusti testy“ (úpravy a príkazy potvrdzujete) |
| Vaše služby | čo máte pripojené v Claude Code: Gmail, Kalendár, Drive, GitHub… |
| Počítač | „otvor Spotify“, „pusti ďalšiu skladbu“, „čo mám na obrazovke?“, „koľko mám miesta na disku?“, „zamkni počítač“, „čo je v Stiahnutých?“ |
| Terminál | ľubovoľná úloha cez PowerShell/bash — **každý príkaz potvrdíte hlasom** |
| Web | počasie, správy, ceny, otváracie hodiny |
| Rozhovor | po odpovedi ~6 s počúva ďalšiu otázku bez „Hey Jarvis“; „ďakujem“ ukončí |

## Claude bez plateného API

Jarvis je nadstavba nad **Claude Code**, ktorý máte nainštalovaný a prihlásený vaším predplatným
Claude (Pro alebo Max). API kľúč netreba.

```bash
curl -fsSL https://claude.ai/install.sh | bash   # inštalácia Claude Code (raz)
claude                                           # prihlásenie vaším účtom Claude, potom /exit
```

Jarvis potom každú otázku pošle do `claude -p` a rozhovor pokračuje (`--resume`). Claude smie:
**vyhľadávať a čítať web** (WebSearch, WebFetch), používať **nástroje Jarvisa** (domácnosť, počítač),
ktoré mu Jarvis sprístupní cez lokálny MCP server (len `127.0.0.1`, náhodný token), a **pracovať na
projektoch** vlastnými nástrojmi Claude Code.

### Vaše služby z Claude Code

Jarvis načíta aj služby, ktoré máte v Claude Code (konektory claude.ai ako Gmail, Kalendár, Drive,
a MCP servery, napr. GitHub). „Jarvis, čo mám zajtra v kalendári?“ – použitie služby Jarvis nechá
potvrdiť („Mám použiť Kalendár: list events?“); časté čítacie nástroje si môžete povoliť natrvalo
v nastaveniach Claude Code (`permissions.allow`). Vypnete v Nastaveniach (`claude.user_mcp = false`).

### Práca na projektoch

„Jarvis, v projekte web oprav prihlasovanie a spusti testy.“ Claude pracuje v priečinku projektov
(Nastavenia → *Priečinok projektov*, `claude.work_dir`): hľadá v kóde, číta súbory, upravuje ich
a spúšťa príkazy – rovnako ako v Claude Code. Načíta aj nastavenia projektu (`CLAUDE.md`, `.claude/`).

- **Čítanie a hľadanie** (Read, Glob, Grep) ide bez pýtania; jednoduché čítacie príkazy (`ls`, `cat`…)
  Claude Code púšťa sám ako bezpečné.
- **Úprava súboru** (Edit, Write): Jarvis sa opýta „Mám upraviť súbor login.py?“ – hlasom (odpoveď
  musí prísť od vás) alebo tlačidlami v okne. Vypnete v Nastaveniach (*Pýtať sa pred každou úpravou súboru*).
- **Príkaz v termináli** (Bash): pýta sa vždy, napr. „Mám spustiť príkaz: spustím testy?“
- Keď poviete „nie“, Claude zmenu neurobí a povie, čo by bolo treba urobiť.
- Ľavý panel **Projekt** ukazuje súbory, ktoré Claude číta a mení; pravý panel jednotlivé kroky.
- Odpoveď je hovorená: kód nečíta nahlas, povie čo zmenil a či testy prešli. Úloha môže trvať najviac
  `claude.task_minutes` (30 min).
Jarvis Claude Code nájde aj pri spustení z Finderu (`~/.local/bin`, Homebrew, `~/.claude/local`);
inak nastavte `claude.claude_path`. Platené API ostáva ako záloha: `claude.backend = "api"` a kľúč v Nastaveniach.

## Aplikácia pre Mac (Jarvis.app)

Hotová aplikácia pre Mac s Apple Silicon (M1 a novší), **macOS 13 Ventura** a novší. Python netreba.
Zostavenie kontroluje každý binárny súbor v aplikácii, či beží na macOS 13 (`mac/ventura.py`).

1. **Stiahnutie:** GitHub → Actions → „Jarvis – aplikácia pre Mac“ → posledný úspešný beh →
   Artifacts → **Jarvis-mac** (zip s `Jarvis.dmg`).
2. Otvorte `Jarvis.dmg` a pretiahnite **Jarvis** do **Aplikácie**.
3. **Prvé spustenie:** aplikácia nie je podpísaná Apple Developer účtom, preto ju prvýkrát otvorte
   **pravým klikom → Otvoriť → Otvoriť**. (Alebo v Termináli: `xattr -dr com.apple.quarantine /Applications/Jarvis.app`.)
4. Nainštalujte a prihláste **Claude Code** (pozri vyššie). V **Nastaveniach** Jarvisa zadajte meno,
   vyberte hlas a voliteľne Home Assistant. Potom **Nahrať hlas** – prečítate 6 viet a Jarvis sa reštartuje.
5. macOS sa spýta na **mikrofón** – povoľte. Pri prvom použití sa môže pýtať aj na
   **lokálnu sieť** (Home Assistant), **snímku obrazovky** a **ovládanie aplikácií** – povoľte podľa potreby
   (Nastavenia systému → Súkromie a bezpečnosť).

Prvé spustenie stiahne rozpoznávanie reči (Whisper) a model hlasu – chvíľu to trvá.
Nastavenia a hlasový odtlačok sú v `~/Library/Application Support/Jarvis/`, záznam
v `~/Library/Logs/Jarvis.log` (aplikácia Konzola).

**Zostavenie na vlastnom Macu:** `cd jarvis && ./mac/build.sh` (potrebuje `python3.12`, napr. z Homebrew)
→ `jarvis/build/Jarvis.dmg`. Mac s procesorom Intel nie je podporovaný v zbalenej podobe
(PyTorch preň už nevydáva nové verzie) – spustite Jarvisa zo zdrojákov podľa návodu nižšie.

## Inštalácia zo zdrojákov (Windows, macOS, Linux)

Potrebujete **Python 3.11 alebo 3.12**, mikrofón a reproduktory.

```bash
cd jarvis
python -m venv .venv
.venv\Scripts\activate            # Windows  (macOS/Linux: source .venv/bin/activate)
pip install -r requirements.txt
copy config.example.toml config.toml   # macOS/Linux: cp
```

**Prístup ku Claude** — nainštalujte a prihláste Claude Code (pozri *Claude bez plateného API*).
Alternatíva s plateným API: `claude.backend = "api"` a premenná `ANTHROPIC_API_KEY`.

**Home Assistant** — najjednoduchšie v okne: Nastavenia → Home Assistant → **Nájsť v sieti** (nájde
`homeassistant.local` alebo prehľadá vašu domácu sieť na porte 8123) → **Vytvoriť token v Home Assistant**
(otvorí *Profil → Bezpečnosť*, dole *Dlhodobé prístupové tokeny → Vytvoriť*) → token vložte → **Vyskúšať**
(ukáže počet svetiel, TV a miestností). Ručne: `config.toml` (sekcia `[home_assistant]`) alebo premenné `HA_TOKEN`, `HA_URL`.

Jarvis pozná **miestnosti** (oblasti z Home Assistant), takže „zhasni v obývačke“ zhasne všetky svetlá
v obývačke. Ovláda všetko, čo má Home Assistant: svetlá (jas, farba, teplota bielej), TV a reproduktory
(zapnúť, hlasitosť, vstup HDMI, aplikácia Netflix/YouTube), kúrenie, rolety, zásuvky, vysávač, scény
a skripty. Zámky, alarm, rolety a brána sa vždy pýtajú na potvrdenie.

Overenie, že je všetko pripojené:

```bash
python jarvis.py check
```

## Hlasový odtlačok (aby poslúchal iba vás)

```bash
python jarvis.py enroll
```

Prečítate 6 viet. Jarvis uloží odtlačok do `voiceprint.npy` a navrhne prah (`threshold`) —
zapíšte ho do `config.toml`. Pri každom príkaze sa vypíše zhoda, napr. `zhoda 0.71 (prah 0.45) → vy`.

- Ak vás občas neuzná → prah znížte o 0,05.
- Ak poslúchne aj niekoho iného → prah zvýšte, alebo `enroll` zopakujte v tichšom prostredí.

## Spustenie

```bash
python jarvis.py          # okno Jarvisa + hlas: „Hey Jarvis, zapni svetlo v kuchyni“
python jarvis.py gui --no-voice   # okno bez mikrofónu (príkazy píšete do okna)
python jarvis.py voice    # hlasový režim iba v termináli, bez okna
python jarvis.py ptt      # hovoríte po stlačení Enter (bez budiaceho slova)
python jarvis.py text     # písaný chat v termináli (bez mikrofónu, na skúšanie)
python jarvis.py --mute   # bez hlasového výstupu
python jarvis.py voice-test   # vypočuť si hlas
```

Prvé spustenie stiahne modely (Whisper, budiace slovo, hlasový odtlačok) — chvíľu to trvá.

**Automatické spustenie po štarte Windows:** vytvorte skratku na
`.venv\Scripts\pythonw.exe jarvis.py` (pole *Spustiť v*: priečinok `jarvis`) a vložte ju do
`shell:startup` (Win+R).

## Okno

`python jarvis.py` otvorí okno (pywebview, vo Windows cez vstavaný Edge WebView2):

![Okno Jarvisa počas práce na domácnosti](docs/okno.png)

- **Oko v strede.** V pokoji je to modrý kruh J.A.R.V.I.S.; modrý zostáva aj keď počúva.
  Keď premýšľa, pracuje alebo hovorí, plynulo sa zmení na oranžovú 3D guľu.
  **Oko kmitá podľa skutočného hlasu:** keď Jarvis hovorí, guľa pulzuje so slabikami jeho reči
  (obálka hlasitosti sa pošle do okna spolu so zvukom); keď počúva vás, modrý HUD zjasnie
  a zväčší sa podľa hlasitosti mikrofónu. Pásik pod okom sa hýbe rovnako.
- **Dashboardy po stranách** sa vysunú podľa toho, na čom práve pracuje:

  | Úloha | Vľavo | Vpravo |
  |---|---|---|
  | Domácnosť (`ha_*`) | zariadenia, ktorých sa úloha týka; zmenené sú zvýraznené | kroky (✓ hotovo, • prebieha, ✕ chyba) |
  | Počítač (`pc_*`) | živé hodnoty: procesor, pamäť, disk, batéria | kroky + procesy s najväčšou pamäťou |
  | Web | nájdené zdroje | vyhľadávané dopyty |

- **Pod okom:** vaša veta a čo Jarvis práve robí. Odpoveď predvolene **len zaznie**; text odpovede
  zapnete ikonou **CC** vpravo hore (nastavenie sa zapamätá). Bez hlasového výstupu a pri chybe sa text ukáže vždy.
- **Dole** je pole na písaný príkaz a tlačidlo mikrofónu (hovoríte bez „Hey Jarvis“).
- **Potvrdenie** nebezpečnej akcie sa zobrazí ako karta nad poľom. S mikrofónom ju potvrdzujete
  **hlasom** (overeným); v režime `--no-voice` tlačidlami Áno / Nie (bez odpovede do 2 minút = nie).
- Úzke okno (pod 900 px) sa prepne na mobilné rozloženie: oko hore, dashboardy ako posuvné karty.
- Ak sa hlas nepodarí spustiť (chýba odtlačok, knižnica alebo mikrofón), okno to napíše
  a pokračuje bez mikrofónu.

V Linuxe potrebuje pywebview GTK alebo Qt: `pip install "pywebview[qt]"`.

## Hlas

Predvolene Jarvis hovorí **prirodzeným slovenským hlasom** bez robotických efektov.
V **Nastaveniach → Hlas Jarvisa** vyberiete a tlačidlom **Vypočuť** si vypočujete:

| Hlas (`voice.preset`) | Popis |
|---|---|
| `lukas` | Lukáš – prirodzený (predvolený) |
| `lukas_calm` | Lukáš – pokojnejší, mierne hlbší |
| `lukas_warm` | Lukáš – teplý, s jemnou akustikou miestnosti |
| `viktoria` | Viktória – prirodzený ženský hlas |

Vlastné nastavenie: `preset = ""` a `tts_voice`, `tts_rate`, `tts_pitch`, `tts_effect` v `config.toml`.

**Slovenčina nahlas:** čísla, jednotky a časy sa pred vyslovením prepíšu slovami v správnom tvare
(`slovak.py`): „jeden stupeň / dva stupne / päť stupňov“, „dve celé päť stupňa“, „dve percentá“,
„o 7:30“ → „o siedmej tridsať“. Claude má navyše pokyn písať číslovky v správnom páde.

```bash
python jarvis.py voice-test               # ukážka zvoleného hlasu
python jarvis.py voices                   # všetky dostupné hlasy
```

## Nastavenia (`config.toml`)

| Nastavenie | Význam |
|---|---|
| `claude.backend` | `auto` (Claude Code s predplatným, ak je nainštalovaný), `claude_code`, `api` (platený kľúč) |
| `claude.cli_model` | model pre Claude Code; prázdne = váš predvolený |
| `claude.code_tools` | `true` = Claude pracuje so súbormi, kódom a terminálom (s potvrdzovaním) |
| `claude.work_dir` | priečinok projektov (predvolene domovský) |
| `claude.confirm_edits` | `true` = pýta sa pred každou úpravou súboru; príkazy sa pýtajú vždy |
| `claude.effort` | len pre `api`: `low` najrýchlejšie; `medium`/`high` pre zložitejšie úlohy |
| `ui.subtitles` | `false` = odpoveď len hlasom; `true` = aj text v okne (ikona CC) |
| `voice.stt_model` | `small` na CPU; s grafickou kartou NVIDIA `large-v3` + `stt_device = "cuda"` = výrazne lepšia slovenčina |
| `voice.preset` | `lukas`, `lukas_calm`, `lukas_warm`, `viktoria`; `""` = vlastné `tts_*` |
| `voice.tts_voice` | pri vlastnom: `sk-SK-LukasNeural` / `sk-SK-ViktoriaNeural`; bez internetu hlas systému |
| `voice.tts_pitch`, `tts_rate`, `tts_effect` | pri vlastnom: výška, tempo, efekt (`none`, `room`, `jarvis`) |
| `voice.wake_word` | vstavané `hey_jarvis` alebo cesta k vlastnému `.onnx` (napr. natrénované len „Jarvis“) |
| `voice.input_device` | číslo mikrofónu zo zoznamu `python -m sounddevice` |
| `home_assistant.confirm_domains` | domény, ktoré pred akciou vyžadujú hlasové „áno“ (zámky, alarm, brána…) |
| `pc.allow_commands` / `confirm_commands` | povoliť terminál / vyžadovať potvrdenie každého príkazu |
| `pc.allowed_paths` | priečinky, ktoré smie Jarvis čítať (predvolene domovský) |

## Bezpečnosť — prečítajte si

- Jarvis má **skutočný prístup k počítaču a domácnosti**. Preto: príkazy v termináli, vypnutie/reštart PC,
  zámky a alarm sa vždy pýtajú na potvrdenie, a potvrdiť ich musí **váš** hlas.
- Hlasový odtlačok je **pohodlnosť, nie trezor** — nahrávka vášho hlasu ho môže oklamať.
  Nedávajte Jarvisovi kontrolu nad vecami, ktoré by nemal ovládať nikto cudzí (napr. odomknutie
  vchodových dverí bez potvrdenia).
- `config.toml` a `voiceprint.npy` sú v `.gitignore` — necommitujte ich.
- Vaše vety a výsledky nástrojov (vrátane snímky obrazovky, ak o ňu požiadate) sa posielajú do Claude
  (cez Claude Code vo vašom účte, alebo cez API).

## Súbory

```
jarvis.py      spúšťač a režimy (gui / voice / ptt / text / enroll / check)
gui.py         okno: spája Jarvisa s ui/, hlasová slučka, živé meranie PC
dashboard.py   stav okna: čo Jarvis robí a čo ukázať v dashboardoch
ui/            vzhľad okna (index.html, style.css, app.js, orb.js – oko)
paths.py       kde sú nastavenia (zdrojáky vs. Jarvis.app)
keychain.py    API kľúč a token v Kľúčenke macOS
mac/           zostavenie Jarvis.app (PyInstaller), ikona, oprávnenia
brain_cli.py   Claude cez Claude Code (predplatné): claude -p, streamovanie viet, web
mcp_server.py  nástroje Jarvisa pre Claude Code (lokálny MCP server)
brain.py       Claude cez platené API, streamovanie viet, slučka nástrojov
slovak.py      čísla, jednotky a časy slovami v správnom tvare
tools_ha.py    nástroje Home Assistant (hľadanie entít, stav, služby, Assist)
tools_pc.py    nástroje počítača (aplikácie, médiá, súbory, snímka, napájanie, terminál)
toolkit.py     register nástrojov + kontrola vstupov
audio.py       mikrofón, budiace slovo, nahratie výpovede
voice.py       Whisper (reč→text), hlasový odtlačok, hlasový výstup
voice_fx.py    zvukové efekty hlasu (room, jarvis)
config.py      načítanie config.toml
```
