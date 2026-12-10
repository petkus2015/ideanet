<?php
/**
 * Sťahovač videí – kontrola hostingu a inštalácia yt-dlp a ffmpeg.
 * Otvorte https://vasa-domena.sk/stahovac/setup.php po nahratí súborov cez FTP.
 */
declare(strict_types=1);
define('STAHOVAC_SETUP', true);   // inštalátor smie sťahovať aj z GitHubu a PyPI
require __DIR__ . '/common.php';
ensure_dirs();
@set_time_limit(300);

$messages = [];

function arch(): string
{
    $m = strtolower(php_uname('m'));
    return str_contains($m, 'aarch64') || str_contains($m, 'arm64') ? 'aarch64' : 'x86_64';
}

function try_ytdlp(array $cmd): ?string
{
    [$code, $out] = run(array_merge($cmd, ['--version']), 120);
    return $code === 0 ? trim($out) : null;
}

function install_ytdlp(array &$messages): void
{
    if (!can_run()) {
        $messages[] = ['err', 'Hosting nepovoľuje spúšťanie programov (proc_open), yt-dlp nepôjde. TikTok funguje aj bez neho.'];
        return;
    }
    if (PHP_OS_FAMILY !== 'Linux') {
        $messages[] = ['err', 'Automatická inštalácia je pripravená pre Linux hosting (' . PHP_OS_FAMILY . ' nie je podporovaný).'];
        return;
    }
    // nočné zostavenie má opravy pre YouTube najskôr; keď zlyhá, použije sa stabilná verzia
    $bases = [
        'https://github.com/yt-dlp/yt-dlp-nightly-builds/releases/latest/download/',
        'https://github.com/yt-dlp/yt-dlp/releases/latest/download/',
    ];
    $base = $bases[1];
    // 1) samostatný program (nepotrebuje Python)
    $bin = BIN_DIR . '/yt-dlp';
    $name = arch() === 'aarch64' ? 'yt-dlp_linux_aarch64' : 'yt-dlp_linux';
    $downloaded = false;
    foreach ($bases as $b) {
        @unlink($bin . '.new');
        if (!http_download($b . $name, $bin . '.new') || filesize($bin . '.new') < 1000000) {
            continue;
        }
        $downloaded = true;
        chmod($bin . '.new', 0755);
        if ($v = try_ytdlp([$bin . '.new'])) {
            rename($bin . '.new', $bin);
            @unlink(BIN_DIR . '/yt-dlp.pyz');
            file_put_contents(BIN_DIR . '/engine.json', json_encode(['cmd' => [$bin], 'version' => $v]));
            $messages[] = ['ok', "yt-dlp $v nainštalovaný nanovo."];
            return;
        }
    }
    @unlink($bin . '.new');
    // 2) verzia pre Python (ak ho hosting má)
    foreach (['python3', '/usr/bin/python3', '/usr/local/bin/python3'] as $py) {
        [$c, $o] = run([$py, '-c', 'import sys;print(sys.version_info >= (3, 9))'], 20);
        if ($c === 0 && trim($o) === 'True') {
            $zip = BIN_DIR . '/yt-dlp.pyz';
            if ((http_download($bases[0] . 'yt-dlp', $zip) || http_download($base . 'yt-dlp', $zip)) && ($v = try_ytdlp([$py, $zip]))) {
                file_put_contents(BIN_DIR . '/engine.json', json_encode(['cmd' => [$py, $zip], 'version' => $v]));
                $messages[] = ['ok', "yt-dlp $v nainštalovaný (cez Python)."];
                return;
            }
        }
    }
    $messages[] = ['err', $downloaded
        ? 'yt-dlp sa stiahol, ale nedá sa spustiť. Hosting pravdepodobne blokuje spúšťanie programov. TikTok, Facebook a X pôjdu aj tak; pre YouTube a Instagram treba VPS alebo hosting s Pythonom.'
        : 'yt-dlp sa nepodarilo stiahnuť z GitHubu. Skontrolujte, či server môže sťahovať z internetu (github.com), a skúste znova.'];
}

