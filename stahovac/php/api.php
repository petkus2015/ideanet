<?php
/**
 * Sťahovač videí – API pre PHP hosting.
 *
 * Dva spôsoby získania videa:
 *  1. yt-dlp (nainštaluje setup.php) – TikTok, Instagram, YouTube, Facebook, X, Reddit.
 *     Vyžaduje, aby hosting povolil spúšťanie programov (proc_open).
 *  2. Čisté PHP – len TikTok; funguje aj na hostingu, ktorý programy zakazuje.
 *
 * Volania: api.php?r=info | download | jobs/<id> | jobs/<id>/file | jobs/<id>/cancel | thumb/<token>
 */
declare(strict_types=1);
require __DIR__ . '/common.php';

ensure_dirs();
security_headers();
@set_time_limit(120);

$route = trim((string) ($_GET['r'] ?? ''), '/');
$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';

/** Akcie, ktoré niečo spúšťajú: len POST z vlastnej stránky. */
function guard_post(bool $isPost): void
{
    if (!$isPost) {
        throw new UserError('Nepovolená metóda.', 405);
    }
    require_same_origin();
}

try {
    cleanup();
    if ($route === 'challenge') {                 // úloha overenia proti robotom
        rate_limit('pow', 40, 600);
        respond(pow_challenge());
    } elseif ($route === 'verify') {
        guard_post($isPost);
        rate_limit('verify', 40, 600);
        pow_verify(read_json());
        respond(['ok' => true]);
    } elseif ($route === 'info') {
        guard_post($isPost);
        require_human();
        rate_limit('info', 40, 600);
        if (!ip_lock('info')) {   // jedno hľadanie naraz – yt-dlp je náročný na server
            throw new UserError('Ešte hľadáme vaše predchádzajúce video. Počkajte, kým sa dokončí.', 429);
        }
        $info = api_info(read_json());
        $info['h264'] = can_run() && ffmpeg_path() !== null;   // server vie prekódovať do H.264
        respond($info);
    } elseif ($route === 'download') {
        guard_post($isPost);
        require_human();
        rate_limit('dl', 15, 600);
        api_download(read_json());   // odpovedá sama (môže pokračovať na pozadí)
    } elseif (preg_match('#^jobs/([0-9a-f]{32})$#', $route, $m)) {
        respond(job_status($m[1]));
    } elseif (preg_match('#^jobs/([0-9a-f]{32})/file$#', $route, $m)) {
        send_file($m[1]);
    } elseif (preg_match('#^jobs/([0-9a-f]{32})/cancel$#', $route, $m)) {
        guard_post($isPost);
        respond(cancel_job($m[1]));
    } elseif (preg_match('#^thumb/([0-9a-f]{32})$#', $route, $m)) {
        send_thumb($m[1]);
    } elseif ($route === 'cookies') {          // prihlásenie používateľa (cookies)
        if ($isPost) {
            guard_post($isPost);
            require_human();
            rate_limit('cookies', 20, 600);
            $in = read_json();
            if (!empty($in['clear'])) {
                clear_cookies();
            } else {
                save_cookies((string) ($in['text'] ?? ''));
            }
            respond(['present' => cookies_present()]);
        } else {
            respond(['present' => cookies_present()]);
        }
    } else {
        respond(['error' => 'Neznáma požiadavka.'], 404);
    }
} catch (UserError $e) {
    respond(['error' => $e->getMessage()] + ($e->status === 401 ? ['code' => 'verify'] : []), $e->status);
} catch (Throwable $e) {
    error_log('stahovac: ' . $e);
    respond(['error' => 'Na serveri nastala chyba. Skúste to znova.'], 500);
}

// =================================================================== pomocné

