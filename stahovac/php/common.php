<?php
/**
 * Sťahovač videí – spoločné funkcie pre api.php a setup.php (PHP hosting cez FTP).
 */
declare(strict_types=1);

const DATA_DIR = __DIR__ . '/data';
const BIN_DIR = __DIR__ . '/bin';
const JOB_TTL = 1800;           // s – po tomto čase sa stiahnuté súbory zmažú
const MAX_ACTIVE = 3;           // súbežné sťahovania na celom serveri
const MAX_ACTIVE_PER_IP = 1;    // súbežné sťahovania jedného návštevníka (IP adresy)
const MAX_FILESIZE_MB = 1024;   // max. veľkosť videa
const UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36';

const PLATFORMS = [
    'youtube' => ['youtube.com', 'youtu.be', 'youtube-nocookie.com'],
    'tiktok' => ['tiktok.com'],
    'instagram' => ['instagram.com', 'instagr.am'],
    'facebook' => ['facebook.com', 'fb.watch', 'fb.com'],
    'x' => ['x.com', 'twitter.com', 't.co'],
    'reddit' => ['reddit.com', 'redd.it'],   // redd.it pokrýva aj v.redd.it, i.redd.it
];

if (is_file(__DIR__ . '/config.php')) {
    require __DIR__ . '/config.php';
}

class UserError extends Exception
{
    public int $status;

    public function __construct(string $message, int $status = 400)
    {
        parent::__construct($message);
        $this->status = $status;
    }
}

function normalize_url(string $url): string
{
    $url = trim($url);
    if ($url !== '' && !preg_match('#^[a-z][a-z0-9+.-]*://#i', $url)) {
        $url = 'https://' . ltrim($url, '/');   // „facebook.com/reel/…“ bez https://
    }
    return $url;
}

/** YouTube dočasne vypnutý (YouTube blokuje server). Zapnete ho zmenou na true. */
const YOUTUBE_ENABLED = false;

function platform_of(string $url): string
{
    $parts = parse_url(normalize_url($url));
    if (!$parts || !in_array($parts['scheme'] ?? '', ['http', 'https'], true) || empty($parts['host'])) {
        throw new UserError('Vložte celý odkaz začínajúci na https://');
    }
    $host = strtolower($parts['host']);
    foreach (PLATFORMS as $name => $domains) {
        foreach ($domains as $d) {
            if ($host === $d || str_ends_with($host, '.' . $d)) {
                if ($name === 'youtube' && !YOUTUBE_ENABLED) {
                    throw new UserError('Sťahovanie z YouTube je dočasne vypnuté. Funguje TikTok, Instagram, Facebook, X a Reddit.', 503);
                }
                return $name;
            }
        }
    }
    throw new UserError('Podporované sú odkazy z TikToku, Instagramu, Facebooku, X a Redditu.');
}

/** Facebook/Instagram dávajú do názvu „Reakcie: 11 | popis | autor“ – necháme len popis. */
function clean_title(?string $title, ?string $uploader = null): ?string
{
    if ($title === null || trim($title) === '') {
        return $title;
    }
    $t = trim($title);
    $re = '/^\s*(?:(?:reakcie|reactions?|zobrazenia|views?|komentáre|comments?)\s*:?\s*[\d.,\s]*[kmKM]?'
        . '|[\d.,\s]*[kmKM]?\s*(?:reakci\w*|reactions?|zobrazen\w*|views?|komentár\w*|comments?))\s*[|·•]\s*/iu';
    for ($i = 0; $i < 3; $i++) {
        $n = preg_replace($re, '', $t);
        if ($n === null || $n === $t) {
            break;
        }
        $t = $n;
    }
    if ($uploader && str_ends_with($t, ' | ' . $uploader)) {
        $t = substr($t, 0, -strlen(' | ' . $uploader));
    }
    $t = trim((string) preg_replace('/\s+/u', ' ', $t), " |·");
    if (function_exists('mb_strlen') && mb_strlen($t) > 140) {
        $t = preg_replace('/\s+\S*$/u', '', mb_substr($t, 0, 140)) . '…';
    }
    return $t !== '' ? $t : $title;
}

function ensure_dirs(): void
{
    foreach ([DATA_DIR, DATA_DIR . '/jobs', DATA_DIR . '/thumbs', DATA_DIR . '/tmp', BIN_DIR] as $dir) {
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
    }
    // zákaz priameho prístupu cez web (Apache); pri nginx chránia súbory náhodné názvy
    foreach ([DATA_DIR, BIN_DIR] as $dir) {
        if (is_dir($dir) && !is_file($dir . '/.htaccess')) {
            @file_put_contents($dir . '/.htaccess', "<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n"
                . "<IfModule !mod_authz_core.c>\n  Order allow,deny\n  Deny from all\n</IfModule>\n");
        }
    }
}

