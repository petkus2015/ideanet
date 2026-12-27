<?php
declare(strict_types=1);
// Téma Anjelské krídla – bloky, ich definície a nastavenia témy.

const AK_TEXTS = [
    'hero_nadpis' => 'Naše krídla sú aj vašimi krídlami',
];

// ---- prepojenie na jadro Orbity (1.3.0+ má témy priamo v jadre) ----
// Aktívnu tému čítame z nastavení: funkcia active_theme() je v src/packages.php,
// ktoré sa načíta až po pluginoch.
function ak_slug(): string {
    $s = (string)setting('theme', '');
    return preg_match('/^[a-z0-9][a-z0-9_-]{1,40}$/', $s) && is_dir(ORBITA_ROOT . '/themes/' . $s) ? $s : basename(__DIR__);
}
if (!function_exists('theme_dir')) {
    function theme_dir(?string $slug = null): string { return ORBITA_ROOT . '/themes/' . ($slug ?: ak_slug()); }
}
if (!function_exists('theme_url')) {
    function theme_url(string $path = ''): string { return url('themes/' . ak_slug() . '/' . ltrim($path, '/')); }
}
if (!function_exists('theme_setting')) {
    function theme_setting(string $k, string $def = ''): string { return (string)setting('theme_' . ak_slug() . '_' . $k, $def); }
}
if (!function_exists('set_theme_setting')) {
    function set_theme_setting(string $k, string $v): void { set_setting('theme_' . ak_slug() . '_' . $k, $v); }
}

/** Beží stránka v náhľade stavidla? Len pre prihláseného správcu. */
function ak_je_stavitel(): bool {
    if (!isset($_GET['ak_stavitel'])) return false;
    return function_exists('user') && user() && (!function_exists('can') || can('system'));
}

/** Obsah stránky: úvod sa skladá z blokov, ostatné stránky majú vlastné šablóny. */
function ak_telo(string $content): string {
    $path = trim((string)($GLOBALS['orbita_path'] ?? ''), '/');
    $post = $GLOBALS['orbita_current'] ?? null;
    ob_start();
    if (http_response_code() === 404)      include __DIR__ . '/404.php';
    elseif (is_array($post))               include __DIR__ . '/' . ($post['type'] === 'page' ? 'page.php' : 'article.php');
    elseif ($path === '')                  include __DIR__ . '/home.php';
    elseif (str_starts_with($path, 'kategoria')) include __DIR__ . '/category.php';
    else { $GLOBALS['ak_zakladne_css'] = true; echo '<section class="vypis"><div class="wrap">' . $content . '</div></section>'; }
    return (string)ob_get_clean();
}

/** Typy blokov: z čoho sa skladá úvodná stránka. */
function ak_block_types(): array {
    return [
        'hero' => ['ikona' => 'srdce', 'nazov' => 'Úvodný panel (hero)', 'popis' => 'Vľavo text a tlačidlá, vpravo posuvač fotiek 4:5.', 'polia' => [
            'snimky' => ['typ' => 'zoznam', 'label' => 'Snímky', 'stlpce' => ['Nadpisík', 'Nadpis', 'Veta', 'Tlačidlo 1', 'Odkaz 1', 'Tlačidlo 2', 'Odkaz 2', 'Obrázok'], 'help' => 'Snímky sa prepínajú automaticky. Poradie zmeníte šípkami pri položke.'],
            'rychlost' => ['typ' => 'cislo', 'label' => 'Rýchlosť prepínania (ms)', 'def' => '5000', 'help' => '5000 = 5 sekúnd na snímku.'],
        ]],
        'cisla' => ['ikona' => 'stit', 'nazov' => 'Čísla v páse', 'popis' => 'Štyri údaje cez celú šírku.', 'polia' => [
            'polozky' => ['typ' => 'zoznam', 'label' => 'Položky', 'stlpce' => ['Hodnota', 'Popis']],
        ]],
        'text-obrazok' => ['ikona' => 'dokument', 'nazov' => 'Text s obrázkom', 'popis' => 'Fotka a vedľa nej text, odrážky, citát a tlačidlá.', 'polia' => [
            'nadpisik' => ['typ' => 'text', 'label' => 'Nadpisík'],
            'nadpis' => ['typ' => 'text', 'label' => 'Nadpis'],
            'text' => ['typ' => 'html', 'label' => 'Text', 'help' => 'Odstavce oddeľte prázdnym riadkom.'],
            'odrazky' => ['typ' => 'zoznam', 'label' => 'Odrážky', 'stlpce' => ['Text']],
            'citat' => ['typ' => 'textarea', 'label' => 'Citát'],
            'citat_autor' => ['typ' => 'text', 'label' => 'Autor citátu'],
            'obrazok' => ['typ' => 'obrazok', 'label' => 'Obrázok'],
            'odznak' => ['typ' => 'text', 'label' => 'Odznak na fotke', 'help' => 'Napríklad „od roku 2016 | pomáhame tam, kde je to najviac treba“.'],
            'tlacidla' => ['typ' => 'zoznam', 'label' => 'Tlačidlá', 'stlpce' => ['Text', 'Odkaz', 'Štýl (plne/obrys)']],
        ]],
        'karty' => ['ikona' => 'balik', 'nazov' => 'Karty s ikonou', 'popis' => 'Mriežka kariet – napríklad spôsoby pomoci.', 'polia' => [
            'nadpisik' => ['typ' => 'text', 'label' => 'Nadpisík'],
            'nadpis' => ['typ' => 'text', 'label' => 'Nadpis'],
            'podnadpis' => ['typ' => 'text', 'label' => 'Veta pod nadpisom'],
            'polozky' => ['typ' => 'zoznam', 'label' => 'Karty', 'stlpce' => ['Ikona', 'Nadpis', 'Text'], 'help' => 'Ikona: balik, srdce, pobyt, hudba, dokument, stit, obalka, telefon, miesto.'],
        ]],
        'kroky' => ['ikona' => 'dokument', 'nazov' => 'Kroky a dokumenty', 'popis' => 'Číslovaný postup a vedľa karta so súbormi na stiahnutie.', 'polia' => [
            'nadpisik' => ['typ' => 'text', 'label' => 'Nadpisík'],
            'nadpis' => ['typ' => 'text', 'label' => 'Nadpis'],
            'text' => ['typ' => 'html', 'label' => 'Úvodný text'],
            'kroky' => ['typ' => 'zoznam', 'label' => 'Kroky', 'stlpce' => ['Nadpis kroku', 'Vysvetlenie']],
            'karta_nadpis' => ['typ' => 'text', 'label' => 'Nadpis karty vpravo', 'def' => 'Tlačivá na stiahnutie'],
            'subory' => ['typ' => 'zoznam', 'label' => 'Súbory', 'stlpce' => ['Názov', 'Popis', 'Odkaz na súbor']],
            'poznamka' => ['typ' => 'html', 'label' => 'Poznámka pod súbormi'],
        ]],
        'projekty' => ['ikona' => 'pobyt', 'nazov' => 'Projekty', 'popis' => 'Tri karty s fotkou, textom a odkazom.', 'polia' => [
            'nadpisik' => ['typ' => 'text', 'label' => 'Nadpisík'],
            'nadpis' => ['typ' => 'text', 'label' => 'Nadpis'],
            'podnadpis' => ['typ' => 'text', 'label' => 'Veta pod nadpisom'],
            'polozky' => ['typ' => 'zoznam', 'label' => 'Projekty', 'stlpce' => ['Obrázok', 'Štítok', 'Nadpis', 'Text', 'Text odkazu', 'Odkaz']],
        ]],
        'clanky' => ['ikona' => 'dokument', 'nazov' => 'Články z redakčného systému', 'popis' => 'Posuvač posledných článkov. Obsah sa berie priamo z článkov.', 'polia' => [
            'nadpisik' => ['typ' => 'text', 'label' => 'Nadpisík', 'def' => 'Články'],
            'nadpis' => ['typ' => 'text', 'label' => 'Nadpis', 'def' => 'Čo je u nás nové'],
            'podnadpis' => ['typ' => 'text', 'label' => 'Veta pod nadpisom'],
            'pocet' => ['typ' => 'cislo', 'label' => 'Počet článkov', 'def' => '8'],
            'kategoria' => ['typ' => 'text', 'label' => 'Len z kategórie (slug)', 'help' => 'Prázdne = zo všetkých kategórií.'],
        ]],
        'aktivity' => ['ikona' => 'srdce', 'nazov' => 'Aktivity z článkov', 'popis' => 'Mriežka kariet (3 a 3) s poslednými článkami — rovnaký vzhľad ako Projekty. Príznak na karte je prvý štítok článku.', 'polia' => [
            'nadpisik' => ['typ' => 'text', 'label' => 'Nadpisík', 'def' => 'Aktivity'],
            'nadpis' => ['typ' => 'text', 'label' => 'Nadpis', 'def' => 'Naše aktivity a nezištná pomoc'],
            'podnadpis' => ['typ' => 'text', 'label' => 'Veta pod nadpisom'],
            'pocet' => ['typ' => 'cislo', 'label' => 'Počet kariet', 'def' => '6'],
            'kategoria' => ['typ' => 'text', 'label' => 'Len z kategórie (slug)', 'help' => 'Prázdne = zo všetkých kategórií.'],
            'tlacidlo' => ['typ' => 'text', 'label' => 'Tlačidlo pod kartami'],
            'odkaz' => ['typ' => 'text', 'label' => 'Odkaz tlačidla', 'help' => 'Napríklad /kategoria/aktivity — výpis článkov z kategórie.'],
            'zaloha' => ['typ' => 'prepinac', 'label' => 'Kým nie sú články, doplniť vzorovými kartami',
                'help' => 'Vypnuté = v sekcii sú len skutočné články z Článkov.'],
            'vzorove' => ['typ' => 'zoznam', 'label' => 'Vzorové karty', 'stlpce' => ['Obrázok', 'Štítok', 'Nadpis', 'Text'],
                'help' => 'Použijú sa, len keď je zapnuté dopĺňanie vyššie a článkov je málo.'],
        ]],
        'galeria' => ['ikona' => 'balik', 'nazov' => 'Galéria', 'popis' => 'Mriežka fotiek so zväčšovaním. Fotky sa berú z Médií.', 'polia' => [
            'nadpisik' => ['typ' => 'text', 'label' => 'Nadpisík', 'def' => 'Galéria'],
            'nadpis' => ['typ' => 'text', 'label' => 'Nadpis'],
            'podnadpis' => ['typ' => 'text', 'label' => 'Veta pod nadpisom'],
            'pocet' => ['typ' => 'cislo', 'label' => 'Počet fotiek', 'def' => '10'],
            'vlastne' => ['typ' => 'zoznam', 'label' => 'Vlastný výber fotiek', 'stlpce' => ['Obrázok', 'Popis'], 'help' => 'Keď tu nie je nič, galéria vezme posledné fotky z Médií.'],
        ]],
        'dve-percenta' => ['ikona' => 'stit', 'nazov' => 'Dve percentá z dane', 'popis' => 'Kroky, údaje pre vyhlásenie a tlačidlo na stiahnutie.', 'polia' => [
            'nadpisik' => ['typ' => 'text', 'label' => 'Nadpisík', 'def' => '2 % z dane'],
            'nadpis' => ['typ' => 'text', 'label' => 'Nadpis'],
            'text' => ['typ' => 'html', 'label' => 'Úvodný text'],
            'kroky' => ['typ' => 'zoznam', 'label' => 'Kroky', 'stlpce' => ['Nadpis kroku', 'Vysvetlenie']],
            'tlacivo' => ['typ' => 'text', 'label' => 'Odkaz na vyhlásenie (PDF)'],
            'udaje' => ['typ' => 'zoznam', 'label' => 'Údaje pre vyhlásenie', 'stlpce' => ['Názov položky', 'Hodnota', 'Kopírovať (ano/nie)']],
            'poznamka' => ['typ' => 'html', 'label' => 'Poznámka pod údajmi'],
        ]],
        'podpora' => ['ikona' => 'banka', 'nazov' => 'Podporte nás', 'popis' => 'Karta s účtami a dve menšie karty vedľa.', 'polia' => [
            'nadpisik' => ['typ' => 'text', 'label' => 'Nadpisík', 'def' => 'Podporte nás'],
            'nadpis' => ['typ' => 'text', 'label' => 'Nadpis'],
            'podnadpis' => ['typ' => 'text', 'label' => 'Veta pod nadpisom'],
            'karta_nadpis' => ['typ' => 'text', 'label' => 'Nadpis karty s účtami', 'def' => 'Finančný dar'],
            'karta_text' => ['typ' => 'text', 'label' => 'Veta pod ním'],
            'ucty' => ['typ' => 'zoznam', 'label' => 'Účty', 'stlpce' => ['Popis', 'IBAN', 'Text odkazu', 'Odkaz', 'Poznámka']],
            'poznamka' => ['typ' => 'html', 'label' => 'Poznámka pod účtami'],
            'karty' => ['typ' => 'zoznam', 'label' => 'Karty vpravo', 'stlpce' => ['Nadpis', 'Text', 'Text tlačidla', 'Odkaz']],
        ]],
        'pribehy' => ['ikona' => 'srdce', 'nazov' => 'Príbehy a ohlasy', 'popis' => 'Tri citáty vedľa seba.', 'polia' => [
            'nadpisik' => ['typ' => 'text', 'label' => 'Nadpisík', 'def' => 'Príbehy'],
            'nadpis' => ['typ' => 'text', 'label' => 'Nadpis'],
            'polozky' => ['typ' => 'zoznam', 'label' => 'Ohlasy', 'stlpce' => ['Citát', 'Kto to povedal']],
            'poznamka' => ['typ' => 'text', 'label' => 'Poznámka pod ohlasmi'],
        ]],
        'partneri' => ['ikona' => 'hudba', 'nazov' => 'Partneri', 'popis' => 'Logá partnerov; firma bez loga sa vypíše názvom.', 'polia' => [
            'nadpisik' => ['typ' => 'text', 'label' => 'Nadpisík', 'def' => 'Partneri'],
            'nadpis' => ['typ' => 'text', 'label' => 'Nadpis'],
            'podnadpis' => ['typ' => 'text', 'label' => 'Veta pod nadpisom'],
            'polozky' => ['typ' => 'zoznam', 'label' => 'Partneri', 'stlpce' => ['Názov', 'Logo', 'Odkaz na web']],
        ]],
        'kontakt' => ['ikona' => 'obalka', 'nazov' => 'Kontakt', 'popis' => 'Kontaktné údaje, siete a formulár.', 'polia' => [
            'nadpisik' => ['typ' => 'text', 'label' => 'Nadpisík', 'def' => 'Kontakt'],
            'nadpis' => ['typ' => 'text', 'label' => 'Nadpis', 'def' => 'Napíšte nám'],
            'text' => ['typ' => 'html', 'label' => 'Úvodný text'],
            'udaje' => ['typ' => 'zoznam', 'label' => 'Kontaktné údaje', 'stlpce' => ['Ikona', 'Popis', 'Hodnota', 'Odkaz'], 'help' => 'Ikona: obalka, telefon, miesto.'],
            'siete' => ['typ' => 'zoznam', 'label' => 'Sociálne siete', 'stlpce' => ['Sieť (facebook/instagram/youtube)', 'Odkaz']],
            'formular' => ['typ' => 'prepinac', 'label' => 'Zobraziť formulár', 'def' => '1'],
            'prijemca' => ['typ' => 'text', 'label' => 'E-mail pre formulár'],
            'prilohy' => ['typ' => 'prepinac', 'label' => 'Umožniť prílohy k správe', 'help' => 'Pod správou pribudne pole na pripojenie súborov.'],
        ]],
        'stranka' => ['ikona' => 'dokument', 'nazov' => 'Obsah zo Stránok', 'popis' => 'Vloží text stránky z redakčného systému — upravuje sa v Stránkach.', 'polia' => [
            'stranka' => ['typ' => 'stranka', 'label' => 'Stránka', 'help' => 'Vyberte stránku zo Stránok. Jej text sa sem vloží a mení sa priamo v nej.'],
            'nadpisik' => ['typ' => 'text', 'label' => 'Nadpisík'],
            'nadpis' => ['typ' => 'text', 'label' => 'Nadpis sekcie', 'help' => 'Prázdne = použije sa názov stránky.'],
            'skryt_nadpis' => ['typ' => 'prepinac', 'label' => 'Nadpis vôbec nezobrazovať'],
        ]],
        'html' => ['ikona' => 'dokument', 'nazov' => 'Vlastný obsah (HTML)', 'popis' => 'Ľubovoľný text alebo HTML na celú šírku.', 'polia' => [
            'nadpisik' => ['typ' => 'text', 'label' => 'Nadpisík'],
            'nadpis' => ['typ' => 'text', 'label' => 'Nadpis'],
            'obsah' => ['typ' => 'html', 'label' => 'Obsah'],
            'pozadie' => ['typ' => 'prepinac', 'label' => 'Svetlé pozadie sekcie'],
        ]],
    ];
}