/** Deno: JavaScript runtime, ktorý yt-dlp potrebuje na YouTube. */
function install_deno(array &$messages): void
{
    if (!can_run() || PHP_OS_FAMILY !== 'Linux') {
        return;
    }
    if (!class_exists('ZipArchive')) {
        $messages[] = ['err', 'Chýba PHP rozšírenie zip – Deno (potrebný pre YouTube) nahrajte ručne do priečinka bin/.'];
        return;
    }
    $name = arch() === 'aarch64' ? 'deno-aarch64-unknown-linux-gnu.zip' : 'deno-x86_64-unknown-linux-gnu.zip';
    $tmp = DATA_DIR . '/tmp/deno.zip';
    if (!http_download('https://github.com/denoland/deno/releases/latest/download/' . $name, $tmp)) {
        $messages[] = ['err', 'Deno (potrebný pre YouTube) sa nepodarilo stiahnuť z GitHubu.'];
        return;
    }
    $zip = new ZipArchive();
    $ok = false;
    if ($zip->open($tmp) === true) {
        $data = $zip->getFromName('deno');
        $zip->close();
        if ($data !== false && file_put_contents(BIN_DIR . '/deno.new', $data)) {
            rename(BIN_DIR . '/deno.new', BIN_DIR . '/deno');
            chmod(BIN_DIR . '/deno', 0755);
            $ok = true;
        }
    }
    @unlink($tmp);
    [$c, $o] = $ok ? run([BIN_DIR . '/deno', '--version'], 60) : [1, ''];
    $messages[] = $c === 0 ? ['ok', 'Deno nainštalovaný (pre YouTube): ' . strtok($o, "\n")]
        : ['err', 'Deno sa nepodarilo spustiť – YouTube nemusí fungovať.'];
}

function install_ffmpeg(array &$messages): void
{
    if (!can_run()) {
        $messages[] = ['err', 'Hosting nepovoľuje spúšťanie programov, ffmpeg nepôjde.'];
        return;
    }
    if (!class_exists('ZipArchive')) {
        $messages[] = ['err', 'Chýba PHP rozšírenie zip – ffmpeg nahrajte ručne do priečinka bin/ (súbor ffmpeg).'];
        return;
    }
    // statický ffmpeg z balíčka imageio-ffmpeg (PyPI)
    [$code, $json] = http_get('https://pypi.org/pypi/imageio-ffmpeg/json');
    $data = json_decode($json, true);
    $arch = arch();
    $wheel = null;
    foreach ($data['urls'] ?? [] as $f) {
        if (str_ends_with($f['filename'], '.whl') && str_contains($f['filename'], 'manylinux') && str_contains($f['filename'], $arch)) {
            $wheel = $f['url'];
        }
    }
    if (!$wheel) {
        $messages[] = ['err', 'Nenašiel sa ffmpeg pre tento server (' . $arch . ').'];
        return;
    }
    $tmp = DATA_DIR . '/tmp/ffmpeg.whl';
    if (!http_download($wheel, $tmp)) {
        $messages[] = ['err', 'ffmpeg sa nepodarilo stiahnuť.'];
        return;
    }
    $zip = new ZipArchive();
    $done = false;
    if ($zip->open($tmp) === true) {
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $n = $zip->getNameIndex($i);
            if (preg_match('#imageio_ffmpeg/binaries/ffmpeg-linux#', $n)) {
                file_put_contents(BIN_DIR . '/ffmpeg', $zip->getFromIndex($i));
                chmod(BIN_DIR . '/ffmpeg', 0755);
                $done = true;
            }
        }
        $zip->close();
    }
    @unlink($tmp);
    [$c, $o] = $done ? run([BIN_DIR . '/ffmpeg', '-version'], 30) : [1, ''];
    $messages[] = $c === 0 ? ['ok', 'ffmpeg nainštalovaný: ' . strtok($o, "\n")] : ['err', 'ffmpeg sa nepodarilo spustiť na tomto hostingu.'];
}

