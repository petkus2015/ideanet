<?php
declare(strict_types=1);
// StarCache pre Orbitu: statická cache verejných stránok a optimalizácia výstupu. Všetky funkcie sú zadarmo.

const SC_FONT_HOSTS = ['css' => 'fonts.googleapis.com', 'file' => 'fonts.gstatic.com'];
const SC_DEFAULT_DELAY = "googletagmanager.com\ngoogle-analytics.com\ngtag(\nfbevents.js\nconnect.facebook.net\nstatic.hotjar.com\nclarity.ms\nembed.tawk.to\nclient.crisp.chat\nwidget.intercom.io\ndoubleclick.net\npagead2.googlesyndication.com";

function sc_defaults(): array {
    return ['cache' => 1, 'gzip' => 1, 'minify' => 1, 'lazy' => 1, 'lcp' => 1, 'defer' => 1, 'delay' => 1, 'delay_list' => SC_DEFAULT_DELAY, 'yt' => 1, 'speculation' => 1,
        'fonts' => 1, 'cdn' => '', 'vitals' => 1, 'vitals_rate' => 25, 'browser_cache' => 0, 'weekly_cleanup' => 0, 'last_cleanup' => 0];
}
function sc_cfg(): array {
    static $c = null; if ($c !== null) return $c;
    $d = json_decode(setting('starcache', ''), true);
    return $c = (is_array($d) ? $d : []) + sc_defaults();
}
function sc_dir(): string { return ORBITA_STORAGE . '/starcache'; }
function sc_purge(): int {
    $n = 0; foreach (glob(sc_dir() . '/*') ?: [] as $f) if (is_file($f) && @unlink($f)) $n++;
    return $n;
}
add_hook('cache_purge', function () { sc_purge(); return ''; });

// ---------------------------------------------------------------- servírovanie a ukladanie
function sc_key(): string { return sha1((!empty($_SERVER['HTTPS']) ? 's' : 'h') . '|' . ($GLOBALS['orbita_path'] ?? '')); }
function sc_host(): string { return strtolower((string)($_SERVER['HTTP_HOST'] ?? '')); }
function sc_cacheable_request(): bool {
    $p = (string)($GLOBALS['orbita_path'] ?? '');
    if ($p === 'admin' || str_starts_with($p, 'admin/') || str_starts_with($p, '404-') || str_starts_with($p, 'mcp') || str_starts_with($p, '.well-known')) return false;
    foreach (array_keys($_GET) as $k) if (!preg_match('/^(utm_[a-z_]+|gclid|fbclid|msclkid|mc_cid|mc_eid)$/i', (string)$k)) return false;
    return preg_match('/^[a-z0-9.-]+(:\d{1,5})?$/', sc_host()) === 1;
}
function sc_boot(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || isset($_COOKIE['orbita'])) return; // prihlásených nezasahujeme
    $p = (string)($GLOBALS['orbita_path'] ?? '');
    if ($p === 'admin' || str_starts_with($p, 'admin/') || str_starts_with($p, '404-')) return;
    $cfg = sc_cfg(); $ok = sc_cacheable_request();
    if ($ok && $cfg['cache']) {
        $base = sc_dir() . '/' . sc_key();
        $meta = is_file("$base.meta") ? json_decode((string)@file_get_contents("$base.meta"), true) : null;
        if (is_array($meta) && ($meta['host'] ?? '') === sc_host() && is_file("$base.html")) {
            $etag = '"' . $meta['etag'] . '"';
            header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: public, max-age=0, must-revalidate'); header('ETag: ' . $etag); header('Vary: Accept-Encoding'); header('X-StarCache: HIT');
            foreach (explode(',', (string)($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) as $t) if (trim(preg_replace('~^W/~', '', trim($t))) === $etag) { http_response_code(304); exit; }
            if (!empty($cfg['gzip']) && is_file("$base.gz") && str_contains((string)($_SERVER['HTTP_ACCEPT_ENCODING'] ?? ''), 'gzip') && !ini_get('zlib.output_compression')) {
                header('Content-Encoding: gzip'); header('Content-Length: ' . filesize("$base.gz")); readfile("$base.gz"); exit;
            }
            header('Content-Length: ' . filesize("$base.html")); readfile("$base.html"); exit;
        }
    }
    $GLOBALS['sc_store'] = $ok && $cfg['cache'];
    ob_start('sc_ob');
}
add_hook('boot', function () { sc_boot(); return ''; });

function sc_ob(string $html): string {
    try {
        if (http_response_code() !== 200 || stripos($html, '</html>') === false) return $html;
        foreach (headers_list() as $h) {
            if (stripos($h, 'content-type:') === 0 && stripos($h, 'text/html') === false) return $html;
            if (stripos($h, 'set-cookie:') === 0) return $html;
        }
        $cfg = sc_cfg(); $html = sc_optimize($html, $cfg);
        header('X-StarCache: MISS');
        if (!empty($GLOBALS['sc_store'])) {
            $d = sc_dir(); if (!is_dir($d)) @mkdir($d, 0755, true);
            if (is_dir($d) && is_writable($d)) {
                $base = $d . '/' . sc_key(); $etag = substr(md5($html), 0, 20);
                $w = function (string $f, string $data) { $t = $f . '.' . bin2hex(random_bytes(3)) . '.tmp'; if (@file_put_contents($t, $data) !== false) @rename($t, $f); @unlink($t); };
                $w("$base.html", $html); $w("$base.gz", (string)gzencode($html, 6)); $w("$base.meta", json_encode(['etag' => $etag, 'host' => sc_host()]));
            }
        }
        if (!empty($cfg['weekly_cleanup']) && time() - (int)$cfg['last_cleanup'] > 604800) { sc_set(['last_cleanup' => time()]); sc_cleanup(); }
        return $html;
    } catch (Throwable $e) { return $html; }
}
function sc_set(array $new): void { $c = sc_cfg(); $v = $new + $c; set_setting('starcache', json_encode($v, JSON_UNESCAPED_UNICODE)); }