// ------------------------------------------------------------------ spúšťanie programov

function disabled_functions(): array
{
    return array_filter(array_map('trim', explode(',', (string) ini_get('disable_functions'))));
}

/** Dovoľuje hosting spúšťať programy (yt-dlp, ffmpeg)? */
function can_run(): bool
{
    $off = disabled_functions();
    foreach (['proc_open', 'proc_close', 'proc_get_status'] as $fn) {
        if (!function_exists($fn) || in_array($fn, $off, true)) {
            return false;
        }
    }
    return true;
}

/**
 * Spustí príkaz (pole argumentov) a vráti [kód, stdout, stderr].
 * Kód -1 = časový limit.
 */
function run(array $cmd, int $timeout = 60, ?string $cwd = null): array
{
    if (!can_run()) {
        return [127, '', 'proc_open is disabled'];
    }
    // prostredie servera (vrátane prípadnej proxy) + vlastný dočasný priečinok
    $env = array_merge(getenv() ?: [], ['PATH' => getenv('PATH') ?: '/usr/local/bin:/usr/bin:/bin',
        'HOME' => DATA_DIR . '/tmp', 'TMPDIR' => DATA_DIR . '/tmp', 'LANG' => 'C.UTF-8', 'LC_ALL' => 'C.UTF-8']);
    $proc = @proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $cwd, $env);
    if (!is_resource($proc)) {
        return [127, '', 'proc_open failed'];
    }
    stream_set_blocking($pipes[1], false);
    stream_set_blocking($pipes[2], false);
    $out = $err = '';
    $start = microtime(true);
    $code = null;
    while (true) {
        $read = [$pipes[1], $pipes[2]];
        $w = $e = null;
        if (@stream_select($read, $w, $e, 0, 200000) > 0) {
            foreach ($read as $r) {
                $chunk = fread($r, 65536);
                if ($r === $pipes[1]) {
                    $out .= $chunk;
                } else {
                    $err .= $chunk;
                }
            }
        }
        $st = proc_get_status($proc);
        if (!$st['running']) {
            $code = $st['exitcode'];
            $out .= stream_get_contents($pipes[1]);
            $err .= stream_get_contents($pipes[2]);
            break;
        }
        if (microtime(true) - $start > $timeout) {
            proc_terminate($proc, 9);
            $code = -1;
            break;
        }
    }
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($proc);
    return [$code ?? -1, $out, $err];
}

/** Príkaz na spustenie yt-dlp (pole), alebo null, ak nie je nainštalovaný. */
function ytdlp_cmd(): ?array
{
    $cfg = BIN_DIR . '/engine.json';
    if (!can_run() || !is_file($cfg)) {
        return null;
    }
    $cmd = json_decode((string) file_get_contents($cfg), true)['cmd'] ?? null;
    return is_array($cmd) && $cmd ? $cmd : null;
}

/** Deno – JavaScript runtime, ktorý yt-dlp potrebuje pre YouTube (od konca 2025). */
/**
 * Na pozadí aktualizuje yt-dlp na najnovšie nočné zostavenie (najrýchlejšie opravy pre YouTube),
 * najviac raz za $minAge sekúnd.
 */
function update_ytdlp_bg(int $minAge): void
{
    $stamp = DATA_DIR . '/ytdlp-update.stamp';
    $cmd = ytdlp_cmd();
    if (!$cmd || (is_file($stamp) && time() - filemtime($stamp) < $minAge)) {
        return;
    }
    @touch($stamp);
    $arg = static fn(array $a) => implode(' ', array_map('escapeshellarg', $a));
    $sh = '(' . $arg(array_merge($cmd, ['--update-to', 'nightly'])) . ' || ' . $arg(array_merge($cmd, ['-U'])) . ') > /dev/null 2>&1';
    // "&" pošle aktualizáciu na pozadie, takže PHP nečaká na jej koniec
    $proc = @proc_open('nohup sh -c ' . escapeshellarg($sh) . ' > /dev/null 2>&1 &', [], $pipes);
    if (is_resource($proc)) {
        proc_close($proc);
    }
}

// ------------------------------------------------------------------ záložná služba (cobalt)

/**
 * Druhý spôsob sťahovania z YouTube: služba s rozhraním cobalt (vlastná inštancia alebo
 * inštancia s API kľúčom). Uložená v data/cobalt.php: riadok s exit, adresa, voliteľne kľúč.
 */
const COBALT_FILE = DATA_DIR . '/cobalt.php';