function respond(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function read_json(): array
{
    $data = json_decode((string) file_get_contents('php://input'), true);
    return is_array($data) ? $data : [];
}

function job_dir(string $id): string
{
    return DATA_DIR . '/jobs/' . $id;
}

function load_meta(string $id): array
{
    $f = job_dir($id) . '/meta.json';
    if (!is_file($f)) {
        throw new UserError('Sťahovanie sa nenašlo.', 404);
    }
    return json_decode((string) file_get_contents($f), true) ?: [];
}

function save_json(string $file, array $data): void
{
    file_put_contents($file . '.tmp', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    rename($file . '.tmp', $file);
}

function friendly_error(string $text): string
{
    $low = strtolower($text);
    if (preg_match('/unable to connect to proxy|proxyerror|tunnel connection failed/', $low)) {
        error_log('stahovac: proxy nefunguje – skontrolujte ju v setup.php');
        return 'Sťahovanie z YouTube je dočasne nedostupné. Skúste to neskôr.';
    }
    if (preg_match('/not a bot|sign in to confirm/', $low)) {
        return 'YouTube teraz odmieta požiadavky z tohto servera (kontrola proti robotom). Skúste to o chvíľu znova.';
    }
    if (preg_match('/private|login|log in|cookies|sign in/', $low)) {
        return 'Video je súkromné alebo vyžaduje prihlásenie. Pridajte svoje prihlásenie (cookies) cez tlačidlo „Prihlásenie“ a skúste znova.';
    }
    if (str_contains($low, 'unsupported url')) {
        return 'Na tomto odkaze sa nenašlo video.';
    }
    if (preg_match('/not available|unavailable|removed|http error 404/', $low)) {
        return 'Video už nie je dostupné (bolo zmazané alebo je obmedzené).';
    }
    if (preg_match('/no video formats|no formats|requested format is not available/', $low)) {
        return 'Za odkazom sa nenachádza video, alebo zvolená kvalita nie je dostupná.';
    }
    if (preg_match('/timed out|timeout/', $low)) {
        return 'Platforma neodpovedala včas. Skúste to znova.';
    }
    if (preg_match('/max-filesize|larger than max/', $low)) {
        return 'Video je príliš veľké.';
    }
    return 'Video sa nepodarilo načítať. Skontrolujte odkaz a skúste znova.';
}

function register_thumb(?string $url): ?string
{
    if (!$url || !preg_match('#^https?://#', $url)) {
        return null;
    }
    $token = bin2hex(random_bytes(16));
    file_put_contents(DATA_DIR . "/thumbs/$token.url", $url);
    return 'api.php?r=' . rawurlencode("thumb/$token");
}

function nice_filename(?string $title, ?string $id, string $ext): string
{
    $name = preg_replace('/#\S+/u', ' ', (string) $title);
    if (function_exists('iconv')) {
        $ascii = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name);
        if ($ascii !== false) {
            $name = $ascii;
        }
    }
    $name = preg_replace('/[^A-Za-z0-9 _-]+/', ' ', $name);
    $name = trim(preg_replace('/\s+/', ' ', $name), ' -_');
    $name = rtrim(substr($name, 0, 60), ' -_') ?: 'video';
    if ($id) {
        $name .= ' - ' . substr(preg_replace('/[^\w-]/', '', $id), 0, 24);
    }
    return $name . '.' . $ext;
}

function short_codec(?string $c): string
{
    if (!$c || $c === 'none') {
        return '';
    }
    $c = strtolower($c);
    $map = ['avc' => 'H.264', 'h264' => 'H.264', 'hev' => 'H.265', 'hvc' => 'H.265', 'h265' => 'H.265',
        'bytevc1' => 'H.265', 'vp09' => 'VP9', 'vp9' => 'VP9', 'av01' => 'AV1', 'vp8' => 'VP8'];
    foreach ($map as $prefix => $label) {
        if (str_starts_with($c, $prefix)) {
            return $label;
        }
    }
    return strtoupper(explode('.', $c)[0]);
}

/** Zvuk na výber: MP3 320 kbps a WAV (bezstratový). Bez ffmpeg sa prevádzať nedá – vtedy pôvodná stopa. */
function audio_options(string $spec, ?int $size, string $codec, $duration, bool $canOriginal = true): array
{
    $codec = strtoupper(explode('.', $codec)[0]);
    $codec = ['MP4A' => 'AAC', 'OPUS' => 'Opus', 'NONE' => ''][$codec] ?? $codec;
    // bez ffmpeg na serveri prevedie zvuk do MP3/WAV prehliadač (client => true)
    $client = ffmpeg_path() === null;
    $opts = [
        ['id' => 'audio-mp3', 'label' => 'Zvuk MP3', 'hint' => '320 kbps – prehrá každé zariadenie', 'audio' => true,
            'aformat' => 'mp3', 'spec' => $spec, 'codec' => 'MP3', 'size' => $duration ? (int) ($duration * 320000 / 8) : null],
        ['id' => 'audio-wav', 'label' => 'Zvuk WAV', 'hint' => 'Bezstratový – najvyššia kvalita, na strih', 'audio' => true,
            'aformat' => 'wav', 'spec' => $spec, 'codec' => 'WAV', 'size' => $duration ? (int) ($duration * 48000 * 4) : null],
    ];
    if ($client) {
        foreach ($opts as &$o) {
            $o['client'] = true;
        }
        unset($o);
    }
    return $opts;
}

// =================================================================== info

function api_info(array $in): array
{
    $url = normalize_url((string) ($in['url'] ?? ''));
    if ($url === '') {
        throw new UserError('Vložte odkaz na video.');
    }
    $platform = platform_of($url);
    $ytdlp = ytdlp_cmd();

    if ($ytdlp) {
        $base = array_merge($ytdlp, ytdlp_js_args(), ytdlp_cookie_args());
        $tail = ['-J', '--no-playlist', '--no-warnings', '--no-cache-dir', '--socket-timeout', '20', '--', $url];
        // 1) normálne, priamo zo servera (s prihlásením, ak je uložené)
        [$code, $out, $err] = run(array_merge($base, $tail), 90);
        $route = '';
        if ($code !== 0 && $platform === 'youtube' && is_bot_error($err . $out)) {
            // 2) YouTube odmietol server → bez proxy skúsime náhradné spôsoby prístupu (iné aplikácie YouTube)
            $routes = array_map(fn ($c) => 'client:' . $c, YT_ALT_CLIENTS);
            // 3) až nakoniec proxy, ak je nastavená
            if (proxy_url()) {
                $routes[] = 'proxy';
            }
            @set_time_limit(300);   // viac pokusov za sebou (odmietnutie YouTube príde zvyčajne do pár sekúnd)
            foreach ($routes as $r) {
                [$c2, $o2, $e2] = run(array_merge($base, route_args($r), $tail), 60);
                if ($c2 === 0 && is_array(json_decode($o2, true))) {
                    [$code, $out, $err, $route] = [$c2, $o2, $e2, $r];
                    break;
                }
                if ($r === 'proxy' && is_proxy_error($e2 . $o2)) {
                    error_log('stahovac: proxy pre YouTube nefunguje – skontrolujte ju v setup.php');
                }
            }
        }
        $info = $code === 0 ? json_decode($out, true) : null;
        if (is_array($info) && $platform === 'youtube') {
            // klient pri sťahovaní pošle webpage_url (napr. youtu.be → youtube.com/watch) – zapamätáme obe
            foreach (array_unique([$url, (string) (pick_video_entry($info)['webpage_url'] ?? $url)]) as $u) {
                remember_route($u, $route);
            }
        }
        if (is_array($info)) {
            return info_from_ytdlp($info, $platform, $url);
        }
        if ($platform === 'youtube' && cobalt_config()) {
            update_ytdlp_bg(6 * 3600);
            return info_from_cobalt($url);   // 4) druhý spôsob: záložná služba
        }
        if (!in_array($platform, ['tiktok', 'facebook', 'x'], true)) {
            update_ytdlp_bg(6 * 3600);   // chyba môže znamenať zastaraný yt-dlp – skúsime novší
            throw new UserError(friendly_error($err ?: $out), 422);
        }
        // TikTok, Facebook a X: skúsime ešte čisté PHP
    }
    if ($platform === 'youtube' && cobalt_config()) {
        return info_from_cobalt($url);
    }
    if ($platform === 'tiktok') {
        return info_from_tiktok($url);
    }
    if ($platform === 'facebook') {
        return info_from_facebook($url);
    }
    if ($platform === 'x') {
        return info_from_x($url);
    }
    $name = ['youtube' => 'YouTube', 'instagram' => 'Instagram', 'facebook' => 'Facebook', 'reddit' => 'Reddit'][$platform] ?? $platform;
    if (!can_run()) {
        throw new UserError("Tento webhosting nedovoľuje sťahovanie z platformy $name (zakazuje spúšťanie programov). Funguje TikTok, Facebook a X.", 503);
    }
    throw new UserError("Pre $name treba na serveri nainštalovať yt-dlp. Otvorte setup.php.", 503);
}

function pick_video_entry(array $info): array
{
    if (!empty($info['entries'])) {
        foreach ($info['entries'] as $e) {
            if (is_array($e) && !empty($e['formats'])) {
                return $e;
            }
        }
        throw new UserError('Za odkazom sa nenachádza video (možno ide o fotku).');
    }
    return $info;
}

function info_from_ytdlp(array $info, string $platform, string $url): array
{
    $info = pick_video_entry($info);
    if (!empty($info['is_live'])) {
        throw new UserError('Živé vysielanie sa nedá stiahnuť.');
    }
    $hasFF = ffmpeg_path() !== null;
    $dur = $info['duration'] ?? null;
    $formats = $info['formats'] ?? [$info];
    foreach ($formats as &$f) {
        // Facebook „hd“/„sd“ = progresívne MP4 (H.264 + AAC), kodek v údajoch chýba
        if (in_array($f['format_id'] ?? '', ['hd', 'sd'], true) && empty($f['vcodec']) && empty($f['acodec'])) {
            $f['vcodec'] = 'avc1';
            $f['acodec'] = 'mp4a';
        }
        // X: progresívne MP4 (http-*) majú obraz aj zvuk (H.264 + AAC), kodeky v údajoch chýbajú
        if ($platform === 'x' && str_starts_with((string) ($f['format_id'] ?? ''), 'http-') && empty($f['acodec'])) {
            $f['vcodec'] = $f['vcodec'] ?? 'avc1';
            $f['acodec'] = 'mp4a';
        }
    }
    unset($f);

    $isVideo = fn($f) => ($f['vcodec'] ?? null) !== 'none' && !in_array($f['ext'] ?? '', ['mhtml', 'jpg', 'png', 'webp'], true)
        && (($f['vcodec'] ?? null) !== null || !empty($f['height']));
    $hasAudio = fn($f) => ($f['acodec'] ?? null) !== 'none' && !(($f['acodec'] ?? null) === null && !empty($f['height']));
    $size = function ($f) use ($dur) {
        $s = $f['filesize'] ?? $f['filesize_approx'] ?? null;
        if (!$s && !empty($f['tbr']) && $dur) {
            $s = $f['tbr'] * 1000 / 8 * $dur;
        }
        return $s ? (int) $s : null;
    };

    $videos = array_values(array_filter($formats, $isVideo));
    if (!$hasFF) {   // bez ffmpeg sa nedajú spojiť oddelené stopy – len videá so zvukom
        $videos = array_values(array_filter($videos, $hasAudio));
    }
    if (!$videos) {
        throw new UserError($hasFF ? 'Za odkazom sa nenachádza video (možno ide o fotku).'
            : 'Toto video má oddelený obraz a zvuk – na serveri treba nainštalovať ffmpeg (setup.php).');
    }
    $audios = array_values(array_filter($formats, fn($f) => !$isVideo($f) && $hasAudio($f)));
    usort($audios, fn($a, $b) => ($b['abr'] ?? $b['tbr'] ?? 0) <=> ($a['abr'] ?? $a['tbr'] ?? 0));
    $bestAudio = $audios[0] ?? null;

    $rank = fn($f) => [$f['height'] ?? 0, $f['width'] ?? 0, $f['fps'] ?? 0, $f['tbr'] ?? 0, $hasAudio($f) ? 1 : 0,
        ($f['format_id'] ?? '') === 'hd' ? 1 : 0];
    usort($videos, fn($a, $b) => $rank($b) <=> $rank($a));

    $describe = function ($f) use ($hasAudio, $bestAudio, $size, $hasFF) {
        $muxed = $hasAudio($f);
        $s = $size($f);
        if ($s && !$muxed && $bestAudio && $size($bestAudio)) {
            $s += $size($bestAudio);
        }
        return [
            'width' => $f['width'] ?? null, 'height' => $f['height'] ?? null,
            'fps' => isset($f['fps']) ? (int) round($f['fps']) : null,
            'codec' => short_codec($f['vcodec'] ?? null), 'size' => $s,
            'spec' => ($muxed || !$bestAudio || !$hasFF) ? $f['format_id'] : $f['format_id'] . '+' . $bestAudio['format_id'],
        ];
    };

    $best = $videos[0];
    $orig = $describe($best);
    $orig['spec'] .= $hasFF ? '/bv+ba/b' : '/b';
    $options = [array_merge($orig, ['id' => 'original', 'label' => 'Originál', 'hint' => 'Najvyššia kvalita, bez prekódovania'])];

    $short = fn($f) => min($f['height'] ?? 0, $f['width'] ?? ($f['height'] ?? 0));
    $bestKey = $short($best);
    $seen = [];
    foreach ($videos as $f) {
        $k = $short($f);
        if (!$k || $k >= $bestKey || isset($seen[$k])) {
            continue;
        }
        $seen[$k] = true;
        $options[] = array_merge($describe($f), ['id' => "r$k", 'label' => "{$k}p", 'hint' => 'Menší súbor']);
        if (count($options) >= 6) {
            break;
        }
    }

    if ($orig['codec'] !== 'H.264' && $orig['codec'] !== '') {
        foreach ($videos as $f) {
            if (short_codec($f['vcodec'] ?? null) === 'H.264') {
                $o = $describe($f);
                $dup = false;
                foreach ($options as &$x) {
                    if ($x['spec'] === $o['spec']) {
                        $x['hint'] = 'Prehrá každý telefón';
                        $dup = true;
                    }
                }
                unset($x);
                if (!$dup) {
                    if (empty($o['height']) && ($f['format_id'] ?? '') === 'hd') {
                        $o['codec'] = 'H.264 HD';
                    }
                    $options[] = array_merge($o, ['id' => 'compat', 'label' => 'MP4 (H.264)', 'hint' => 'Prehrá každý telefón']);
                }
                break;
            }
        }
    }

    $split = (bool) array_filter($videos, fn($f) => !$hasAudio($f));
    if ($split && $bestAudio) {
        $options = array_merge($options, audio_options($hasFF ? 'ba/b' : 'ba[ext=m4a]/ba/b', $size($bestAudio), (string) ($bestAudio['acodec'] ?? ''), $dur));
    } else {
        $muxed = array_values(array_filter($videos, $hasAudio));
        $small = end($muxed) ?: $best;
        $options = array_merge($options, audio_options($small['format_id'], null, (string) ($small['acodec'] ?? ''), $dur));
    }

    $thumb = $info['thumbnail'] ?? null;
    if (!$thumb && !empty($info['thumbnails'])) {
        $thumb = end($info['thumbnails'])['url'] ?? null;
    }
    return [
        'platform' => $platform,
        'url' => $info['webpage_url'] ?? $url,
        'title' => clean_title($info['title'] ?? $info['description'] ?? null, $info['uploader'] ?? null) ?: 'Video',
        'uploader' => $info['uploader'] ?? $info['channel'] ?? $info['creator'] ?? null,
        'duration' => $dur,
        'thumbnail' => register_thumb($thumb),
        'width' => $orig['width'], 'height' => $orig['height'],
        'options' => $options,
    ];
}

// ------------------------------------------------------------------- TikTok bez yt-dlp

function tiktok_item(string $url, string $jar): array
{
    [$code, $html, $eff] = http_get($url, [], $jar);
    if ($code >= 400 || !preg_match('#<script id="__UNIVERSAL_DATA_FOR_REHYDRATION__" type="application/json">(.*?)</script>#s', $html, $m)) {
        throw new UserError('TikTok stránku sa nepodarilo načítať. Skúste to znova.', 422);
    }
    $data = json_decode($m[1], true);
    $detail = $data['__DEFAULT_SCOPE__']['webapp.video-detail'] ?? null;
    $item = $detail['itemInfo']['itemStruct'] ?? null;
    if (!$item) {
        $status = (int) ($detail['statusCode'] ?? 0);
        throw new UserError($status ? 'Video už nie je dostupné alebo je súkromné.' : 'Na tomto odkaze sa nenašlo video.', 422);
    }
    if (empty($item['video']['bitrateInfo']) && empty($item['video']['playAddr'])) {
        throw new UserError('Za odkazom sa nenachádza video (možno ide o fotky).', 422);
    }
    $item['_url'] = $eff;
    return $item;
}

function tiktok_variants(array $item): array
{
    $v = $item['video'];
    $list = [];
    foreach ($v['bitrateInfo'] ?? [] as $b) {
        $p = $b['PlayAddr'] ?? [];
        if (empty($p['UrlList'])) {
            continue;
        }
        $list[] = ['id' => (string) $b['GearName'], 'width' => $p['Width'] ?? null, 'height' => $p['Height'] ?? null,
            'size' => isset($p['DataSize']) ? (int) $p['DataSize'] : null, 'codec' => short_codec($b['CodecType'] ?? ''),
            'urls' => $p['UrlList'], 'bitrate' => $b['Bitrate'] ?? 0];
    }
    if (!$list && !empty($v['playAddr'])) {
        $list[] = ['id' => 'play', 'width' => $v['width'] ?? null, 'height' => $v['height'] ?? null, 'size' => null,
            'codec' => short_codec($v['codecType'] ?? 'h264'), 'urls' => [$v['playAddr']], 'bitrate' => 0];
    }
    usort($list, fn($a, $b) => [$b['height'], $b['bitrate']] <=> [$a['height'], $a['bitrate']]);
    return $list;
}

function info_from_tiktok(string $url): array
{
    $jar = new_cookie_jar();
    try {
        $item = tiktok_item($url, $jar);
    } finally {
        @unlink($jar);
    }
    $vars = tiktok_variants($item);
    $opt = fn($x) => ['width' => $x['width'], 'height' => $x['height'], 'fps' => null, 'codec' => $x['codec'],
        'size' => $x['size'], 'spec' => 'tt:' . $x['id']];
    $best = $vars[0];
    $options = [array_merge($opt($best), ['id' => 'original', 'label' => 'Originál', 'hint' => 'Najvyššia kvalita, bez prekódovania'])];
    $short = fn($x) => min((int) $x['height'], (int) ($x['width'] ?? $x['height']));
    $seen = [];
    foreach ($vars as $x) {
        $k = $short($x);
        if ($k >= $short($best) || isset($seen[$k])) {
            continue;
        }
        $seen[$k] = true;
        $options[] = array_merge($opt($x), ['id' => "r$k", 'label' => "{$k}p", 'hint' => 'Menší súbor']);
    }
    if ($best['codec'] !== 'H.264') {
        $h264 = array_values(array_filter($vars, fn($x) => $x['codec'] === 'H.264'));
        if ($h264) {
            usort($h264, fn($a, $b) => [$b['height'], $b['bitrate']] <=> [$a['height'], $a['bitrate']]);
            $o = $opt($h264[0]);
            $dup = false;
            foreach ($options as &$x) {
                if (($x['height'] ?? 0) === $o['height'] && $x['codec'] === 'H.264') {
                    $dup = true;
                }
                if ($x['spec'] === $o['spec']) {
                    $x['hint'] = 'Prehrá každý telefón';
                    $dup = true;
                }
            }
            unset($x);
            if (!$dup) {
                $options[] = array_merge($o, ['id' => 'compat', 'label' => 'MP4 (H.264)', 'hint' => 'Prehrá každý telefón']);
            }
        }
    }
    $h264 = array_values(array_filter($vars, fn($x) => $x['codec'] === 'H.264'));   // H.264 video dekóduje každý prehliadač
    $small = $h264 ? end($h264) : end($vars);
    $options = array_merge($options, audio_options('tt:' . $small['id'], null, 'aac', $item['video']['duration'] ?? null));
    return [
        'platform' => 'tiktok',
        'url' => $item['_url'] ?: $url,
        'title' => trim((string) ($item['desc'] ?? '')) ?: 'TikTok video',
        'uploader' => $item['author']['uniqueId'] ?? null,
        'duration' => $item['video']['duration'] ?? null,
        'thumbnail' => register_thumb($item['video']['cover'] ?? $item['video']['originCover'] ?? null),
        'width' => $best['width'], 'height' => $best['height'],
        'options' => $options,
    ];
}

// ------------------------------------------------------------------- Facebook bez yt-dlp

function fb_video_id(?string $url): ?string
{
    if ($url && preg_match('#/(?:reel|reels|videos|watch/live)/(?:[^/?]+/)?(\d{6,})|[?&](?:v|video_id)=(\d{6,})#', $url, $m)) {
        return $m[1] !== '' ? $m[1] : ($m[2] ?? null);
    }
    return null;
}

function facebook_item(string $url, string $jar): array
{
    [$code, $html, $eff] = http_get($url, ['Accept: text/html,application/xhtml+xml', 'Sec-Fetch-Mode: navigate',
        'Sec-Fetch-Dest: document'], $jar);
    if ($code >= 400 || $html === '') {
        throw new UserError('Facebook stránku sa nepodarilo načítať. Skúste to znova.', 422);
    }
    $meta = function (string $prop) use ($html): ?string {
        return preg_match('#<meta (?:property|name)="' . preg_quote($prop, '#') . '" content="([^"]*)"#', $html, $m)
            ? html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5) : null;
    };
    $vid = fb_video_id($eff) ?? fb_video_id($url) ?? fb_video_id($meta('og:url'));

    // DASH stopy (originál): ID videa je zakódované v parametri efg odkazu
    $reps = [];
    preg_match_all('/\{"representation_id":"(\w+)","mime_type":"([^"]+)","codecs":"([^"]*)","base_url":"([^"]+)"([^{}]*(?:\{[^{}]*\}[^{}]*)*)\}/',
        $html, $all, PREG_SET_ORDER);
    foreach ($all as $r) {
        $u = json_decode('"' . $r[4] . '"');
        if (!is_string($u)) {
            continue;
        }
        parse_str((string) parse_url($u, PHP_URL_QUERY), $q);
        $efg = json_decode((string) base64_decode(strtr((string) ($q['efg'] ?? ''), '-_', '+/')), true) ?: [];
        $rv = isset($efg['video_id']) ? (string) $efg['video_id'] : null;
        if ($vid === null && $rv !== null) {
            $vid = $rv;                       // odkaz bez ID: prvé video na stránke
        }
        if ($rv !== $vid || isset($reps[$r[1]])) {
            continue;
        }
        $num = fn($k) => preg_match('/"' . $k . '":(\d+)/', $r[5], $m) ? (int) $m[1] : null;
        $reps[$r[1]] = ['id' => $r[1], 'audio' => str_starts_with(stripslashes($r[2]), 'audio'), 'codec' => $r[3],
            'url' => $u, 'width' => $num('width'), 'height' => $num('height'), 'bw' => $num('bandwidth'),
            'dur' => $efg['duration_s'] ?? null];
    }

    // progresívne MP4 (H.264 so zvukom) – hľadáme blok, ktorý patrí tomuto videu
    $hd = $sd = $thumb = null;
    $off = 0;
    while (($pos = strpos($html, '"browser_native_hd_url"', $off)) !== false) {
        $off = $pos + 20;
        $win = substr($html, max(0, $pos - 4000), 8000);
        if ($vid !== null && !str_contains($win, '"' . $vid . '"')) {
            continue;
        }
        $get = fn($k) => preg_match('/"' . $k . '":"([^"]+)"/', $win, $m) ? json_decode('"' . $m[1] . '"') : null;
        $hd = $get('browser_native_hd_url');
        $sd = $get('browser_native_sd_url');
        $thumb = preg_match('/"preferred_thumbnail":\{"image":\{"uri":"([^"]+)"/', $win, $m) ? json_decode('"' . $m[1] . '"') : null;
        break;
    }
    if (!$reps && !$hd && !$sd) {
        throw new UserError('Video sa nenašlo. Súkromné videá a videá len pre priateľov sa stiahnuť nedajú.', 422);
    }
    $title = $meta('og:description') ?: $meta('og:title');
    $dur = null;
    foreach ($reps as $r) {
        $dur = $dur ?? $r['dur'];
    }
    return ['id' => $vid, 'url' => $eff ?: $url, 'title' => clean_title($title) ?: 'Facebook video',
        'thumb' => $thumb ?: $meta('og:image'), 'duration' => $dur, 'hd' => $hd, 'sd' => $sd, 'reps' => $reps];
}