// ---------------------------------------------------------------- optimalizácia HTML
function sc_optimize(string $h, array $cfg): string {
    if (stripos($h, '<html') === false) return $h;
    if (!empty($cfg['cdn'])) $h = sc_cdn($h, (string)$cfg['cdn']);
    if (!empty($cfg['fonts'])) $h = sc_fonts($h);
    $h = sc_scripts($h, $cfg, $needDelay);
    $pre = '';
    if (!empty($cfg['lazy']) || !empty($cfg['lcp'])) $h = sc_images($h, $cfg, $pre);
    $tail = '';
    if (!empty($cfg['yt'])) { $h = sc_youtube($h, $yt); if ($yt) $tail .= $yt; }
    if ($needDelay) $tail .= sc_delay_loader();
    if (!empty($cfg['minify'])) $h = sc_minify($h);
    if (!empty($cfg['speculation'])) $pre .= sc_speculation();
    if (!empty($cfg['vitals']) && (int)$cfg['vitals_rate'] > 0) $tail .= sc_vitals_js((int)$cfg['vitals_rate']);
    if ($pre !== '') $h = preg_replace('~</head>~i', str_replace('\\', '\\\\', $pre) . '</head>', $h, 1) ?? $h;
    if ($tail !== '') $h = preg_replace('~</body>~i', str_replace('\\', '\\\\', $tail) . '</body>', $h, 1) ?? $h;
    return $h;
}

function sc_cdn(string $h, string $cdn): string {
    $cdn = rtrim($cdn, '/'); if (!preg_match('~^https://[a-z0-9.-]+(:\d+)?$~i', $cdn)) return $h;
    $up = preg_quote(base_path() . '/uploads/', '~'); $host = preg_quote(sc_host(), '~');
    return preg_replace_callback('~(["\'(,\s])(?:https?://' . $host . ')?(' . $up . ')~i', fn($m) => $m[1] . $cdn . $m[2], $h) ?? $h;
}

function sc_attr(string $tag, string $name): ?string {
    return preg_match('~\s' . preg_quote($name, '~') . '\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))~i', $tag, $m) ? html_entity_decode($m[1] !== '' ? $m[1] : ($m[2] ?? '') . ($m[3] ?? ''), ENT_QUOTES) : null;
}