function cobalt_config(bool $fresh = false): ?array
{
    static $cfg = false;
    if ($cfg !== false && !$fresh) {
        return $cfg;
    }
    $cfg = null;
    if (is_file(COBALT_FILE)) {
        $lines = array_values(array_filter(array_map('trim', file(COBALT_FILE) ?: []),
            fn($l) => $l !== '' && !str_starts_with($l, '<?') && !str_starts_with($l, '#')));
        if ($lines && preg_match('#^https?://#i', $lines[0])) {
            $cfg = ['url' => rtrim($lines[0], '/') . '/', 'key' => $lines[1] ?? ''];
        }
    }
    return $cfg;
}

function validate_cobalt_url(string $url): string
{
    $url = trim($url);
    $u = parse_url($url);
    if (!$u || !in_array(strtolower($u['scheme'] ?? ''), ['https', 'http'], true) || empty($u['host'])
        || isset($u['user']) || isset($u['query']) || isset($u['fragment'])) {
        throw new UserError('Adresa služby musí vyzerať ako https://server.sk/');
    }
    return rtrim($url, '/') . '/';
}

function save_cobalt(string $url, string $key): void
{
    $key = trim($key);
    if ($key !== '' && !preg_match('#^[\w.\-]{8,200}$#', $key)) {
        throw new UserError('API kľúč obsahuje nepovolené znaky.');
    }
    file_put_contents(COBALT_FILE, "<?php exit; ?>\n" . validate_cobalt_url($url) . "\n" . $key . "\n", LOCK_EX);
    @chmod(COBALT_FILE, 0600);
}

function clear_cobalt(): void
{
    @unlink(COBALT_FILE);
}

/**
 * Pošle odkaz službe a vráti jej odpoveď (status tunnel/redirect/local-processing/picker/error).
 * $opts: videoQuality, downloadMode (auto/audio)…
 */
function cobalt_request(string $videoUrl, array $opts = []): array
{
    $cfg = cobalt_config();
    if (!$cfg) {
        throw new UserError('Záložná služba nie je nastavená.', 503);
    }
    $headers = ['Accept: application/json', 'Content-Type: application/json'];
    if ($cfg['key'] !== '') {
        $headers[] = 'Authorization: Api-Key ' . $cfg['key'];
    }
    $body = json_encode(array_merge(['url' => $videoUrl, 'videoQuality' => '1080', 'youtubeVideoCodec' => 'h264',
        'downloadMode' => 'auto', 'audioFormat' => 'best', 'filenameStyle' => 'basic', 'alwaysProxy' => true], $opts));
    try {
        [$code, $resp, , $err] = safe_curl($cfg['url'], [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => $headers, CURLOPT_TIMEOUT => 60, CURLOPT_MAXFILESIZE => 1024 * 1024]);
    } catch (UserError $e) {
        return ['status' => 'error', 'error' => ['code' => 'unreachable']];
    }
    $j = json_decode((string) $resp, true);
    if (!is_array($j)) {
        return ['status' => 'error', 'error' => ['code' => $err ? 'unreachable' : 'http.' . $code]];
    }
    return $j;
}

/** Z odpovede služby urobí zoznam častí na stiahnutie (1 súbor, alebo obraz + zvuk na spojenie). */
function cobalt_parts(array $r, bool $audio): array
{
    $st = $r['status'] ?? '';
    if ($st === 'tunnel' || $st === 'redirect') {
        return [['urls' => [(string) $r['url']], 'file' => $audio ? 'out.m4a' : 'out.mp4', 'size' => null]];
    }
    if ($st === 'local-processing' && !empty($r['tunnel']) && is_array($r['tunnel'])) {
        $t = array_values($r['tunnel']);
        if (count($t) >= 2 && !$audio) {
            return [['urls' => [(string) $t[0]], 'file' => 'v.mp4', 'size' => null],
                ['urls' => [(string) $t[1]], 'file' => 'a.m4a', 'size' => null]];
        }
        return [['urls' => [(string) $t[0]], 'file' => $audio ? 'out.m4a' : 'out.mp4', 'size' => null]];
    }
    $code = (string) ($r['error']['code'] ?? $st);
    error_log('stahovac: záložná služba odmietla: ' . $code);
    if (str_contains($code, 'auth') || str_contains($code, 'api.key')) {
        throw new UserError('Záložná služba odmietla prístup (skontrolujte API kľúč v setup.php).', 502);
    }
    throw new UserError('Záložná služba video nestiahla. Skúste to o chvíľu znova.', 502);
}

function deno_path(): ?string
{
    if (!can_run()) {
        return null;
    }
    foreach ([BIN_DIR . '/deno', '/usr/local/bin/deno', '/usr/bin/deno'] as $c) {
        if (@is_file($c) && @is_executable($c)) {
            return $c;
        }
    }
    return null;
}

/** Voľby pre yt-dlp: cesta k Denu (bez neho YouTube nefunguje). */
function ytdlp_js_args(): array
{
    $deno = deno_path();
    return $deno ? ['--js-runtimes', 'deno:' . $deno] : [];
}

