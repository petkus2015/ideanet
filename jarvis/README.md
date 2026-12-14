# J.A.R.V.I.S. — hlasový asistent

Osobný asistent, ktorý beží **na vašom počítači**, počúva na „**Hey Jarvis**“,
**reaguje iba na váš hlas**, rozmýšľa cez **Claude** a ovláda **Home Assistant** aj **počítač**.

```
mikrofón → „Hey Jarvis“ (openWakeWord) → nahratie vety
        → overenie hlasu (ECAPA odtlačok)  ✗ cudzí hlas → odmietne
        → prepis reči (Whisper, slovenčina)
        → Claude (claude-opus-5-5) + nástroje: Home Assistant · PC · web
        → odpoveď nahlas (sk-SK hlas), veta po vete
```

## Čo vie

| Oblasť | Príklady |
|---|---|
| Domácnosť (Home Assistant) | „zhasni v obývačke“, „nastav kúrenie na 21“, „sú zamknuté dvere?“, „spusti scénu kino“ |
| Počítač | „otvor Spotify“, „pusti ďalšiu skladbu“, „čo mám na obrazovke?“, „koľko mám miesta na disku?“, „zamkni počítač“, „čo je v Stiahnutých?“ |
| Terminál | ľubovoľná úloha cez PowerShell/bash — **každý príkaz potvrdíte hlasom** |
| Web | počasie, správy, ceny, otváracie hodiny |
| Rozhovor | po odpovedi ~6 s počúva ďalšiu otázku bez „Hey Jarvis“; „ďakujem“ ukončí |

## Aplikácia pre Mac (Jarvis.app)

Hotová aplikácia pre Mac s Apple Silicon (M1 a novší), macOS 12 a novší. Python netreba.

1. **Stiahnutie:** GitHub → Actions → „Jarvis – aplikácia pre Mac“ → posledný úspešný beh →
   Artifacts → **Jarvis-mac** (zip s `Jarvis.dmg`).
2. Otvorte `Jarvis.dmg` a pretiahnite **Jarvis** do **Aplikácie**.
3. **Prvé spustenie:** aplikácia nie je podpísaná Apple Developer účtom, preto ju prvýkrát otvorte
   **pravým klikom → Otvoriť → Otvoriť**. (Alebo v Termináli: `xattr -dr com.apple.quarantine /Applications/Jarvis.app`.)
4. Jarvis otvorí **Nastavenia**: zadajte API kľúč ku Claude (uloží sa do **Kľúčenky**), meno
   a voliteľne Home Assistant. Potom **Nahrať hlas** – prečítate 6 viet a Jarvis sa reštartuje.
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

**Prístup ku Claude** — prihláste sa `ant auth login` (Claude Console, bez kopírovania kľúča),
alebo nastavte premennú `ANTHROPIC_API_KEY` s kľúčom z platform.claude.com.

**Home Assistant** — v HA: *Profil → Bezpečnosť → Long-lived access tokens → Vytvoriť*.
Token a adresu dajte do `config.toml` (sekcia `[home_assistant]`) alebo do premenných `HA_TOKEN` a `HA_URL`.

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
- **Dashboardy po stranách** sa vysunú podľa toho, na čom práve pracuje:

  | Úloha | Vľavo | Vpravo |
  |---|---|---|
  | Domácnosť (`ha_*`) | zariadenia, ktorých sa úloha týka; zmenené sú zvýraznené | kroky (✓ hotovo, • prebieha, ✕ chyba) |
  | Počítač (`pc_*`) | živé hodnoty: procesor, pamäť, disk, batéria | kroky + procesy s najväčšou pamäťou |
  | Web | nájdené zdroje | vyhľadávané dopyty |