function sc_scripts(string $h, array $cfg, &$needDelay = false): string {
    $needDelay = false;
    if (empty($cfg['defer']) && empty($cfg['delay'])) return $h;
    if (!preg_match_all('~<script\b([^>]*)>(.*?)</script>~is', $h, $all, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) return $h;
    $pats = array_filter(array_map('trim', preg_split('/\R/', (string)$cfg['delay_list']) ?: []));
    $kind = []; $lastInline = -1;
    foreach ($all as $i => $m) {
        $a = $m[1][0]; $b = $m[2][0]; $type = strtolower((string)sc_attr(' ' . $a, 'type'));
        if (preg_match('~data-sc-skip~i', $a) || ($type !== '' && !in_array($type, ['text/javascript', 'application/javascript', 'module'], true))) { $kind[$i] = 'skip'; continue; }
        $src = sc_attr(' ' . $a, 'src'); $hay = $src ?? $b;
        if (!empty($cfg['delay']) && $type !== 'module') foreach ($pats as $p) if ($p !== '' && stripos($hay, $p) !== false) { $kind[$i] = 'delay'; break; }
        if (isset($kind[$i])) continue;
        $kind[$i] = ($src !== null) ? 'ext' : 'inline';
        if ($kind[$i] === 'inline' && $type !== 'module') $lastInline = $m[0][1];
    }
    $out = ''; $pos = 0;
    foreach ($all as $i => $m) {
        $full = $m[0][0]; $off = $m[0][1]; $a = $m[1][0]; $b = $m[2][0]; $new = $full;
        if ($kind[$i] === 'delay') {
            $a2 = preg_replace('~\s(type|data-src)\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)~i', '', $a);
            $a2 = preg_replace('~\ssrc(\s*=)~i', ' data-src$1', $a2);
            $new = '<script type="text/starcache-delay"' . $a2 . '>' . $b . '</script>'; $needDelay = true;
        } elseif ($kind[$i] === 'ext' && !empty($cfg['defer']) && $off > $lastInline && !preg_match('~\s(async|defer)(\s|=|$)~i', $a) && stripos($a, 'type="module"') === false) {
            $new = '<script' . $a . ' defer>' . $b . '</script>';
        }
        $out .= substr($h, $pos, $off - $pos) . $new; $pos = $off + strlen($full);
    }
    return $out . substr($h, $pos);
}
function sc_delay_loader(): string {
    return '<script data-sc-skip>(function(){var q=[].slice.call(document.querySelectorAll(\'script[type="text/starcache-delay"]\'));if(!q.length)return;var d=0,E=["mousemove","keydown","touchstart","scroll","click","wheel"];function go(){if(d)return;d=1;E.forEach(function(e){removeEventListener(e,go)});(function n(){var o=q.shift();if(!o){document.dispatchEvent(new Event("DOMContentLoaded",{bubbles:true}));window.dispatchEvent(new Event("load"));return}var s=document.createElement("script");for(var i=0;i<o.attributes.length;i++){var a=o.attributes[i];if(a.name!=="type"&&a.name!=="data-src")s.setAttribute(a.name,a.value)}var u=o.getAttribute("data-src");if(u){s.src=u;s.async=false;s.onload=s.onerror=n;o.replaceWith(s)}else{s.text=o.textContent;o.replaceWith(s);n()}})()}E.forEach(function(e){addEventListener(e,go,{passive:true})})})();</script>';
}

function sc_images(string $h, array $cfg, string &$pre): string {
    $n = 0; $inBody = stripos($h, '<body') ?: 0;
    return preg_replace_callback('~<(img|iframe)\b[^>]*>~i', function ($m) use (&$n, &$pre, $cfg, $inBody) {
        $t = $m[0]; $tag = strtolower($m[1]);
        if ($tag === 'iframe') return !empty($cfg['lazy']) && !preg_match('~\sloading\s*=~i', $t) ? preg_replace('~^<iframe~i', '<iframe loading="lazy"', $t) : $t;
        $n++; $src = sc_attr($t, 'src');
        if ($n === 1 && !empty($cfg['lcp']) && $src && !str_starts_with($src, 'data:')) {
            $t = preg_replace('~\sloading\s*=\s*(?:"[^"]*"|\'[^\']*\')~i', '', $t);
            if (!preg_match('~\sfetchpriority\s*=~i', $t)) $t = preg_replace('~^<img~i', '<img fetchpriority="high"', $t);
            $ss = sc_attr($t, 'srcset');
            $pre .= '<link rel="preload" as="image" href="' . e($src) . '"' . ($ss ? ' imagesrcset="' . e($ss) . '"' . (($sz = sc_attr($t, 'sizes')) ? ' imagesizes="' . e($sz) . '"' : '') : '') . ' fetchpriority="high">';
            return $t;
        }
        if (!empty($cfg['lazy']) && $n > 1) {
            if (!preg_match('~\sloading\s*=~i', $t)) $t = preg_replace('~^<img~i', '<img loading="lazy"', $t);
            if (!preg_match('~\sdecoding\s*=~i', $t)) $t = preg_replace('~^<img~i', '<img decoding="async"', $t);
        }
        return $t;
    }, $h) ?? $h;
}

function sc_youtube(string $h, &$js): string {
    $js = ''; $found = false;
    $h = preg_replace_callback('~<iframe\b[^>]*\bsrc=["\']https://www\.youtube(?:-nocookie)?\.com/embed/([A-Za-z0-9_-]{11})[^"\']*["\'][^>]*>\s*</iframe>~i', function ($m) use (&$found) {
        $found = true; $id = $m[1];
        return '<div class="sc-yt" data-id="' . $id . '" role="button" tabindex="0" aria-label="Prehrať video" style="position:relative;aspect-ratio:16/9;max-width:100%;background:#000;cursor:pointer;overflow:hidden"><img src="https://i.ytimg.com/vi/' . $id . '/hqdefault.jpg" alt="" loading="lazy" decoding="async" style="width:100%;height:100%;object-fit:cover"><span aria-hidden="true" style="position:absolute;left:50%;top:50%;width:68px;height:48px;margin:-24px 0 0 -34px;border-radius:12px;background:#f00;color:#fff;font:24px/48px sans-serif;text-align:center">&#9654;</span></div>';
    }, $h) ?? $h;
    if ($found) $js = '<script data-sc-skip>(function(){function p(b){var i=document.createElement("iframe");i.src="https://www.youtube-nocookie.com/embed/"+b.dataset.id+"?autoplay=1";i.allow="autoplay; encrypted-media; picture-in-picture";i.allowFullscreen=true;i.title="Video";i.style.cssText="width:100%;height:100%;border:0;position:absolute;left:0;top:0";b.innerHTML="";b.appendChild(i)}[].forEach.call(document.querySelectorAll(".sc-yt"),function(b){b.addEventListener("click",function(){p(b)});b.addEventListener("keydown",function(e){if(e.key==="Enter"||e.key===" "){e.preventDefault();p(b)}})})})();</script>';
    return $h;
}

function sc_minify(string $h): string {
    $keep = [];
    $h = preg_replace_callback('~<(script|style|pre|textarea)\b.*?</\1>~is', function ($m) use (&$keep) {
        $b = $m[0];
        if (strtolower($m[1]) === 'style') $b = preg_replace(['~/\*.*?\*/~s', '~\s+~', '~\s*([{};:,>])\s*~'], ['', ' ', '$1'], $b);
        $keep[] = $b; return "\x01" . (count($keep) - 1) . "\x01";
    }, $h) ?? $h;
    $h = preg_replace('~<!--(?!\[if|<!\[endif).*?-->~s', '', $h) ?? $h;
    $h = preg_replace('~\s+~', ' ', $h) ?? $h;
    $h = preg_replace_callback('~\x01(\d+)\x01~', fn($m) => $keep[(int)$m[1]], $h) ?? $h;
    return trim($h);
}
function sc_speculation(): string {
    $b = base_path(); $ap = config()['admin_path'] ?? 'admin';
    $rules = ['prefetch' => [['where' => ['and' => [['href_matches' => $b . '/*'], ['not' => ['href_matches' => [$b . '/' . $ap . '*', $b . '/index.php/' . $ap . '*', $b . '/mcp*']]]]], 'eagerness' => 'moderate']]];
    return '<script type="speculationrules">' . json_encode($rules, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . '</script>';
}

// ---------------------------------------------------------------- lokálne Google Fonts
function sc_http(string $url, int $max = 600000): ?string {
    if (!function_exists('curl_init')) return null;
    $c = curl_init($url);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 5, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36',
        CURLOPT_WRITEFUNCTION => function ($ch, $d) use (&$buf, $max) { $buf .= $d; return strlen($buf) > $max ? 0 : strlen($d); }]);
    $buf = ''; $ok = curl_exec($c); $code = curl_getinfo($c, CURLINFO_RESPONSE_CODE); curl_close($c);
    return $ok && $code === 200 ? $buf : null;
}
function sc_fonts(string $h, ?callable $fetch = null): string {
    $h = preg_replace_callback('~<link\b[^>]*\bhref=["\'](https://' . preg_quote(SC_FONT_HOSTS['css'], '~') . '/css2?\?[^"\']+)["\'][^>]*>~i', function ($m) use ($fetch) {
        $local = sc_font_css(html_entity_decode($m[1]), $fetch);
        return $local ? '<link rel="stylesheet" href="' . e($local) . '">' : $m[0];
    }, $h) ?? $h;
    return preg_replace('~<link\b[^>]*\brel=["\'](?:preconnect|dns-prefetch)["\'][^>]*\bhref=["\']https://fonts\.(?:googleapis|gstatic)\.com/?["\'][^>]*>~i', '', $h) ?? $h;
}
function sc_font_css(string $url, ?callable $fetch = null): ?string {
    $fetch ??= 'sc_http'; $id = md5($url); $dir = ORBITA_ROOT . '/uploads/starcache/fonts'; $rel = 'uploads/starcache/fonts/' . $id;
    if (is_file("$dir/$id.css")) return url("$rel.css");
    if (is_file("$dir/$id.fail") && time() - filemtime("$dir/$id.fail") < 3600) return null;
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) return null;
    $fail = function () use ($dir, $id) { @file_put_contents("$dir/$id.fail", '1'); return null; };
    if (parse_url($url, PHP_URL_HOST) !== SC_FONT_HOSTS['css']) return null;
    $css = $fetch(str_contains($url, 'display=') ? $url : $url . '&display=swap'); if (!$css || !str_contains($css, '@font-face')) return $fail();
    $count = 0; $bad = false;
    $css = preg_replace_callback('~url\((["\']?)(https://' . preg_quote(SC_FONT_HOSTS['file'], '~') . '/[^)"\']+)\1\)~', function ($m) use ($fetch, $dir, $rel, &$count, &$bad) {
        if (++$count > 60) { $bad = true; return $m[0]; }
        $ext = preg_match('~\.(woff2|woff|ttf)(\?|$)~', $m[2], $e) ? $e[1] : 'woff2'; $fn = md5($m[2]) . '.' . $ext;
        if (!is_file("$dir/$fn")) { $bin = $GLOBALS['sc_fetch_font'] ?? null; $d = $bin ? $bin($m[2]) : sc_http($m[2]); if ($d === null || $d === '') { $bad = true; return $m[0]; } @file_put_contents("$dir/$fn", $d); }
        return 'url(' . url("uploads/starcache/fonts/$fn") . ')';
    }, $css) ?? $css;
    if ($bad || preg_match('~url\(\s*["\']?(?:https?:)?//~i', $css)) return $fail(); // v CSS nesmie ostať žiadna cudzia adresa
    if (!str_contains($css, 'font-display')) $css = str_replace('@font-face {', '@font-face {font-display:swap;', $css);
    @file_put_contents("$dir/$id.css", $css);
    return url("$rel.css");
}