function info_from_facebook(string $url): array
{
    $jar = new_cookie_jar();
    try {
        $fb = facebook_item($url, $jar);
    } finally {
        @unlink($jar);
    }
    $hasFF = ffmpeg_path() !== null;
    $videos = array_values(array_filter($fb['reps'], fn($r) => !$r['audio'] && $r['height']));
    $audios = array_values(array_filter($fb['reps'], fn($r) => $r['audio']));
    usort($videos, fn($a, $b) => [$b['height'], $b['bw']] <=> [$a['height'], $a['bw']]);
    usort($audios, fn($a, $b) => $b['bw'] <=> $a['bw']);
    $a = $audios[0] ?? null;
    $est = fn($r) => $r && $r['bw'] && $r['dur'] ? (int) ($r['bw'] * $r['dur'] / 8) : null;

    $options = [];
    if ($hasFF && $videos && $a) {   // originál = najlepší obraz + zvuk, spojené bez prekódovania
        $mk = fn($v, $id, $label, $hint) => ['id' => $id, 'label' => $label, 'hint' => $hint, 'width' => $v['width'],
            'height' => $v['height'], 'fps' => null, 'codec' => short_codec($v['codec']),
            'size' => $est($v) && $est($a) ? $est($v) + $est($a) : null, 'spec' => 'fb:' . $v['id'] . '+' . $a['id']];
        $options[] = $mk($videos[0], 'original', 'Originál', 'Najvyššia kvalita, bez prekódovania');
        $short = fn($v) => min($v['height'], $v['width'] ?: $v['height']);
        $seen = [$short($videos[0]) => true];
        foreach ($videos as $v) {
            $k = $short($v);
            if (!isset($seen[$k])) {
                $seen[$k] = true;
                $options[] = $mk($v, "r$k", "{$k}p", 'Menší súbor');
            }
        }
    }
    if ($fb['hd']) {
        $options[] = $options
            ? ['id' => 'compat', 'label' => 'MP4 (H.264)', 'hint' => 'Prehrá každý telefón', 'codec' => 'H.264 HD',
                'width' => null, 'height' => null, 'fps' => null, 'size' => null, 'spec' => 'fb:hd']
            : ['id' => 'original', 'label' => 'HD', 'hint' => 'Najlepšia kvalita na tomto hostingu (bez ffmpeg)',
                'codec' => 'H.264', 'width' => null, 'height' => null, 'fps' => null, 'size' => null, 'spec' => 'fb:hd'];
    }
    if ($fb['sd'] && !$hasFF) {
        $options[] = ['id' => 'sd', 'label' => 'SD', 'hint' => 'Menší súbor', 'codec' => 'H.264', 'width' => null,
            'height' => null, 'fps' => null, 'size' => null, 'spec' => 'fb:sd'];
    }
    if (!$options) {
        throw new UserError('Toto video má oddelený obraz a zvuk – na serveri treba nainštalovať ffmpeg (setup.php).', 422);
    }
    if ($a) {
        $options = array_merge($options, audio_options('fb:' . $a['id'], $est($a), $a['codec'], $fb['duration']));
    }
    return [
        'platform' => 'facebook', 'url' => $fb['url'], 'title' => $fb['title'], 'uploader' => null,
        'duration' => $fb['duration'], 'thumbnail' => register_thumb($fb['thumb']),
        'width' => $options[0]['width'], 'height' => $options[0]['height'], 'options' => $options,
    ];
}