/**
 * Prihlásenie používateľa: cookies vo formáte Netscape (export z prehliadača).
 * Umožní stiahnuť vekovo obmedzené, členské a vlastné súkromné videá a rieši hlášku
 * „potvrďte, že nie ste robot“, ktorú platformy hádžu serverom bez prihlásenia.
 */
const COOKIE_FILE = DATA_DIR . '/cookies.txt';
const MAX_COOKIE_BYTES = 524288;

function cookies_present(): bool
{
    return is_file(COOKIE_FILE) && filesize(COOKIE_FILE) > 0;
}

/** Voľby pre yt-dlp: súbor s prihlásením, ak ho používateľ pridal. */
function ytdlp_cookie_args(): array
{
    return cookies_present() ? ['--cookies', COOKIE_FILE] : [];
}

/** Nový cookie jar pre čisté PHP (curl) – naplnený prihlásením používateľa, ak existuje. */
function new_cookie_jar(): string
{
    $jar = tempnam(DATA_DIR . '/tmp', 'ck');
    if (cookies_present()) {
        @copy(COOKIE_FILE, $jar);   // Netscape formát číta curl natívne (CURLOPT_COOKIEFILE)
    }
    return $jar;
}

function looks_like_netscape(string $text): bool
{
    if (str_contains($text, '# Netscape HTTP Cookie File') || str_contains($text, '# HTTP Cookie File')) {
        return true;
    }
    foreach (explode("\n", $text) as $line) {
        if ($line !== '' && $line[0] !== '#' && substr_count($line, "\t") >= 5) {
            return true;
        }
    }
    return false;
}

function save_cookies(string $text): void
{
    $text = trim(str_replace("\r\n", "\n", $text));
    if (strlen($text) > MAX_COOKIE_BYTES) {
        throw new UserError('Súbor s prihlásením je príliš veľký.');
    }
    if (!looks_like_netscape($text)) {
        if (str_contains($text, '=') && !str_contains($text, "\t")) {
            throw new UserError('Vložte súbor cookies.txt (formát Netscape), nie zoznam „name=value“. '
                . 'Použite rozšírenie prehliadača „Get cookies.txt LOCALLY“.');
        }
        throw new UserError('Toto nevyzerá ako súbor cookies.txt. Exportujte ho rozšírením '
            . '„Get cookies.txt LOCALLY“ a vložte celý obsah.');
    }
    if (!str_starts_with($text, '# Netscape')) {
        $text = "# Netscape HTTP Cookie File\n" . $text;
    }
    ensure_dirs();
    file_put_contents(COOKIE_FILE, $text . "\n");
    @chmod(COOKIE_FILE, 0600);
}

function clear_cookies(): void
{
    @unlink(COOKIE_FILE);
}

/**
 * Proxy pre YouTube: YouTube blokuje IP adresy dátových centier hláškou „potvrďte, že nie ste robot“.
 * Cez proxy (napr. rezidenčnú) funguje sťahovanie bez prihlásenia. Nastavuje ho len správca
 * v setup.php. Ukladá sa do data/proxy.php, ktorý sa cez web nedá prečítať ani bez .htaccess
 * (prvý riadok <?php exit; ?>). Cez FTP: súbor data/proxy.php s riadkami <?php exit; ?> a http://meno:heslo@host:port.
 */
const PROXY_FILE = DATA_DIR . '/proxy.php';

/** Overí adresu proxy; vráti ju upravenú alebo vyhodí UserError. */
function validate_proxy(string $url): string
{
    $url = trim($url);
    if ($url === '' || strlen($url) > 500 || preg_match('/\s/', $url)) {
        throw new UserError('Neplatná adresa proxy.');
    }
    $p = parse_url($url);
    $scheme = strtolower((string) ($p['scheme'] ?? ''));
    if (!in_array($scheme, ['http', 'https', 'socks5', 'socks5h', 'socks4', 'socks4a'], true)) {
        throw new UserError('Proxy musí začínať http://, https://, socks5:// alebo socks5h://');
    }
    if (empty($p['host']) || empty($p['port']) || $p['port'] < 1 || $p['port'] > 65535) {
        throw new UserError('V adrese proxy chýba server alebo port (napr. http://meno:heslo@host:8080).');
    }
    return $url;
}

/** Prečíta proxy zo súboru (bez cache); neplatný záznam = null. */
function read_proxy_file(): ?string
{
    if (!is_file(PROXY_FILE)) {
        return null;
    }
    foreach (file(PROXY_FILE, FILE_IGNORE_NEW_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || str_starts_with($line, '<?')) {
            continue;
        }
        try {
            return validate_proxy($line);
        } catch (UserError $e) {
            error_log('stahovac: neplatná proxy v data/proxy.php');
            return null;
        }
    }
    return null;
}