/** Skúsi cez proxy načítať YouTube video a zapíše výsledok do správ. */
function test_proxy(?string $proxy, array &$messages): void
{
    if (!$proxy) {
        $messages[] = ['err', 'Proxy nie je nastavená.'];
        return;
    }
    $ytdlp = ytdlp_cmd();
    if (!$ytdlp || !can_run()) {
        $messages[] = ['err', 'Na test treba nainštalovaný yt-dlp.'];
        return;
    }
    [$code, $out, $err] = run(array_merge($ytdlp, ytdlp_js_args(), ['--proxy', $proxy, '-J', '--no-playlist',
        '--no-warnings', '--no-cache-dir', '--socket-timeout', '20', '--', 'https://www.youtube.com/watch?v=jNQXAC9IVRw']), 90);
    if ($code === 0 && is_array(json_decode($out, true))) {
        $messages[] = ['ok', 'Proxy funguje: YouTube odpovedá bez prihlásenia.'];
        return;
    }
    $text = str_replace($proxy, proxy_display($proxy), $err ?: $out);   // heslo nikdy nezobrazíme
    $low = strtolower($text);
    if (preg_match('/407|proxy authentication/', $low)) {
        $messages[] = ['err', 'Proxy odmietla meno alebo heslo (HTTP 407).'];
    } elseif (preg_match('/unable to connect to proxy|proxyerror|tunnel connection failed/', $low)) {
        $messages[] = ['err', 'Na proxy sa nedá pripojiť. Skontrolujte adresu a port.'];
    } elseif (preg_match('/not a bot|sign in to confirm/', $low)) {
        $messages[] = ['err', 'Proxy funguje, ale YouTube blokuje aj jej IP adresu. Použite rezidenčnú proxy (nie z dátového centra).'];
    } else {
        $line = '';
        foreach (explode("\n", $text) as $l) {
            if (stripos($l, 'error') !== false) { $line = trim($l); break; }
        }
        $messages[] = ['err', 'Test zlyhal: ' . mb_substr($line ?: trim($text), 0, 200)];
    }
}

/** Skúšobné načítanie YouTube videa – ukáže, čo presne yt-dlp hlási. */
function test_youtube(array &$messages): void
{
    $cmd = ytdlp_cmd();
    if (!$cmd) {
        $messages[] = ['err', 'yt-dlp nie je nainštalovaný.'];
        return;
    }
    $messages[] = ['ok', 'yt-dlp verzia: ' . (try_ytdlp($cmd) ?? 'nedá sa spustiť') . (deno_path() ? ', Deno: áno' : ', Deno: CHÝBA') . (cookies_present() ? ', prihlásenie (cookies): áno' : '')];
    $base = array_merge($cmd, ytdlp_js_args(), ytdlp_cookie_args());
    $tail = ['--simulate', '--no-playlist', '--no-warnings', '--no-cache-dir', '--socket-timeout', '20', '--', 'https://www.youtube.com/watch?v=jNQXAC9IVRw'];
    foreach (['' => 'priamo', 'client:android_vr' => 'záložný klient', 'proxy' => 'cez proxy'] as $route => $label) {
        if ($route === 'proxy' && !proxy_url()) {
            continue;
        }
        [$code, $out, $err] = run(array_merge($base, route_args($route), $tail), 90);
        if ($code === 0) {
            $messages[] = ['ok', "YouTube ($label): funguje."];
            return;
        }
        $lines = array_values(array_filter(array_map('trim', explode("\n", (string) $err)), fn($l) => str_starts_with($l, 'ERROR')));
        $msg = $lines ? end($lines) : ('kód ' . $code);
        $msg = preg_replace('#//[^/@\s]+@#', '//***@', $msg);   // skryje heslo proxy
        $messages[] = ['err', "YouTube ($label): " . mb_substr($msg, 0, 300)];
    }
    if (cobalt_config(true)) {
        test_cobalt($messages);
    }
}