- **Titulky pod okom:** vaša veta, čo Jarvis práve robí a jeho odpoveď.
- **Dole** je pole na písaný príkaz a tlačidlo mikrofónu (hovoríte bez „Hey Jarvis“).
- **Potvrdenie** nebezpečnej akcie sa zobrazí ako karta nad poľom. S mikrofónom ju potvrdzujete
  **hlasom** (overeným); v režime `--no-voice` tlačidlami Áno / Nie (bez odpovede do 2 minút = nie).
- Úzke okno (pod 900 px) sa prepne na mobilné rozloženie: oko hore, dashboardy ako posuvné karty.
- Ak sa hlas nepodarí spustiť (chýba odtlačok, knižnica alebo mikrofón), okno to napíše
  a pokračuje bez mikrofónu.

V Linuxe potrebuje pywebview GTK alebo Qt: `pip install "pywebview[qt]"`.

## Hlas v štýle AI komorníka

Predvolene Jarvis hovorí hlbším, pokojnejším hlasom so zvukovým efektom `jarvis`
(jemný digitálny lesk a ozvena miestnosti) a správa sa ako zdvorilý britský AI komorník.

```bash
python jarvis.py voice-test               # ukážka s efektom a bez neho
python jarvis.py voice-test "Ako si želáte, pane."
python jarvis.py voices                   # slovenské, britské a viacjazyčné hlasy
```

Ladenie: hlbší hlas `tts_pitch = "-10Hz"`, výraznejší efekt `tts_effect = "jarvis_strong"`.
Britský prízvuk dostanete s viacjazyčným hlasom (`… Multilingual …` zo zoznamu `voices`), ktorý
hovorí po slovensky s prízvukom, alebo s `en-GB-RyanNeural` a `user.language = "en"` (celé po anglicky).

Hlas konkrétneho herca Jarvis neklonuje; ide o vlastný štylizovaný hlas.

## Nastavenia (`config.toml`)

| Nastavenie | Význam |
|---|---|
| `claude.effort` | `low` najrýchlejšie odpovede; `medium`/`high` pre zložitejšie úlohy |
| `voice.stt_model` | `small` na CPU; s grafickou kartou NVIDIA `large-v3` + `stt_device = "cuda"` = výrazne lepšia slovenčina |
| `voice.tts_voice` | `sk-SK-LukasNeural` (muž) / `sk-SK-ViktoriaNeural` (žena); bez internetu sa použije hlas systému |
| `voice.tts_pitch`, `tts_rate` | výška a tempo hlasu, napr. `-7Hz`, `-4%` |
| `voice.tts_effect` | `jarvis` (AI komorník: digitálny lesk + ozvena miestnosti), `jarvis_strong`, `none` |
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
- Vaše vety a výsledky nástrojov (vrátane snímky obrazovky, ak o ňu požiadate) sa posielajú do Claude API.

## Súbory

```
jarvis.py      spúšťač a režimy (gui / voice / ptt / text / enroll / check)
gui.py         okno: spája Jarvisa s ui/, hlasová slučka, živé meranie PC
dashboard.py   stav okna: čo Jarvis robí a čo ukázať v dashboardoch
ui/            vzhľad okna (index.html, style.css, app.js, orb.js – oko)
paths.py       kde sú nastavenia (zdrojáky vs. Jarvis.app)
keychain.py    API kľúč a token v Kľúčenke macOS
mac/           zostavenie Jarvis.app (PyInstaller), ikona, oprávnenia
brain.py       konverzácia s Claude, streamovanie viet, slučka nástrojov
tools_ha.py    nástroje Home Assistant (hľadanie entít, stav, služby, Assist)
tools_pc.py    nástroje počítača (aplikácie, médiá, súbory, snímka, napájanie, terminál)
toolkit.py     register nástrojov + kontrola vstupov
audio.py       mikrofón, budiace slovo, nahratie výpovede
voice.py       Whisper (reč→text), hlasový odtlačok, hlasový výstup
voice_fx.py    zvukový efekt „jarvis“
config.py      načítanie config.toml
```