/** Bloky úvodnej stránky tak, ako sú uložené. */
function ak_blocks(): array {
    static $upratene = null;
    if ($upratene === null) $upratene = ak_uprav_ulozene_bloky();   // jadro po zápise vracia starú hodnotu, preto rovno tieto
    if ($upratene) return $upratene;
    $raw = theme_setting('blocks');
    if ($raw === '') return ak_default_blocks();
    $b = json_decode($raw, true);
    return is_array($b) ? $b : ak_default_blocks();
}
/** Jednorazové úpravy uložených blokov po aktualizácii témy. Vráti upravené bloky, inak prázdne pole. */
function ak_uprav_ulozene_bloky(): array {
    if (theme_setting('mig_clanky') === '1') return [];
    set_theme_setting('mig_clanky', '1');
    $raw = theme_setting('blocks');
    if ($raw === '') return [];                    // úvodná stránka je v pôvodnom stave, netreba nič
    $b = json_decode($raw, true);
    if (!is_array($b)) return [];
    $bez = array_values(array_filter($b, fn($x) => ($x['typ'] ?? '') !== 'clanky'));   // pásik článkov nahradila sekcia Aktivity
    if (count($bez) === count($b)) return [];
    set_theme_setting('blocks', json_encode($bez, JSON_UNESCAPED_UNICODE));
    cache_purge();
    return $bez;
}

function ak_save_blocks(array $b): void { set_theme_setting('blocks', json_encode(array_values($b), JSON_UNESCAPED_UNICODE)); cache_purge(); }

/** Hodnota poľa bloku s predvolenou hodnotou z definície typu. */
function ak_f(array $block, string $key, string $def = ''): string {
    $v = $block['data'][$key] ?? '';
    if ($v !== '') return (string)$v;
    $t = ak_block_types()[$block['typ']]['polia'][$key]['def'] ?? '';
    return $t !== '' ? (string)$t : $def;
}
/** Riadky zoznamu rozdelené na stĺpce podľa zvislej čiary. */
function ak_rows(array $block, string $key): array {
    $out = [];
    foreach (preg_split('/\R/', (string)($block['data'][$key] ?? '')) as $line) {
        if (trim($line) === '') continue;
        $out[] = array_map('trim', explode('|', $line));
    }
    return $out;
}
function ak_col(array $row, int $i, string $def = ''): string { return isset($row[$i]) && $row[$i] !== '' ? (string)$row[$i] : $def; }

/** Adresa obrázka: súbor z Médií, súbor témy alebo celá adresa. */
function ak_img(string $v): string {
    $v = trim($v);
    if ($v === '') return '';
    if (preg_match('~^(https?:)?//~', $v) || str_starts_with($v, 'data:')) return $v;
    if (str_starts_with($v, 'theme:')) return theme_url('assets/img/' . substr($v, 6));
    return url('uploads/' . ltrim($v, '/'));
}

/** Nastavenia témy (kontakty, logo) s predvolenými hodnotami. */
function ak_opt(string $k, string $def = ''): string { return theme_setting('opt_' . $k, $def); }

/** Odstavce z jednoduchého textu; HTML v obsahu zostáva. */
function ak_para(string $text): string {
    $text = trim($text);
    if ($text === '') return '';
    if (preg_match('~<(p|ul|ol|div|h[1-6])\b~i', $text)) return $text;
    $out = '';
    foreach (preg_split('/\R{2,}/', $text) as $p) if (trim($p) !== '') $out .= '<p>' . nl2br(e(trim($p))) . '</p>';
    return $out;
}

/** Ikony používané v blokoch. */
function ak_icon(string $name): string {
    $i = [
        'balik' => '<path d="M3 8l9-5 9 5"/><path d="M3 8v8l9 5 9-5V8"/><path d="M12 13v8"/>',
        'srdce' => '<path d="M12 21s-7-4.5-9.2-9A5.3 5.3 0 0 1 12 7a5.3 5.3 0 0 1 9.2 5c-2.2 4.5-9.2 9-9.2 9z"/>',
        'pobyt' => '<path d="M3 18h18"/><path d="M5 18v-5a7 7 0 0 1 14 0v5"/><path d="M12 3v2"/><path d="M4.5 7.5L6 9M19.5 7.5L18 9"/>',
        'hudba' => '<path d="M9 18V6l10-2v12"/><circle cx="7" cy="18" r="2.5"/><circle cx="17" cy="16" r="2.5"/>',
        'dokument' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5z"/><path d="M14 3v5h5"/><path d="M9 13h6M9 17h4"/>',
        'stit' => '<path d="M12 3l7 3v6c0 4.2-2.9 7.6-7 9-4.1-1.4-7-4.8-7-9V6l7-3z"/><path d="M9.2 12.2l2 2 3.6-3.8"/>',
        'obalka' => '<rect x="3" y="5" width="18" height="14" rx="3"/><path d="M4 7l8 6 8-6"/>',
        'telefon' => '<path d="M5 4h4l2 5-2.5 1.5a12 12 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2.2 2A16 16 0 0 1 3 6.2 2 2 0 0 1 5 4z"/>',
        'miesto' => '<path d="M12 21s7-5.6 7-11a7 7 0 1 0-14 0c0 5.4 7 11 7 11z"/><circle cx="12" cy="10" r="2.6"/>',
        'banka' => '<path d="M3 10l9-6 9 6"/><path d="M5 10v9M19 10v9M9 10v9M15 10v9"/><path d="M3 20h18"/>',
        'stiahnut' => '<path d="M12 3v12"/><path d="M7.5 10.5L12 15l4.5-4.5"/><path d="M4 20h16"/>',
        'nastavenia' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9 2 2 0 1 1-2.8 2.8 1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.5 2 2 0 1 1-4 0 1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.9.3 2 2 0 1 1-2.8-2.8 1.7 1.7 0 0 0 .3-1.9 1.7 1.7 0 0 0-1.5-1 2 2 0 1 1 0-4 1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.9 2 2 0 1 1 2.8-2.8 1.7 1.7 0 0 0 1.9.3h.1a1.7 1.7 0 0 0 1-1.5 2 2 0 1 1 4 0 1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.9-.3 2 2 0 1 1 2.8 2.8 1.7 1.7 0 0 0-.3 1.9v.1a1.7 1.7 0 0 0 1.5 1 2 2 0 1 1 0 4 1.7 1.7 0 0 0-1.5 1z"/>',
        'aktivity' => '<rect x="3" y="4" width="7" height="7" rx="1.6"/><rect x="14" y="4" width="7" height="7" rx="1.6"/><rect x="3" y="13" width="7" height="7" rx="1.6"/><rect x="14" y="13" width="7" height="7" rx="1.6"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
    ][$name] ?? '';
    return $i === '' ? '' : '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $i . '</svg>';
}