/** Nastavená proxy alebo null. */
function proxy_url(): ?string
{
    static $cached = false;
    if ($cached === false) {
        $cached = read_proxy_file();
    }
    return $cached;
}

/** Proxy bez mena a hesla – na zobrazenie správcovi. */
function proxy_display(?string $url): string
{
    if (!$url) {
        return '';
    }
    $p = parse_url($url);
    return strtolower($p['scheme']) . '://' . (isset($p['user']) ? '***@' : '') . $p['host'] . ':' . $p['port'];
}

/** YouTube odmietol server kontrolou proti robotom. */
function is_bot_error(string $text): bool
{
    return (bool) preg_match('/not a bot|sign in to confirm/i', $text);
}

/** Na proxy sa nedalo pripojiť (zlá adresa, heslo, port, vypršaný plán). */
function is_proxy_error(string $text): bool
{
    return (bool) preg_match('/unable to connect to proxy|proxyerror|tunnel connection failed|proxy authentication|\b407\b/i', $text);
}

/**
 * Cesta, ktorou video išlo pri načítaní („proxy“ alebo priamo), aby ňou išlo aj sťahovanie
 * (odkazy na video z YouTube platia len pre IP adresu, ktorá ich získala).
 */
function route_file(string $url): string
{
    return DATA_DIR . '/tmp/route_' . sha1($url) . '.txt';
}

/** Náhradné spôsoby prístupu k YouTube bez proxy, keď bežný prístup odmietne server (kontrola proti robotom). */
const YT_ALT_CLIENTS = ['android_vr', 'tv_simply', 'web_embedded'];

/** Zapamätá cestu: '' = bežne, 'client:<meno>' = náhradný klient, 'proxy' = cez proxy. */
function remember_route(string $url, string $route): void
{
    $f = route_file($url);
    if ($route === '') {
        @unlink($f);
    } else {
        @file_put_contents($f, $route);
    }
}

/** Voľby pre yt-dlp pri sťahovaní: rovnaká cesta ako pri načítaní (záznam platí 3 hodiny). */
function route_args(string $route): array
{
    if (str_starts_with($route, 'client:') && in_array(substr($route, 7), YT_ALT_CLIENTS, true)) {
        return ['--extractor-args', 'youtube:player_client=' . substr($route, 7)];
    }
    if ($route === 'proxy' && proxy_url()) {
        return ['--proxy', proxy_url()];
    }
    return [];
}

function ytdlp_route_args(string $url): array
{
    $f = route_file($url);
    if (is_file($f) && filemtime($f) > time() - 3 * 3600) {
        return route_args(trim((string) file_get_contents($f)));
    }
    return [];
}

function save_proxy(string $url): void
{
    $url = validate_proxy($url);
    ensure_dirs();
    file_put_contents(PROXY_FILE, "<?php exit; ?>\n" . $url . "\n");   // cez web sa spustí a nevráti nič
    @chmod(PROXY_FILE, 0600);
}

function clear_proxy(): void
{
    @unlink(PROXY_FILE);
}

function ffmpeg_path(): ?string
{
    static $cached = false;
    if ($cached !== false) {
        return $cached;
    }
    $cached = null;
    if (!can_run()) {
        return null;
    }
    $candidates = [BIN_DIR . '/ffmpeg', '/usr/bin/ffmpeg', '/usr/local/bin/ffmpeg'];
    foreach ($candidates as $c) {
        if (@is_file($c) && @is_executable($c)) {
            $cached = $c;
            return $c;
        }
    }
    return null;
}

// ------------------------------------------------------------------ HTTP

// ------------------------------------------------------------------ HTTP (chránené pred SSRF)

/** Domény, na ktoré sa server smie pripojiť (stránky platforiem a ich CDN). */
const FETCH_HOSTS = ['tiktok.com', 'tiktokcdn.com', 'tiktokcdn-us.com', 'tiktokcdn-eu.com', 'tiktokv.com', 'tiktokv.us',
    'byteoversea.com', 'ibytedtos.com', 'ibyteimg.com', 'muscdn.com',
    'facebook.com', 'fbcdn.net', 'fb.watch', 'fb.com', 'fbsbx.com', 'instagram.com', 'cdninstagram.com', 'instagr.am',
    'youtube.com', 'youtu.be', 'ytimg.com', 'googlevideo.com', 'ggpht.com',
    'x.com', 'twitter.com', 'twimg.com', 't.co',
    'reddit.com', 'redd.it', 'redditmedia.com', 'redditstatic.com'];
/** Len pre setup.php: odkiaľ sa sťahujú nástroje (yt-dlp, Deno z GitHubu, ffmpeg z PyPI). */
const SETUP_HOSTS = ['github.com', 'githubusercontent.com', 'pypi.org', 'pythonhosted.org'];
/** Presmerovače na ľubovoľné weby – nikdy ich nenasledujeme. */
const LINK_SHIMS = ['l.facebook.com', 'lm.facebook.com', 'l.instagram.com', 'l.messenger.com'];