/** Skúsi stiahnuť testovacie video cez záložnú službu. */
function test_cobalt(array &$messages): void
{
    $cfg = cobalt_config(true);
    if (!$cfg) {
        $messages[] = ['err', 'Záložná služba nie je nastavená.'];
        return;
    }
    $r = cobalt_request('https://www.youtube.com/watch?v=jNQXAC9IVRw', ['videoQuality' => '360']);
    try {
        $parts = cobalt_parts($r, false);
    } catch (UserError $e) {
        $code = (string) ($r['error']['code'] ?? 'neznáma chyba');
        $messages[] = ['err', 'Záložná služba: ' . ($code === 'unreachable' ? 'nedá sa k nej pripojiť.' : "odmietla ($code).")];
        return;
    }
    $tmp = DATA_DIR . '/tmp/cobalt-test.bin';
    $ok = http_download($parts[0]['urls'][0], $tmp);
    $size = $ok ? (int) filesize($tmp) : 0;
    @unlink($tmp);
    $messages[] = $ok && $size > 10000
        ? ['ok', 'Záložná služba funguje – testovacie video stiahnuté (' . round($size / 1048576, 1) . ' MB).']
        : ['err', 'Záložná služba odpovedala, ale video sa z nej nepodarilo stiahnuť.'];
}

security_headers();
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
// po úspešnej inštalácii sa setup zamkne – odomknete ho zmazaním súboru data/setup.lock cez FTP
$lockFile = DATA_DIR . '/setup.lock';
$locked = is_file($lockFile) && ytdlp_cmd() !== null;   // zámok bez funkčného yt-dlp neplatí

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        require_same_origin();
        rate_limit('setup', 10, 3600);
    } catch (UserError $e) {
        http_response_code($e->status);
        exit(htmlspecialchars($e->getMessage()));
    }
    $action = $_POST['action'] ?? '';
    if ($action === 'proxy_test') {            // test nič nemení, smie aj pri zamknutom nastavení
        test_proxy(proxy_url(), $messages);
    } elseif ($action === 'cobalt_test') {
        test_cobalt($messages);
    } elseif ($action === 'yt_test') {
        test_youtube($messages);
    } elseif ($action === 'ytdlp_reinstall') { // len stiahne oficiálny yt-dlp a Deno z GitHubu – smie aj zamknuté
        install_ytdlp($messages);
        install_deno($messages);
        @touch(DATA_DIR . '/ytdlp-update.stamp');
        if (ytdlp_cmd()) {
            test_youtube($messages);
        }
    } elseif ($locked) {
        $messages[] = ['err', 'Nastavenie je zamknuté. Na odomknutie zmažte cez FTP súbor data/setup.lock.'];
    } else {
        if ($action === 'ytdlp' || $action === 'all') {
            install_ytdlp($messages);
        }
        if ($action === 'ffmpeg' || $action === 'all') {
            install_ffmpeg($messages);
        }
        if ($action === 'deno' || $action === 'all') {
            install_deno($messages);
        }
        if ($action === 'proxy_save') {
            try {
                $p = validate_proxy((string) ($_POST['proxy'] ?? ''));
                save_proxy($p);
                $messages[] = ['ok', 'Proxy uložená: ' . proxy_display($p)];
                test_proxy($p, $messages);
            } catch (UserError $e) {
                $messages[] = ['err', $e->getMessage()];
            }
        }
        if ($action === 'cobalt_save') {
            try {
                save_cobalt((string) ($_POST['cobalt_url'] ?? ''), (string) ($_POST['cobalt_key'] ?? ''));
                $messages[] = ['ok', 'Záložná služba uložená.'];
                test_cobalt($messages);
            } catch (UserError $e) {
                $messages[] = ['err', $e->getMessage()];
            }
        }
        if ($action === 'cobalt_clear') {
            clear_cobalt();
            $messages[] = ['ok', 'Záložná služba zmazaná.'];
        }
        if ($action === 'proxy_clear') {
            clear_proxy();
            $messages[] = ['ok', 'Proxy zmazaná. YouTube sa sťahuje priamo zo servera.'];
        }
        if (ytdlp_cmd()) {   // zamkne sa len vtedy, keď sa yt-dlp naozaj nainštaloval
            @file_put_contents($lockFile, date('c'));
            $locked = true;
            $messages[] = ['ok', 'Nastavenie je teraz zamknuté (bezpečnosť). Na opätovnú inštaláciu zmažte cez FTP súbor data/setup.lock.'];
        }
    }
}
$proxyNow = read_proxy_file();
$cobaltNow = cobalt_config(true);