// ------------------------------------------------------------------- X (Twitter) bez yt-dlp

function x_tweet_id(?string $url): ?string
{
    return $url && preg_match('#/status(?:es)?/(\d{5,25})#', $url, $m) ? $m[1] : null;
}

/** Video z tweetu cez verejné rozhranie na vkladanie tweetov (cdn.syndication.twimg.com). */
function x_item(string $url): array
{
    $id = x_tweet_id($url);
    if (!$id) {   // skrátený odkaz t.co a pod.: nasledujeme presmerovanie
        [, $body, $eff] = http_get($url);
        $id = x_tweet_id($eff) ?? (preg_match('#(?:x|twitter)\.com/[A-Za-z0-9_]+/status/(\d{5,25})#', $body, $m) ? $m[1] : null);
    }
    if (!$id) {
        throw new UserError('Na tomto odkaze sa nenašlo video.', 422);
    }
    [$code, $json] = http_get('https://cdn.syndication.twimg.com/tweet-result?id=' . $id . '&lang=en&token=a', ['Accept: application/json']);
    $d = json_decode($json, true);
    if ($code >= 400 || !is_array($d) || ($d['__typename'] ?? '') === 'TweetTombstone') {
        throw new UserError('Video už nie je dostupné alebo je súkromné.', 422);
    }
    // video priamo v tweete, v citovanom tweete alebo v karte (unified_card)
    $media = array_merge($d['mediaDetails'] ?? [], $d['quoted_tweet']['mediaDetails'] ?? []);
    $uc = $d['card']['binding_values']['unified_card']['string_value'] ?? null;
    if ($uc && ($ucd = json_decode($uc, true))) {
        foreach ($ucd['media_entities'] ?? [] as $m) {
            $media[] = $m;
        }
    }
    $video = null;
    foreach ($media as $m) {
        if (in_array($m['type'] ?? '', ['video', 'animated_gif'], true) && !empty($m['video_info']['variants'])) {
            $video = $m;
            break;
        }
    }
    if (!$video) {
        throw new UserError('Za odkazom sa nenachádza video (možno ide o fotku).', 422);
    }
    $vars = [];
    foreach ($video['video_info']['variants'] as $v) {
        if (($v['content_type'] ?? '') !== 'video/mp4' || empty($v['url'])) {
            continue;
        }
        preg_match('#/(\d+)x(\d+)/#', $v['url'], $wh);
        $vars[] = ['url' => $v['url'], 'bitrate' => (int) ($v['bitrate'] ?? 0),
            'width' => isset($wh[1]) ? (int) $wh[1] : null, 'height' => isset($wh[2]) ? (int) $wh[2] : null];
    }
    usort($vars, fn($a, $b) => [$b['height'] ?? 0, $b['bitrate']] <=> [$a['height'] ?? 0, $a['bitrate']]);
    if (!$vars) {
        throw new UserError('Za odkazom sa nenachádza video (možno ide o fotku).', 422);
    }
    $text = trim((string) preg_replace('#\s*https://t\.co/\S+#', '', (string) ($d['text'] ?? '')));
    return ['id' => $id, 'title' => clean_title(html_entity_decode($text, ENT_QUOTES | ENT_HTML5)) ?: 'X video',
        'uploader' => $d['user']['screen_name'] ?? null, 'thumb' => $video['media_url_https'] ?? null,
        'duration' => isset($video['video_info']['duration_millis']) ? $video['video_info']['duration_millis'] / 1000 : null,
        'url' => 'https://x.com/' . ($d['user']['screen_name'] ?? 'i') . '/status/' . $id, 'variants' => $vars];
}