function is_public_ip(string $ip): bool
{
    return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
}

/**
 * Overí, že URL smeruje na povolenú doménu a verejnú IP adresu.
 * Vráti voľby pre cURL (pripnutie IP proti DNS rebinding), alebo vyhodí UserError.
 */
function fetch_target(string $url): array
{
    $u = parse_url($url);
    $scheme = strtolower($u['scheme'] ?? '');
    $host = strtolower(rtrim($u['host'] ?? '', '.'));
    if (!in_array($scheme, ['https', 'http'], true) || $host === '' || isset($u['user']) || isset($u['pass'])) {
        throw new UserError('Neplatná adresa.', 400);
    }
    if (in_array($host, LINK_SHIMS, true)) {
        throw new UserError('Odkaz vedie mimo podporovanú platformu.', 400);
    }
    $ok = false;
    $allowed = defined('STAHOVAC_SETUP') ? array_merge(FETCH_HOSTS, SETUP_HOSTS) : FETCH_HOSTS;
    $cb = cobalt_config();
    $cbHost = $cb ? strtolower((string) parse_url($cb['url'], PHP_URL_HOST)) : '';
    $cbPort = $cb ? (int) (parse_url($cb['url'], PHP_URL_PORT) ?: 0) : 0;
    if ($cbHost !== '') {
        $allowed[] = $cbHost;   // záložná služba, ktorú nastavil správca
    }
    foreach ($allowed as $d) {
        if ($host === $d || str_ends_with($host, '.' . $d)) {
            $ok = true;
            break;
        }
    }
    if (!$ok) {
        throw new UserError('Odkaz vedie mimo podporovanú platformu.', 400);
    }
    $port = (int) ($u['port'] ?? ($scheme === 'https' ? 443 : 80));
    if (!in_array($port, [80, 443], true) && !($cbPort && $port === $cbPort && $host === $cbHost)) {
        throw new UserError('Neplatná adresa.', 400);
    }
    // za proxy (niektoré hostingy) rieši DNS aj odchádzajúce spojenia proxy
    if (getenv('HTTPS_PROXY') || getenv('https_proxy') || getenv('ALL_PROXY')) {
        return [];
    }
    $ips = @gethostbynamel($host) ?: [];
    if (!$ips) {
        throw new UserError('Platforma je nedostupná. Skúste to znova.', 502);
    }
    foreach ($ips as $ip) {
        if (!is_public_ip($ip)) {
            throw new UserError('Odkaz vedie mimo podporovanú platformu.', 400);
        }
    }
    return [CURLOPT_RESOLVE => ["$host:$port:{$ips[0]}"]];
}

/**
 * Jedna požiadavka s ručným sledovaním presmerovaní – každá adresa sa overí cez fetch_target().
 * $fh: ak je zadaný súbor, telo sa zapisuje doň (pri presmerovaní sa súbor vyprázdni).
 */
function safe_curl(string $url, array $opts, $fh = null): array
{
    for ($hop = 0; $hop < 8; $hop++) {
        $ch = curl_init($url);
        $o = $opts + fetch_target($url) + [
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
            CURLOPT_USERAGENT => UA,
            CURLOPT_CONNECTTIMEOUT => 12,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ];
        if ($fh) {
            ftruncate($fh, 0);
            rewind($fh);
            $o[CURLOPT_FILE] = $fh;
        } else {
            $o[CURLOPT_RETURNTRANSFER] = true;
        }
        curl_setopt_array($ch, $o);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $next = (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL);
        $err = curl_errno($ch);
        curl_close($ch);
        if ($code >= 300 && $code < 400 && $next !== '') {
            $url = $next;
            continue;
        }
        return [$code, $body === false ? '' : $body, $url, $err];
    }
    throw new UserError('Príliš veľa presmerovaní.', 502);
}

/** GET cez cURL. Vráti [kód, telo, efektívna URL]. */
function http_get(string $url, array $headers = [], ?string $cookieJar = null, int $timeout = 25): array
{
    $opts = [
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXFILESIZE => 20 * 1024 * 1024,
        CURLOPT_HTTPHEADER => array_merge(['Accept-Language: sk,en;q=0.8'], $headers),
    ];
    if ($cookieJar) {
        $opts[CURLOPT_COOKIEJAR] = $cookieJar;
        $opts[CURLOPT_COOKIEFILE] = $cookieJar;
    }
    try {
        [$code, $body, $eff] = safe_curl($url, $opts);
    } catch (UserError $e) {
        return [0, '', $url];
    }
    return [$code, $body, $eff];
}

