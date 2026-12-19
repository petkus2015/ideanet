/* Sťahovač · preklady rozhrania
   Jazyk sa vyberie podľa nastavenia prehliadača (navigator.languages): sk, cs, en, de, pl, hu.
   Iný jazyk → angličtina. Hlášky zo servera (PHP aj Python) sú po slovensky a prekladajú sa tu
   podľa presného textu (SRV_KEYS), takže server netreba meniť. */
(() => {
  'use strict';

  const L = {
    sk: {
      title: 'Sťahovač videí · ORBITA', svcT: 'Titulky', svcK: 'Konvertor', svcS: 'Sťahovač', services: 'Služby', soon: 'čoskoro',
      eyebrow: 'Služba 03 · videá', h1Mob: 'Videá v pôvodnej kvalite',
      leadDesk: 'Videá v pôvodnej kvalite. Vložte odkaz a nájdeme dostupné verzie.', leadMob: 'Vložte odkaz zo sociálnej siete.',
      urlLabel: 'Odkaz na video', clearUrl: 'Vymazať odkaz', supported: 'Podporované:', paste: 'Vložiť', find: 'Nájsť video',
      loadingAria: 'Načítavam video', chooseQuality: 'Vyberte kvalitu', qualityAria: 'Kvalita', preparing: 'Pripravujem…',
      download: 'Stiahnuť', cancel: 'Zrušiť',
      s1t: 'Vložte odkaz', s1d: 'Z aplikácie cez Zdieľať → Kopírovať odkaz.',
      s2t: 'Vyberte kvalitu', s2d: 'Ponúkneme všetky dostupné rozlíšenia aj zvuk.',
      s3t: 'Stiahnite', s3d: 'Súbor ide priamo do vášho zariadenia.',
      recent: 'Nedávne', clearHistory: 'Vymazať',
      legal: 'Sťahujte len videá, ku ktorým máte práva, alebo na osobné použitie v súlade s podmienkami platformy. Chránené automatickým overením proti robotom, bez captchy.',
      serverDown: 'Server je nedostupný. Skúste to znova.', verifyFail: 'Overenie proti robotom sa nepodarilo. Obnovte stránku a skúste to znova.',
      clipEmpty: 'Schránka je prázdna', clipHint: 'Podržte prst v poli a zvoľte Vložiť',
      dims: 'Originál: {w} × {h}', portrait: ' (na výšku)', best: 'Najlepšia',
      downloading: 'Sťahujem…', queued: 'V poradí…', dlVideo: 'Sťahujem video…', dlTrack: 'Sťahujem zvukovú stopu…', dlAudio: 'Sťahujem zvuk…',
      of: '{a} z {b}', left: 'zostáva {t}', merging: 'Spájam obraz a zvuk…', mergingSub: 'bez prekódovania, kvalita zostáva pôvodná',
      failed: 'Sťahovanie zlyhalo.', done: 'Hotovo', savingVideo: 'Video sa ukladá do zariadenia', saveAgain: 'Uložiť znova',
      toMp3: 'Prevádzam do MP3…', toWav: 'Prevádzam do WAV…', inBrowser: 'prevod beží v prehliadači', savingAudio: 'Zvuk sa ukladá do zariadenia',
      h264Title: 'Previesť na H.264', h264Sub: 'Prehrá každý telefón, počítač aj strihový program. Prevod chvíľu trvá.', toH264: 'Prevádzam na H.264…', toH264Sub: 'aby video prehralo každé zariadenie',
      audioDlFail: 'Zvuk sa nepodarilo stiahnuť zo servera. Skúste to znova.', audioConvFail: 'Tento prehliadač nevie zvuk previesť. Skúste Chrome, Safari alebo Firefox.',
      cancelled: 'Sťahovanie zrušené',
      tooMany: 'Príliš veľa požiadaviek. Skúste to o {n} min.', needYtdlp: 'Pre {x} treba na serveri nainštalovať yt-dlp. Otvorte setup.php.',
      hostNo: 'Tento webhosting nedovoľuje sťahovanie z platformy {x} (zakazuje spúšťanie programov). Funguje TikTok, Facebook a X.', convNo: 'Zvuk sa nepodarilo previesť do {x}.',
      signin: 'Prihlásenie', signinTitle: 'Prihlásenie (cookies)',
      signinLead: 'Vložte prihlásenie z vlastného prehliadača. Umožní stiahnuť vekovo obmedzené, členské a vaše súkromné videá a rieši hlášku „potvrďte, že nie ste robot“.',
      signinStep1: 'Nainštalujte si do prehliadača rozšírenie „Get cookies.txt LOCALLY“.', signinStep2: 'Prihláste sa na stránke (napr. YouTube) a cez rozšírenie exportujte cookies.txt.', signinStep3: 'Otvorte súbor, celý obsah skopírujte a vložte sem.',
      signinNone: 'Prihlásenie nie je nastavené.', signinSet: 'Prihlásenie je nastavené.', signinWarn: 'Prihlásenie sa uloží na váš server. Používajte vlastný účet; cookies nikomu neposielajte. Kedykoľvek ich tu môžete odstrániť.',
      signinRemove: 'Odstrániť', signinSave: 'Uložiť', signinEmpty: 'Vložte obsah súboru cookies.txt.', signinSaved: 'Prihlásenie uložené', signinRemoved: 'Prihlásenie odstránené', close: 'Zavrieť',
    },
    cs: {
      title: 'Stahovač videí · ORBITA', svcT: 'Titulky', svcK: 'Konvertor', svcS: 'Stahovač', services: 'Služby', soon: 'brzy',
      eyebrow: 'Služba 03 · videa', h1Mob: 'Videa v původní kvalitě',
      leadDesk: 'Videa v původní kvalitě. Vložte odkaz a najdeme dostupné verze.', leadMob: 'Vložte odkaz ze sociální sítě.',
      urlLabel: 'Odkaz na video', clearUrl: 'Smazat odkaz', supported: 'Podporováno:', paste: 'Vložit', find: 'Najít video',
      loadingAria: 'Načítám video', chooseQuality: 'Vyberte kvalitu', qualityAria: 'Kvalita', preparing: 'Připravuji…',
      download: 'Stáhnout', cancel: 'Zrušit',
      s1t: 'Vložte odkaz', s1d: 'V aplikaci přes Sdílet → Kopírovat odkaz.',
      s2t: 'Vyberte kvalitu', s2d: 'Nabídneme všechna dostupná rozlišení i zvuk.',
      s3t: 'Stáhněte', s3d: 'Soubor jde přímo do vašeho zařízení.',
      recent: 'Nedávné', clearHistory: 'Smazat',
      legal: 'Stahujte jen videa, ke kterým máte práva, nebo pro osobní potřebu v souladu s podmínkami platformy. Chráněno automatickým ověřením proti robotům, bez captchy.',
      serverDown: 'Server je nedostupný. Zkuste to znovu.', verifyFail: 'Ověření proti robotům se nepodařilo. Obnovte stránku a zkuste to znovu.',
      clipEmpty: 'Schránka je prázdná', clipHint: 'Podržte prst v poli a zvolte Vložit',
      dims: 'Originál: {w} × {h}', portrait: ' (na výšku)', best: 'Nejlepší',
      downloading: 'Stahuji…', queued: 'Ve frontě…', dlVideo: 'Stahuji video…', dlTrack: 'Stahuji zvukovou stopu…', dlAudio: 'Stahuji zvuk…',
      of: '{a} z {b}', left: 'zbývá {t}', merging: 'Spojuji obraz a zvuk…', mergingSub: 'bez překódování, kvalita zůstává původní',
      failed: 'Stahování selhalo.', done: 'Hotovo', savingVideo: 'Video se ukládá do zařízení', saveAgain: 'Uložit znovu',
      toMp3: 'Převádím do MP3…', toWav: 'Převádím do WAV…', inBrowser: 'převod běží v prohlížeči', savingAudio: 'Zvuk se ukládá do zařízení',
      h264Title: 'Převést na H.264', h264Sub: 'Přehraje každý telefon, počítač i střihový program. Převod chvíli trvá.', toH264: 'Převádím na H.264…', toH264Sub: 'aby video přehrálo každé zařízení',
      audioDlFail: 'Zvuk se nepodařilo stáhnout ze serveru. Zkuste to znovu.', audioConvFail: 'Tento prohlížeč neumí zvuk převést. Zkuste Chrome, Safari nebo Firefox.',
      cancelled: 'Stahování zrušeno',
      tooMany: 'Příliš mnoho požadavků. Zkuste to za {n} min.', needYtdlp: 'Pro {x} je třeba na serveru nainstalovat yt-dlp. Otevřete setup.php.',
      hostNo: 'Tento webhosting nepovoluje stahování z platformy {x} (zakazuje spouštění programů). Funguje TikTok, Facebook a X.', convNo: 'Zvuk se nepodařilo převést do {x}.',
      signin: 'Přihlášení', signinTitle: 'Přihlášení (cookies)',
      signinLead: 'Vložte přihlášení z vlastního prohlížeče. Umožní stáhnout věkově omezená, členská a vaše soukromá videa a řeší hlášku „potvrďte, že nejste robot“.',
      signinStep1: 'Nainstalujte si do prohlížeče rozšíření „Get cookies.txt LOCALLY“.', signinStep2: 'Přihlaste se na stránce (např. YouTube) a přes rozšíření exportujte cookies.txt.', signinStep3: 'Otevřete soubor, celý obsah zkopírujte a vložte sem.',
      signinNone: 'Přihlášení není nastaveno.', signinSet: 'Přihlášení je nastaveno.', signinWarn: 'Přihlášení se uloží na váš server. Používejte vlastní účet; cookies nikomu neposílejte. Kdykoli je zde můžete odstranit.',
      signinRemove: 'Odstranit', signinSave: 'Uložit', signinEmpty: 'Vložte obsah souboru cookies.txt.', signinSaved: 'Přihlášení uloženo', signinRemoved: 'Přihlášení odstraněno', close: 'Zavřít',
    },
    en: {
      title: 'Video Downloader · ORBITA', svcT: 'Subtitles', svcK: 'Converter', svcS: 'Downloader', services: 'Services', soon: 'Soon',
      eyebrow: 'Service 03 · videos', h1Mob: 'Videos in original quality',
      leadDesk: 'Videos in original quality. Paste a link and we’ll find the available versions.', leadMob: 'Paste a link from a social network.',
      urlLabel: 'Video link', clearUrl: 'Clear link', supported: 'Supported:', paste: 'Paste', find: 'Find video',
      loadingAria: 'Loading video', chooseQuality: 'Choose quality', qualityAria: 'Quality', preparing: 'Preparing…',
      download: 'Download', cancel: 'Cancel',
      s1t: 'Paste a link', s1d: 'In the app: Share → Copy link.',
      s2t: 'Choose quality', s2d: 'We offer every available resolution and the audio.',
      s3t: 'Download', s3d: 'The file goes straight to your device.',
      recent: 'Recent', clearHistory: 'Clear',
      legal: 'Only download videos you have the rights to, or for personal use in line with the platform’s terms. Protected by automatic bot verification, no captcha.',
      serverDown: 'The server is unavailable. Please try again.', verifyFail: 'Bot verification failed. Reload the page and try again.',
      clipEmpty: 'The clipboard is empty', clipHint: 'Long-press the field and choose Paste',
      dims: 'Original: {w} × {h}', portrait: ' (portrait)', best: 'Best',
      downloading: 'Downloading…', queued: 'Queued…', dlVideo: 'Downloading video…', dlTrack: 'Downloading audio track…', dlAudio: 'Downloading audio…',
      of: '{a} of {b}', left: '{t} left', merging: 'Merging video and audio…', mergingSub: 'no re-encoding, original quality kept',
      failed: 'The download failed.', done: 'Done', savingVideo: 'Saving the video to your device', saveAgain: 'Save again',
      toMp3: 'Converting to MP3…', toWav: 'Converting to WAV…', inBrowser: 'converting in your browser', savingAudio: 'Saving the audio to your device',
      h264Title: 'Convert to H.264', h264Sub: 'Plays on every phone, computer and video editor. Conversion takes a while.', toH264: 'Converting to H.264…', toH264Sub: 'so the video plays on every device',
      audioDlFail: 'The audio could not be downloaded from the server. Please try again.', audioConvFail: 'This browser cannot convert audio. Try Chrome, Safari or Firefox.',
      cancelled: 'Download cancelled',
      tooMany: 'Too many requests. Try again in {n} min.', needYtdlp: '{x} needs yt-dlp installed on the server. Open setup.php.',
      hostNo: 'This web host does not allow downloads from {x} (running programs is disabled). TikTok, Facebook and X work.', convNo: 'The audio could not be converted to {x}.',
      signin: 'Sign-in', signinTitle: 'Sign-in (cookies)',
      signinLead: 'Add your sign-in from your own browser. It lets you download age-restricted, members-only and your private videos, and fixes the “confirm you’re not a bot” message.',
      signinStep1: 'Install the “Get cookies.txt LOCALLY” browser extension.', signinStep2: 'Sign in on the site (e.g. YouTube) and export cookies.txt with the extension.', signinStep3: 'Open the file, copy all of it and paste it here.',
      signinNone: 'No sign-in set.', signinSet: 'Sign-in is set.', signinWarn: 'Your sign-in is stored on your server. Use your own account; never share these cookies. You can remove them here anytime.',
      signinRemove: 'Remove', signinSave: 'Save', signinEmpty: 'Paste the contents of cookies.txt.', signinSaved: 'Sign-in saved', signinRemoved: 'Sign-in removed', close: 'Close',
    },
    de: {
      title: 'Video-Downloader · ORBITA', svcT: 'Untertitel', svcK: 'Konverter', svcS: 'Downloader', services: 'Dienste', soon: 'Bald',
      eyebrow: 'Dienst 03 · Videos', h1Mob: 'Videos in Originalqualität',
      leadDesk: 'Videos in Originalqualität. Link einfügen und wir finden die verfügbaren Versionen.', leadMob: 'Fügen Sie einen Link aus einem sozialen Netzwerk ein.',
      urlLabel: 'Videolink', clearUrl: 'Link löschen', supported: 'Unterstützt:', paste: 'Einfügen', find: 'Video suchen',
      loadingAria: 'Video wird geladen', chooseQuality: 'Qualität wählen', qualityAria: 'Qualität', preparing: 'Wird vorbereitet…',
      download: 'Herunterladen', cancel: 'Abbrechen',
      s1t: 'Link einfügen', s1d: 'In der App: Teilen → Link kopieren.',
      s2t: 'Qualität wählen', s2d: 'Wir bieten alle verfügbaren Auflösungen und den Ton an.',
      s3t: 'Herunterladen', s3d: 'Die Datei landet direkt auf Ihrem Gerät.',
      recent: 'Zuletzt', clearHistory: 'Löschen',
      legal: 'Laden Sie nur Videos herunter, an denen Sie die Rechte haben, oder für den privaten Gebrauch gemäß den Bedingungen der Plattform. Geschützt durch automatische Bot-Prüfung, ohne Captcha.',
      serverDown: 'Der Server ist nicht erreichbar. Bitte erneut versuchen.', verifyFail: 'Die Bot-Prüfung ist fehlgeschlagen. Seite neu laden und erneut versuchen.',
      clipEmpty: 'Die Zwischenablage ist leer', clipHint: 'Feld lange drücken und Einfügen wählen',
      dims: 'Original: {w} × {h}', portrait: ' (Hochformat)', best: 'Beste',
      downloading: 'Wird geladen…', queued: 'In Warteschlange…', dlVideo: 'Video wird geladen…', dlTrack: 'Tonspur wird geladen…', dlAudio: 'Ton wird geladen…',
      of: '{a} von {b}', left: 'noch {t}', merging: 'Bild und Ton werden zusammengeführt…', mergingSub: 'ohne Neukodierung, Originalqualität bleibt',
      failed: 'Der Download ist fehlgeschlagen.', done: 'Fertig', savingVideo: 'Das Video wird auf dem Gerät gespeichert', saveAgain: 'Erneut speichern',
      toMp3: 'Umwandlung in MP3…', toWav: 'Umwandlung in WAV…', inBrowser: 'Umwandlung im Browser', savingAudio: 'Der Ton wird auf dem Gerät gespeichert',
      h264Title: 'In H.264 umwandeln', h264Sub: 'Läuft auf jedem Handy, Computer und Schnittprogramm. Die Umwandlung dauert etwas.', toH264: 'Umwandlung in H.264…', toH264Sub: 'damit das Video auf jedem Gerät läuft',
      audioDlFail: 'Der Ton konnte nicht vom Server geladen werden. Bitte erneut versuchen.', audioConvFail: 'Dieser Browser kann den Ton nicht umwandeln. Versuchen Sie Chrome, Safari oder Firefox.',
      cancelled: 'Download abgebrochen',
      tooMany: 'Zu viele Anfragen. Versuchen Sie es in {n} Min. erneut.', needYtdlp: 'Für {x} muss yt-dlp auf dem Server installiert sein. Öffnen Sie setup.php.',
      hostNo: 'Dieses Webhosting erlaubt keine Downloads von {x} (Programme dürfen nicht ausgeführt werden). TikTok, Facebook und X funktionieren.', convNo: 'Der Ton konnte nicht in {x} umgewandelt werden.',
      signin: 'Anmeldung', signinTitle: 'Anmeldung (Cookies)',
      signinLead: 'Fügen Sie Ihre Anmeldung aus Ihrem eigenen Browser ein. Damit laden Sie altersbeschränkte, Mitglieder- und Ihre privaten Videos und umgehen die Meldung „Bestätigen Sie, dass Sie kein Roboter sind“.',
      signinStep1: 'Installieren Sie die Browser-Erweiterung „Get cookies.txt LOCALLY“.', signinStep2: 'Melden Sie sich auf der Seite an (z. B. YouTube) und exportieren Sie cookies.txt mit der Erweiterung.', signinStep3: 'Öffnen Sie die Datei, kopieren Sie den gesamten Inhalt und fügen Sie ihn hier ein.',
      signinNone: 'Keine Anmeldung hinterlegt.', signinSet: 'Anmeldung ist hinterlegt.', signinWarn: 'Ihre Anmeldung wird auf Ihrem Server gespeichert. Nutzen Sie Ihr eigenes Konto; geben Sie diese Cookies niemals weiter. Sie können sie hier jederzeit entfernen.',
      signinRemove: 'Entfernen', signinSave: 'Speichern', signinEmpty: 'Fügen Sie den Inhalt von cookies.txt ein.', signinSaved: 'Anmeldung gespeichert', signinRemoved: 'Anmeldung entfernt', close: 'Schließen',
    },
    pl: {
      title: 'Pobieranie wideo · ORBITA', svcT: 'Napisy', svcK: 'Konwerter', svcS: 'Pobieranie', services: 'Usługi', soon: 'Wkrótce',
      eyebrow: 'Usługa 03 · wideo', h1Mob: 'Wideo w oryginalnej jakości',
      leadDesk: 'Wideo w oryginalnej jakości. Wklej link, a znajdziemy dostępne wersje.', leadMob: 'Wklej link z serwisu społecznościowego.',
      urlLabel: 'Link do wideo', clearUrl: 'Wyczyść link', supported: 'Obsługiwane:', paste: 'Wklej', find: 'Znajdź wideo',
      loadingAria: 'Wczytuję wideo', chooseQuality: 'Wybierz jakość', qualityAria: 'Jakość', preparing: 'Przygotowuję…',
      download: 'Pobierz', cancel: 'Anuluj',
      s1t: 'Wklej link', s1d: 'W aplikacji: Udostępnij → Kopiuj link.',
      s2t: 'Wybierz jakość', s2d: 'Pokażemy wszystkie dostępne rozdzielczości i dźwięk.',
      s3t: 'Pobierz', s3d: 'Plik trafia prosto na Twoje urządzenie.',
      recent: 'Ostatnie', clearHistory: 'Wyczyść',
      legal: 'Pobieraj tylko filmy, do których masz prawa, lub do użytku osobistego zgodnie z zasadami platformy. Chronione automatyczną weryfikacją przed botami, bez captchy.',
      serverDown: 'Serwer jest niedostępny. Spróbuj ponownie.', verifyFail: 'Weryfikacja przed botami nie powiodła się. Odśwież stronę i spróbuj ponownie.',
      clipEmpty: 'Schowek jest pusty', clipHint: 'Przytrzymaj pole i wybierz Wklej',
      dims: 'Oryginał: {w} × {h}', portrait: ' (pionowo)', best: 'Najlepsza',
      downloading: 'Pobieram…', queued: 'W kolejce…', dlVideo: 'Pobieram wideo…', dlTrack: 'Pobieram ścieżkę dźwiękową…', dlAudio: 'Pobieram dźwięk…',
      of: '{a} z {b}', left: 'zostało {t}', merging: 'Łączę obraz i dźwięk…', mergingSub: 'bez ponownego kodowania, oryginalna jakość',
      failed: 'Pobieranie nie powiodło się.', done: 'Gotowe', savingVideo: 'Wideo zapisuje się na urządzeniu', saveAgain: 'Zapisz ponownie',
      toMp3: 'Konwertuję do MP3…', toWav: 'Konwertuję do WAV…', inBrowser: 'konwersja w przeglądarce', savingAudio: 'Dźwięk zapisuje się na urządzeniu',
      h264Title: 'Konwertuj na H.264', h264Sub: 'Odtworzy każdy telefon, komputer i program do montażu. Konwersja chwilę trwa.', toH264: 'Konwertuję na H.264…', toH264Sub: 'aby wideo działało na każdym urządzeniu',
      audioDlFail: 'Nie udało się pobrać dźwięku z serwera. Spróbuj ponownie.', audioConvFail: 'Ta przeglądarka nie potrafi przekonwertować dźwięku. Spróbuj Chrome, Safari lub Firefox.',
      cancelled: 'Pobieranie anulowane',
      tooMany: 'Zbyt wiele żądań. Spróbuj za {n} min.', needYtdlp: 'Dla {x} trzeba zainstalować yt-dlp na serwerze. Otwórz setup.php.',
      hostNo: 'Ten hosting nie pozwala na pobieranie z {x} (blokuje uruchamianie programów). Działa TikTok, Facebook i X.', convNo: 'Nie udało się przekonwertować dźwięku do {x}.',
      signin: 'Logowanie', signinTitle: 'Logowanie (cookies)',
      signinLead: 'Wklej logowanie z własnej przeglądarki. Pozwoli pobrać filmy z ograniczeniem wieku, dla członków i Twoje prywatne oraz rozwiązuje komunikat „potwierdź, że nie jesteś robotem”.',
      signinStep1: 'Zainstaluj w przeglądarce rozszerzenie „Get cookies.txt LOCALLY”.', signinStep2: 'Zaloguj się na stronie (np. YouTube) i wyeksportuj cookies.txt przez rozszerzenie.', signinStep3: 'Otwórz plik, skopiuj całą zawartość i wklej tutaj.',
      signinNone: 'Logowanie nie jest ustawione.', signinSet: 'Logowanie jest ustawione.', signinWarn: 'Logowanie zapisuje się na Twoim serwerze. Używaj własnego konta; nie udostępniaj tych cookies. Możesz je tu usunąć w każdej chwili.',
      signinRemove: 'Usuń', signinSave: 'Zapisz', signinEmpty: 'Wklej zawartość pliku cookies.txt.', signinSaved: 'Logowanie zapisane', signinRemoved: 'Logowanie usunięte', close: 'Zamknij',
    },
    hu: {
      title: 'Videóletöltő · ORBITA', svcT: 'Feliratok', svcK: 'Konverter', svcS: 'Letöltő', services: 'Szolgáltatások', soon: 'Hamarosan',
      eyebrow: '03-as szolgáltatás · videók', h1Mob: 'Videók eredeti minőségben',
      leadDesk: 'Videók eredeti minőségben. Illessze be a linket, és megkeressük az elérhető változatokat.', leadMob: 'Illesszen be egy linket egy közösségi oldalról.',
      urlLabel: 'Videó linkje', clearUrl: 'Link törlése', supported: 'Támogatott:', paste: 'Beillesztés', find: 'Videó keresése',
      loadingAria: 'Videó betöltése', chooseQuality: 'Válasszon minőséget', qualityAria: 'Minőség', preparing: 'Előkészítés…',
      download: 'Letöltés', cancel: 'Mégse',
      s1t: 'Illessze be a linket', s1d: 'Az alkalmazásban: Megosztás → Link másolása.',
      s2t: 'Válasszon minőséget', s2d: 'Minden elérhető felbontást és a hangot is felkínáljuk.',
      s3t: 'Töltse le', s3d: 'A fájl egyenesen az eszközére kerül.',
      recent: 'Legutóbbiak', clearHistory: 'Törlés',
      legal: 'Csak olyan videókat töltsön le, amelyekhez joga van, vagy személyes használatra a platform feltételei szerint. Automatikus robotellenőrzés védi, captcha nélkül.',
      serverDown: 'A szerver nem érhető el. Próbálja újra.', verifyFail: 'A robotellenőrzés nem sikerült. Töltse újra az oldalt, és próbálja újra.',
      clipEmpty: 'A vágólap üres', clipHint: 'Tartsa lenyomva a mezőt, és válassza a Beillesztést',
      dims: 'Eredeti: {w} × {h}', portrait: ' (álló)', best: 'Legjobb',
      downloading: 'Letöltés…', queued: 'Sorban áll…', dlVideo: 'Videó letöltése…', dlTrack: 'Hangsáv letöltése…', dlAudio: 'Hang letöltése…',
      of: '{a} / {b}', left: 'még {t}', merging: 'Kép és hang egyesítése…', mergingSub: 'újrakódolás nélkül, eredeti minőségben',
      failed: 'A letöltés nem sikerült.', done: 'Kész', savingVideo: 'A videó mentése az eszközre', saveAgain: 'Mentés újra',
      toMp3: 'Átalakítás MP3-ba…', toWav: 'Átalakítás WAV-ba…', inBrowser: 'átalakítás a böngészőben', savingAudio: 'A hang mentése az eszközre',
      h264Title: 'Átalakítás H.264-re', h264Sub: 'Minden telefon, számítógép és vágóprogram lejátssza. Az átalakítás eltart egy ideig.', toH264: 'Átalakítás H.264-re…', toH264Sub: 'hogy a videó minden eszközön lejátszható legyen',
      audioDlFail: 'A hangot nem sikerült letölteni a szerverről. Próbálja újra.', audioConvFail: 'Ez a böngésző nem tudja átalakítani a hangot. Próbálja Chrome-mal, Safarival vagy Firefoxszal.',
      cancelled: 'Letöltés megszakítva',
      tooMany: 'Túl sok kérés. Próbálja újra {n} perc múlva.', needYtdlp: 'A(z) {x} platformhoz yt-dlp kell a szerveren. Nyissa meg a setup.php-t.',
      hostNo: 'Ez a tárhely nem engedi a letöltést innen: {x} (programok futtatása tiltott). A TikTok, a Facebook és az X működik.', convNo: 'A hangot nem sikerült {x} formátumba alakítani.',
      signin: 'Bejelentkezés', signinTitle: 'Bejelentkezés (cookie-k)',
      signinLead: 'Illessze be a bejelentkezést a saját böngészőjéből. Így letölthet korhatáros, tagsági és saját privát videókat, és megoldja a „erősítse meg, hogy nem robot” üzenetet.',
      signinStep1: 'Telepítse a „Get cookies.txt LOCALLY” böngészőbővítményt.', signinStep2: 'Jelentkezzen be az oldalon (pl. YouTube), és exportálja a cookies.txt fájlt a bővítménnyel.', signinStep3: 'Nyissa meg a fájlt, másolja ki a teljes tartalmát, és illessze be ide.',
      signinNone: 'Nincs beállítva bejelentkezés.', signinSet: 'A bejelentkezés be van állítva.', signinWarn: 'A bejelentkezés a szerverén tárolódik. Saját fiókját használja; soha ne ossza meg ezeket a cookie-kat. Itt bármikor eltávolíthatja.',
      signinRemove: 'Eltávolítás', signinSave: 'Mentés', signinEmpty: 'Illessze be a cookies.txt tartalmát.', signinSaved: 'Bejelentkezés mentve', signinRemoved: 'Bejelentkezés eltávolítva', close: 'Bezárás',
    },
  };

  /* Hlášky servera: slovenský text → preklady [cs, en, de, pl, hu] */
  const SRV = [
    ['Vložte odkaz na video.', 'Vložte odkaz na video.', 'Paste a video link.', 'Fügen Sie einen Videolink ein.', 'Wklej link do wideo.', 'Illesszen be egy videólinket.'],
    ['Podporované sú odkazy z TikToku, Instagramu, YouTube, Facebooku, X a Redditu.', 'Podporované jsou odkazy z TikToku, Instagramu, YouTube, Facebooku, X a Redditu.', 'Links from TikTok, Instagram, YouTube, Facebook, X and Reddit are supported.', 'Unterstützt werden Links von TikTok, Instagram, YouTube, Facebook, X und Reddit.', 'Obsługiwane są linki z TikToka, Instagrama, YouTube, Facebooka, X i Reddita.', 'TikTok-, Instagram-, YouTube-, Facebook-, X- és Reddit-linkek támogatottak.'],
    ['Vložte celý odkaz začínajúci na https://', 'Vložte celý odkaz začínající https://', 'Paste the full link starting with https://', 'Fügen Sie den vollständigen Link mit https:// ein', 'Wklej pełny link zaczynający się od https://', 'Illessze be a teljes, https://-sel kezdődő linket'],
    ['Toto nevyzerá ako platný odkaz.', 'Tohle nevypadá jako platný odkaz.', 'This doesn’t look like a valid link.', 'Das sieht nicht wie ein gültiger Link aus.', 'To nie wygląda na prawidłowy link.', 'Ez nem tűnik érvényes linknek.'],
    ['Video je súkromné alebo vyžaduje prihlásenie. Pridajte svoje prihlásenie (cookies) cez tlačidlo „Prihlásenie“ a skúste znova.', 'Video je soukromé nebo vyžaduje přihlášení. Přidejte své přihlášení (cookies) přes tlačítko „Přihlášení“ a zkuste znovu.', 'The video is private or requires sign-in. Add your sign-in (cookies) with the “Sign-in” button and try again.', 'Das Video ist privat oder erfordert eine Anmeldung. Fügen Sie Ihre Anmeldung (Cookies) über „Anmeldung“ hinzu und versuchen Sie es erneut.', 'Wideo jest prywatne lub wymaga logowania. Dodaj logowanie (cookies) przyciskiem „Logowanie” i spróbuj ponownie.', 'A videó privát vagy bejelentkezést igényel. Adja meg a bejelentkezést (cookie-k) a „Bejelentkezés” gombbal, és próbálja újra.'],
    ['Sťahovanie z YouTube je dočasne nedostupné. Skúste to neskôr.', 'Stahování z YouTube je dočasně nedostupné. Zkuste to později.', 'Downloading from YouTube is temporarily unavailable. Please try again later.', 'Downloads von YouTube sind vorübergehend nicht verfügbar. Bitte versuchen Sie es später.', 'Pobieranie z YouTube jest chwilowo niedostępne. Spróbuj później.', 'A YouTube-letöltés átmenetileg nem érhető el. Próbálja újra később.'],
    ['Podporované sú odkazy z TikToku, Instagramu, Facebooku, X a Redditu.', 'Podporované jsou odkazy z TikToku, Instagramu, Facebooku, X a Redditu.', 'Links from TikTok, Instagram, Facebook, X and Reddit are supported.', 'Unterstützt werden Links von TikTok, Instagram, Facebook, X und Reddit.', 'Obsługiwane są linki z TikToka, Instagrama, Facebooka, X i Reddita.', 'TikTok-, Instagram-, Facebook-, X- és Reddit-linkek támogatottak.'],
    ['Sťahovanie z YouTube je dočasne vypnuté. Funguje TikTok, Instagram, Facebook, X a Reddit.', 'Stahování z YouTube je dočasně vypnuté. Funguje TikTok, Instagram, Facebook, X a Reddit.', 'YouTube downloads are temporarily turned off. TikTok, Instagram, Facebook, X and Reddit work.', 'YouTube-Downloads sind vorübergehend deaktiviert. TikTok, Instagram, Facebook, X und Reddit funktionieren.', 'Pobieranie z YouTube jest tymczasowo wyłączone. Działa TikTok, Instagram, Facebook, X i Reddit.', 'A YouTube-letöltés átmenetileg ki van kapcsolva. A TikTok, az Instagram, a Facebook, az X és a Reddit működik.'],
    ['Záložná služba video nestiahla. Skúste to o chvíľu znova.', 'Záložní služba video nestáhla. Zkuste to za chvíli znovu.', 'The backup service could not download the video. Try again in a moment.', 'Der Ersatzdienst konnte das Video nicht herunterladen. Versuchen Sie es gleich noch einmal.', 'Usługa zapasowa nie pobrała wideo. Spróbuj ponownie za chwilę.', 'A tartalék szolgáltatás nem tudta letölteni a videót. Próbálja újra egy kicsit később.'],
    ['Záložná služba odmietla prístup (skontrolujte API kľúč v setup.php).', 'Záložní služba odmítla přístup (zkontrolujte API klíč v setup.php).', 'The backup service refused access (check the API key in setup.php).', 'Der Ersatzdienst hat den Zugriff verweigert (API-Schlüssel in setup.php prüfen).', 'Usługa zapasowa odmówiła dostępu (sprawdź klucz API w setup.php).', 'A tartalék szolgáltatás megtagadta a hozzáférést (ellenőrizze az API-kulcsot a setup.php-ban).'],
    ['Odkaz na YouTube video sa nepodarilo rozpoznať.', 'Odkaz na YouTube video se nepodařilo rozpoznat.', 'The YouTube video link could not be recognised.', 'Der YouTube-Link konnte nicht erkannt werden.', 'Nie udało się rozpoznać linku do wideo YouTube.', 'A YouTube-videó linkjét nem sikerült felismerni.'],
    ['Už sťahujete jedno video. Počkajte, kým sa dokončí, alebo ho zrušte.', 'Už stahujete jedno video. Počkejte, až se dokončí, nebo ho zrušte.', 'You are already downloading a video. Wait until it finishes or cancel it.', 'Sie laden bereits ein Video herunter. Warten Sie, bis es fertig ist, oder brechen Sie es ab.', 'Już pobierasz jedno wideo. Poczekaj, aż się skończy, lub je anuluj.', 'Már tölt le egy videót. Várja meg, amíg befejeződik, vagy szakítsa meg.'],
    ['Ešte hľadáme vaše predchádzajúce video. Počkajte, kým sa dokončí.', 'Ještě hledáme vaše předchozí video. Počkejte, až se dokončí.', 'We are still looking up your previous video. Please wait until it finishes.', 'Wir suchen noch Ihr vorheriges Video. Bitte warten Sie, bis das abgeschlossen ist.', 'Wciąż szukamy Twojego poprzedniego wideo. Poczekaj, aż się zakończy.', 'Még keressük az előző videóját. Várja meg, amíg befejeződik.'],
    ['YouTube teraz odmieta požiadavky z tohto servera (kontrola proti robotom). Skúste to o chvíľu znova.', 'YouTube teď odmítá požadavky z tohoto serveru (kontrola proti robotům). Zkuste to za chvíli znovu.', 'YouTube is currently refusing requests from this server (bot check). Please try again in a moment.', 'YouTube lehnt derzeit Anfragen von diesem Server ab (Bot-Prüfung). Bitte versuchen Sie es gleich noch einmal.', 'YouTube odrzuca teraz żądania z tego serwera (kontrola antybotowa). Spróbuj ponownie za chwilę.', 'A YouTube most elutasítja a szerver kéréseit (robotellenőrzés). Próbálja újra egy kicsit később.'],
    ['Vložte súbor cookies.txt (formát Netscape), nie zoznam „name=value“. Použite rozšírenie prehliadača „Get cookies.txt LOCALLY“.', 'Vložte soubor cookies.txt (formát Netscape), ne seznam „name=value“. Použijte rozšíření prohlížeče „Get cookies.txt LOCALLY“.', 'Paste a cookies.txt file (Netscape format), not a “name=value” list. Use the “Get cookies.txt LOCALLY” browser extension.', 'Fügen Sie eine cookies.txt-Datei (Netscape-Format) ein, keine „name=value“-Liste. Nutzen Sie die Erweiterung „Get cookies.txt LOCALLY“.', 'Wklej plik cookies.txt (format Netscape), a nie listę „name=value”. Użyj rozszerzenia „Get cookies.txt LOCALLY”.', 'Illesszen be cookies.txt fájlt (Netscape formátum), ne „name=value” listát. Használja a „Get cookies.txt LOCALLY” bővítményt.'],
    ['Toto nevyzerá ako súbor cookies.txt. Exportujte ho rozšírením „Get cookies.txt LOCALLY“ a vložte celý obsah.', 'Toto nevypadá jako soubor cookies.txt. Exportujte jej rozšířením „Get cookies.txt LOCALLY“ a vložte celý obsah.', 'This does not look like a cookies.txt file. Export it with “Get cookies.txt LOCALLY” and paste the whole contents.', 'Das sieht nicht wie eine cookies.txt-Datei aus. Exportieren Sie sie mit „Get cookies.txt LOCALLY“ und fügen Sie den gesamten Inhalt ein.', 'To nie wygląda na plik cookies.txt. Wyeksportuj go rozszerzeniem „Get cookies.txt LOCALLY” i wklej całą zawartość.', 'Ez nem úgy néz ki, mint egy cookies.txt fájl. Exportálja a „Get cookies.txt LOCALLY” bővítménnyel, és illessze be a teljes tartalmat.'],
    ['Na tomto odkaze sa nenašlo video.', 'Na tomto odkazu se nenašlo video.', 'No video was found at this link.', 'Unter diesem Link wurde kein Video gefunden.', 'Pod tym linkiem nie znaleziono wideo.', 'Ezen a linken nem található videó.'],
    ['Video už nie je dostupné (bolo zmazané alebo je obmedzené).', 'Video už není dostupné (bylo smazáno nebo je omezené).', 'The video is no longer available (deleted or restricted).', 'Das Video ist nicht mehr verfügbar (gelöscht oder eingeschränkt).', 'Wideo nie jest już dostępne (usunięte lub ograniczone).', 'A videó már nem érhető el (törölték vagy korlátozott).'],
    ['Za odkazom sa nenachádza video (možno ide o fotku).', 'Za odkazem není video (možná jde o fotku).', 'There’s no video behind this link (it may be a photo).', 'Hinter dem Link ist kein Video (vielleicht ein Foto).', 'Pod linkiem nie ma wideo (może to zdjęcie).', 'A link mögött nincs videó (lehet, hogy fotó).'],
    ['Za odkazom sa nenachádza video (možno ide o fotky).', 'Za odkazem není video (možná jde o fotky).', 'There’s no video behind this link (it may be photos).', 'Hinter dem Link ist kein Video (vielleicht Fotos).', 'Pod linkiem nie ma wideo (może to zdjęcia).', 'A link mögött nincs videó (lehet, hogy fotók).'],
    ['Za odkazom sa nenachádza video, alebo zvolená kvalita nie je dostupná.', 'Za odkazem není video, nebo zvolená kvalita není dostupná.', 'There’s no video behind this link, or the chosen quality isn’t available.', 'Kein Video hinter dem Link oder die gewählte Qualität ist nicht verfügbar.', 'Pod linkiem nie ma wideo albo wybrana jakość jest niedostępna.', 'Nincs videó a link mögött, vagy a választott minőség nem érhető el.'],
    ['Platforma neodpovedala včas. Skúste to znova.', 'Platforma neodpověděla včas. Zkuste to znovu.', 'The platform didn’t respond in time. Please try again.', 'Die Plattform hat nicht rechtzeitig geantwortet. Bitte erneut versuchen.', 'Platforma nie odpowiedziała na czas. Spróbuj ponownie.', 'A platform nem válaszolt időben. Próbálja újra.'],
    ['Video je príliš veľké.', 'Video je příliš velké.', 'The video is too large.', 'Das Video ist zu groß.', 'Wideo jest za duże.', 'A videó túl nagy.'],
    ['Video sa nepodarilo načítať. Skontrolujte odkaz a skúste znova.', 'Video se nepodařilo načíst. Zkontrolujte odkaz a zkuste to znovu.', 'The video couldn’t be loaded. Check the link and try again.', 'Das Video konnte nicht geladen werden. Link prüfen und erneut versuchen.', 'Nie udało się wczytać wideo. Sprawdź link i spróbuj ponownie.', 'A videót nem sikerült betölteni. Ellenőrizze a linket, és próbálja újra.'],
    ['Živé vysielanie sa nedá stiahnuť.', 'Živé vysílání nelze stáhnout.', 'Live streams can’t be downloaded.', 'Livestreams können nicht heruntergeladen werden.', 'Transmisji na żywo nie można pobrać.', 'Élő adás nem tölthető le.'],
    ['Toto video má oddelený obraz a zvuk – na serveri treba nainštalovať ffmpeg (setup.php).', 'Toto video má oddělený obraz a zvuk – na serveru je třeba nainstalovat ffmpeg (setup.php).', 'This video has separate picture and sound – install ffmpeg on the server (setup.php).', 'Dieses Video hat getrenntes Bild und Ton – ffmpeg auf dem Server installieren (setup.php).', 'To wideo ma osobny obraz i dźwięk – zainstaluj ffmpeg na serwerze (setup.php).', 'Ennél a videónál külön van a kép és a hang – telepítse az ffmpeg-et a szerverre (setup.php).'],
    ['TikTok stránku sa nepodarilo načítať. Skúste to znova.', 'Stránku TikToku se nepodařilo načíst. Zkuste to znovu.', 'The TikTok page couldn’t be loaded. Please try again.', 'Die TikTok-Seite konnte nicht geladen werden. Bitte erneut versuchen.', 'Nie udało się wczytać strony TikToka. Spróbuj ponownie.', 'A TikTok-oldalt nem sikerült betölteni. Próbálja újra.'],
    ['Facebook stránku sa nepodarilo načítať. Skúste to znova.', 'Stránku Facebooku se nepodařilo načíst. Zkuste to znovu.', 'The Facebook page couldn’t be loaded. Please try again.', 'Die Facebook-Seite konnte nicht geladen werden. Bitte erneut versuchen.', 'Nie udało się wczytać strony Facebooka. Spróbuj ponownie.', 'A Facebook-oldalt nem sikerült betölteni. Próbálja újra.'],
    ['Video už nie je dostupné alebo je súkromné.', 'Video už není dostupné nebo je soukromé.', 'The video is no longer available or is private.', 'Das Video ist nicht mehr verfügbar oder privat.', 'Wideo nie jest już dostępne lub jest prywatne.', 'A videó már nem érhető el, vagy privát.'],
    ['Video sa nenašlo. Súkromné videá a videá len pre priateľov sa stiahnuť nedajú.', 'Video se nenašlo. Soukromá videa a videa jen pro přátele nelze stáhnout.', 'Video not found. Private and friends-only videos can’t be downloaded.', 'Video nicht gefunden. Private Videos und Videos nur für Freunde können nicht geladen werden.', 'Nie znaleziono wideo. Filmów prywatnych i tylko dla znajomych nie da się pobrać.', 'A videó nem található. Privát és csak ismerősöknek szóló videók nem tölthetők le.'],
    ['Neplatná kvalita.', 'Neplatná kvalita.', 'Invalid quality.', 'Ungültige Qualität.', 'Nieprawidłowa jakość.', 'Érvénytelen minőség.'],
    ['Server práve sťahuje iné videá. Skúste to o chvíľu.', 'Server právě stahuje jiná videa. Zkuste to za chvíli.', 'The server is busy with other downloads. Try again in a moment.', 'Der Server lädt gerade andere Videos. Bitte gleich erneut versuchen.', 'Serwer pobiera teraz inne filmy. Spróbuj za chwilę.', 'A szerver most más videókat tölt le. Próbálja újra kicsit később.'],
    ['Na serveri nie je nainštalovaný yt-dlp. Otvorte setup.php.', 'Na serveru není nainstalovaný yt-dlp. Otevřete setup.php.', 'yt-dlp is not installed on the server. Open setup.php.', 'yt-dlp ist auf dem Server nicht installiert. Öffnen Sie setup.php.', 'Na serwerze nie zainstalowano yt-dlp. Otwórz setup.php.', 'A szerveren nincs telepítve a yt-dlp. Nyissa meg a setup.php-t.'],
    ['Táto kvalita už nie je dostupná. Načítajte video znova.', 'Tato kvalita už není dostupná. Načtěte video znovu.', 'This quality is no longer available. Load the video again.', 'Diese Qualität ist nicht mehr verfügbar. Laden Sie das Video erneut.', 'Ta jakość nie jest już dostępna. Wczytaj wideo ponownie.', 'Ez a minőség már nem érhető el. Töltse be újra a videót.'],
    ['Video sa nepodarilo stiahnuť. Skúste to znova.', 'Video se nepodařilo stáhnout. Zkuste to znovu.', 'The video couldn’t be downloaded. Please try again.', 'Das Video konnte nicht geladen werden. Bitte erneut versuchen.', 'Nie udało się pobrać wideo. Spróbuj ponownie.', 'A videót nem sikerült letölteni. Próbálja újra.'],
    ['Video sa nepodarilo stiahnuť.', 'Video se nepodařilo stáhnout.', 'The video couldn’t be downloaded.', 'Das Video konnte nicht geladen werden.', 'Nie udało się pobrać wideo.', 'A videót nem sikerült letölteni.'],
    ['Na spojenie obrazu a zvuku treba ffmpeg (setup.php).', 'Ke spojení obrazu a zvuku je třeba ffmpeg (setup.php).', 'Merging picture and sound needs ffmpeg (setup.php).', 'Zum Zusammenführen von Bild und Ton wird ffmpeg benötigt (setup.php).', 'Do połączenia obrazu i dźwięku potrzebny jest ffmpeg (setup.php).', 'A kép és hang egyesítéséhez ffmpeg kell (setup.php).'],
    ['Obraz a zvuk sa nepodarilo spojiť.', 'Obraz a zvuk se nepodařilo spojit.', 'Picture and sound couldn’t be merged.', 'Bild und Ton konnten nicht zusammengeführt werden.', 'Nie udało się połączyć obrazu i dźwięku.', 'A képet és a hangot nem sikerült egyesíteni.'],
    ['Na prevod do H.264 treba na serveri ffmpeg (setup.php).', 'K převodu do H.264 je na serveru třeba ffmpeg (setup.php).', 'Converting to H.264 needs ffmpeg on the server (setup.php).', 'Für die Umwandlung in H.264 wird ffmpeg auf dem Server benötigt (setup.php).', 'Do konwersji na H.264 potrzebny jest ffmpeg na serwerze (setup.php).', 'A H.264-re alakításhoz ffmpeg kell a szerveren (setup.php).'],
    ['Video sa nepodarilo previesť na H.264.', 'Video se nepodařilo převést na H.264.', 'The video could not be converted to H.264.', 'Das Video konnte nicht in H.264 umgewandelt werden.', 'Nie udało się przekonwertować wideo na H.264.', 'A videót nem sikerült H.264-re alakítani.'],
    ['Na prevod zvuku treba na serveri ffmpeg (setup.php).', 'K převodu zvuku je na serveru třeba ffmpeg (setup.php).', 'Audio conversion needs ffmpeg on the server (setup.php).', 'Für die Tonumwandlung wird ffmpeg auf dem Server benötigt (setup.php).', 'Do konwersji dźwięku potrzebny jest ffmpeg na serwerze (setup.php).', 'A hang átalakításához ffmpeg kell a szerveren (setup.php).'],
    ['Súbor ešte nie je pripravený.', 'Soubor ještě není připravený.', 'The file isn’t ready yet.', 'Die Datei ist noch nicht bereit.', 'Plik nie jest jeszcze gotowy.', 'A fájl még nem készült el.'],
    ['Sťahovanie sa nenašlo.', 'Stahování se nenašlo.', 'Download not found.', 'Download nicht gefunden.', 'Nie znaleziono pobierania.', 'A letöltés nem található.'],
    ['Sťahovanie sa na serveri nespustilo. Otvorte setup.php a skontrolujte inštaláciu.', 'Stahování se na serveru nespustilo. Otevřete setup.php a zkontrolujte instalaci.', 'The download didn’t start on the server. Open setup.php and check the installation.', 'Der Download wurde auf dem Server nicht gestartet. Öffnen Sie setup.php und prüfen Sie die Installation.', 'Pobieranie nie uruchomiło się na serwerze. Otwórz setup.php i sprawdź instalację.', 'A letöltés nem indult el a szerveren. Nyissa meg a setup.php-t, és ellenőrizze a telepítést.'],
    ['Na serveri nastala chyba. Skúste to znova.', 'Na serveru nastala chyba. Zkuste to znovu.', 'A server error occurred. Please try again.', 'Auf dem Server ist ein Fehler aufgetreten. Bitte erneut versuchen.', 'Wystąpił błąd serwera. Spróbuj ponownie.', 'Szerverhiba történt. Próbálja újra.'],
    ['Neznáma požiadavka.', 'Neznámý požadavek.', 'Unknown request.', 'Unbekannte Anfrage.', 'Nieznane żądanie.', 'Ismeretlen kérés.'],
    ['Nepovolená metóda.', 'Nepovolená metoda.', 'Method not allowed.', 'Methode nicht erlaubt.', 'Niedozwolona metoda.', 'Nem engedélyezett metódus.'],
    ['Požiadavka z cudzej stránky bola zablokovaná.', 'Požadavek z cizí stránky byl zablokován.', 'A request from another site was blocked.', 'Eine Anfrage von einer fremden Seite wurde blockiert.', 'Zablokowano żądanie z obcej strony.', 'Egy idegen oldalról érkező kérés letiltva.'],
    ['Treba overiť, že nie ste robot.', 'Je třeba ověřit, že nejste robot.', 'We need to verify you’re not a robot.', 'Es muss geprüft werden, dass Sie kein Roboter sind.', 'Trzeba potwierdzić, że nie jesteś robotem.', 'Ellenőrizni kell, hogy nem robot.'],
    ['Overenie sa nepodarilo. Obnovte stránku.', 'Ověření se nepodařilo. Obnovte stránku.', 'Verification failed. Reload the page.', 'Die Prüfung ist fehlgeschlagen. Laden Sie die Seite neu.', 'Weryfikacja nie powiodła się. Odśwież stronę.', 'Az ellenőrzés nem sikerült. Töltse újra az oldalt.'],
    ['Overenie vypršalo. Obnovte stránku.', 'Ověření vypršelo. Obnovte stránku.', 'Verification expired. Reload the page.', 'Die Prüfung ist abgelaufen. Laden Sie die Seite neu.', 'Weryfikacja wygasła. Odśwież stronę.', 'Az ellenőrzés lejárt. Töltse újra az oldalt.'],
    ['Neplatná adresa.', 'Neplatná adresa.', 'Invalid address.', 'Ungültige Adresse.', 'Nieprawidłowy adres.', 'Érvénytelen cím.'],
    ['Odkaz vedie mimo podporovanú platformu.', 'Odkaz vede mimo podporovanou platformu.', 'The link leads outside a supported platform.', 'Der Link führt außerhalb einer unterstützten Plattform.', 'Link prowadzi poza obsługiwaną platformę.', 'A link nem támogatott platformra mutat.'],
    ['Platforma je nedostupná. Skúste to znova.', 'Platforma je nedostupná. Zkuste to znovu.', 'The platform is unavailable. Please try again.', 'Die Plattform ist nicht erreichbar. Bitte erneut versuchen.', 'Platforma jest niedostępna. Spróbuj ponownie.', 'A platform nem érhető el. Próbálja újra.'],
    ['Príliš veľa presmerovaní.', 'Příliš mnoho přesměrování.', 'Too many redirects.', 'Zu viele Weiterleitungen.', 'Zbyt wiele przekierowań.', 'Túl sok átirányítás.'],
    /* názvy a popisy kvalít */
    ['Originál', 'Originál', 'Original', 'Original', 'Oryginał', 'Eredeti'],
    ['Zvuk MP3', 'Zvuk MP3', 'Audio MP3', 'Ton MP3', 'Dźwięk MP3', 'Hang MP3'],
    ['Zvuk WAV', 'Zvuk WAV', 'Audio WAV', 'Ton WAV', 'Dźwięk WAV', 'Hang WAV'],
    ['Zvuk', 'Zvuk', 'Audio', 'Ton', 'Dźwięk', 'Hang'],
    ['Najvyššia kvalita, bez prekódovania', 'Nejvyšší kvalita, bez překódování', 'Highest quality, no re-encoding', 'Höchste Qualität, ohne Neukodierung', 'Najwyższa jakość, bez ponownego kodowania', 'Legjobb minőség, újrakódolás nélkül'],
    ['Menší súbor', 'Menší soubor', 'Smaller file', 'Kleinere Datei', 'Mniejszy plik', 'Kisebb fájl'],
    ['Prehrá každý telefón', 'Přehraje každý telefon', 'Plays on any phone', 'Läuft auf jedem Handy', 'Odtworzy każdy telefon', 'Minden telefon lejátssza'],
    ['320 kbps – prehrá každé zariadenie', '320 kbps – přehraje každé zařízení', '320 kbps – plays on any device', '320 kbps – läuft auf jedem Gerät', '320 kbps – odtworzy każde urządzenie', '320 kbps – minden eszköz lejátssza'],
    ['Bezstratový – najvyššia kvalita, na strih', 'Bezeztrátový – nejvyšší kvalita, pro střih', 'Lossless – highest quality, for editing', 'Verlustfrei – höchste Qualität, zum Schneiden', 'Bezstratny – najwyższa jakość, do montażu', 'Veszteségmentes – legjobb minőség, vágáshoz'],
    ['Pôvodná stopa (M4A)', 'Původní stopa (M4A)', 'Original track (M4A)', 'Originalspur (M4A)', 'Oryginalna ścieżka (M4A)', 'Eredeti sáv (M4A)'],
    ['Najlepšia kvalita na tomto hostingu (bez ffmpeg)', 'Nejlepší kvalita na tomto hostingu (bez ffmpeg)', 'Best quality on this host (no ffmpeg)', 'Beste Qualität auf diesem Hosting (ohne ffmpeg)', 'Najlepsza jakość na tym hostingu (bez ffmpeg)', 'A legjobb minőség ezen a tárhelyen (ffmpeg nélkül)'],
  ];
  const ORDER = ['cs', 'en', 'de', 'pl', 'hu'];

  const want = (navigator.languages && navigator.languages.length ? navigator.languages : [navigator.language || 'en'])
    .map((l) => String(l).toLowerCase().slice(0, 2));
  const lang = want.find((l) => L[l]) || 'en';
  const D = L[lang];
  const idx = ORDER.indexOf(lang);
  const srvMap = new Map(idx < 0 ? [] : SRV.map((r) => [r[0], r[idx + 1]]));

  const t = (key, vars) => {
    let s = D[key] ?? L.en[key] ?? key;
    if (vars) for (const [k, v] of Object.entries(vars)) s = s.split(`{${k}}`).join(v);
    return s;
  };

  /* preklad hlášky zo servera (presný text alebo známy vzor s číslom / názvom) */
  const srv = (msg) => {
    if (!msg || lang === 'sk') return msg;
    const m = String(msg);
    if (srvMap.has(m)) return srvMap.get(m);
    let x;
    if ((x = /^Príliš veľa požiadaviek\. Skúste to o (\d+) min\.$/.exec(m))) return t('tooMany', { n: x[1] });
    if ((x = /^Pre (.+) treba na serveri nainštalovať yt-dlp\. Otvorte setup\.php\.$/.exec(m))) return t('needYtdlp', { x: x[1] });
    if ((x = /^Tento webhosting nedovoľuje sťahovanie z platformy (.+) \(zakazuje spúšťanie programov\)\. Funguje TikTok, Facebook a X\.$/.exec(m))) return t('hostNo', { x: x[1] });
    if ((x = /^Zvuk sa nepodarilo previesť do (\w+)\.$/.exec(m))) return t('convNo', { x: x[1] });
    return m;
  };

  /* statické texty stránky: data-i18n (text), data-i18n-aria (aria-label) */
  const apply = (root = document) => {
    root.querySelectorAll('[data-i18n]').forEach((n) => { n.textContent = t(n.dataset.i18n); });
    root.querySelectorAll('[data-i18n-aria]').forEach((n) => n.setAttribute('aria-label', t(n.dataset.i18nAria)));
    root.querySelectorAll('[data-i18n-title]').forEach((n) => n.setAttribute('title', t(n.dataset.i18nTitle)));
    root.querySelectorAll('[data-i18n-tip]').forEach((n) => n.setAttribute('data-tip', t(n.dataset.i18nTip)));
  };
  document.documentElement.lang = lang;
  document.title = t('title');
  apply();

  window.I18N = { lang, t, srv, apply };
})();