function info_from_x(string $url): array
{
    $x = x_item($url);
    $vars = $x['variants'];
    $opt = fn($v, $i) => ['width' => $v['width'], 'height' => $v['height'], 'fps' => null, 'codec' => 'H.264',
        'size' => $v['bitrate'] && $x['duration'] ? (int) ($v['bitrate'] * $x['duration'] / 8) : null, 'spec' => 'xx:' . $i];
    $options = [array_merge($opt($vars[0], 0), ['id' => 'original', 'label' => 'Originál', 'hint' => 'Najvyššia kvalita, bez prekódovania'])];
    $short = fn($v) => min((int) $v['height'], (int) ($v['width'] ?? $v['height']));
    $seen = [$short($vars[0]) => true];
    foreach ($vars as $i => $v) {
        $k = $short($v);
        if ($k && !isset($seen[$k])) {
            $seen[$k] = true;
            $options[] = array_merge($opt($v, $i), ['id' => "r$k", 'label' => "{$k}p", 'hint' => 'Menší súbor']);
        }
    }
    $options = array_merge($options, audio_options('xx:' . (count($vars) - 1), null, 'aac', $x['duration']));
    return [
        'platform' => 'x', 'url' => $x['url'], 'title' => $x['title'], 'uploader' => $x['uploader'],
        'duration' => $x['duration'], 'thumbnail' => register_thumb($x['thumb']),
        'width' => $vars[0]['width'], 'height' => $vars[0]['height'], 'options' => $options,
    ];
}

/** YouTube cez záložnú službu: názov a náhľad z oEmbed, kvality podľa toho, čo služba vie. */
function info_from_cobalt(string $url): array
{
    if (!preg_match('#(?:v=|youtu\.be/|shorts/|embed/|live/)([\w-]{11})#', $url, $m)) {
        throw new UserError('Odkaz na YouTube video sa nepodarilo rozpoznať.', 422);
    }
    $vid = $m[1];
    $url = 'https://www.youtube.com/watch?v=' . $vid;
    // overíme, že služba video naozaj vydá (inak by používateľ čakal zbytočne)
    $probe = cobalt_request($url, ['videoQuality' => '360']);
    cobalt_parts($probe, false);
    [$c, $b] = http_get('https://www.youtube.com/oembed?format=json&url=' . rawurlencode($url), [], null, 15);
    $o = $c === 200 ? (json_decode($b, true) ?: []) : [];
    $title = clean_title((string) ($o['title'] ?? ($probe['filename'] ?? ''))) ?: 'YouTube video';
    $mk = fn(string $q, string $id, string $label, string $hint) => ['id' => $id, 'label' => $label, 'hint' => $hint,
        'width' => null, 'height' => (int) $q, 'fps' => null, 'codec' => 'H.264', 'size' => null, 'spec' => 'cb:' . $q];
    $options = [
        $mk('1080', 'original', 'Originál', 'Najvyššia kvalita, bez prekódovania'),
        $mk('720', 'r720', '720p', 'Menší súbor'),
        $mk('480', 'r480', '480p', 'Menší súbor'),
        $mk('360', 'r360', '360p', 'Menší súbor'),
    ];
    $options = array_merge($options, audio_options('cb:audio', null, 'aac', null));
    return [
        'platform' => 'youtube', 'url' => $url, 'title' => $title, 'uploader' => $o['author_name'] ?? null,
        'duration' => null, 'thumbnail' => register_thumb('https://i.ytimg.com/vi/' . $vid . '/hqdefault.jpg'),
        'width' => null, 'height' => 1080, 'options' => $options,
    ];
}

// =================================================================== sťahovanie

/** Úloha ešte beží: nemá výsledok a niečo do nej zapísala za posledné 3 minúty (spadnutá úloha neblokuje). */
function job_active(string $dir): bool
{
    if (is_file("$dir/exit") || is_file("$dir/cancel")) {
        return false;
    }
    $last = 0;
    foreach (glob("$dir/*") ?: [] as $f) {
        $last = max($last, (int) @filemtime($f));
    }
    return time() - $last < 180;
}

/** Počet bežiacich úloh – všetkých, alebo len jedného návštevníka. */
function active_jobs(?string $ipKey = null): int
{
    $n = 0;
    foreach (glob(DATA_DIR . '/jobs/*/meta.json') ?: [] as $m) {
        if ($ipKey !== null) {
            $meta = json_decode((string) @file_get_contents($m), true);
            if (($meta['ip'] ?? '') !== $ipKey) {
                continue;
            }
        }
        if (job_active(dirname($m))) {
            $n++;
        }
    }
    return $n;
}