/** Stiahne URL do súboru. $onProgress(downloaded, total) sa volá priebežne; vráti true = zrušiť. */
function http_download(string $url, string $dest, array $headers = [], ?string $cookieJar = null, ?callable $onProgress = null): bool
{
    $fh = fopen($dest, 'wb');
    if (!$fh) {
        return false;
    }
    $limit = MAX_FILESIZE_MB * 1024 * 1024;
    $opts = [
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_FAILONERROR => true,
        CURLOPT_MAXFILESIZE_LARGE => $limit,
        CURLOPT_NOPROGRESS => false,
        CURLOPT_PROGRESSFUNCTION => function ($ch, $dlTotal, $dlNow) use ($onProgress, $limit) {
            if ($dlNow > $limit) {
                return 1;                                   // príliš veľký súbor
            }
            return $onProgress && $onProgress((int) $dlNow, (int) $dlTotal) ? 1 : 0;
        },
    ];
    if ($cookieJar) {
        $opts[CURLOPT_COOKIEFILE] = $cookieJar;
    }
    try {
        [$code, , , $err] = safe_curl($url, $opts, $fh);
        $ok = $err === 0 && $code >= 200 && $code < 300;
    } catch (UserError $e) {
        $ok = false;
    }
    fclose($fh);
    if (!$ok) {
        @unlink($dest);
    }
    return $ok;
}

// ------------------------------------------------------------------ bezpečnosť

/** Tajný kľúč servera (vznikne pri prvom spustení, uložený ako PHP – cez web sa nedá prečítať). */
function app_secret(): string
{
    static $secret = null;
    if ($secret !== null) {
        return $secret;
    }
    $f = DATA_DIR . '/secret.php';
    if (is_file($f)) {
        $secret = (string) (include $f);
    }
    if (!$secret || strlen($secret) < 32) {
        $secret = bin2hex(random_bytes(32));
        @file_put_contents($f, "<?php return '" . $secret . "';\n", LOCK_EX);
        @chmod($f, 0600);
    }
    return $secret;
}

function client_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

/**
 * Anonymný kľúč návštevníka pre limity: HMAC z IP adresy (IP sa nikde neukladá).
 * Pri IPv6 berieme celú sieť /64 – jedna domácnosť ich má tisíce a ľahko by limit obišla.
 */
function ip_key(): string
{
    $ip = client_ip();
    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
        $ip = inet_ntop(substr((string) inet_pton($ip), 0, 8) . str_repeat("\0", 8)) . '/64';
    }
    return substr(hash_hmac('sha256', $ip, app_secret()), 0, 32);
}

/**
 * Zámok „jedna vec naraz“ pre návštevníka (napr. hľadanie videa). Drží sa do konca požiadavky.
 * Vráti false, keď ten istý návštevník už niečo také práve spracúva.
 */
function ip_lock(string $name): bool
{
    static $held = [];
    $dir = DATA_DIR . '/rl';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $fh = @fopen($dir . '/' . ip_key() . '-' . $name . '.lock', 'c');
    if (!$fh) {
        return true;   // bez zámku radšej pustíme, než by aplikácia prestala fungovať
    }
    if (!flock($fh, LOCK_EX | LOCK_NB)) {
        fclose($fh);
        return false;
    }
    $held[$name] = $fh;   // zámok sa uvoľní sám na konci požiadavky
    return true;
}

/** Bezpečnostné hlavičky pre všetky odpovede. */
function security_headers(): void
{
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('X-Frame-Options: DENY');
    header('Cross-Origin-Opener-Policy: same-origin');
    header('Cross-Origin-Resource-Policy: same-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()');
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        header('Strict-Transport-Security: max-age=31536000');
    }
}

/** API sa smie volať len z vlastnej stránky (nie z cudzích webov). */
function require_same_origin(): void
{
    // Moderné prehliadače posielajú Sec-Fetch-Site – tomu veríme ako prvému.
    $site = strtolower((string) ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? ''));
    if ($site === 'cross-site' || $site === 'same-site') {
        throw new UserError('Požiadavka z cudzej stránky bola zablokovaná.', 403);
    }
    if ($site === 'same-origin' || $site === 'none') {
        return;
    }
    // Staršie prehliadače: porovnáme Origin s hostiteľom (aj za proxy/CDN).
    $origin = strtolower(trim((string) ($_SERVER['HTTP_ORIGIN'] ?? '')));
    if ($origin === '' || $origin === 'null') {
        return;
    }
    $oh = preg_replace('/^www\./', '', (string) parse_url($origin, PHP_URL_HOST));
    foreach ([$_SERVER['HTTP_HOST'] ?? '', $_SERVER['HTTP_X_FORWARDED_HOST'] ?? '', $_SERVER['SERVER_NAME'] ?? ''] as $h) {
        foreach (explode(',', strtolower((string) $h)) as $one) {
            $one = preg_replace(['/:\d+$/', '/^www\./'], '', trim($one));
            if ($one !== '' && $one === $oh) {
                return;
            }
        }
    }
    throw new UserError('Požiadavka z cudzej stránky bola zablokovaná.', 403);
}