// ---------------------------------------------------------------- Core Web Vitals
function sc_table(): void {
    static $done = false; if ($done) return; $done = true;
    try { db()->query('SELECT 1 FROM starcache_vitals LIMIT 1'); return; } catch (Throwable $e) {}
    $drv = db()->getAttribute(PDO::ATTR_DRIVER_NAME);
    $pk = ['sqlite' => 'INTEGER PRIMARY KEY AUTOINCREMENT', 'mysql' => 'INT AUTO_INCREMENT PRIMARY KEY', 'pgsql' => 'SERIAL PRIMARY KEY'][$drv];
    db()->exec("CREATE TABLE starcache_vitals (id $pk, path VARCHAR(200) NOT NULL, device CHAR(1) NOT NULL, lcp REAL NULL, inp REAL NULL, cls REAL NULL, fcp REAL NULL, ttfb REAL NULL, created_at VARCHAR(19) NOT NULL)" . ($drv === 'mysql' ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4' : ''));
    db()->exec('CREATE INDEX idx_sc_vitals ON starcache_vitals (created_at, device)');
}
function sc_vitals_js(int $rate): string {
    $u = json_encode(url('starcache-vitals'), JSON_UNESCAPED_SLASHES);
    return '<script data-sc-skip>(function(){if(Math.random()*100>=' . max(1, min(100, $rate)) . ')return;var d={m:innerWidth<768?"m":"d",p:location.pathname.slice(0,200)},c=0,n=0;function o(t,f,x){try{new PerformanceObserver(function(l){f(l.getEntries())}).observe(Object.assign({type:t,buffered:true},x||{}))}catch(e){}}o("largest-contentful-paint",function(e){d.lcp=e[e.length-1].startTime});o("layout-shift",function(e){e.forEach(function(s){if(!s.hadRecentInput)c+=s.value});d.cls=c});o("event",function(e){e.forEach(function(s){if(s.interactionId&&s.duration>n)n=s.duration});d.inp=n},{durationThreshold:40});o("paint",function(e){e.forEach(function(s){if(s.name==="first-contentful-paint")d.fcp=s.startTime})});try{var v=performance.getEntriesByType("navigation")[0];if(v)d.ttfb=v.responseStart}catch(e){}var s=0;function t(){if(s||(d.lcp==null&&d.fcp==null))return;s=1;navigator.sendBeacon&&navigator.sendBeacon(' . $u . ',JSON.stringify(d))}addEventListener("visibilitychange",function(){document.visibilityState==="hidden"&&t()});addEventListener("pagehide",t)})();</script>';
}
add_route('starcache-vitals', function () {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(405); return; }
    $raw = file_get_contents('php://input', false, null, 0, 1025); $d = is_string($raw) && strlen($raw) <= 1024 ? json_decode($raw, true) : null;
    if (!is_array($d) || !sc_cfg()['vitals']) { http_response_code(204); return; }
    $num = fn($k, $max) => isset($d[$k]) && is_numeric($d[$k]) && $d[$k] >= 0 && $d[$k] <= $max ? round((float)$d[$k], 3) : null;
    $path = is_string($d['p'] ?? null) && str_starts_with($d['p'], '/') ? mb_substr(preg_replace('/[^\x21-\x7E]/', '', $d['p']), 0, 200) : '';
    $f = ['lcp' => $num('lcp', 60000), 'inp' => $num('inp', 60000), 'cls' => $num('cls', 10), 'fcp' => $num('fcp', 60000), 'ttfb' => $num('ttfb', 60000)];
    if ($path === '' || (($d['m'] ?? '') !== 'm' && ($d['m'] ?? '') !== 'd') || (count(array_filter($f, fn($v) => $v !== null)) === 0)) { http_response_code(204); return; }
    try { sc_table(); insert('starcache_vitals', ['path' => $path, 'device' => $d['m'], 'created_at' => now()] + $f); if (random_int(1, 200) === 1) q('DELETE FROM starcache_vitals WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 90 * 86400)]); } catch (Throwable $e) {}
    http_response_code(204);
});
function sc_p75(array $v): ?float { $v = array_values(array_filter($v, fn($x) => $x !== null)); if (!$v) return null; sort($v); return (float)$v[(int)ceil(0.75 * count($v)) - 1]; }
const SC_LIMITS = ['lcp' => [2500, 4000, 'LCP', 'ms'], 'inp' => [200, 500, 'INP', 'ms'], 'cls' => [0.1, 0.25, 'CLS', ''], 'fcp' => [1800, 3000, 'FCP', 'ms'], 'ttfb' => [800, 1800, 'TTFB', 'ms']];
function sc_vitals_html(): string {
    sc_table(); $since = date('Y-m-d H:i:s', time() - 28 * 86400); $o = '';
    foreach (['m' => 'Mobil', 'd' => 'Počítač'] as $dev => $label) {
        $rows = rows('SELECT path, lcp, inp, cls, fcp, ttfb FROM starcache_vitals WHERE device=? AND created_at >= ?', [$dev, $since]);
        $o .= '<div class="card"><div class="row" style="justify-content:space-between"><h3>' . $label . '</h3><span class="mono">' . count($rows) . ' návštev za 28 dní</span></div>';
        if (!$rows) { $o .= '<p class="mut">Zatiaľ žiadne údaje. Merajú sa skutočné návštevy v prehliadačoch (vzorka ' . (int)sc_cfg()['vitals_rate'] . ' %).</p></div>'; continue; }
        $core = true; $cells = '';
        foreach (SC_LIMITS as $k => [$g, $p, $name, $unit]) {
            $vals = array_column($rows, $k); $p75 = sc_p75($vals); $n = count(array_filter($vals, fn($x) => $x !== null));
            if ($p75 === null) { $cells .= '<tr><td>' . $name . '</td><td class="mut" colspan="3">bez údajov</td></tr>'; continue; }
            $cls = $p75 <= $g ? 'ok' : ($p75 <= $p ? 'wr' : 'bad');
            if (in_array($k, ['lcp', 'inp', 'cls'], true) && $p75 > $g) $core = false;
            $good = count(array_filter($vals, fn($x) => $x !== null && $x <= $g)); $poor = count(array_filter($vals, fn($x) => $x !== null && $x > $p));
            $fmt = $k === 'cls' ? number_format($p75, 3, ',', '') : ($p75 >= 1000 ? number_format($p75 / 1000, 2, ',', '') . ' s' : round($p75) . ' ms');
            $cells .= '<tr><td>' . $name . '</td><td class="' . $cls . '"><b>' . $fmt . '</b></td><td class="mut">dobré ' . round(100 * $good / $n) . ' % · zlé ' . round(100 * $poor / $n) . ' %</td><td class="mut" style="font-size:12px">limit ' . ($k === 'cls' ? $g : ($g >= 1000 ? $g / 1000 . ' s' : $g . ' ms')) . '</td></tr>';
        }
        $o .= '<p>' . ($core ? '<span class="ok">● Vyhovuje (LCP, INP, CLS)</span>' : '<span class="bad">● Nevyhovuje</span>') . ' <span class="mut" style="font-size:12px">75. percentil, ako v Search Console</span></p><table><tr><th>Metrika</th><th>75. percentil</th><th>Podiel návštev</th><th></th></tr>' . $cells . '</table>';
        $by = []; foreach ($rows as $r) if ($r['lcp'] !== null) $by[$r['path']][] = (float)$r['lcp'];
        $avg = array_map(fn($v) => array_sum($v) / count($v), $by); arsort($avg);
        if ($avg) { $o .= '<p class="mono" style="margin-top:12px">Najpomalšie stránky (priemerné LCP)</p><ul style="margin:6px 0 0;padding-left:18px">'; foreach (array_slice($avg, 0, 5, true) as $pth => $ms) $o .= '<li><span class="mono">' . e($pth) . '</span> · ' . number_format($ms / 1000, 2, ',', '') . ' s</li>'; $o .= '</ul>'; }
        $o .= '</div>';
    }
    return '<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(340px,1fr));margin-top:20px">' . $o . '</div>';
}

// ---------------------------------------------------------------- údržba
function sc_cleanup(): array {
    $r = [];
    try {
        $keep = []; foreach (rows('SELECT id, post_id FROM post_versions ORDER BY post_id, id DESC') as $v) { $keep[$v['post_id']] = ($keep[$v['post_id']] ?? 0) + 1; if ($keep[$v['post_id']] > 5) $old[] = (int)$v['id']; }
        $n = 0; foreach (array_chunk($old ?? [], 200) as $ch) { $st = db()->prepare('DELETE FROM post_versions WHERE created_at < ? AND id IN (' . implode(',', $ch) . ')'); $st->execute([date('Y-m-d H:i:s', time() - 30 * 86400)]); $n += $st->rowCount(); }
        $r['verzie článkov'] = $n;
    } catch (Throwable $e) {}
    try { $st = db()->prepare('DELETE FROM login_attempts WHERE ts < ?'); $st->execute([time() - 7 * 86400]); $r['pokusy o prihlásenie'] = $st->rowCount(); } catch (Throwable $e) {}
    try { $st = db()->prepare('DELETE FROM mcp_codes WHERE expires_at < ?'); $st->execute([time()]); $r['kódy konektora'] = $st->rowCount(); } catch (Throwable $e) {}
    try { sc_table(); $st = db()->prepare('DELETE FROM starcache_vitals WHERE created_at < ?'); $st->execute([date('Y-m-d H:i:s', time() - 90 * 86400)]); $r['staré merania'] = $st->rowCount(); } catch (Throwable $e) {}
    return $r;
}
function sc_preload(int $max = 60): int {
    require_once ORBITA_ROOT . '/src/front.php';
    $urls = ['']; foreach (rows('SELECT slug FROM categories') as $c) $urls[] = 'kategoria/' . $c['slug'];
    foreach (rows('SELECT type, slug FROM posts WHERE ' . published_where() . ' ORDER BY id DESC LIMIT 200') as $p) $urls[] = ($p['type'] === 'page' ? '' : 'clanok/') . $p['slug'];
    $origin = (!empty($_SERVER['HTTPS']) ? 'https://' : 'http://') . sc_host(); $t0 = time(); $n = 0;
    if (!function_exists('curl_init') || !preg_match('/^[a-z0-9.-]+(:\d+)?$/', sc_host())) return 0;
    foreach (array_slice($urls, 0, $max) as $u) {
        if (time() - $t0 > 25) break;
        $c = curl_init($origin . url($u)); curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_FOLLOWLOCATION => false, CURLOPT_USERAGENT => 'StarCache-Preload', CURLOPT_SSL_VERIFYPEER => true]);
        curl_exec($c); if (curl_getinfo($c, CURLINFO_RESPONSE_CODE) === 200) $n++; curl_close($c);
    }
    return $n;
}
function sc_htaccess(bool $on): void {
    $block = "# starcache-begin\n<IfModule mod_expires.c>\nExpiresActive On\nExpiresByType image/webp \"access plus 1 month\"\nExpiresByType image/jpeg \"access plus 1 month\"\nExpiresByType image/png \"access plus 1 month\"\nExpiresByType image/gif \"access plus 1 month\"\nExpiresByType image/svg+xml \"access plus 1 month\"\nExpiresByType text/css \"access plus 1 month\"\nExpiresByType application/javascript \"access plus 1 month\"\nExpiresByType font/woff2 \"access plus 1 year\"\n</IfModule>\n# starcache-end\n";
    foreach (['/uploads/.htaccess', '/themes/.htaccess'] as $f) {
        $p = ORBITA_ROOT . $f; $cur = is_file($p) ? (string)file_get_contents($p) : '';
        $cur = preg_replace('~\n?# starcache-begin.*?# starcache-end\n?~s', '', $cur) ?? $cur;
        @file_put_contents($p, $on ? rtrim($cur) . "\n" . $block : $cur);
    }
}

function sc_status(): array {
    $files = glob(sc_dir() . '/*.html') ?: []; $size = 0; foreach (glob(sc_dir() . '/*') ?: [] as $f) $size += (int)@filesize($f);
    return ['on' => !empty(sc_cfg()['cache']), 'pages' => count($files), 'size' => $size, 'size_h' => $size > 1048576 ? round($size / 1048576, 1) . ' MB' : round($size / 1024) . ' kB'];
}
/** Bezpečný návrat po akcii: len cesta na tomto webe. */
function sc_back(): string { $b = (string)($_POST['back'] ?? ''); return ($b !== '' && $b[0] === '/' && !str_starts_with($b, '//') && !str_contains($b, "\n")) ? 'http-local:' . $b : 'admin/starcache'; }

// ---------------------------------------------------------------- administrácia
add_admin_page('starcache', 'StarCache', function () {
    $c = sc_cfg();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $do = (string)($_POST['do'] ?? '');
        if ($do === 'purge') flash('Cache vymazaná (' . sc_purge() . ' súborov).');
        elseif ($do === 'preload') { sc_purge(); flash('Predhriatych stránok: ' . sc_preload() . '.'); }
        elseif ($do === 'cleanup') { $r = sc_cleanup(); flash('Vyčistené: ' . implode(', ', array_map(fn($k, $v) => "$k $v", array_keys($r), $r)) . '.'); }
        elseif ($do === 'save') {
            $b = fn($k) => empty($_POST[$k]) ? 0 : 1; $cdn = rtrim(trim((string)($_POST['cdn'] ?? '')), '/');
            if ($cdn !== '' && !preg_match('~^https://[a-z0-9.-]+(:\d+)?$~i', $cdn)) { flash('CDN adresa musí mať tvar https://cdn.example.com', 'err'); redirect('admin/starcache'); }
            $new = ['cdn' => $cdn, 'vitals_rate' => max(0, min(100, (int)($_POST['vitals_rate'] ?? 25))), 'delay_list' => mb_substr(trim((string)($_POST['delay_list'] ?? '')), 0, 4000)];
            foreach (['cache', 'gzip', 'minify', 'lazy', 'lcp', 'defer', 'delay', 'yt', 'speculation', 'fonts', 'vitals', 'browser_cache', 'weekly_cleanup'] as $k) $new[$k] = $b($k);
            sc_set($new); sc_htaccess((bool)$new['browser_cache']); sc_purge(); cache_purge(); flash('Nastavenia uložené, cache vymazaná.');
        }
        $bk = sc_back(); if (str_starts_with($bk, 'http-local:')) { header('Location: ' . substr($bk, 11)); exit; }
        redirect($bk);
    }
    $files = glob(sc_dir() . '/*.html') ?: []; $size = 0; foreach (glob(sc_dir() . '/*') ?: [] as $f) $size += (int)@filesize($f);
    $chk = fn($k, $label, $hint = '') => '<label class="row" style="gap:10px;align-items:flex-start;margin:0 0 10px"><input type="checkbox" name="' . $k . '" value="1"' . (!empty($c[$k]) ? ' checked' : '') . ' style="margin-top:4px"><span><b>' . $label . '</b>' . ($hint ? '<br><span class="mut" style="font-size:13px">' . $hint . '</span>' : '') . '</span></label>';
    $o = '<div class="top"><div><div class="mono">Systém · plugin</div><h1>StarCache</h1><p class="mut">Rýchlejší web zadarmo. Všetky funkcie sú zapnuté bez licencie.</p></div>'
        . '<form method="post" class="row" style="gap:8px">' . csrf_field() . '<button class="btn" name="do" value="preload">Predhriať cache</button><button class="btn p" name="do" value="purge">Vymazať cache</button></form></div>'
        . '<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(200px,1fr));margin-bottom:20px"><div class="card"><div class="mono">Stav</div><h3 class="' . (!empty($c['cache']) ? 'ok' : 'mut') . '">' . (!empty($c['cache']) ? '● zapnutá' : 'vypnutá') . '</h3></div><div class="card"><div class="mono">Stránok v cache</div><h3>' . count($files) . '</h3></div><div class="card"><div class="mono">Veľkosť</div><h3>' . ($size > 1048576 ? round($size / 1048576, 1) . ' MB' : round($size / 1024) . ' kB') . '</h3></div></div>'
        . '<form class="card" method="post">' . csrf_field() . '<input type="hidden" name="do" value="save"><h3 style="margin-bottom:14px">Nastavenia</h3>'
        . $chk('cache', 'Statická cache stránok', 'Hotové HTML sa podáva bez dotazov do databázy. Prihlásení používatelia, administrácia a stránky s parametrami (okrem utm_*, gclid, fbclid) sa nikdy nekešujú.')
        . $chk('gzip', 'Predkomprimované gzip', 'Uloží aj gzip kópiu, odošle sa bez ďalšieho komprimovania. Podporuje aj odpoveď 304 (ETag).')
        . $chk('minify', 'Minifikácia HTML a inline CSS')
        . $chk('lazy', 'Lazy load obrázkov a iframe', 'Prvý obrázok ostáva načítaný hneď.')
        . $chk('lcp', 'Preload hlavného obrázka (LCP)', 'Prvý obrázok na stránke sa načíta s vysokou prioritou.')
        . $chk('defer', 'Odložiť JavaScript (defer)', 'Len externé skripty, za ktorými nenasleduje klasický inline skript.')
        . $chk('delay', 'Oneskoriť JavaScript do prvej interakcie', 'Skripty zo zoznamu nižšie (analytika, reklamy, chat) sa spustia až po pohybe myši, stlačení klávesu, dotyku alebo posunutí.')
        . '<div class="f"><label for="dl">Zoznam na oneskorenie (jedna časť adresy alebo kódu na riadok)</label><textarea id="dl" name="delay_list" rows="5" spellcheck="false" style="font-family:ui-monospace,monospace;font-size:13px">' . e($c['delay_list']) . '</textarea></div>'
        . $chk('yt', 'Rýchle YouTube', 'Namiesto prehrávača sa ukáže náhľad, prehrávač sa načíta až po kliknutí (youtube-nocookie).')
        . $chk('speculation', 'Okamžité načítanie stránok', 'Pri nabehnutí na odkaz sa stránka načíta vopred (Speculation Rules).')
        . $chk('fonts', 'Lokálne Google Fonts', 'Písma sa stiahnu na váš server a pridá sa font-display: swap. IP adresy návštevníkov sa neposielajú Googlu.')
        . '<div class="f"><label for="cdn">CDN adresa pre /uploads (voliteľné)</label><input id="cdn" name="cdn" value="' . e($c['cdn']) . '" placeholder="https://cdn.example.com"></div>'
        . $chk('browser_cache', 'Pravidlá pre cache prehliadača (Apache/LiteSpeed)', 'Zapíše sa blok do uploads/.htaccess a themes/.htaccess. Pre Nginx použite pravidlá nižšie.')
        . $chk('vitals', 'Meranie rýchlosti (Core Web Vitals)', 'Skript má okolo 1,5 kB, nepoužíva cookies a neukladá IP adresy. Ukladá len hodnoty metrík, cestu a typ zariadenia na 90 dní.')
        . '<div class="f" style="max-width:240px"><label for="vr">Vzorka návštev (%)</label><input id="vr" type="number" min="0" max="100" name="vitals_rate" value="' . (int)$c['vitals_rate'] . '"></div>'
        . $chk('weekly_cleanup', 'Týždenné čistenie databázy', 'Staré verzie článkov (nad 5 posledných a staršie než 30 dní), staré pokusy o prihlásenie a expirované kódy.')
        . '<button class="btn p">Uložiť nastavenia</button> <button class="btn s" name="do" value="cleanup" formnovalidate>Vyčistiť databázu teraz</button></form>'
        . '<div class="card" style="margin-top:20px"><h3 style="margin-bottom:8px">Pravidlá pre Nginx</h3><pre class="mono" style="white-space:pre-wrap;font-size:12px;margin:0">location ~* \.(webp|jpe?g|png|gif|svg|css|js|woff2)$ { expires 30d; add_header Cache-Control "public"; }</pre></div>'
        . '<h2 style="margin:28px 0 0;font:300 24px Outfit,sans-serif">Rýchlosť webu (Core Web Vitals)</h2><p class="mut">Skutočné návštevy za posledných 28 dní. Hranice Googlu: LCP ≤ 2,5 s, INP ≤ 200 ms, CLS ≤ 0,1.</p>' . sc_vitals_html();
    admin_layout('StarCache', 'starcache', $o);
});

// horná lišta administrácie: stav cache a rýchle vymazanie
add_hook('admin_topbar', function () {
    if (!can('system')) return '';
    $st = sc_status();
    return '<span class="chip ' . ($st['on'] ? 'on' : '') . '" title="Stav StarCache"><i></i>Cache ' . ($st['on'] ? 'zapnutá' : 'vypnutá') . ' · ' . $st['pages'] . ' str. · ' . e($st['size_h']) . '</span>'
        . '<a class="btn s" href="' . e(url('admin/starcache')) . '">Nastavenia</a>'
        . '<form method="post" action="' . e(url('admin/starcache')) . '">' . csrf_field() . '<input type="hidden" name="do" value="purge"><input type="hidden" name="back" value="' . e((string)($_SERVER['REQUEST_URI'] ?? '')) . '"><button class="btn s p" title="Vymazať celú cache stránok">Vymazať cache</button></form>';
});