function api_download(array $in): void
{
    $url = normalize_url((string) ($in['url'] ?? ''));
    $spec = trim((string) ($in['spec'] ?? 'b'));
    $audio = !empty($in['audio']);
    $aformat = in_array($in['aformat'] ?? '', ['mp3', 'wav'], true) ? $in['aformat'] : 'best';
    $h264 = !$audio && !empty($in['h264']);
    if ($h264 && ffmpeg_path() === null) {
        throw new UserError('Na prevod do H.264 treba na serveri ffmpeg (setup.php).', 503);
    }
    $platform = platform_of($url);
    if (strlen($spec) > 200 || !preg_match('#^[\w\-+/*\[\]^=<>.,: ]+$#', $spec)) {
        throw new UserError('Neplatná kvalita.');
    }
    $ipKey = ip_key();
    $meta = ['url' => $url, 'spec' => $spec, 'audio' => $audio, 'aformat' => $aformat, 'h264' => $h264, 'platform' => $platform,
        'created' => time(), 'ip' => $ipKey];
    // kontrola limitov a založenie úlohy pod jedným zámkom – dve súbežné požiadavky ich nemôžu obísť
    $lock = fopen(DATA_DIR . '/jobs.lock', 'c');
    flock($lock, LOCK_EX);
    try {
        if (active_jobs($ipKey) >= MAX_ACTIVE_PER_IP) {
            throw new UserError('Už sťahujete jedno video. Počkajte, kým sa dokončí, alebo ho zrušte.', 429);
        }
        if (active_jobs() >= MAX_ACTIVE) {
            throw new UserError('Server práve sťahuje iné videá. Skúste to o chvíľu.', 429);
        }
        $id = bin2hex(random_bytes(16));
        $dir = job_dir($id);
        mkdir($dir, 0755, true);
        save_json("$dir/meta.json", $meta);
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }

    if (preg_match('#^(tt|fb|xx|cb):#', $spec)) {
        $meta['engine'] = 'php';
        save_json("$dir/meta.json", $meta);
        respond_and_continue(['id' => $id]);
        run_php_job($id, $meta);
        return;
    }
    $ytdlp = ytdlp_cmd();
    if (!$ytdlp) {
        rrmdir($dir);
        throw new UserError('Na serveri nie je nainštalovaný yt-dlp. Otvorte setup.php.', 503);
    }
    $meta['engine'] = 'ytdlp';
    save_json("$dir/meta.json", $meta);
    start_ytdlp_job($id, $ytdlp, $url, $spec, $audio, $aformat, $h264);
    respond(['id' => $id]);
}

/** Pošle odpoveď prehliadaču a PHP pokračuje v práci na pozadí. */
function respond_and_continue(array $data): void
{
    ignore_user_abort(true);
    @set_time_limit(0);
    $body = json_encode($data);
    http_response_code(200);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('Connection: close');
    header('Content-Length: ' . strlen($body));
    header('Content-Encoding: none');
    echo $body;
    if (function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
    } elseif (function_exists('litespeed_finish_request')) {
        litespeed_finish_request();
    } else {
        while (ob_get_level() > 0) {
            ob_end_flush();
        }
        flush();
    }
}

/** Parametre ffmpeg pre prevod na H.264 + AAC v MP4 – prehrá každý telefón, počítač aj strihový program. */
function h264_args(): array
{
    return ['-map', '0:v:0', '-map', '0:a:0?', '-c:v', 'libx264', '-preset', 'veryfast', '-crf', '20',
        '-pix_fmt', 'yuv420p', '-profile:v', 'high', '-c:a', 'aac', '-b:a', '192k', '-movflags', '+faststart'];
}

function start_ytdlp_job(string $id, array $ytdlp, string $url, string $spec, bool $audio, string $aformat = 'best', bool $h264 = false): void
{
    $dir = job_dir($id);
    $args = array_merge($ytdlp, ytdlp_js_args(), ytdlp_cookie_args(), ytdlp_route_args($url), [
        '--no-playlist', '--playlist-items', '1', '--no-warnings', '--no-cache-dir', '--newline', '--no-colors', '--no-part',
        '--progress-template', 'download:[P] %(progress.downloaded_bytes)s %(progress.total_bytes)s %(progress.total_bytes_estimate)s %(progress.speed)s %(progress.eta)s',
        '-f', $spec, '-o', 'out.%(ext)s', '--max-filesize', MAX_FILESIZE_MB . 'M',
        '--socket-timeout', '20', '--retries', '3', '--concurrent-fragments', '4',
        '--print-to-file', '%(title)s', 'title.txt', '--print-to-file', '%(id)s', 'id.txt',
        '--print-to-file', '%(uploader)s', 'uploader.txt', '--print-to-file', '%(duration)s', 'duration.txt',
    ]);
    $ff = ffmpeg_path();
    if ($ff) {
        $args = array_merge($args, ['--ffmpeg-location', $ff]);
    }
    if ($audio) {
        if ($ff) {
            $args = array_merge($args, match ($aformat) {
                'mp3' => ['-x', '--audio-format', 'mp3', '--audio-quality', '320K'],   // MP3 v najvyššej kvalite
                'wav' => ['-x', '--audio-format', 'wav'],                               // bezstratový WAV
                default => ['-x', '--audio-format', 'best'],
            });
        }
    } else {
        $args = array_merge($args, ['--merge-output-format', 'mp4']);
    }
    $args[] = '--';      // URL nikdy nemôže byť chápaná ako voľba programu
    $args[] = $url;
    $quoted = implode(' ', array_map('escapeshellarg', $args));
    $script = "cd " . escapeshellarg($dir) . "\n"
        . "export HOME=" . escapeshellarg(DATA_DIR . '/tmp') . " TMPDIR=" . escapeshellarg(DATA_DIR . '/tmp') . " LANG=C.UTF-8 LC_ALL=C.UTF-8\n"
        . "sh -c 'echo \$\$ > pid; exec \"\$0\" \"\$@\"' $quoted > log 2>&1\n"
        . "code=\$?\n";
    if ($h264 && $ff) {
        // po stiahnutí prekódujeme obraz do H.264 (priebeh ide do conv.txt)
        $conv = implode(' ', array_map('escapeshellarg', array_merge([$ff, '-y', '-v', 'error', '-i'], ['__IN__'],
            h264_args(), ['-progress', 'conv.txt', 'conv.mp4'])));
        $conv = str_replace("'__IN__'", '"$f"', $conv);
        $script .= "if [ \$code -eq 0 ] && [ ! -f cancel ]; then\n"
            . "  f=\$(ls -S out.* 2>/dev/null | grep -v -e '\\.part\$' -e '\\.f[0-9]' | head -n 1)\n"
            . "  if [ -n \"\$f\" ]; then\n"
            . "    : > conv.txt\n"
            . "    sh -c 'echo \$\$ > pid; exec \"\$0\" \"\$@\"' $conv >> log 2>&1\n"
            . "    code=\$?\n"
            . "    if [ \$code -eq 0 ]; then rm -f \"\$f\"; mv conv.mp4 out.mp4; else rm -f conv.mp4; "
            . "[ -f cancel ] || echo 'Video sa nepodarilo previesť na H.264.' > error.txt; fi\n"
            . "  fi\n"
            . "fi\n";
    }
    $script .= "echo \$code > exit\n";
    file_put_contents("$dir/run.sh", $script);
    $proc = proc_open('nohup sh ' . escapeshellarg("$dir/run.sh") . ' > /dev/null 2>&1 &', [], $pipes);
    if (is_resource($proc)) {
        proc_close($proc);
    }
}