/** Úvodná stránka hneď po zapnutí témy – návrh pre nadáciu. */
function ak_default_blocks(): array {
    $b = fn(string $typ, array $data) => ['id' => substr(md5($typ . serialize($data)), 0, 8), 'typ' => $typ, 'on' => 1, 'data' => $data];
    return [
        $b('hero', ['rychlost' => '5000', 'snimky' => implode("\n", [
            'Nadácia Anjelské krídla | Naše krídla sú aj vašimi krídlami | Pomáhame vážne chorým deťom, ich rodinám a všetkým, ktorým sa život zrazu obrátil naruby. | Chcem pomôcť | #podpora | Ako pomáhame | #pomoc | theme:hero-1.svg',
            'Od roku 2016 | Nikto nemá ostať na to sám | Podporujeme mamy, ktoré sa o choré deti starajú samy, rodiny v núdzi aj krízové centrá. | Príbeh nadácie | #o-nas | Napíšte nám | #kontakt | theme:hero-2.svg',
            '2 % z dane | Dve percentá, ktoré vás nič nestoja | Nadácia nedostáva štátne dotácie. Vaše 2 % zo zaplatenej dane menia konkrétne rodiny. | Údaje pre vyhlásenie | #dve-percenta | Podporiť darom | #podpora | theme:hero-3.svg',
            'Dobrovoľníci | Sto percent práce z voľného času | Nadáciu tvoria odborníci a dobrovoľníci, ktorí pomáhajú bez nároku na odmenu. | Pridať sa | #kontakt | Naše projekty | #projekty | theme:hero-4.svg',
        ])]),
        $b('cisla', ['polozky' => implode("\n", [
            '2016 | rok vzniku nadácie', '100 % | práce dobrovoľníkov', '0 € | štátnych dotácií', '2 % | z dane pre nadáciu',
        ])]),
        $b('text-obrazok', [
            'nadpisik' => 'O nadácii', 'nadpis' => 'Nič v živote sa nedeje náhodou',
            'text' => "Nadácia Anjelské krídla vznikla 22. decembra 2016. Nezištne pomáha vážne chorým deťom a ich rodinám, mamám, ktoré sa o choré deti starajú samy, rodinám v núdzi, týraným matkám a deťom, seniorom, krízovým centrám a sociálnym zariadeniam.\n\nNadáciu tvoria odborníci a dobrovoľníci, ktorí pomáhajú vo svojom voľnom čase — bez nároku na odmenu či mzdu. Nadácia nepoberá štátne dotácie a je apolitická.",
            'odrazky' => "Vážne choré deti a ich rodiny\nMamy, ktoré sa starajú samy\nRodiny v núdzi a krízové centrá\nSeniori a sociálne zariadenia",
            'citat' => 'Pomoc, ktorá príde načas, dokáže rodine vrátiť pokoj aj nádej.',
            'citat_autor' => 'Ing. Alexandra Majeríková — zakladateľka nadácie',
            'obrazok' => 'theme:about.svg', 'odznak' => 'od roku 2016 | pomáhame tam, kde je to najviac treba',
            'tlacidla' => "Chcem pomôcť | #podpora | plne\nPotrebujem pomoc | #ziadost | obrys",
        ]),
        $b('karty', [
            'nadpisik' => 'Ako pomáhame', 'nadpis' => 'Štyri spôsoby, ako sa pomoc dostane k ľuďom',
            'podnadpis' => 'Každá žiadosť je iná. Preto pomáhame konkrétne — vecami, financiami aj časom.',
            'polozky' => implode("\n", [
                'balik | Materiálna pomoc | Balíky s potravinami, hygienou, zdravotníckymi pomôckami, oblečením a hračkami — posielame priamo rodinám.',
                'srdce | Finančná pomoc | Príspevok na konkrétnu situáciu — lieky, pomôcky, doprava do nemocnice, nedoplatky či nečakaný výdavok.',
                'pobyt | Pobyty a rehabilitácia | Relaxačné, ozdravné a rehabilitačné pobyty, ktoré rodinám vrátia silu pokračovať ďalej.',
                'hudba | Benefičné podujatia | Koncerty, behy a zbierky, ktoré spájajú ľudí a menia dobrú vôľu na konkrétnu pomoc.',
            ]),
        ]),
        $b('kroky', [
            'nadpisik' => 'Žiadosť o pomoc', 'nadpis' => 'Ako požiadať o pomoc',
            'text' => 'O pomoc môže požiadať rodina, jednotlivec aj zariadenie. Stačí vyplniť dve tlačivá — žiadosť o príspevok a súhlas so spracovaním osobných údajov. Bez oboch, žiaľ, žiadosť nevieme posúdiť.',
            'kroky' => implode("\n", [
                'Stiahnite si obe tlačivá | Žiadosť o príspevok aj súhlas s ochranou osobných údajov.',
                'Vyplňte a podpíšte | Opíšte situáciu čo najkonkrétnejšie a priložte doklady, ktoré ju dokladujú.',
                'Doručte nám ich | E-mailom alebo poštou na adresu nadácie.',
                'Ozveme sa vám | Každú žiadosť posudzuje správna rada nadácie individuálne.',
            ]),
            'karta_nadpis' => 'Tlačivá na stiahnutie',
            'subory' => implode("\n", [
                'Žiadosť o príspevok | Pre žiadateľov o pomoc · PDF | ',
                'Súhlas s ochranou osobných údajov | Povinná príloha k žiadosti · PDF | ',
            ]),
            'poznamka' => 'Vyplnené a podpísané tlačivá pošlite na e-mail nadácie alebo poštou na jej adresu.',
        ]),
        $b('projekty', [
            'nadpisik' => 'Projekty', 'nadpis' => 'Čo robíme počas roka',
            'podnadpis' => 'Dlhodobé programy aj jednorazové zbierky — vždy s konkrétnym cieľom.',
            'polozky' => implode("\n", [
                'theme:card-1.svg | Celoročne | Balíčky pre rodiny | Posielame potraviny, hygienu a pomôcky rodinám, ktoré sa starajú o vážne choré dieťa. | Požiadať o pomoc | #ziadost',
                'theme:card-2.svg | Jar a jeseň | Charitatívne behy | Behy pre deti a rodiny — spájame ľudí, ktorí chcú pomáhať pohybom aj štartovným. | Podporiť podujatie | #podpora',
                'theme:card-3.svg | Benefícia | Benefičné koncerty | Prvý benefičný koncert nadácie v Žiline vyzbieral 2 000 € pre onkologických pacientov. | Chcem sa zapojiť | #kontakt',
            ]),
        ]),
        $b('aktivity', [
            'nadpisik' => 'Aktivity', 'nadpis' => 'Naše aktivity a nezištná pomoc',
            'podnadpis' => 'Čomu sa venujeme počas roka — od konkrétnej pomoci rodinám po podujatia, ktoré spájajú ľudí.',
            'pocet' => '6', 'tlacidlo' => 'Všetky články', 'odkaz' => '/kategoria/aktivity',
            'vzorove' => implode("\n", [
                'theme:card-1.svg | Pomoc rodinám | Balíčky pre rodiny s chorým dieťaťom | Potraviny, hygiena a pomôcky pre rodiny, ktoré sa starajú o vážne choré dieťa. Pomoc posielame každý mesiac.',
                'theme:gal-02.svg | Nemocnice | Prístroje na detské oddelenia | Prispievame na vybavenie, ktoré uľahčí liečbu aj pobyt detí v nemocnici.',
                'theme:card-2.svg | Podujatia | Charitatívne behy pre deti | Behy pre rodiny a deti — spájame ľudí, ktorí chcú pomáhať pohybom aj štartovným.',
                'theme:card-3.svg | Benefície | Benefičné koncerty | Výťažok z koncertov putuje priamo onkologickým pacientom a ich rodinám.',
                'theme:gal-05.svg | Dobrovoľníci | Nezištná pomoc dobrovoľníkov | Takmer celú prácu nadácie robia ľudia bez nároku na odmenu, vo svojom voľnom čase.',
                'theme:gal-08.svg | Celoročne | Pomoc, keď je najhoršie | Jednorazová pomoc rodinám po úraze, diagnóze alebo strate blízkeho.',
            ]),
        ]),
        $b('galeria', [
            'nadpisik' => 'Galéria', 'nadpis' => 'Momenty, ktoré zostávajú v srdciach',
            'podnadpis' => 'Kliknutím obrázok zväčšíte. Prechádzať môžete šípkami alebo potiahnutím prsta.',
            'pocet' => '10',
            'vlastne' => implode("\n", [
                'theme:gal-01.svg | Charitatívny beh pre rodiny', 'theme:gal-04.svg | Radosť je najlepšie poďakovanie',
                'theme:gal-03.svg | Pomoc, ktorá drží pokope', 'theme:gal-02.svg | Benefičný koncert v Žiline',
                'theme:gal-07.svg | Aktivity pre deti a rodičov', 'theme:gal-06.svg | Mama a dieťa — každodenná odvaha',
                'theme:gal-09.svg | Balíčky pripravené na cestu', 'theme:gal-05.svg | Nezabúdame na seniorov',
                'theme:gal-10.svg | Tím dobrovoľníkov nadácie', 'theme:gal-08.svg | Anjelské krídla nad Žilinou',
            ]),
        ]),
        $b('dve-percenta', [
            'nadpisik' => '2 % z dane', 'nadpis' => 'Dve percentá, ktoré vás nič nestoja',
            'text' => 'Nadácia nedostáva štátne dotácie. Vaše 2 % zo zaplatenej dane sú pre nás jedným z najdôležitejších zdrojov pomoci — a vás nestoja nič navyše.',
            'kroky' => implode("\n", [
                'Vypočítajte 2 % | Suma musí byť aspoň 3 €.',
                'Vyplňte údaje nadácie | Do vyhlásenia alebo daňového priznania.',
                'Doručte tlačivo | Na daňový úrad do zákonného termínu.',
            ]),
            'udaje' => implode("\n", [
                'Obchodné meno | Nadácia Anjelské krídla | ano', 'Právna forma | Nadácia | nie',
                'IČO | 50622510 | ano', 'Sídlo | Slovenských dobrovoľníkov 135/30, 010 03 Žilina | ano',
            ]),
            'poznamka' => 'Zamestnanci žiadajú zamestnávateľa o <i>Potvrdenie o zaplatení dane</i> a spolu s <i>Vyhlásením</i> ho doručia daňovému úradu.',
        ]),
        $b('podpora', [
            'nadpisik' => 'Podporte nás', 'nadpis' => 'Tri cesty, ako sa pridať',
            'podnadpis' => 'Každý dar putuje k rodinám, ktoré oň požiadali a ktorých situáciu poznáme.',
            'karta_nadpis' => 'Finančný dar', 'karta_text' => 'Jednorazovo alebo pravidelne — na účet nadácie.',
            'ucty' => implode("\n", [
                'IBAN — účet nadácie | SK37 1100 0000 0029 4603 3398 | | | ',
                'IBAN — transparentný účet | SK23 8330 0000 0027 0189 5491 | Pozrieť pohyby na účte | https://www.fio.sk/ | Na transparentnom účte vidí každý, čo prišlo a čo sme z neho poslali.',
            ]),
            'poznamka' => 'Do poznámky pre prijímateľa môžete uviesť účel daru, napríklad „balíček pre rodinu“.',
            'karty' => implode("\n", [
                '2 % z dane | Rozhodnite o podiele svojej dane. Údaje nájdete o sekciu vyššie. | Zobraziť údaje | #dve-percenta',
                'Čas a partnerstvo | Dobrovoľníctvo, firemné partnerstvo, materiálny dar alebo pomoc s podujatím. | Ozvite sa nám | #kontakt',
            ]),
        ]),
        $b('pribehy', [
            'nadpisik' => 'Príbehy', 'nadpis' => 'Prečo to má zmysel',
            'polozky' => implode("\n", [
                'Keď sme ostali na všetko sami, prišiel balík a s ním pocit, že na nás niekto myslí. | mama dvoch detí',
                'Rehabilitačný pobyt bol prvý týždeň po rokoch, keď sme sa mohli nadýchnuť. | rodina zo Žiliny',
                'Pomoc prišla rýchlo a bez zbytočných otázok. To v takej chvíli znamená veľa. | sociálne zariadenie',
            ]),
            'poznamka' => 'Ohlasy sú ilustračné — nahraďte ich skutočnými príbehmi so súhlasom rodín.',
        ]),
        $b('partneri', [
            'nadpisik' => 'Partneri', 'nadpis' => 'Ďakujeme, že v tom nie sme sami',
            'podnadpis' => 'Firmy a ľudia, ktorí nadáciu podporujú dlhodobo alebo pomohli s konkrétnym projektom.',
            'polozky' => implode("\n", [
                'Aurora | theme:partner-1.svg | ', 'Vitalis | theme:partner-2.svg | ', 'Riečka | theme:partner-3.svg | ',
                'Stavebniny Považie | | ', 'Kaviareň Pod Vežou | | ', 'Autodoprava Kováč | | ',
            ]),
        ]),
        $b('kontakt', [
            'nadpisik' => 'Kontakt', 'nadpis' => 'Napíšte nám',
            'text' => 'Žiadate o pomoc, chcete darovať alebo sa pridať ako dobrovoľník? Ozvite sa — odpovedáme každému.',
            'udaje' => implode("\n", [
                'obalka | E-mail | info@nadaciaanjelskekridla.sk | mailto:info@nadaciaanjelskekridla.sk',
                'telefon | Telefón | +421 948 661 333 | tel:+421948661333',
                'miesto | Sídlo | Slovenských dobrovoľníkov 135/30, 010 03 Žilina | ',
            ]),
            'siete' => "facebook | https://www.facebook.com/\ninstagram | https://www.instagram.com/\nyoutube | https://www.youtube.com/",
            'formular' => '1', 'prijemca' => 'info@nadaciaanjelskekridla.sk',
        ]),
    ];
}

/** Trieda sekcie podľa nastavení v záložke Štýl. */
function ak_section_class(array $block, string $zaklad = ''): string {
    $s = $block['styl'] ?? [];
    $c = ['sek', $zaklad];
    $c[] = match ($s['pozadie'] ?? '') { 'biele' => 'sek--biele', 'svetle' => 'sek--svetle', 'tmave' => 'sek--tmave', default => '' };
    $c[] = match ($s['odsadenie'] ?? '') { 'male' => 'sek--nizke', 'velke' => 'sek--vysoke', default => '' };
    $c[] = ($s['zarovnanie'] ?? '') === 'stred' ? 'sek--stred' : '';
    return implode(' ', array_filter($c));
}

/** Hlavička sekcie: nadpisík, nadpis a veta pod ním. */
function ak_head(array $b): string {
    $nadpisik = ak_f($b, 'nadpisik'); $nadpis = ak_f($b, 'nadpis'); $pod = ak_f($b, 'podnadpis');
    if ($nadpisik === '' && $nadpis === '' && $pod === '') return '';
    return '<header class="sec__head reveal">'
        . ($nadpisik !== '' ? '<p class="eyebrow">' . e($nadpisik) . '</p>' : '')
        . ($nadpis !== '' ? '<h2>' . e($nadpis) . '</h2>' : '')
        . ($pod !== '' ? '<p class="sec__sub">' . e($pod) . '</p>' : '')
        . '</header>';
}

/** Kotva sekcie, aby na ňu viedli odkazy v menu. */
function ak_anchor(array $b): string {
    $map = ['text-obrazok' => 'o-nas', 'karty' => 'pomoc', 'kroky' => 'ziadost', 'projekty' => 'projekty', 'clanky' => 'clanky',
            'galeria' => 'galeria', 'dve-percenta' => 'dve-percenta', 'podpora' => 'podpora', 'partneri' => 'partneri',
            'kontakt' => 'kontakt', 'cisla' => 'cisla', 'hero' => 'top', 'pribehy' => 'pribehy', 'html' => 'blok', 'stranka' => 'stranka', 'aktivity' => 'aktivity'];
    return ($map[$b['typ']] ?? 'blok') . (isset($b['poradie']) && $b['poradie'] > 1 ? '-' . $b['poradie'] : '');
}

/** Odkaz z nastavení: kotva, vlastná adresa alebo cesta v rámci webu. */
function ak_link(string $v): string {
    $v = trim($v);
    if ($v === '') return '#';
    if (preg_match('~^(https?:|mailto:|tel:)~i', $v)) return $v;
    if (str_starts_with($v, '#'))                      // kotva na sekciu úvodnej stránky
        return ak_je_uvod() ? $v : rtrim(url(''), '/') . '/' . $v;
    return url(ltrim($v, '/'));
}

/** Sme na úvodnej stránke, kde sekcie s kotvami naozaj sú? */
function ak_je_uvod(): bool {
    $cesta = $GLOBALS['orbita_path'] ?? null;
    if ($cesta === null) $cesta = trim((string)parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH), '/');
    return trim((string)$cesta, '/') === '';
}

