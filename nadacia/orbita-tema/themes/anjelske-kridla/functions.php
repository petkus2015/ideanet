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
            'vzorove' => ['typ' => 'zoznam', 'label' => 'Vzorové karty', 'stlpce' => ['Obrázok', 'Štítok', 'Nadpis', 'Text'],
                'help' => 'Použijú sa len dovtedy, kým nie je dosť článkov. Hotové články ich postupne nahradia.'],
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
    $raw = theme_setting('blocks');
    if ($raw === '') return ak_default_blocks();
    $b = json_decode($raw, true);
    return is_array($b) ? $b : ak_default_blocks();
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
        $b('clanky', ['nadpisik' => 'Články', 'nadpis' => 'Čo je u nás nové', 'podnadpis' => 'Krátke správy z pomoci, podujatí a zbierok.', 'pocet' => '8']),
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
    if (str_starts_with($v, '#') || preg_match('~^(https?:|mailto:|tel:)~i', $v)) return $v;
    return url(ltrim($v, '/'));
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

/** Stránky pod „O nás" — vytvoria sa aj s predvyplneným textom na úpravu. */
function ak_stranky_o_nas(): array {
    return [
        ['O nadácii', 'o-nadacii', '<p>Nadácia Anjelské krídla pomáha vážne chorým deťom, ich rodinám a ľuďom, ktorým sa život zrazu obrátil naruby. Vznikla v roku 2016 a od začiatku stojí na dobrovoľníkoch.</p><p>Pomoc smerujeme tam, kde ju potvrdí lekár alebo sociálny pracovník — adresne, konkrétnej rodine, bez zdĺhavého vybavovania.</p><h2>Ako pomáhame</h2><ul><li>balíčky s potravinami, hygienou a pomôckami,</li><li>príspevky na liečbu, rehabilitácie a pomôcky,</li><li>vybavenie pre detské oddelenia nemocníc,</li><li>podujatia, ktoré spájajú ľudí ochotných pomôcť.</li></ul>'],
        ['Naše poslanie', 'nase-poslanie', '<p>Veríme, že nikto nemá ostať na to sám. Naším poslaním je byť rodine po boku vtedy, keď na všetko ostatné nemá silu.</p><h2>Čomu sa držíme</h2><ul><li><strong>Adresnosť</strong> — každé euro má svojho príjemcu.</li><li><strong>Rýchlosť</strong> — pomoc vybavujeme v dňoch, nie mesiacoch.</li><li><strong>Otvorenosť</strong> — hospodárenie zverejňujeme, účet je transparentný.</li></ul>'],
        ['Ľudia v nadácii', 'ludia-v-nadacii', '<p>Nadáciu tvoria správna rada, revízor a desiatky dobrovoľníkov. Takmer všetci pracujú bez nároku na odmenu.</p><h2>Správna rada</h2><p>Meno a priezvisko — predseda správnej rady<br>Meno a priezvisko — člen správnej rady<br>Meno a priezvisko — člen správnej rady</p><h2>Revízor</h2><p>Meno a priezvisko</p><h2>Chcete sa pridať?</h2><p>Napíšte nám cez formulár na úvodnej stránke, radi privítame každú pomocnú ruku.</p>'],
        ['Výročné správy', 'vyrocne-spravy', '<p>Hospodárenie nadácie zverejňujeme každý rok. Nájdete v ňom prehľad darov, poskytnutej pomoci aj nákladov.</p><ul><li>Výročná správa za rok 2024 — pripravujeme</li><li>Výročná správa za rok 2023 — pripravujeme</li></ul><p>Dokumenty nahráte v administrácii v časti Médiá a odkazy na ne doplníte do tohto zoznamu.</p>'],
        ['Transparentný účet', 'transparentny-ucet', '<p>Všetky dary prichádzajú na transparentný účet, do ktorého vidí každý. Pohyby si viete pozrieť kedykoľvek bez prihlásenia.</p><h2>Číslo účtu</h2><p>IBAN: SK23 8330 0000 0027 0189 5491</p><p>Pri platbe uveďte do poznámky účel pomoci, ak ju chcete smerovať konkrétnej rodine alebo projektu.</p>'],
        ['Kontakt a údaje nadácie', 'kontakt-a-udaje', '<h2>Nadácia Anjelské krídla</h2><p>Adresa sídla<br>IČO: 00 000 000<br>DIČ: 0000000000</p><h2>Spojenie</h2><p>E-mail: info@nadaciaanjelskekridla.sk<br>Telefón: +421 900 000 000</p><p>Registrácia v registri nadácií vedenom Ministerstvom vnútra SR.</p>'],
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
    cache_purge();
    return [$nove, $preskocene];
}

/** Vytvorí stránky pod „O nás". Existujúce nechá tak. */
function ak_vytvor_stranky_o_nas(int $autor): array {
    $nove = 0; $preskocene = 0;
    foreach (ak_stranky_o_nas() as [$nazov, $slug, $telo]) {
        if (val('SELECT COUNT(*) FROM posts WHERE slug=?', [$slug])) { $preskocene++; continue; }
        insert('posts', [
            'type' => 'page', 'title' => $nazov, 'slug' => $slug, 'excerpt' => '',
            'body' => $telo, 'category_id' => null, 'status' => 'published', 'author_id' => $autor,
            'published_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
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