/** Čo stiahnuť pri sťahovaní bez yt-dlp (TikTok, Facebook). */
function php_plan(array $meta, string $jar): array
{
    $spec = $meta['spec'];
    if (str_starts_with($spec, 'tt:')) {
        $item = tiktok_item($meta['url'], $jar);
        $vars = tiktok_variants($item);
        $sel = $vars[0];
        foreach ($vars as $x) {
            if ($x['id'] === substr($spec, 3)) {
                $sel = $x;
            }
        }
        return ['title' => (string) ($item['desc'] ?? 'TikTok video'), 'id' => (string) ($item['id'] ?? ''),
            'headers' => ['Referer: https://www.tiktok.com/'],
            'parts' => [['urls' => $sel['urls'], 'file' => 'out.mp4', 'size' => $sel['size']]]];
    }
    if (str_starts_with($spec, 'cb:')) {
        $q = substr($spec, 3);
        $audio = $q === 'audio';
        $r = cobalt_request($meta['url'], $audio ? ['downloadMode' => 'audio']
            : ['videoQuality' => in_array($q, ['1080', '720', '480', '360'], true) ? $q : '1080']);
        [$c, $b] = http_get('https://www.youtube.com/oembed?format=json&url=' . rawurlencode($meta['url']), [], null, 15);
        $title = $c === 200 ? clean_title((string) (json_decode($b, true)['title'] ?? '')) : '';
        return ['title' => $title ?: 'YouTube video', 'id' => (string) preg_replace('#.*v=#', '', $meta['url']),
            'headers' => [], 'parts' => cobalt_parts($r, $audio)];
    }
    if (str_starts_with($spec, 'xx:')) {
        $x = x_item($meta['url']);
        $v = $x['variants'][(int) substr($spec, 3)] ?? $x['variants'][0];
        return ['title' => $x['title'], 'id' => $x['id'], 'headers' => ['Referer: https://x.com/'],
            'parts' => [['urls' => [$v['url']], 'file' => 'out.mp4',
                'size' => $v['bitrate'] && $x['duration'] ? (int) ($v['bitrate'] * $x['duration'] / 8) : null]]];
    }
    $fb = facebook_item($meta['url'], $jar);
    $what = substr($spec, 3);
    $parts = [];
    if ($what === 'hd' || $what === 'sd') {
        $u = $fb[$what] ?? $fb['hd'] ?? $fb['sd'];
        if (!$u) {
            throw new UserError('Táto kvalita už nie je dostupná. Načítajte video znova.');
        }
        $parts[] = ['urls' => [$u], 'file' => 'out.mp4', 'size' => null];
    } else {
        $ids = explode('+', $what);
        foreach ($ids as $rid) {
            $r = $fb['reps'][$rid] ?? null;
            if (!$r) {
                throw new UserError('Táto kvalita už nie je dostupná. Načítajte video znova.');
            }
            $file = count($ids) > 1 ? ($r['audio'] ? 'a.m4a' : 'v.mp4') : ($r['audio'] ? 'out.m4a' : 'out.mp4');
            $parts[] = ['urls' => [$r['url']], 'file' => $file,
                'size' => $r['bw'] && $r['dur'] ? (int) ($r['bw'] * $r['dur'] / 8) : null];
        }
    }
    return ['title' => $fb['title'], 'id' => (string) $fb['id'], 'headers' => ['Referer: https://www.facebook.com/'],
        'parts' => $parts];
}

function run_php_job(string $id, array $meta): void
{
    $dir = job_dir($id);
    $progress = function (array $p) use ($dir) {
        save_json("$dir/progress.json", $p);
    };
    $jar = new_cookie_jar();
    try {
        $plan = php_plan($meta, $jar);
        file_put_contents("$dir/title.txt", $plan['title']);
        file_put_contents("$dir/id.txt", $plan['id']);
        $total = 0;
        foreach ($plan['parts'] as $p) {
            $total = $p['size'] && $total !== null ? $total + $p['size'] : null;
        }
        $doneBefore = 0;
        $start = microtime(true);
        $last = 0.0;
        foreach ($plan['parts'] as $i => $part) {
            $ok = false;
            foreach ($part['urls'] as $u) {
                $ok = http_download($u, "$dir/{$part['file']}", $plan['headers'], $jar,
                    function (int $now, int $partTotal) use (&$last, $start, $progress, $dir, &$doneBefore, $total, $plan, $i) {
                        if (is_file("$dir/cancel")) {
                            return true;
                        }
                        $t = microtime(true);
                        if ($t - $last > 0.4) {
                            $last = $t;
                            $all = $total ?: (count($plan['parts']) === 1 && $partTotal ? $partTotal : null);
                            $got = $doneBefore + $now;
                            $speed = $got / max(0.001, $t - $start);
                            $progress(['status' => 'downloading', 'stream' => $i + 1, 'downloaded' => $got,
                                'total' => $all, 'speed' => $speed,
                                'eta' => $all && $speed ? max(0, (int) (($all - $got) / $speed)) : null]);
                        }
                        return false;
                    });
                if ($ok) {
                    break;
                }
            }
            if (is_file("$dir/cancel")) {
                file_put_contents("$dir/exit", 'cancelled');
                return;
            }
            if (!$ok) {
                throw new UserError('Video sa nepodarilo stiahnuť. Skúste to znova.');
            }
            $doneBefore += (int) filesize("$dir/{$part['file']}");
        }
        $ff = ffmpeg_path();
        if (is_file("$dir/v.mp4") && is_file("$dir/a.m4a")) {   // spojenie obrazu a zvuku bez prekódovania
            if (!$ff) {
                throw new UserError('Na spojenie obrazu a zvuku treba ffmpeg (setup.php).');
            }
            $progress(['status' => 'processing']);
            [$c] = run([$ff, '-y', '-v', 'error', '-i', "$dir/v.mp4", '-i', "$dir/a.m4a", '-map', '0:v', '-map', '1:a',
                '-c', 'copy', '-movflags', '+faststart', "$dir/out.mp4"], 600);
            @unlink("$dir/v.mp4");
            @unlink("$dir/a.m4a");
            if ($c !== 0) {
                throw new UserError('Obraz a zvuk sa nepodarilo spojiť.');
            }
        }
        if (!empty($meta['h264']) && empty($meta['audio']) && is_file("$dir/out.mp4")) {   // prevod do H.264
            if (!$ff) {
                throw new UserError('Na prevod do H.264 treba na serveri ffmpeg (setup.php).');
            }
            [, , $probe] = run([$ff, '-hide_banner', '-i', "$dir/out.mp4"], 60);
            if (preg_match('/Duration: (\d+):(\d+):([\d.]+)/', $probe, $d)) {
                file_put_contents("$dir/duration.txt", (string) ($d[1] * 3600 + $d[2] * 60 + (float) $d[3]));
            }
            if (!preg_match('/Video: h264/', $probe)) {   // už je H.264 – netreba nič robiť
                file_put_contents("$dir/conv.txt", '');
                [$c] = run(array_merge([$ff, '-y', '-v', 'error', '-i', "$dir/out.mp4"], h264_args(),
                    ['-progress', "$dir/conv.txt", "$dir/conv.mp4"]), 7200);
                if ($c !== 0 || !is_file("$dir/conv.mp4")) {
                    @unlink("$dir/conv.mp4");
                    throw new UserError('Video sa nepodarilo previesť na H.264.');
                }
                rename("$dir/conv.mp4", "$dir/out.mp4");
            }
        }
        $af = $meta['aformat'] ?? 'best';
        if (!empty($meta['audio']) && ($af === 'mp3' || $af === 'wav')) {   // MP3 320 kbps alebo bezstratový WAV
            $src = is_file("$dir/out.mp4") ? "$dir/out.mp4" : "$dir/out.m4a";
            if (!$ff || !is_file($src)) {
                throw new UserError('Na prevod zvuku treba na serveri ffmpeg (setup.php).');
            }
            $progress(['status' => 'processing']);
            $enc = $af === 'mp3' ? ['-c:a', 'libmp3lame', '-b:a', '320k'] : ['-c:a', 'pcm_s16le'];
            [$c] = run(array_merge([$ff, '-y', '-v', 'error', '-i', $src, '-vn'], $enc, ["$dir/out.$af"]), 900);
            if ($c !== 0) {
                @unlink("$dir/out.$af");
                throw new UserError('Zvuk sa nepodarilo previesť do ' . strtoupper($af) . '.');
            }
            @unlink($src);
        } elseif (!empty($meta['audio']) && is_file("$dir/out.mp4") && $ff) {   // TikTok: zvuk z videa bez prekódovania
            $progress(['status' => 'processing']);
            [$c] = run([$ff, '-y', '-v', 'error', '-i', "$dir/out.mp4", '-vn', '-c:a', 'copy', "$dir/out.m4a"], 300);
            if ($c === 0) {
                @unlink("$dir/out.mp4");
            }
        }
        file_put_contents("$dir/exit", '0');
    } catch (Throwable $e) {
        file_put_contents("$dir/error.txt", $e instanceof UserError ? $e->getMessage() : 'Video sa nepodarilo stiahnuť.');
        file_put_contents("$dir/exit", '1');
    } finally {
        @unlink($jar);
    }
}