/** Dátum po slovensky, napríklad „14. marca 2026“. */
function ak_datum(string $d): string {
    $ts = strtotime($d);
    if (!$ts) return $d;
    $mes = ['januára', 'februára', 'marca', 'apríla', 'mája', 'júna', 'júla', 'augusta', 'septembra', 'októbra', 'novembra', 'decembra'];
    return (int)date('j', $ts) . '. ' . $mes[(int)date('n', $ts) - 1] . ' ' . date('Y', $ts);
}

/** Ikony sociálnych sietí. */
function ak_soc(string $sit): string {
    $p = [
        'facebook' => '<path d="M14 9h3V5.5h-3C11.8 5.5 10 7.3 10 9.5V12H7.5v3.5H10V23h3.5v-7.5H16l.5-3.5H13.5V9.8c0-.5.3-.8.5-.8z"/>',
        'instagram' => '<rect x="4" y="4" width="16" height="16" rx="5"/><circle cx="12" cy="12" r="3.6"/><circle cx="17" cy="7" r="1.1" fill="currentColor" stroke="none"/>',
        'youtube' => '<rect x="3" y="6" width="18" height="12" rx="4"/><path d="M11 10l4 2-4 2z" fill="currentColor"/>',
    ][$sit] ?? '<circle cx="12" cy="12" r="8"/>';
    $fill = $sit === 'facebook' ? 'currentColor' : 'none';
    return '<svg viewBox="0 0 24 24" fill="' . $fill . '" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

/** Vzorové články pre blok Aktivity — redaktor ich potom prepíše vlastnými. */
function ak_vzorove_clanky(): array {
    return [
        ['Balíčky pre rodiny s vážne chorým dieťaťom', 'balicky-pre-rodiny', 'Potraviny, hygienu a pomôcky posielame rodinám každý mesiac. Pomoc smeruje tam, kde ju potvrdí sociálny pracovník alebo lekár.', 'Pomoc rodinám', 'theme:card-1.svg'],
        ['Prístroje pre detské oddelenia nemocníc', 'pristroje-pre-nemocnice', 'Prispievame na vybavenie, ktoré uľahčí liečbu aj samotný pobyt detí v nemocnici — od monitorov po hračky do čakární.', 'Nemocnice', 'theme:gal-02.svg'],
        ['Charitatívne behy pre deti a rodiny', 'charitativne-behy', 'Behy spájajú ľudí, ktorí chcú pomáhať pohybom. Celé štartovné putuje konkrétnej rodine alebo oddeleniu.', 'Podujatia', 'theme:card-2.svg'],
        ['Benefičné koncerty v Žiline', 'beneficne-koncerty', 'Prvý benefičný koncert nadácie vyzbieral 2 000 eur pre onkologických pacientov. V koncertoch pokračujeme každý rok.', 'Benefície', 'theme:card-3.svg'],
        ['Dobrovoľníci, ktorí pomáhajú bez nároku na odmenu', 'dobrovolnici', 'Takmer celú prácu nadácie robia ľudia vo svojom voľnom čase. Vďaka nim ide na pomoc takmer každé darované euro.', 'Dobrovoľníci', 'theme:gal-05.svg'],
        ['Pomoc vtedy, keď je najhoršie', 'pomoc-ked-je-najhorsie', 'Jednorazová pomoc rodinám po úraze, náhlej diagnóze alebo strate blízkeho. Vybavujeme ju v priebehu niekoľkých dní.', 'Celoročne', 'theme:gal-08.svg'],
    ];
}

/** Stránky pod „O nás" podľa pôvodného webu nadácie — vytvoria sa na úpravu. */
function ak_stranky_o_nas(): array {
    return [
        ['Poslanie nadácie', 'poslanie', '<h2>Poslanie NADÁCIE ANJELSKÉ KRÍDLA je:</h2><ul><li><strong>Materiálna pomoc</strong> – Balíky pre rodiny, ktoré potrebujú podať pomocnú ruku (poriadne zabalené trvanlivé potraviny, knihy, školské pomôcky, hygienické potreby, zdravotné pomôcky, odevy, hračky)</li><li><strong>Finančná pomoc</strong> – Nezištné finančné dary od darcov pre deti so zdravotným znevýhodnením na rehabilitácie, terapie, vitamíny, lieky a iné nevyhnutné náklady.</p><p>Výpomoc rodinám v núdzi na potraviny, drogériu a základné životné náklady.</li><li><strong>Relaxačné, ozdravujúce a rehabilitačné pobyty</strong> – Ozdravovacie pobyty vďaka nezištnej podpore darcov a partnerov pre deti so zdravotným znevýhodnením a ich rodičov</li></ul>'],
        ['Etický kódex nadácie', 'eticky-kodex-nadacie', '<h2>ETICKÝ KÓDEX NADÁCIE ANJELSKÉ KRÍDLA</h2><p><strong>Nadácia Anjelské Krídla je apolitickou organizáciou.</strong> Nespolupracuje a nesympatizuje so žiadnou politickou stranou ani hnutím. Akékoľvek spájanie s takýmito politickými stranami alebo hnutiami prebieha bez súhlasu nadácie.</p><ol><li><strong>NADÁCIU ANJELSKÉ KRÍDLA</strong> sme založili, aby plnila poslanie: pravidelne pomáhať rodinám v núdzi, matkám s ťažko chorými deťmi, rodinám s ťažko chorými deťmi, matkám v núdzi s deťmi, človeku v núdzi.</li><li>Všetku našu činnosť vykonávame nezištne, bez nároku na akúkoľvek formu honoráru alebo odmeny.</li><li>Budeme dbať, aby bola vždy dodržaná <strong>ÚPLNÁ ADRESNOSŤ, PROFESIONALITA A TRANSPARENTNOSŤ.</strong></li><li>Súhlasy s ochranou osobných údajov budú vždy dodržané, ako aj ochrana súkromia darcu aj obdarovaného.</li><li>Finančné dary, ktoré darca určí na darovanie, budú vždy odoslané v plnej výške obdarovanému. <strong>VŽDY BUDE ZACHOVANÉ ODOSLANIE PLNEJ VÝŠKY FINANČNÉHO DARU.</strong></li><li>Príjemcov nezištnej finančnej pomoci, ktorá bude neadresná (darca neuvedie meno), určí tím správnej rady nadácie alebo odborník z radu dobrovoľníkov nadácie, s ktorými je nadácia v kontakte a sú schopní objektívne zhodnotiť sociálnu alebo zdravotnú situáciu príjemcu, teda sú z oblasti, ktorá rieši daný problém príjemcu. Nadácia Anjelské Krídla je po celý čas pomoci v kontakte s každou rodinou, ktorej pomáha a situáciu si priebežne overuje. Eviduje všetky potrebné podklady a súhlasy.</li><li>Raz ročne sú na webovej stránke zverejnené výsledky o hospodárení <strong>VÝROČNÁ SPRÁVA.</strong></li><li>Naším cieľom a poslaním je <strong>POMÁHAŤ ĽUĎOM.</strong></li><li>Zakladatelia neziskovej organizácie Nadácie Anjelské Krídla, členovia správnej rady, dozornej rady vykonávajú svoju činnosť <strong>zdarma a nezištne</strong>, bez nároku na akúkoľvek formu honoráru alebo plat.</li><li>Nadácia Anjelské Krídla nedostáva od štátu žiadnu pravidelnú dotáciu, preto pomáha v rámci jej možností.</li></ol><p>Toto prehlásenie potvrdzuje Ing. Alexandra Majeríková, zakladateľka a správkyňa Nadácie Anjelské Krídla s členmi správnej rady v Žiline dňa 22. 12. 2016</p>'],
        ['Výročné správy', 'vyrocne-spravy', '<p><strong>VÝROČNÉ SPRÁVY NADÁCIE ANJELSKÉ KRÍDLA:</strong></p><ul><li><a href="https://nadaciaanjelskekridla.sk/wp-content/uploads/2026/03/vyrocna_sprava_nadacie_2025.pdf">Výročná správa nadácie za rok 2025</a></li><li><a href="https://nadaciaanjelskekridla.sk/wp-content/uploads/2025/04/vyrocna_sprava_nadacia_anjelske_kridla_2025.pdf">Výročná správa nadácie za rok 2024</a></li><li><a href="https://nadaciaanjelskekridla.sk/wp-content/uploads/2024/04/vyrocna-sprava-2023.pdf">Výročná správa nadácie za rok 2023</a></li><li><a href="https://nadaciaanjelskekridla.sk/wp-content/uploads/2023/04/vyrocna_sprava_2022.pdf">Výročná správa nadácie za rok 2022</a></li><li><a href="https://nadaciaanjelskekridla.sk/wp-content/uploads/2022/03/Vyrocna-sprava-2021-Nadacia.pdf">Výročná správa nadácie za rok 2021</a></li><li><a href="https://nadaciaanjelskekridla.sk/wp-content/uploads/2021/06/výročná-správva-2020-nAK.pdf">Výročná správa nadácie za rok 2020</a></li><li><a href="https://nadaciaanjelskekridla.sk/wp-content/uploads/2020/06/SCAN0013.pdf">Výročná správa nadácie za rok 2019</a></li><li><a href="https://nadaciaanjelskekridla.sk/wp-content/uploads/2019/06/Vyrocna-sprava-nadacia-2018.pdf">Výročná správa nadácie za rok 2018</a></li><li><a href="https://nadaciaanjelskekridla.sk/wp-content/uploads/2019/04/vyrocna-sprava-nadacie-anjelske-kridla-2017.pdf">Výročná správa nadácie za rok 2017</a></li><li><a href="https://nadaciaanjelskekridla.sk/wp-content/uploads/2017/05/V%C3%BDro%C4%8Dn%C3%A1-spr%C3%A1va-NAD%C3%81CIA-ANJELSK%C3%89-KR%C3%8DDLA-ZA-ROK-2016.pptx">Výročná správa nadácie za rok 2016</a></li></ul>'],
        ['Informácie pre žiadateľov o pomoc', 'aktivity-nadacie', '<h2>Dôležité informácie pre žiadateľov o pomoc. Poprosíme prečítať si ich. Ďakujeme.</h2><h2>Aké má účty Nadácia Anjelské Krídla?</h2><p>Hlavný účet: Tatra banka, a.s / SWIFT kód (BIC) TATRSKBX SK37 1100 0000 0029 4603 3398</p><p>Transparentný účet: Fio banka, a.s. / SWIFT kód (BIC) FIOZSSKBAXXX <a href="https://ib.fio.sk/ib/transparent?a=2701895491">SK23 8330 0000 0027 0189 5491</a></p><p>https://ib.fio.sk/ib/transparent?a=2701895491</p><p>PayPal účet nájdete na úvodnej stránke www.nadaciaanjelskekridla.sk</p><h2>Komu a na aké účely môže Nadácia Anjelské Krídla poskytnúť podporu?</h2><p>Nadácia pomáha matkám s deťmi s ťažkým zdravotným znevýhodnením, rodinám s deťmi s ťažkým zdravotným znevýhodnením. Výzva o pomoc je zverejnená výhradne na základe súhlasu.</p><p>N<strong>adácia si vyhradzuje právo vyjadriť sa žiadateľovi do 3 týždňov od prijatia žiadosti,</strong> ak je schopná, má možnosti a kapacitu splniť žiadateľovu požiadavku o pomoc. <strong>V inom prípade budú dokumenty a žiadosti skartované</strong>, ak nadácia nemá možnosti požiadavke vyhovieť a nebude žiadateľ kontaktovaný.</p><p>Všetky bližšie informácie nájdete: https://nadaciaanjelskekridla.sk/ a https://nadaciaanjelskekridla.sk/aktivity-nadacie/</p><p><strong>Treba Žiadosť o poskytnutie nadačného príspevku vyplniť do špeciálneho tlačiva?</strong></p><p>Áno, tlačivo (Žiadosť o poskytnutie nadačného príspevku žiadateľa o pomoc) je dostupné na stiahnutie spolu so súhlasom s ochranou osobných údajov na úvodnej oficiálnej webovej stránke nadácie www.nadaciaanjelskekridla.sk. Potrebné prefotené podklady, ktoré musia byť súčasťou Žiadosti o poskytnutie nadačného príspevku (ktoré podklady treba poslať, je uvedené v žiadosti) a poriadne vyplnenú žiadosť, vlastnoručne podpísanú, treba zaslať doporučene na poštovú adresu, ktorú nájdete v kontaktoch. Taktiež musí byť podpísané prehlásenie (ktoré je súčasťou dokumentu Žiadosť o poskytnutie nadačného príspevku) o tom, že všetky údaje v žiadosti sú pravdivé, odpovedajú skutočnosti a sú poskytované dobrovoľne a so súhlasom žiadateľa. Žiadosť s potrebnými podkladmi sa zasiela iba doporučene a poštou, nie mailom ani na Messenger. Ak žiadateľ má korešpondenčnú adresu inú, ako adresu trvalého bydliska, treba v žiadosti uviesť aj túto informáciu. Nadácia neberie do úvahy Žiadosti zaslané na mail alebo FB Messenger. Žiadosť musí byť vytlačená, poriadne vypísaná, podpísaná žiadateľom a spolu s potrebnými podkladmi odoslaná doporučene na adresu nadácie.</p><h2>Koho údaje v Žiadosti o poskytnutie nadačného príspevku sa musia uvádzať?</h2><p>Pokiaľ sa jedná o osobu, ktorá má zákonného zástupcu, uvádzajú sa aj údaje zákonného zástupcu. Všetko je uvedené v žiadosti, čo treba vyplniť aj zaslať. Buď je to samotný žiadateľ (kto potrebuje nadačný príspevok), ako aj jeho zákonný zástupca (rodič, opatrovník, pestún). Pokiaľ sa jedná o opatrovníka alebo pestúna, prípadne starého rodiča a rodiča, ktorému bolo dieťa zverené do starostlivosti, dokladá sa nám aj kópia rozhodnutia súdu.</p><p>Taktiež v žiadosti treba uviesť meno opatrovníka / štatutárneho zástupcu, prípadne iné osoby, ktorá je oprávnená konať za príjemcu daru v zmluvných záležitostiach. V prípade, že koná za príjemcu daru viac ako jedna osoba, treba to uviesť.</p><h2>Musíme mať zriadený konkrétny bankový účet, ak chcem požiadať o pomoc?</h2><p>Nemusíte. Môžete použiť svoj účet, ak je vedený na predkladateľa žiadosti/ zákonného zástupcu. V žiadosti podpisujete prehlásenie o pravdivosti údajov a taktiež vypisujete informáciu, kde uvádzate aktuálny účet, na ktorý má byť dar odoslaný.</p><h2>Kto je osoba v Žiadosti o poskytnutie nadačného príspevku, ako kontaktná osoba?</h2><p>Kontaktná osoba je tá, ktorá spolupracuje a komunikuje s nadáciou v priebehu vybavovania žiadosti a počas celého poskytovania pomoci. Telefónne číslo a kontakt uvádza žiadateľ do žiadosti. Nadácia v prípade, že je schopná poskytnúť pomoc, kontaktuje žiadateľa a taktiež si následne overí situáciu.</p><h2>Čo mám vyplniť v žiadosti?</h2><p>K žiadosti sa prikladá čo najviac informácií potrebných na posúdenie (všetko je uvedené v žiadosti, čo treba priložiť)</p><p>Fyzická osoba dokladuje zdravotný stav, kópiu ZŤP/P preukazu, kalkuláciu či proforma faktúru od dodávateľa pomôcky, služby, liečby, ďalej popis pomôcky, stručné opísanie finančnej situácie a podobne. Pokiaľ sa jedná o zakúpenie zdravotníckej pomôcky, cenová kalkulácia či proforma faktúra pomôcky, služby, liečby, presný opis pomôcky a podobne. Znovu je to individuálne v nadväznosti na predmet žiadosti. Ak by niečo v žiadosti chýbalo, budeme Vás kontaktovať. Popíšte stručne, zrozumiteľne a jasne o akú podporu žiadate. Fotografie na zverejnenie výzvy (v prípade, ak žiadateľ chce požiadať o výzvu na rehabilitácie a pomoc) sa zasielajú až po jej schválení. Nadácia bude v prípade schválenia kontaktovať žiadateľa. <strong><em>Poprosíme citlivé informácie neposielať v elektronickej forme, SMS ani na Messenger.</em></strong></p><p>Doložte kópiu aktuálnej lekárskej správy o zdravotnom stave žiadateľa, prípadne rozhodnutia orgánov verejnej správy o poskytnutí alebo zamietnutí príspevku na starostlivosť, rozhodnutie súdu o opatrovníctvo, či iný dokument, ktorý je dôležitý z hľadiska posúdenia žiadosti.</p><p>Posudzovatelia tak lepšie pochopia, v akom prostredí žijete, aké problémy riešite, čo by ste chceli zlepšiť alebo zrealizovať. Nemenej dôležité sú aj vaše ciele, ktoré by mali odrážať riešenie konkrétnych problémov. Prípadne je možná osobná návšteva z nadácie na posúdenie situácie.</p><h2>Je možné, aby jeden žiadateľ podal viac žiadostí a kto posudzuje žiadosť?</h2><p>Áno. Ak je v situácii, ktorá si vyžaduje pomoc, môže požiadať nadáciu o opätovnú podporu v núdzi. Žiadosť posudzujú naši odborníci.</p><h2>Aký je postup pri odsúhlasení mojej žiadosti?</h2><p>Na základe vašej žiadosti, ktorú nadácia obdrží doporučene poštou a ktorá bude poriadne vypísaná a podpísaná a bude obsahovať všetky potrebné doklady a v prípade, že nadácia je schopná a má možnosti VÁM podať pomocnú ruku, Vás bude nadácia kontaktovať. Ak Vám bude schválený príspevok/DAR, ktorý ste uviedli v žiadosti, nadácia VÁS bude kontaktovať a následne na účet, ktorý je uvedený v žiadosti Vám odošle dar do tridsiatich dní. Ak nadácia nie je schopná podať pomocnú ruku a nebude Vás kontaktovať do 21 dní od Vášho odoslania žiadosti, podklady budú skartované.</p><p>Finančné nezištné dary od darcov, ktoré nabehnú na účet nadácie pre konkrétneho žiadateľa o pomoc na jeho meno, budú odoslané na základe poriadne vyplnenej a evidovanej žiadosti o príspevok do 14 dní. Dar od darcu (jeho iniciálky a dátum odoslania daru budú uvedené spolu so sumou na webovej stránke nadácie v kolonke darcovia), viď link: https://nadaciaanjelskekridla.sk/darcovia/. Celé meno darcu nadácia bez zaslania súhlasu darcu na webovej stránke nezverejní.</p><p>V prípade, ak darca bude chcieť zverejniť jeho celé meno, je potrebné nadácii poslať písomný súhlas na oficiálny mail: info@nadaciaanjelskekridla.sk. Prípadne môže darca poslať dar na transparentný účet, kde je automaticky jeho meno uvedené pri platbe. Poprosíme uviesť aj meno obdarovaného, kvôli priradeniu daru.</p><h2>Čo treba urobiť, ak chcem uverejniť výzvu na pomoc, keď už som evidovaný v nadácii?</h2><p>Treba poslať na oficiálny mail info@nadaciaanjelskekridla.sk písomnú žiadosť o výzvu. Následne bude nadáciou kontaktovaný žiadateľ o jej overení a aktualizovaní.</p><h2>Prečo nadácia nezdieľa výzvy z iných darcovských portálov?</h2><p>Nadácia si overuje vlastné príbehy, ktoré si sama overila (Žiadosť o pomoc a lekárske správy, situácia v rodine, komunikácia so žiadateľom, výzvy sú vždy overené a následne nadácia podáva pomocnú ruku a je v kontakte so žiadateľom o pomoc po celý čas poskytovania pomoci), Nadačné pravidlá a zameranie, Darcovská identita a ochrana osobných údajov, Vlastné pravidlá a zameranie, Technické a finančné stránky, Kapacitné limity, Zodpovednosť za transparentnosť</p><p>Nadácia Anjelské Krídla zdieľa výhradne iba tie výzvy na pomoc, ktoré sama overuje, spracuje a nesie zároveň 100 % právnu a morálnu záruku.</p><h2>Aký je postup schválenia / neschválenia mojej žiadosti?</h2><p>Ak ste poslali do nadácie podklady na adresu bez podpísaného SÚHLASU S OCHRANOU OSOBNÝCH ÚDAJOV, ktorý môžete nájsť na našej webovej stránke a je aj súčasťou žiadosti o príspevok, nadácia podľa zákona o ochrane osobných údajov musí ihneď podklady skartovať. Ak ste poslali do nadácie doporučene, úplnú a vypísanú žiadosť s potrebnými podkladmi aj so súhlasom, <strong>nadácia si vyhradzuje právo vyjadriť sa žiadateľovi do 3 týždňov od prijatia žiadosti,</strong> ak je schopná, má možnosti a kapacitu splniť žiadateľovu požiadavku o pomoc. <strong>V inom prípade budú dokumenty a žiadosti skartované</strong>, ak nadácia nemá možnosti požiadavke vyhovieť a nebude žiadateľ kontaktovaný. Nadácia vedie Protokol o likvidácii osobných údajov.</p><p>Nadácia si vyhradzuje právo zrušiť evidenciu žiadateľa o pomoc, ak nadácia už nie je schopná žiadateľovi vyhovieť v jeho požiadavkách alebo pomôcť. Nadácia bude žiadateľa o vyradení z evidencie informovať formou mailu. Ak žiadateľ, ktorý je evidovaný v nadácii, chce z nejakého dôvodu zrušiť evidenciu a už nepožaduje pomoc zo strany nadácie, je nevyhnutné nadáciu informovať e-mailom. Nadáciu Anjelské Krídla môžete kontaktovať na oficiálny mail a informovať sa o možnej pomoci a podpore na info@nadaciaanjelskekridla.sk</p><p><em><strong>NADÁCIA ANJELSKÉ KRÍDLA pomáha v rámci jej možností.</strong></em> Je apolitická. Pomáha vďaka darcom, partnerom a ľuďom dobrej vôle. Taktiež vďaka 2 % z darovania dane na pomoc ľuďom. Nadácia Anjelské Krídla je tvorená z odborníkov a dobrovoľníkov, ktorí pomáhajú vo svojom voľnom čase bez nároku na odmeny alebo plat. Nadácia nepoberá dotácie od štátu.</p><h2>Kde kontaktovať nadáciu, ak mám otázky?</h2><p>Oficiálny mail: info@nadaciaanjelskekridla.sk</p></p>'],
        ['Verejné zbierky', 'verejne-zbierky', '<ul><li><a href="#b0c787a293b5886d6">Verejná zbierka od 1. 8. 2018 – 27. 7. 2019 zapísaná pod číslom 000-2018-020045, Ministerstvo vnútra SR</a></li><li><a href="https://nadaciaanjelskekridla.sk/wp-content/uploads/2019/09/Rozhodnutie-str-1-web.jpeg">Rozhodnutie str. 1</a></li><li><a href="https://nadaciaanjelskekridla.sk/wp-content/uploads/2019/09/Rozhodnutie-str-2-web.jpeg">Rozhodnutie str. 2</a></li><li><a href="https://nadaciaanjelskekridla.sk/wp-content/uploads/2019/09/Rozhodnutie-str-3-web.jpeg">Rozhodnutie str. 3</a></li><li><a href="https://nadaciaanjelskekridla.sk/wp-content/uploads/2019/09/predbezna-spr-web.jpeg">Predbežná správa str. 1</a></li><li><a href="https://nadaciaanjelskekridla.sk/wp-content/uploads/2019/09/predbezna-sprava-web.jpeg">Predbežná správa str. 2</a></li><li><a href="https://nadaciaanjelskekridla.sk/wp-content/uploads/2019/09/zaverecna-sprava-str1-web.jpeg">Záverečná správa str. 1</a></li><li><a href="https://nadaciaanjelskekridla.sk/wp-content/uploads/2019/09/zaverecna-sprava-str-2-web.jpeg">Záverečná správa str. 2</a></li><li><a href="https://nadaciaanjelskekridla.sk/wp-content/uploads/2019/09/zaverecna-sprava-str-3-web.jpeg">Záverečná správa str. 3</a></li></ul><p>Ministerstvo vnútra SR listom zo dňa 4. 2. 2020 potvrdilo, že verejná zbierka, ktorá bola vykonávaná v dňoch od 01. 08. 2018 do 31. 07. 2019 obsahuje všetky náležitosti podľa par. 13 ods. 4 zákona č. 162/2014 Z. z. o verejných zbierkach.</p><p>Ing. Alexandra Majeríková, správca nadácie</p>'],
        ['Spontánne zbierky', 'spontanne-zbierky', '<h2>SPONTÁNNA ZBIERKA PRE NADÁCIU ANJELSKÉ KRÍDLA</h2><h4>Realizácia spontánnych zbierok závisí iba od Vašich nápadov, chuti pomôcť ťažko chorým deťom, ľuďom v núdzi a rodinám.</h4><h4>ĎAKUJEME ZA KAŽDÚ POMOC.</h4><p>Môže to byť napríklad forma dobrovoľných príspevkov do pokladničiek umiestnených u vás v organizácii alebo na nejakom podujatí. Dobrovoľného vstupného na kultúrne, športové či iné podujatie. Zorganizovanie charitatívnej benefičnej výstavy, podujatia. Veľmi si ceníme váš čas, nápady a ochotu motivovať ľudí, deti, verejnosť na pomoc rodinám z NADÁCIE ANJELSKÉ KRÍDLA.</p><p>STAŇTE SA REALIZÁTOROM spontánnej zbierky. Zapojiť sa môžu školy, firmy, aj neziskové organizácie, záujmové združenia či jednotlivci.</p><p>Pečiete koláčiky, zapájate mládež do športu alebo robíte iné krásne veci? Budeme šťastní, ak ukážete ľuďom spôsob, ako sa dá pomôcť.</p>'],
        ['Ochrana osobných údajov', 'ochrana-osobnych-udajov', '<p>NADÁCIA ANJELSKÉ KRÍDLA, so sídlom Slovenských Dobrovoľníkov 135/30, 010 03 Žilina, IČO 50622510, zapísaná v Registri nadácií Ministerstva vnútra SR pod reg. č. 203/Na-2002/1152 (ďalej len „Nadácia“) sa ako prevádzkovateľ pri spracovaní osobných údajov vo vysokej miere stará o ich zabezpečenie. Dňa 25. 5. 2018 nadobudlo účinnosť Nariadenie Európskeho parlamentu a Rady EÚ 2016/679 o ochrane fyzických osôb pri spracúvaní osobných údajov a o voľnom pohybe takýchto údajov (ďalej len „<strong>Nariadenie</strong> <strong>GDPR</strong>“), ako i zákon č. 18/2018 Z. z. o ochrane osobných údajov (ďalej len „<strong>Zákon</strong> <strong>GDPR</strong>“), spolu aj ako GDPR (ďalej len „<strong>GDPR</strong>“).</p><p><strong>PREVÁDZKOVATEĽ</strong></p><p>Nadácia sa zameriava na oblasť hmotnej a inej pomoci pre žiadateľov, finančnej pomoci a zabezpečovaním relaxačných, ozdravujúcich a rehabilitačných pobytov v zmysle zákona o nadáciách a Zakladateľskej listiny. V tejto súvislosti spracováva osobné údaje, vrátane zdravotných údajov, ktoré sú v zmysle GDPR považované za citlivé údaje. Citlivé údaje majú vyššiu mieru ochrany v Nadácii, a to tak po stránke organizačnej (osobitné procesy spracovania osobných údajov), personálnej (vyhradené osoby s prístupom k nim), aj technickej (šifrovanie, zálohovanie, atď.). Nadácia je voči žiadateľom v postavení prevádzkovateľa. Prevádzkovateľom je v zmysle GDPR akákoľvek osoba, ktorá sa rozhodla vykonávať činnosť, ktorej súčasťou je okrem iného aj spracúvanie osobných údajov, pričom táto určuje účely a prostriedky ich spracovania.</p><p><strong>Kontaktné údaje</strong></p><p>NADÁCIA ANJELSKÉ KRÍDLA<br> Slovenských dobrovoľníkov 135/30<br> 010 03 Žilina<br> Oficiálny e-mail: info@nadaciaanjelskekridla.sk</p><p><strong>DRUHY OSOBNÝCH ÚDAJOV</strong></p><p>Osobným údajom je akákoľvek informácia, resp. ich kombinácia, týkajúca sa fyzickej osoby, na základe ktorej/ých ju možno konkrétne identifikovať. Osobnými údajmi sú buď kombinácie „všeobecnejších“ osobných údajov (napr. meno, priezvisko a e-mail), alebo v niektorých prípadoch postačuje aj jeden identifikačný nezameniteľný osobný údaj (napr. rodné číslo, č. OP a pod.).</p><p>Nadácia spracováva tieto kategórie osobných údajov:<br> meno, priezvisko, e-mailová adresa, tel. č., č. OP, č. pasu, zdravotné údaje, trvalý pobyt, fotografia, číslo účtu, finančná situácia, dátum narodenia, rodné číslo</p><p><strong>Zdroje získavania osobných údajov</strong></p><p>Nadácia získava Vaše osobné údaje:</p><ul><li>priamo od Vás pri žiadosti o pomoc</li><li>od tretích osôb v prípade, že takáto osoba požiada o pomoc pre iného.</li></ul><p><strong>ÚČEL SPRACOVANIA OSOBNÝCH ÚDAJOV</strong></p><p>Vaše osobné údaje sú spracovávané iba na účely predmetu činnosti nadácie.</p><p>V praxi to znamená na účely:</p><ul><li>evidencie žiadateľov o pomoc</li><li>overenia uvádzaných skutočností žiadateľmi</li><li>zverejnenia na účely propagácie nadácie alebo upozornenia verejnosti na potrebu pomoci – za splnenia zákonných predpokladov</li><li>postúpenie tretím osobám v prípade potreby (cest. kancelárie, spoločnostiam organizujúcim rôzne podujatia a pod.)</li><li>zabezpečenia vybavenia žiadosti</li><li>zverejnenia svojej fotografie tváre/videa na tabuli Nadácie</li><li>zverejnenia svojej fotografie na nadačnej web stránke <a href="https://www.nadaciaanjelskekridla.sk">nadaciaanjelskekridla.sk</a></li><li>zverejnenia svojej fotografie na sociálnych sieťach, ktoré spolupracujú s nadáciou (ako Facebook, Twitter, Instagram, LinkedIn a pod.)</li><li>zverejnenia svojej fotografie v tlačových a propagačných materiáloch nadácie</li><li>zverejnenia svojej tváre vo video prezentačných materiáloch nadácie.</li></ul><p>Pri vyhotovovaní obrazového, zvukového a obrazovo-zvukového záznamu Nadácia dbá, aby nebolo neprimeraným spôsobom zasiahnuté do práv a oprávnených záujmov dotknutej fyzickej osoby.</p><p><strong>Právny základ spracovania osobných údajov</strong></p><p>Právnym základom pre toto spracúvanie môže byť podľa konkrétnej situácie:</p><ul><li>na základe súhlasu na jeden alebo viac konkrétnych účelov</li><li>z dôvodu plnenia zmluvy</li><li>plnenie zákonnej povinnosti</li><li>z dôvodu oprávneného záujmu.</li></ul><p><strong>Následky neposkytnutia osobných údajov</strong></p><p>V prípade, ak je právnym základom pre spracúvanie Vašich osobných údajov zákonná povinnosť, neposkytnutím osobných údajov môže dôjsť k neposkytnutiu služieb Nadáciou.</p><p>V prípade, ak je právnym základom pre spracúvanie Vašich osobných údajov uzatvorenie alebo plnenie zmluvného vzťahu, následkom bude nemožnosť uzatvoriť takúto zmluvu. Poskytnutie Vašich osobných údajov je však dobrovoľné.</p><p>V prípade, ak je právnym základom pre spracúvanie Vašich osobných údajov oprávnený záujem, ste povinní toto spracúvanie strpieť, s možnosťou práva namietať takéto spracovávanie.</p><p>V prípade, ak je právnym základom pre spracúvanie Vašich osobných údajov súhlas, jeho neudelením nemôže dôjsť k poskytnutiu služieb Nadáciou.</p><p><strong>Príjemcovia Vašich osobných údajov</strong></p><p>Za účelom možnosti poskytovať Vám komplexné a kvalitné služby Nadácie je nevyhnutné, aby Vaše osobné údaje boli poskytnuté vybraným osobám, spolupracujúcim s Nadáciou. Ide o servisné spoločnosti, ako advokátske kancelárie, účtovné a daňové spoločnosti, príslušné štátne orgány a ďalšie osoby nevyhnutné k riadnej činnosti Nadácie.</p><p>Nadácia pri výbere zmluvných partnerov dbá na ich spoľahlivosť a v zmluve so zmluvným partnerom sú vždy určené aj pravidlá ochrany osobných údajov.</p><p><strong>Osobitný režim udelenia súhlasu na spracovanie osobných údajov</strong></p><p>V prípade, ak je právnym základom pre spracúvanie Vašich osobných údajov Váš súhlas, pri jeho neposkytnutí nemôže dôjsť k poskytovaniu služieb zo strany Nadácie.</p><p>Takýto súhlas môžete kedykoľvek odvolať, a to doručením oznámenia Nadácie na jej kontaktné údaje uvedené vyššie. Obsahom oznámenia musí byť jednoznačné odvolanie udeleného súhlasu.</p><p>Odvolaním súhlasu na spracovanie osobných údajov nie je dotknutá zákonnosť spracovania osobných údajov vykonaná pred odvolaním.</p><p>Odvolaním Vášho súhlasu však automaticky nemusí dôjsť ku skončeniu spracovania tých Vašich osobných údajov, ktoré spracováva Nadácia na inom právnom základe, o čom sa môžete u nej informovať (napr. na základe zákona o archivácii, účtovníctve a pod.).</p><p><strong>Aké sú Vaše práva</strong></p><p>GDPR Vám umožňuje využiť v súvislosti so spracovávaním Vašich osobných údajov nasledovné práva:</p><ul><li>máte právo sa obrátiť na Nadáciu a požadovať prístup k Vašim osobným údajom (potvrdenie o tom, či sa spracovávajú Vaše osobné údaje),</li><li>máte právo na informácie o zdroji, z ktorého pochádzajú osobné údaje,</li><li>máte právo na informácie, aké Vaše osobné údaje sa spracovávajú,</li><li>máte právo na výmaz, opravu a právo namietať,</li><li>máte právo na obmedzenie spracovávania vašich osobných údajov,</li><li>máte právo na prenos Vašich osobných údajov k inej osobe.</li></ul><p>V prípade, ak to uznáte za vhodné, môžete sa so sťažnosťou obrátiť aj na Úrad na ochranu osobných údajov SR.</p><p><strong>Doba úschovy vašich osobných údajov</strong></p><p>Nadácia uchováva Vaše osobné údaje iba po nevyhnutne potrebnú dobu, následne sú pod dohľadom zlikvidované.</p><p>Ak sa spracovávajú osobné údaje z dôvodu splnenia zákonnej povinnosti – tieto sa uchovávajú po dobu vyžadovanú príslušným zákonom.</p><p>V prípade zmluvného vzťahu sa Vaše osobné údaje spracovávajú po dobu trvania zmluvného vzťahu a následne sú uchovávané po dobu určenú osobitnými právnymi predpismi, napr. zákonom o archívnictve, zákonom o účtovníctve, daňovými zákonmi (spravidla 10 rokov) a v prípade potreby sa tieto doby predlžujú o všeobecné premlčacie doby (v rámci možných súdnych konaní).</p><p>Ak sa spracovávajú osobné údaje z dôvodu oprávneného záujmu, osobné údaje sa uchovávajú po dobu trvania príslušného oprávneného záujmu a počas doby, po ktorú je možné uplatňovať, preukazovať alebo obhajovať práva a nároky z oprávneného záujmu alebo súvisiace s oprávneným záujmom.</p><p>Ak sa spracovávajú osobné údaje na základe Vášho súhlasu, uschovávajú sa tieto po dobu, na ktorú bol súhlas udelený alebo do času odvolania súhlasu, s výnimkou ak existuje na ich ďalšie spracovanie iný právny dôvod (napr. zákon o archívnictve, účtovníctve a pod.).</p><p><strong>Cezhraničný prenos</strong></p><p>Cezhraničný prenos Vašich osobných údajov do tretích krajín mimo Európskeho hospodárskeho priestoru (EÚ, Island, Nórsko a Lichtenštajnsko) sa neuskutočňuje.</p><p><strong>Spôsob spracovania vašich osobných údajov</strong></p><p>Vaše osobné údaje sa spracovávajú v elektronickej podobe a/alebo v listinnej podobe.</p><p>Nadácia nevykonáva automatizáciu a profilovanie pri spracovaní osobných údajov, t. j. vyhodnocovanie správania a ponúkanie produktov na mieru.</p><p><strong>BEZPEČNOSŤ OSOBNÝCH ÚDAJOV</strong></p><p>Nadácia prijala v rámci bezpečnosti ochrany Vašich osobných údajov príslušné opatrenia na zamedzenia ich úniku alebo znehodnotenia, a to v kvalite súčasného technického vývoja.</p><p>Tieto opatrenia sú podrobne rozpísané a definované vo vnútornom predpise Nadácie, pričom každý zamestnanec/spolupracovník, ktorý prichádza do kontaktu s osobnými údajmi, je povinný sa s nimi oboznámiť a tieto dodržiavať, spolu s organizačnými a personálnymi opatreniami, ktoré zamedzujú, resp. minimalizujú ich únik, stratu alebo zneužitie.</p>'],
    ];
}

/** Vytvorí vzorové články. Vracia počet vytvorených a preskočených. */
function ak_vytvor_vzorove_clanky(int $autor): array {
    $kat = val('SELECT id FROM categories WHERE slug=?', ['aktivity']);
    if (!$kat) $kat = insert('categories', ['name' => 'Aktivity', 'slug' => 'aktivity']);
    $nove = 0; $preskocene = 0;
    foreach (ak_vzorove_clanky() as [$nazov, $slug, $perex, $stitok, $obr]) {
        if (val('SELECT COUNT(*) FROM posts WHERE slug=?', [$slug])) { $preskocene++; continue; }
        insert('posts', [
            'type' => 'article', 'title' => $nazov, 'slug' => $slug, 'excerpt' => $perex,
            'body' => '<p>' . e($perex) . '</p><p>Tento článok vytvorila téma ako vzor. Prepíšte ho vlastným textom a fotkou — na úvodnej stránke sa zobrazí v sekcii Naše aktivity a nezištná pomoc.</p>',
            'category_id' => $kat, 'status' => 'published', 'author_id' => $autor,
            'published_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        insert('tags', ['post_id' => (int)val('SELECT id FROM posts WHERE slug=?', [$slug]), 'tag' => $stitok]);
        $nove++;
    }
    $sekcia = ak_zapoj_aktivity('aktivity');     // sekcia Aktivity na úvodnej stránke berie články z tejto kategórie
    cache_purge();
    return [$nove, $preskocene, $sekcia];
}

/** Vytvorí stránky pod „O nás". Existujúce nechá tak. */
function ak_vytvor_stranky_o_nas(int $autor): array {
    $nove = 0; $preskocene = [];
    foreach (ak_stranky_o_nas() as [$nazov, $slug, $telo]) {
        if (val('SELECT COUNT(*) FROM posts WHERE slug=?', [$slug])) { $preskocene[] = $nazov; continue; }
        insert('posts', [
            'type' => 'page', 'title' => $nazov, 'slug' => $slug, 'excerpt' => '',
            'body' => $telo, 'category_id' => null, 'status' => 'published', 'author_id' => $autor,
            'published_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        ak_menu_doplnit_stranku($nazov, $slug);   // nová stránka sa objaví v CMS v menu pod „O nás“
        $nove++;
    }
    cache_purge();
    return [$nove, $preskocene];
}

/** Značky ikony webu (favicon) do hlavičky. Typ sa určí podľa prípony. */
function ak_favicon_tagy(): string {
    $v = trim(ak_opt('favicon'));
    if ($v === '') return '';
    $url = ak_img($v);
    if ($url === '') return '';
    $typ = match (strtolower(pathinfo(parse_url($url, PHP_URL_PATH) ?: $url, PATHINFO_EXTENSION))) {
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
        'ico' => 'image/x-icon',
        'webp' => 'image/webp',
        'gif' => 'image/gif',
        'jpg', 'jpeg' => 'image/jpeg',
        default => '',
    };
    return '<link rel="icon"' . ($typ !== '' ? ' type="' . e($typ) . '"' : '') . ' href="' . e($url) . '">'
        . "\n" . '<link rel="apple-touch-icon" href="' . e($url) . '">';
}

/** Zoznamy menu, ktoré sa dajú upravovať. */
function ak_menu_zoznamy(): array { return ['main' => 'Horné menu', 'mobile' => 'Mobilné menu']; }

/** Načítanie menu: zo stránky Menu v jadre, a kým ju jadro nemá, z rovnakého nastavenia. */
function ak_menu_nacitaj(string $ktore): array {
    $pamat = ak_menu_pamat();                      // jadro si nastavenia drží v statickej premennej,
    if (isset($pamat[$ktore])) return $pamat[$ktore];   // takže po uložení treba čítať z vlastnej pamäte
    if (function_exists('menu_items')) return menu_items($ktore);
    $raw = json_decode((string)setting('menu_' . $ktore, ''), true);
    if (!is_array($raw)) return [];
    $out = [];
    foreach ($raw as $i) {
        $label = trim((string)($i['label'] ?? ''));
        if ($label === '') continue;
        $deti = [];
        foreach ((array)($i['children'] ?? []) as $d) {
            $dl = trim((string)($d['label'] ?? ''));
            if ($dl !== '') $deti[] = ['label' => $dl, 'url' => trim((string)($d['url'] ?? '')) ?: '#'];
        }
        $out[] = ['label' => $label, 'url' => trim((string)($i['url'] ?? '')) ?: '#', 'children' => $deti];
    }
    return $out;
}

/** Pamäť na menu v rámci jedného požiadavku. */
function &ak_menu_pamat(): array { static $pamat = []; return $pamat; }

/** Uloženie menu z plochého zoznamu (level 0 = položka, 1 = podpoložka). */
function ak_menu_uloz(string $ktore, array $ploche): void {
    $out = [];
    foreach ($ploche as $r) {
        $label = mb_substr(trim((string)($r['label'] ?? '')), 0, 80);
        $url = mb_substr(trim((string)($r['url'] ?? '')), 0, 300);
        if ($label === '') continue;
        if ($url !== '' && !preg_match('~^(https?://|/|#|mailto:|tel:)~', $url)) $url = '/' . ltrim($url, '/');
        if ((int)($r['level'] ?? 0) === 1 && $out) $out[count($out) - 1]['children'][] = ['label' => $label, 'url' => $url ?: '#'];
        else $out[] = ['label' => $label, 'url' => $url ?: '#', 'children' => []];
    }
    if (function_exists('menu_save')) menu_save($ktore, $ploche);
    else { set_setting('menu_' . $ktore, json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); cache_purge(); }
    $pamat = &ak_menu_pamat();
    $pamat[$ktore] = $out;
}

/** Plochý zoznam položiek pre formulár. */
function ak_menu_ploche(string $ktore): array {
    $out = [];
    foreach (ak_menu_nacitaj($ktore) as $i) {
        $out[] = ['label' => $i['label'], 'url' => $i['url'], 'level' => 0];
        foreach ($i['children'] as $d) $out[] = ['label' => $d['label'], 'url' => $d['url'], 'level' => 1];
    }
    return $out;
}

/** Položky menu. Berú sa zo stránky Menu v administrácii, nie z nastavení témy. */
function ak_menu(string $ktore = 'main'): array {
    $z = ak_menu_nacitaj($ktore);
    if ($z || $ktore !== 'main') return $z;
    ak_menu_seed();                       // prvé zobrazenie: položky témy sa raz zapíšu do Menu v administrácii
    return ak_menu_nacitaj('main');       // odvtedy sa menu berie výhradne odtiaľ, téma si žiadne nedrží
}

/** Vykreslenie menu. Na mobile sú podpoložky hneď pod položkou, na počítači v rozbaľovacom menu. */
function ak_menu_html(array $polozky, bool $mobil = false): string {
    $o = '';
    foreach ($polozky as $p) {
        $deti = (array)($p['children'] ?? []);
        $odkaz = '<a href="' . e(ak_link((string)$p['url'])) . '">' . e((string)$p['label']) . '</a>';
        if (!$deti) { $o .= $odkaz; continue; }
        if ($mobil) {
            $o .= $odkaz;
            foreach ($deti as $d) $o .= '<a class="nav__pod" href="' . e(ak_link((string)$d['url'])) . '">' . e((string)$d['label']) . '</a>';
            continue;
        }
        $o .= '<span class="nav__sdeti"><a href="' . e(ak_link((string)$p['url'])) . '" aria-haspopup="true">' . e((string)$p['label'])
            . '<svg class="nav__sip" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></a><span class="nav__sub">';
        foreach ($deti as $d) $o .= '<a href="' . e(ak_link((string)$d['url'])) . '">' . e((string)$d['label']) . '</a>';
        $o .= '</span></span>';
    }
    return $o;
}

/** Menu, aké téma ponúka: O nás s podstránkami nadácie, potom sekcie úvodnej stránky. */
function ak_menu_temy(): array {
    $deti = [];
    foreach (ak_stranky_o_nas() as [$nazov, $slug, $telo])
        if (val("SELECT COUNT(*) FROM posts WHERE slug=? AND type='page'", [$slug])) $deti[] = ['label' => $nazov, 'url' => '/' . $slug];
    return [
        ['label' => 'O nás', 'url' => '#o-nas', 'children' => $deti],
        ['label' => 'Ako pomáhame', 'url' => '#pomoc', 'children' => []],
        ['label' => 'Žiadosť o pomoc', 'url' => '#ziadost', 'children' => []],
        ['label' => 'Projekty', 'url' => '#projekty', 'children' => []],
        ['label' => 'Galéria', 'url' => '#galeria', 'children' => []],
        ['label' => '2 % z dane', 'url' => '#dve-percenta', 'children' => []],
        ['label' => 'Kontakt', 'url' => '#kontakt', 'children' => []],
    ];
}

/** Prenesie menu témy do CMS (Obsah → Menu). Vráti počet položiek, -1 keď jadro Menu nemá. */
function ak_menu_do_cms(bool $prepisat = false): int {
    if (!$prepisat && ak_menu_nacitaj('main')) return 0;   // menu už existuje, nechám ho tak
    $ploche = [];
    foreach (ak_menu_temy() as $p) {
        $ploche[] = ['label' => $p['label'], 'url' => $p['url'], 'level' => 0];
        foreach ($p['children'] as $d) $ploche[] = ['label' => $d['label'], 'url' => $d['url'], 'level' => 1];
    }
    ak_menu_uloz('main', $ploche);
    set_theme_setting('menu_preneseny', '1');
    return count($ploche);
}

/** Pri prvom použití zapíše menu témy do Menu, aby sa ďalej upravovalo tam. */
function ak_menu_seed(): void {
    if (theme_setting('menu_preneseny') === '1') return;    // už sa prenieslo (alebo ho správca menu zmazal)
    ak_menu_do_cms(false);
    set_theme_setting('menu_preneseny', '1');
}

/** Doplní novú stránku do menu v CMS pod položku O nás. */
function ak_menu_doplnit_stranku(string $nazov, string $slug): void {
    $polozky = ak_menu_nacitaj('main');
    if (!$polozky) return;
    $ploche = []; $vlozene = false;
    foreach ($polozky as $p) {
        $ploche[] = ['label' => $p['label'], 'url' => $p['url'], 'level' => 0];
        foreach ($p['children'] as $d) {
            if ($d['url'] === '/' . $slug) $vlozene = true;
            $ploche[] = ['label' => $d['label'], 'url' => $d['url'], 'level' => 1];
        }
        if (!$vlozene && mb_strtolower($p['label']) === 'o nás') { $ploche[] = ['label' => $nazov, 'url' => '/' . $slug, 'level' => 1]; $vlozene = true; }
    }
    if (!$vlozene) $ploche[] = ['label' => $nazov, 'url' => '/' . $slug, 'level' => 0];
    ak_menu_uloz('main', $ploche);
}

/** Postará sa, aby sekcia Aktivity na úvodnej stránke bola a aby články naozaj zobrazila. */
function ak_zapoj_aktivity(string $kategoria = 'aktivity'): string {
    $blocks = ak_blocks();
    $i = null;
    foreach ($blocks as $k => $b) if (($b['typ'] ?? '') === 'aktivity') { $i = $k; break; }

    if ($i === null) {                                  // sekcia na úvodnej stránke chýba, doplním ju
        $novy = ['id' => bin2hex(random_bytes(4)), 'typ' => 'aktivity', 'on' => 1, 'styl' => [], 'data' => ['kategoria' => $kategoria]];
        $kam = count($blocks);
        foreach ($blocks as $k => $b) if (in_array($b['typ'] ?? '', ['kontakt', 'partneri', 'cta'], true)) { $kam = $k; break; }
        array_splice($blocks, $kam, 0, [$novy]);
        ak_save_blocks($blocks);
        return 'pridana';
    }

    $zmena = false;
    if (empty($blocks[$i]['on'])) { $blocks[$i]['on'] = 1; $zmena = true; }        // skrytú sekciu zapnem
    $kat = trim((string)($blocks[$i]['data']['kategoria'] ?? ''));
    if ($kat !== '' && !val("SELECT COUNT(*) FROM posts p JOIN categories c ON c.id=p.category_id WHERE c.slug=? AND p.type='article' AND p.status='published'", [$kat])) {
        $blocks[$i]['data']['kategoria'] = $kategoria;   // nastavená kategória je prázdna, prepnem na tú s článkami
        $zmena = true;
    }
    if ($zmena) { ak_save_blocks($blocks); return 'upravena'; }
    return 'bola';
}

/** Predvolený text o zápise v registri a odkaz naň (používa pätička aj nastavenia témy). */
function ak_registracia_def(string $co = 'text'): string {
    return $co === 'odkaz'
        ? 'https://ives.minv.sk/rmno/filter'
        : 'Nadácia Anjelské Krídla je zapísaná Ministerstvom vnútra SR dňa 22. 12. 2016 pod číslom 203/Na-2002/1152.';
}

// ── Potrebujú pomoc ──────────────────────────────────────────────

/** Polia jedného príbehu. Používa ich administrácia aj výpis. */
function ak_pomoc_polia(): array {
    return [
        'meno' => ['typ' => 'text', 'label' => 'Meno'],
        'miesto' => ['typ' => 'text', 'label' => 'Mesto alebo obec'],
        'foto' => ['typ' => 'obrazok', 'label' => 'Fotografia'],
        'zhrnutie' => ['typ' => 'textarea', 'label' => 'Krátke zhrnutie', 'help' => 'Dve vety na kartu. Keď ho nevyplníte, vezme sa začiatok príbehu.'],
        'pribeh' => ['typ' => 'html', 'label' => 'Príbeh', 'help' => 'Celý text, ktorý sa otvorí po kliknutí na kartu.'],
        'stav' => ['typ' => 'text', 'label' => 'Stav', 'def' => 'Zbierka beží', 'help' => 'Napríklad „Zbierka beží“ alebo „Ďakujeme, vyzbierané“.'],
        'poznamka' => ['typ' => 'text', 'label' => 'Poznámka k platbe', 'help' => 'Napríklad variabilný symbol alebo text do správy pre prijímateľa.'],
        'on' => ['typ' => 'prepinac', 'label' => 'Zobraziť na webe', 'def' => '1'],
    ];
}

/** Všetky príbehy. */
function ak_pomoc_zoznam(): array {
    $pamat = ak_pomoc_pamat();
    if ($pamat !== null) return $pamat;
    $raw = json_decode(theme_setting('pomoc'), true);
    return is_array($raw) ? $raw : [];
}

/** Pamäť na zoznam v rámci požiadavku (jadro po zápise vracia starú hodnotu). */
function &ak_pomoc_pamat(): ?array { static $pamat = null; return $pamat; }

/** Uloží príbehy. */
function ak_pomoc_uloz(array $zoznam): void {
    $zoznam = array_values($zoznam);
    set_theme_setting('pomoc', json_encode($zoznam, JSON_UNESCAPED_UNICODE));
    $pamat = &ak_pomoc_pamat();
    $pamat = $zoznam;
    cache_purge();
}

/** Jeden príbeh podľa id. */
function ak_pomoc_najdi(string $id): ?array {
    foreach (ak_pomoc_zoznam() as $p) if (($p['id'] ?? '') === $id) return $p;
    return null;
}

/** Zhrnutie na kartu: vyplnené, inak začiatok príbehu. */
function ak_pomoc_zhrnutie(array $p, int $dlzka = 160): string {
    $z = trim((string)($p['zhrnutie'] ?? ''));
    if ($z === '') $z = trim(preg_replace('/\s+/u', ' ', strip_tags((string)($p['pribeh'] ?? ''))));
    return mb_strlen($z) > $dlzka ? mb_substr($z, 0, $dlzka - 1) . '…' : $z;
}

/** Slug stránky, na ktorej sa príbehy vypisujú. */
function ak_pomoc_slug(): string { return ak_opt('pomoc_stranka', 'potrebuju-pomoc') ?: 'potrebuju-pomoc'; }

/** Výpis príbehov na stránke webu: karty, hľadanie a otváranie celého textu. */
function ak_pomoc_vypis(): string {
    $zoznam = array_values(array_filter(ak_pomoc_zoznam(), fn($p) => !empty($p['on']) && trim((string)($p['meno'] ?? '')) !== ''));
    if (!$zoznam) return '';

    $o = '<section class="pomocz" id="pomocz" data-pomoc>'
       . '<div class="pomocz__hlava">'
       . '<p class="pomocz__pocet"><b>' . count($zoznam) . '</b> ' . ak_sklonuj(count($zoznam), 'príbeh', 'príbehy', 'príbehov') . '</p>'
       . '<label class="pomocz__hladanie"><span class="vh">Hľadať podľa mena alebo mesta</span>'
       . '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>'
       . '<input type="search" placeholder="Hľadať meno alebo mesto" data-pomoc-hladanie></label></div>'
       . '<div class="pomocz__mriezka">';

    foreach ($zoznam as $i => $p) {
        $meno = (string)$p['meno'];
        $miesto = trim((string)($p['miesto'] ?? ''));
        $foto = trim((string)($p['foto'] ?? ''));
        $stav = trim((string)($p['stav'] ?? ''));
        $id = 'pribeh-' . e((string)($p['id'] ?? $i));
        $o .= '<article class="pomoc' . ($i >= 12 ? ' is-skryty' : '') . '" data-pomoc-karta data-hladat="' . e(mb_strtolower($meno . ' ' . $miesto)) . '">'
            . '<button class="pomoc__otvor" type="button" data-pomoc-otvor="' . $id . '">'
            . '<span class="pomoc__media">'
            . ($foto !== '' ? '<img src="' . e(ak_img($foto)) . '" alt="" loading="lazy" decoding="async">' : '<span class="pomoc__bez" aria-hidden="true">' . ak_icon('srdce') . '</span>')
            . ($stav !== '' ? '<span class="pomoc__stav">' . e($stav) . '</span>' : '')
            . '</span><span class="pomoc__telo">'
            . '<span class="pomoc__meno">' . e($meno) . '</span>'
            . ($miesto !== '' ? '<span class="pomoc__miesto">' . e($miesto) . '</span>' : '')
            . '<span class="pomoc__text">' . e(ak_pomoc_zhrnutie($p)) . '</span>'
            . '<span class="pomoc__viac">Celý príbeh<span aria-hidden="true"> →</span></span>'
            . '</span></button></article>';
    }
    $o .= '</div>';
    if (count($zoznam) > 12)
        $o .= '<p class="pomocz__viac"><button class="btn btn--ghost" type="button" data-pomoc-dalsie>Zobraziť ďalšie príbehy</button></p>';
    $o .= '<p class="pomocz__prazdne" data-pomoc-prazdne hidden>Nenašli sme nikoho s takým menom ani mestom.</p>';

    foreach ($zoznam as $i => $p) {                               // texty príbehov pre okno
        $id = 'pribeh-' . e((string)($p['id'] ?? $i));
        $miesto = trim((string)($p['miesto'] ?? ''));
        $stav = trim((string)($p['stav'] ?? ''));
        $pozn = trim((string)($p['poznamka'] ?? ''));
        $o .= '<template data-pomoc-obsah="' . $id . '">'
            . '<div class="pomocd">'
            . (trim((string)($p['foto'] ?? '')) !== '' ? '<img class="pomocd__foto" src="' . e(ak_img((string)$p['foto'])) . '" alt="">' : '')
            . '<div class="pomocd__text"><h3 id="' . $id . '-nadpis">' . e((string)$p['meno']) . '</h3>'
            . '<p class="pomocd__meta">' . e($miesto) . ($miesto !== '' && $stav !== '' ? ' · ' : '') . e($stav) . '</p>'
            . clean_html((string)($p['pribeh'] ?? ''))
            . ($pozn !== '' ? '<p class="pomocd__pozn">' . e($pozn) . '</p>' : '')
            . '</div></div></template>';
    }

    $o .= '<div class="pomocm" data-pomoc-okno hidden><div class="pomocm__pozadie" data-pomoc-zavri></div>'
        . '<div class="pomocm__panel" role="dialog" aria-modal="true" aria-label="Príbeh">'
        . '<button class="pomocm__x" type="button" data-pomoc-zavri aria-label="Zavrieť">'
        . '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></button>'
        . '<div class="pomocm__obsah" data-pomoc-ciel></div></div></div></section>';
    return $o;
}

/** Jednoduché slovenské skloňovanie podľa počtu. */
function ak_sklonuj(int $n, string $jeden, string $malo, string $vela): string {
    return $n === 1 ? $jeden : ($n >= 2 && $n <= 4 ? $malo : $vela);
}

/** Opravy preklepov, čiarok a medzier v textoch prebratých zo starého webu. */
function ak_opravy_textov(): array {
    return [
        ["KRÍDLA je :", "KRÍDLA je:"],
        ["odevy, hračky )", "odevy, hračky)"],
        ["rehabilitačné pobyty</strong>– Ozdravovacie", "rehabilitačné pobyty</strong> – Ozdravovacie"],
        ["stranami, alebo hnutiami", "stranami alebo hnutiami"],
        ["honoráru, alebo odmeny", "honoráru alebo odmeny"],
        ["rady nadácie, alebo odborník", "rady nadácie alebo odborník"],
        ["sociálnu, alebo zdravotnú", "sociálnu alebo zdravotnú"],
        ["honoráru, alebo plat", "honoráru alebo plat"],
        ["v Žiline dňa : 22.12.20216", "v Žiline dňa 22. 12. 2016"],
        ["KRÍDLA : </strong>", "KRÍDLA:</strong>"],
        ["Výročna správa", "Výročná správa"],
        ["Ďakujeme. </h2>", "Ďakujeme.</h2>"],
        ["Anjelské Krídla ?</h2>", "Anjelské Krídla?</h2>"],
        ["Hlavný účet : ", "Hlavný účet: "],
        ["(BIC ) TATRSKBX", "(BIC) TATRSKBX"],
        ["Transparentný účet : ", "Transparentný účet: "],
        ["( BIC ) FIOZSSKBAXXX", "(BIC) FIOZSSKBAXXX"],
        ["SK23 8330 0000 0027 01895491", "SK23 8330 0000 0027 0189 5491"],
        ["?a=2701895491 </p>", "?a=2701895491</p>"],
        ["tlačivo ( Žiadosť o poskytnutie nadačného príspevku žiadateľa o pomoc )", "tlačivo (Žiadosť o poskytnutie nadačného príspevku žiadateľa o pomoc)"],
        ["( ktoré podklady treba poslať je uvedené v žiadosti )", "(ktoré podklady treba poslať, je uvedené v žiadosti)"],
        ["nadačného príspevku)o tom", "nadačného príspevku) o tom"],
        ["nie mailom, ani na messanger.", "nie mailom ani na Messenger."],
        ["na mail, alebo fb messanger.", "na mail alebo FB Messenger."],
        ["sa musia uvádzať ?</h2>", "sa musia uvádzať?</h2>"],
        ["o opatrovníka, alebo pestúna", "o opatrovníka alebo pestúna"],
        ["ak chcem požiadať o pomoc ?</h2>", "ak chcem požiadať o pomoc?</h2>"],
        ["aktuálny účet na ktorý má byť dar odoslaný", "aktuálny účet, na ktorý má byť dar odoslaný"],
        ["Čo mám vyplniť v žiadosti ?</h2>", "Čo mám vyplniť v žiadosti?</h2>"],
        ["posúdenie ( všetko je uvedené v žiadosti, čo treba priložiť)", "posúdenie (všetko je uvedené v žiadosti, čo treba priložiť)"],
        ["kópiu ZŤP / P preukazu", "kópiu ZŤP/P preukazu"],
        ["výzvy ( v prípade, ak žiadateľ chce požiadať o výzvu na rehabilitácie a pomoc, sa zasielajú až po jej schválení. Nadácia bude v prípade schválenia kontaktovať žiadateľa).", "výzvy (v prípade, ak žiadateľ chce požiadať o výzvu na rehabilitácie a pomoc) sa zasielajú až po jej schválení. Nadácia bude v prípade schválenia kontaktovať žiadateľa."],
        ["v elektronickej forme, sms, ani na messanger. </em>", "v elektronickej forme, SMS ani na Messenger.</em>"],
        ["podal viac žiadostí a kto posudzuje žiadosť ?</h2>", "podal viac žiadostí a kto posudzuje žiadosť?</h2>"],
        ["pri odsúhlasení mojej žiadosti ?</h2>", "pri odsúhlasení mojej žiadosti?</h2>"],
        ["v kolonke darcovia) viď.link:", "v kolonke darcovia), viď link:"],
        ["na oficiálny mail : info@", "na oficiálny mail: info@"],
        ["ktorý môžete nájst na našej", "ktorý môžete nájsť na našej"],
        ["ktoré si sama overila ( Žiadosť o pomoc", "ktoré si sama overila (Žiadosť o pomoc"],
        ["zbierka od 1.8.2018 - 27.7.2019", "zbierka od 1. 8. 2018 – 27. 7. 2019"],
        ["listom zo dňa 4.2.2020", "listom zo dňa 4. 2. 2020"],
        ["v dňoch od 01.08.2018-31.07.2019", "v dňoch od 01. 08. 2018 do 31. 07. 2019"],
        ["zákona č. 162/2014 Z.z.", "zákona č. 162/2014 Z. z."],
        ["Majeríková<br> Správca nadácie", "Majeríková, správca nadácie"],
        ["Majeríková Správca nadácie", "Majeríková, správca nadácie"],
        ["ZA KAŽDÚ POMOC.Môže", "ZA KAŽDÚ POMOC. Môže"],
        ["Zorganizovanie chatitatívnej", "Zorganizovanie charitatívnej"],
        ["kultúrne, športové, či iné podujatie", "kultúrne, športové či iné podujatie"],
        ["do športu, alebo robíte", "do športu alebo robíte"],
        ["pod reg.č. 203/Na-2002/1152", "pod reg. č. 203/Na-2002/1152"],
        ["Dňa 25.5.2018 nadobudlo", "Dňa 25. 5. 2018 nadobudlo"],
        ["ako i zákon č.18/2018 Z.z.", "ako i zákon č. 18/2018 Z. z."],
        ["Oficiálny e-mail:info@", "Oficiálny e-mail: info@"],
        ["(napr.rodné číslo, č.OP a pod.)", "(napr. rodné číslo, č. OP a pod.)"],
        ["tel.č., č.OP, č.pasu", "tel. č., č. OP, č. pasu"],
        ["(cest.kancelárie,", "(cest. kancelárie,"],
        ["(ako facebook, twitter, instagram, linkedin a pod… )", "(ako Facebook, Twitter, Instagram, LinkedIn a pod.)"],
        ["nemôže dôjsť k poskytnutí služieb", "nemôže dôjsť k poskytnutiu služieb"],
        ["<strong>aké sú Vaše práva</strong>", "<strong>Aké sú Vaše práva</strong>"],
        ["(potvrdenie o tom či sa spracovávajú", "(potvrdenie o tom, či sa spracovávajú"],
        ["právo na informácie aké Vaše osobné údaje", "právo na informácie, aké Vaše osobné údaje"],
        ["V prípade ak to uznáte za vhodné", "V prípade, ak to uznáte za vhodné"],
        ["zákon o archívníctve", "zákon o archívnictve"],
        ["(EU, Island, Nórsko, a Lichtenštajnsko)", "(EÚ, Island, Nórsko a Lichtenštajnsko)"],
        ["profilovanie pri spracovaní osobných údajov, t.j. vyhodnocovanie", "profilovanie pri spracovaní osobných údajov, t. j. vyhodnocovanie"],
        ["do kontaktu s osobnými údajmi je povinný", "do kontaktu s osobnými údajmi, je povinný"],
        ["informácie nájdete : https://", "informácie nájdete: https://"],
        ["Dar od darcu ( jeho iniciálky", "Dar od darcu (jeho iniciálky"],
        ["na odmeny, alebo plat", "na odmeny alebo plat"],
        [" </p>", "</p>"],
        [" </h2>", "</h2>"],
        [" </h3>", "</h3>"],
        [" </h4>", "</h4>"],
        [" </li>", "</li>"],
        [" </strong>", "</strong>"],
        [" </em>", "</em>"],
        [" </a>", "</a>"],
        [" </ul>", "</ul>"],
        [" </ol>", "</ol>"],
    ];
}

/** Prejde stránky a články a použije opravy z ak_opravy_textov(). Vráti [upravených, zmien]. */
function ak_opravit_texty(): array {
    $pary = ak_opravy_textov();
    $upravene = 0; $zmien = 0;
    foreach (rows("SELECT id, title, body, excerpt FROM posts") as $p) {
        $telo = (string)$p['body']; $perex = (string)$p['excerpt']; $pred = $telo . "\x00" . $perex; $pocet = 0;
        foreach ($pary as [$st, $nv]) {
            $telo = str_replace($st, $nv, $telo, $n1); $pocet += $n1;
            $perex = str_replace($st, $nv, $perex, $n2); $pocet += $n2;
        }
        if ($pred === $telo . "\x00" . $perex) continue;
        q('UPDATE posts SET body=?, excerpt=?, updated_at=? WHERE id=?', [$telo, $perex, now(), $p['id']]);
        $upravene++; $zmien += $pocet;
    }
    if ($upravene) cache_purge();
    return [$upravene, $zmien];
}