// ------------------------------------------------------------------ kontroly
$checks = [];
$checks[] = ['PHP 8.0 alebo novší', version_compare(PHP_VERSION, '8.0', '>='), 'Verzia ' . PHP_VERSION, true];
$checks[] = ['Rozšírenie cURL', function_exists('curl_init'), function_exists('curl_init') ? 'Áno' : 'Zapnite ho v nastaveniach hostingu', true];
$writable = is_writable(DATA_DIR) && is_writable(BIN_DIR);
$checks[] = ['Zápis do priečinkov data/ a bin/', $writable, $writable ? 'Áno' : 'Nastavte práva 755 (cez FTP klienta)', true];
$checks[] = ['Spúšťanie programov (proc_open)', can_run(), can_run() ? 'Povolené' : 'Zakázané – pôjde TikTok a Facebook', false];
$ytdlp = ytdlp_cmd();
$ytv = $ytdlp ? (try_ytdlp($ytdlp) ?? (json_decode((string) file_get_contents(BIN_DIR . '/engine.json'), true)['version'] ?? '?')) : null;
$checks[] = ['yt-dlp (YouTube, Instagram, Facebook, X, Reddit)', (bool) $ytdlp, $ytdlp ? "Verzia $ytv" : 'Nenainštalovaný', false];
$ff = ffmpeg_path();
$checks[] = ['ffmpeg (spájanie obrazu a zvuku)', (bool) $ff, $ff ? 'Nájdený' : 'Nenainštalovaný – YouTube len v nižšej kvalite', false];
$deno = deno_path();
$checks[] = ['Deno (YouTube)', (bool) $deno, $deno ? 'Nájdený' : 'Nenainštalovaný – bez neho YouTube nefunguje', false];
$net = function_exists('curl_init') ? (http_get('https://www.tiktok.com/robots.txt', [], null, 10)[0] ?? 0) : 0;
$checks[] = ['Prístup na internet zo servera', $net > 0 && $net < 500, $net ? "HTTP $net" : 'Server sa nedostane von', true];
$ready = $checks[0][1] && $checks[1][1] && $checks[2][1];
?>
<!doctype html>
<html lang="sk">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Sťahovač – nastavenie</title>
<style>
  :root { --bg:#0b0d1a; --card:#141729; --line:#262b47; --text:#f2f3fa; --muted:#9097b8; --ok:#2ee59d; --err:#ff5d6c; --warn:#ffc24b; --acc:#ff2d87; --acc2:#7b5cff; color-scheme: dark; }
  body { margin:0; background:var(--bg); color:var(--text); font:15px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif; }
  main { max-width:620px; margin:0 auto; padding:28px max(16px, env(safe-area-inset-left)) 48px; display:flex; flex-direction:column; gap:16px; }
  h1 { margin:0; font-size:24px; } p { margin:0; color:var(--muted); }
  .card { background:var(--card); border:1px solid var(--line); border-radius:18px; padding:16px; display:flex; flex-direction:column; gap:10px; }
  .row { display:flex; gap:12px; align-items:flex-start; }
  .dot { width:22px; height:22px; border-radius:50%; flex:none; display:grid; place-items:center; font-size:13px; font-weight:800; color:#0b0d1a; margin-top:1px; }
  .ok .dot { background:var(--ok); } .bad .dot { background:var(--err); } .opt .dot { background:var(--warn); }
  .row b { display:block; font-weight:600; } .row span { color:var(--muted); font-size:13px; }
  .msg { border-radius:12px; padding:10px 12px; font-size:14px; }
  .msg.ok { background:rgba(46,229,157,.12); color:#b9f7dc; } .msg.err { background:rgba(255,93,108,.12); color:#ffc5cb; }
  form { display:flex; flex-wrap:wrap; gap:8px; }
  button, a.btn { font:inherit; font-weight:700; border:0; border-radius:12px; padding:12px 16px; cursor:pointer; text-decoration:none; color:#fff; background:linear-gradient(135deg,var(--acc),var(--acc2)); }
  button.ghost { background:#0f1224; border:1px solid var(--line); }
  code { background:#0f1224; padding:1px 6px; border-radius:6px; }
  input[type=text] { flex:1 1 260px; font:inherit; color:var(--text); background:#0f1224; border:1px solid var(--line); border-radius:12px; padding:11px 14px; min-width:0; }
</style>
</head>
<body>
<main>
  <h1>Sťahovač – nastavenie servera</h1>
  <p>Táto stránka skontroluje hosting a jedným klikom doinštaluje nástroje na sťahovanie.</p>

  <?php foreach ($messages as [$type, $text]): ?>
    <div class="msg <?= $type ?>"><?= htmlspecialchars($text) ?></div>
  <?php endforeach; ?>

  <section class="card">
    <?php foreach ($checks as [$label, $ok, $detail, $required]): ?>
      <div class="row <?= $ok ? 'ok' : ($required ? 'bad' : 'opt') ?>">
        <span class="dot"><?= $ok ? '✓' : ($required ? '✕' : '!') ?></span>
        <div><b><?= htmlspecialchars($label) ?></b><span><?= htmlspecialchars($detail) ?></span></div>
      </div>
    <?php endforeach; ?>
  </section>

  <?php if ($ready && $locked): ?>
  <section class="card">
    <b>Nastavenie je zamknuté</b>
    <p>yt-dlp sa aktualizuje sám každý deň a hneď po chybe YouTube. Ak YouTube nejde, preinštalujte ho tu
      (stiahne najnovší yt-dlp a Deno z GitHubu, trvá asi minútu). ffmpeg a proxy sa menia po zmazaní
      <code>data/setup.lock</code> cez FTP.</p>
    <form method="post">
      <button name="action" value="ytdlp_reinstall">Preinštalovať yt-dlp</button>
      <button class="ghost" name="action" value="yt_test">Otestovať YouTube</button>
    </form>
  </section>
  <?php elseif ($ready): ?>
  <section class="card">
    <b>Inštalácia nástrojov</b>
    <p>Stiahne <code>yt-dlp</code> a <code>Deno</code> (z GitHubu) a <code>ffmpeg</code> (z PyPI) do priečinka <code>bin/</code>. Trvá to asi minútu, zaberú cca 350 MB.</p>
    <form method="post">
      <button name="action" value="all"><?= $ytdlp ? 'Aktualizovať všetko' : 'Nainštalovať všetko' ?></button>
      <button class="ghost" name="action" value="ytdlp">Len yt-dlp</button>
      <button class="ghost" name="action" value="ffmpeg">Len ffmpeg</button>
      <button class="ghost" name="action" value="deno">Len Deno</button>
    </form>
  </section>
  <?php endif; ?>

  <section class="card">
    <b>Proxy pre YouTube</b>
    <p>YouTube ide vždy najprv priamo zo servera. Proxy je len záloha: použije sa, keď YouTube server odmietne
      („potvrďte, že nie ste robot“). Ideálne rezidenčná. Ostatné platformy idú vždy priamo.</p>
    <div class="row <?= $proxyNow ? 'ok' : 'opt' ?>">
      <span class="dot"><?= $proxyNow ? '✓' : '!' ?></span>
      <div><b><?= $proxyNow ? 'Nastavená' : 'Nenastavená' ?></b><span><?= $proxyNow ? htmlspecialchars(proxy_display($proxyNow)) : 'YouTube sa sťahuje priamo zo servera' ?></span></div>
    </div>
    <?php if (!$locked): ?>
    <form method="post">
      <input type="text" name="proxy" placeholder="http://meno:heslo@server:port" autocomplete="off" spellcheck="false" aria-label="Adresa proxy">
      <button name="action" value="proxy_save">Uložiť a otestovať</button>
      <?php if ($proxyNow): ?><button class="ghost" name="action" value="proxy_clear">Zmazať</button><?php endif; ?>
    </form>
    <?php else: ?>
    <p>Na zmenu zmažte cez FTP súbor <code>data/setup.lock</code>, alebo nahrajte súbor <code>data/proxy.php</code>
      s dvoma riadkami: <code>&lt;?php exit; ?&gt;</code> a <code>http://meno:heslo@server:port</code>.</p>
    <?php endif; ?>
    <?php if ($proxyNow): ?>
    <form method="post"><button class="ghost" name="action" value="proxy_test">Otestovať proxy</button></form>
    <?php endif; ?>
  </section>

  <section class="card">
    <b>Záložná služba pre YouTube (druhý spôsob)</b>
    <p>Keď YouTube odmietne server aj všetky náhradné spôsoby, video stiahne cudzia služba s rozhraním
      <a href="https://github.com/imputnet/cobalt" rel="noopener" style="color:inherit">cobalt</a> – vlastná inštancia
      (napr. na domácom počítači alebo VPS) alebo inštancia, ktorá vám dala API kľúč. Server od nej video prevezme
      a pošle návštevníkovi ako doteraz.</p>
    <div class="row <?= $cobaltNow ? 'ok' : 'opt' ?>">
      <span class="dot"><?= $cobaltNow ? '✓' : '!' ?></span>
      <div><b><?= $cobaltNow ? 'Nastavená' : 'Nenastavená' ?></b><span><?= $cobaltNow ? htmlspecialchars($cobaltNow['url']) . ($cobaltNow['key'] !== '' ? ' (s API kľúčom)' : '') : 'Bez nej YouTube závisí len od servera' ?></span></div>
    </div>
    <?php if (!$locked): ?>
    <form method="post">
      <input type="text" name="cobalt_url" placeholder="https://cobalt.vasa-domena.sk/" autocomplete="off" spellcheck="false" aria-label="Adresa služby">
      <input type="text" name="cobalt_key" placeholder="API kľúč (ak ho služba vyžaduje)" autocomplete="off" spellcheck="false" aria-label="API kľúč">
      <button name="action" value="cobalt_save">Uložiť a otestovať</button>
      <?php if ($cobaltNow): ?><button class="ghost" name="action" value="cobalt_clear">Zmazať</button><?php endif; ?>
    </form>
    <?php else: ?>
    <p>Na zmenu zmažte cez FTP súbor <code>data/setup.lock</code>, alebo nahrajte súbor <code>data/cobalt.php</code>
      s riadkami: <code>&lt;?php exit; ?&gt;</code>, adresa služby a (ak treba) API kľúč.</p>
    <?php endif; ?>
    <?php if ($cobaltNow): ?>
    <form method="post"><button class="ghost" name="action" value="cobalt_test">Otestovať službu</button></form>
    <?php endif; ?>
  </section>

  <section class="card">
    <b>Čo bude fungovať</b>
    <p><?php
      if ($ytdlp && $ff && $deno) echo 'Všetko: TikTok, Instagram, YouTube, Facebook, X a Reddit v pôvodnej kvalite.';
      elseif ($ytdlp && $ff) echo 'TikTok, Instagram, Facebook, X a Reddit. YouTube potrebuje aj Deno – kliknite na Nainštalovať všetko.';
      elseif ($ytdlp) echo 'TikTok, Instagram, Facebook, X, Reddit (bez zvuku – treba ffmpeg). YouTube potrebuje aj ffmpeg a Deno.';
      elseif ($ready) echo 'TikTok, Facebook a X (čisté PHP). Pre Instagram, YouTube a Reddit nainštalujte yt-dlp – ak to hosting nedovolí, treba VPS.';
      else echo 'Najprv opravte červené položky.';
    ?></p>
    <a class="btn" href="./">Otvoriť aplikáciu</a>
  </section>
</main>
</body>
</html>