function out_file(string $dir): ?string
{
    $files = array_filter(glob("$dir/out.*") ?: [], fn($f) => !preg_match('/\.(part|ytdl|tmp|temp)$|\.f\d+\./', $f));
    if (!$files) {
        return null;
    }
    usort($files, fn($a, $b) => filesize($b) <=> filesize($a));
    return $files[0];
}

function job_status(string $id): array
{
    $meta = load_meta($id);
    $dir = job_dir($id);
    if (is_file("$dir/exit")) {
        $exit = trim((string) file_get_contents("$dir/exit"));
        if ($exit === 'cancelled' || is_file("$dir/cancel")) {
            return ['status' => 'cancelled'];
        }
        $file = out_file($dir);
        if ($exit === '0' && $file) {
            return ['status' => 'done', 'percent' => 100, 'filename' => download_name($dir, $file), 'size' => filesize($file)];
        }
        if (($meta['engine'] ?? '') === 'ytdlp' && ($meta['platform'] ?? '') === 'youtube' && cobalt_config()
            && @mkdir("$dir/cbretry")) {
            // yt-dlp zo servera nestiahol → druhý pokus cez záložnú službu (len raz, len jedna požiadavka)
            preg_match('/height<=?(\d+)/', (string) $meta['spec'], $h);
            $want = (int) ($h[1] ?? 1080);
            $q = 'audio';
            if (empty($meta['audio'])) {
                $q = '360';
                foreach (['1080', '720', '480'] as $c) {
                    if ($want >= (int) $c) {
                        $q = $c;
                        break;
                    }
                }
            }
            foreach (glob("$dir/*") ?: [] as $f) {
                if (is_file($f) && basename($f) !== 'meta.json') {
                    @unlink($f);
                }
            }
            $meta = array_merge($meta, ['engine' => 'php', 'spec' => "cb:$q"]);
            save_json("$dir/meta.json", $meta);
            respond_and_continue(['status' => 'queued', 'percent' => 0]);
            run_php_job($id, $meta);
            exit;
        }
        if (is_file("$dir/error.txt")) {
            return ['status' => 'error', 'error' => file_get_contents("$dir/error.txt")];
        }
        $log = (string) @file_get_contents("$dir/log");
        preg_match_all('/^ERROR: .*$/m', $log, $m);
        return ['status' => 'error', 'error' => friendly_error(end($m[0]) ?: $log)];
    }
    if (is_file("$dir/conv.txt")) {   // prevod do H.264
        $dur = (float) @file_get_contents("$dir/duration.txt");
        $prog = (string) @file_get_contents("$dir/conv.txt");
        $pct = null;
        if ($dur > 0 && preg_match_all('/^out_time_(?:us|ms)=(\d+)/m', $prog, $m)) {
            $pct = min(99.0, round((int) end($m[1]) / 1e6 / $dur * 100, 1));
        }
        return ['status' => 'converting', 'percent' => $pct];
    }
    if (($meta['engine'] ?? '') === 'php') {
        $p = is_file("$dir/progress.json") ? json_decode((string) file_get_contents("$dir/progress.json"), true) : null;
        if (!$p) {
            return ['status' => 'queued', 'percent' => 0];
        }
        if ($p['status'] === 'downloading') {
            $p['percent'] = !empty($p['total']) ? round($p['downloaded'] / $p['total'] * 100, 1) : null;
            $p['stream'] = 1;
        }
        return $p;
    }
    // yt-dlp: priebeh čítame z logu
    $log = (string) @file_get_contents("$dir/log");
    if ($log === '') {
        if (time() - ($meta['created'] ?? time()) > 60) {   // proces sa nespustil
            return ['status' => 'error', 'error' => 'Sťahovanie sa na serveri nespustilo. Otvorte setup.php a skontrolujte inštaláciu.'];
        }
        return ['status' => 'queued', 'percent' => 0];
    }
    $streams = max(1, substr_count($log, '[download] Destination:'));
    $lastP = strrpos($log, '[P] ');
    $after = $lastP === false ? $log : substr($log, $lastP);
    if (preg_match('/\[(Merger|ExtractAudio|FixupM\w*|VideoRemuxer|ffmpeg)\]/', $after)) {
        return ['status' => 'processing', 'percent' => 100];
    }
    if ($lastP !== false && preg_match('/^\[P\] (\S+) (\S+) (\S+) (\S+) (\S+)/m', $after, $m)) {
        $num = fn($v) => is_numeric($v) ? (float) $v : null;
        $done = $num($m[1]);
        $total = $num($m[2]) ?? $num($m[3]);
        return ['status' => 'downloading', 'stream' => $streams, 'downloaded' => $done, 'total' => $total,
            'percent' => $done !== null && $total ? round($done / $total * 100, 1) : null,
            'speed' => $num($m[4]), 'eta' => $num($m[5])];
    }
    return ['status' => 'downloading', 'stream' => $streams, 'percent' => null];
}

function download_name(string $dir, string $file): string
{
    $title = trim((string) @file_get_contents("$dir/title.txt")) ?: null;
    $uploader = trim((string) @file_get_contents("$dir/uploader.txt")) ?: null;
    $vid = trim((string) @file_get_contents("$dir/id.txt")) ?: null;
    return nice_filename(clean_title($title, $uploader), $vid, strtolower(pathinfo($file, PATHINFO_EXTENSION)));
}

function cancel_job(string $id): array
{
    load_meta($id);
    $dir = job_dir($id);
    touch("$dir/cancel");
    $pid = (int) @file_get_contents("$dir/pid");
    if ($pid > 1 && can_run()) {
        run(['kill', (string) $pid], 5);
    }
    return ['ok' => true];
}

function send_file(string $id): void
{
    load_meta($id);
    $dir = job_dir($id);
    $file = out_file($dir);
    if (!is_file("$dir/exit") || !$file) {
        throw new UserError('Súbor ešte nie je pripravený.', 404);
    }
    $types = ['mp4' => 'video/mp4', 'm4a' => 'audio/mp4', 'webm' => 'video/webm', 'mkv' => 'video/x-matroska',
        'mp3' => 'audio/mpeg', 'wav' => 'audio/wav', 'opus' => 'audio/ogg', 'ogg' => 'audio/ogg'];
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    @set_time_limit(0);
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
    header('Content-Length: ' . filesize($file));
    header('Content-Disposition: attachment; filename="' . download_name($dir, $file) . '"');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    readfile($file);
}

function send_thumb(string $token): void
{
    $f = DATA_DIR . "/thumbs/$token.url";
    $cache = DATA_DIR . "/thumbs/$token.img";
    if (!is_file($f)) {
        http_response_code(404);
        return;
    }
    if (!is_file($cache)) {
        [$code, $body] = http_get(trim((string) file_get_contents($f)), [], null, 15);
        if ($code >= 400 || $body === '') {
            http_response_code(404);
            return;
        }
        file_put_contents($cache, $body);
    }
    $info = @getimagesize($cache);
    if (!$info) {
        http_response_code(404);
        return;
    }
    header('Content-Type: ' . $info['mime']);
    header('Cache-Control: private, max-age=3600');
    readfile($cache);
}

// =================================================================== údržba

function cleanup(): void
{
    $now = time();
    foreach (glob(DATA_DIR . '/jobs/*', GLOB_ONLYDIR) ?: [] as $dir) {
        if ($now - filemtime($dir) > JOB_TTL) {
            $pid = (int) @file_get_contents("$dir/pid");
            if ($pid > 1 && !is_file("$dir/exit") && can_run()) {
                run(['kill', (string) $pid], 5);
            }
            rrmdir($dir);
        }
    }
    foreach (glob(DATA_DIR . '/thumbs/*') ?: [] as $f) {
        if ($now - filemtime($f) > JOB_TTL) {
            @unlink($f);
        }
    }
    foreach (array_merge(glob(DATA_DIR . '/pow/*') ?: [], glob(DATA_DIR . '/rl/*') ?: []) as $f) {
        if ($now - filemtime($f) > 3600) {
            @unlink($f);
        }
    }
    foreach (glob(DATA_DIR . '/tmp/ck*') ?: [] as $f) {
        if ($now - filemtime($f) > 3600) {
            @unlink($f);
        }
    }
    // yt-dlp aktualizujeme každý deň (platformy často menia stránky)
    update_ytdlp_bg(86400);
}