/**
 * Obmedzenie počtu požiadaviek z jednej IP adresy (posuvné okno).
 * IP sa ukladá len ako hash s tajným kľúčom.
 */
function rate_limit(string $bucket, int $max, int $window): void
{
    $dir = DATA_DIR . '/rl';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $file = $dir . '/' . ip_key() . '-' . $bucket . '.json';
    $fh = @fopen($file, 'c+');
    if (!$fh) {
        return;
    }
    flock($fh, LOCK_EX);
    $now = time();
    $hits = array_filter(json_decode((string) stream_get_contents($fh), true) ?: [], fn($t) => $t > $now - $window);
    if (count($hits) >= $max) {
        flock($fh, LOCK_UN);
        fclose($fh);
        $wait = max(1, (int) ceil((min($hits) + $window - $now) / 60));
        throw new UserError("Príliš veľa požiadaviek. Skúste to o $wait min.", 429);
    }
    $hits[] = $now;
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode(array_values($hits)));
    flock($fh, LOCK_UN);
    fclose($fh);
}

// ------------------------------------------------------------------ overenie proti robotom (proof-of-work)

const POW_MAX = 300000;          // náročnosť: v priemere ~150 000 výpočtov SHA-256 (≈ 0,3 s na počítači, ~1 s na mobile)
const POW_TTL = 600;             // úloha platí 10 minút
const PASS_TTL = 12 * 3600;      // po overení platí priepustka 12 hodín
const PASS_COOKIE = 'sg_pass';

/** Nová úloha (formát ako ALTCHA). Riešenie: číslo n, pre ktoré sha256(salt + n) = challenge. */
function pow_challenge(): array
{
    $salt = bin2hex(random_bytes(12)) . '?expires=' . (time() + POW_TTL);
    $number = random_int(1000, POW_MAX);
    $challenge = hash('sha256', $salt . $number);
    return ['algorithm' => 'SHA-256', 'challenge' => $challenge, 'maxnumber' => POW_MAX, 'salt' => $salt,
        'signature' => hash_hmac('sha256', $challenge, app_secret())];
}

function pass_value(int $exp): string
{
    $ua = substr(hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 16);
    return $exp . '.' . hash_hmac('sha256', "pass|$exp|$ua", app_secret());
}

/** Overí vyriešenú úlohu a nastaví priepustku (HttpOnly cookie). */
function pow_verify(array $p): void
{
    $salt = (string) ($p['salt'] ?? '');
    $challenge = (string) ($p['challenge'] ?? '');
    $number = $p['number'] ?? null;
    $sig = (string) ($p['signature'] ?? '');
    $bad = new UserError('Overenie sa nepodarilo. Obnovte stránku.', 403);
    if (!is_int($number) || $number < 0 || $number > POW_MAX || !preg_match('/^[0-9a-f]{64}$/', $challenge)) {
        throw $bad;
    }
    if (!hash_equals(hash_hmac('sha256', $challenge, app_secret()), $sig)
        || !hash_equals($challenge, hash('sha256', $salt . $number))) {
        throw $bad;
    }
    if (!preg_match('/\?expires=(\d+)$/', $salt, $m) || (int) $m[1] < time()) {
        throw new UserError('Overenie vypršalo. Obnovte stránku.', 403);
    }
    // každú úlohu možno použiť len raz
    $dir = DATA_DIR . '/pow';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $fh = @fopen("$dir/$challenge", 'x');
    if (!$fh) {
        throw $bad;
    }
    fclose($fh);
    $exp = time() + PASS_TTL;
    $path = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/'))), '/') . '/';
    setcookie(PASS_COOKIE, pass_value($exp), [
        'expires' => $exp, 'path' => $path, 'httponly' => true, 'samesite' => 'Strict',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
}

function has_pass(): bool
{
    $v = (string) ($_COOKIE[PASS_COOKIE] ?? '');
    if (!preg_match('/^(\d+)\.[0-9a-f]{64}$/', $v, $m) || (int) $m[1] < time()) {
        return false;
    }
    return hash_equals(pass_value((int) $m[1]), $v);
}

function require_human(): void
{
    if (!has_pass()) {
        throw new UserError('Treba overiť, že nie ste robot.', 401);
    }
}

function rrmdir(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    foreach (scandir($dir) ?: [] as $f) {
        if ($f === '.' || $f === '..') {
            continue;
        }
        $p = "$dir/$f";
        is_dir($p) && !is_link($p) ? rrmdir($p) : @unlink($p);
    }
    @rmdir($dir);
}
