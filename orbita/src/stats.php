<?php
declare(strict_types=1);
// Návštevnosť: anonymná, bez cookies. Počíta sa malým skriptom (beacon), takže fungujú aj stránky z cache a roboty sa nezapočítajú.
// Návštevník = skrátený hash (denná soľ + IP + prehliadač); IP adresa sa neukladá a po zmene dňa sa nedá spárovať.
const STATS_KEEP_DAYS = 400;
function stats_on(): bool { return setting('stats', '1') !== '0'; }
function stats_salt(): string { $s = setting('stats_salt'); if ($s === '') { $s = bin2hex(random_bytes(16)); set_setting('stats_salt', $s); } return $s; }

add_hook('body_end', function () {
    if (!stats_on() || http_response_code() !== 200 || ($GLOBALS['orbita_path'] ?? '') === 'admin' || str_starts_with((string)($GLOBALS['orbita_path'] ?? ''), 'admin/')) return '';
    $u = json_encode(url('o-hit'), JSON_UNESCAPED_SLASHES);
    return '<script data-sc-skip>(function(){if(navigator.doNotTrack==="1")return;var u=' . $u . ',d=JSON.stringify({p:location.pathname,r:document.referrer});try{if(!navigator.sendBeacon(u,new Blob([d],{type:"text/plain"})))throw 0}catch(e){try{fetch(u,{method:"POST",body:d,keepalive:true,credentials:"same-origin"})}catch(x){}}})();</script>';
});

add_route('o-hit', function () {
    http_response_code(204);
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !stats_on() || isset($_COOKIE['orbita'])) return; // prihlásení (autori) sa nepočítajú
    if (($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') === 'cross-site' || ($_SERVER['HTTP_DNT'] ?? '') === '1') return;
    $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    if ($ua === '' || preg_match('~bot|crawl|spider|slurp|headless|lighthouse|pingdom|monitor|curl|wget|python|php/|java/|go-http|preview|facebookexternalhit~i', $ua)) return;
    $raw = file_get_contents('php://input', false, null, 0, 2049);
    $d = is_string($raw) && strlen($raw) <= 2048 ? json_decode($raw, true) : null;
    if (!is_array($d) || !is_string($d['p'] ?? null) || !str_starts_with($d['p'], '/')) return;
    $p = (string)preg_replace('~[?#].*$~', '', $d['p']); $bp = rtrim(base_path(), '/');
    if ($bp !== '' && str_starts_with($p, $bp)) $p = substr($p, strlen($bp));
    $p = '/' . trim((string)preg_replace('~^/index\.php(/|$)~', '/', $p), '/');
    $p = mb_substr(preg_replace('/[^\x21-\x7E]/', '', $p) ?: '/', 0, 300);
    $ap = config()['admin_path'] ?? 'admin';
    if (preg_match('~^/(admin|o-hit|starcache-vitals|mcp|oauth|\.well-known)(/|$)~', $p) || str_starts_with($p, '/' . $ap . '/') || $p === '/' . $ap) return;
    $ref = '';
    if (is_string($d['r'] ?? null) && ($h = parse_url($d['r'], PHP_URL_HOST))) {
        $h = strtolower(preg_replace('/^www\./', '', (string)$h)); $me = strtolower(preg_replace('/^www\./', '', (string)preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? ''))));
        if ($h !== $me && preg_match('/^[a-z0-9.-]{3,190}$/', $h)) $ref = $h;
    }
    $day = date('Y-m-d'); $vid = substr(hash('sha256', stats_salt() . $day . ($_SERVER['REMOTE_ADDR'] ?? '') . $ua), 0, 16);
    try {
        if (val('SELECT COUNT(*) FROM visits WHERE vid=? AND path=? AND ts>?', [$vid, $p, time() - 20])) return; // opakované načítanie / dvojitý signál
        insert('visits', ['day' => $day, 'ts' => time(), 'path' => $p, 'ref' => $ref ?: null, 'vid' => $vid]);
        if (random_int(1, 300) === 1) q('DELETE FROM visits WHERE day < ?', [date('Y-m-d', time() - STATS_KEEP_DAYS * 86400)]);
    } catch (Throwable $e) {}
});

function stats_title(string $path): string {
    if ($path === '/') return 'Úvodná stránka';
    $seg = explode('/', trim($path, '/'));
    if ($seg[0] === 'clanok' && isset($seg[1])) $t = val("SELECT title FROM posts WHERE slug=? AND type='article'", [rawurldecode($seg[1])]);
    elseif ($seg[0] === 'kategoria' && isset($seg[1])) $t = ($n = val('SELECT name FROM categories WHERE slug=?', [rawurldecode($seg[1])])) ? 'Kategória: ' . $n : null;
    elseif (count($seg) === 1) $t = val("SELECT title FROM posts WHERE slug=? AND type='page'", [rawurldecode($seg[0])]);
    return !empty($t) ? (string)$t : $path;
}

/** Súhrn za posledných $days dní (vrátane dneška) + porovnanie s predchádzajúcim obdobím rovnakej dĺžky. */
function stats_summary(int $days): array {
    $from = date('Y-m-d', strtotime('-' . ($days - 1) . ' days')); $pfrom = date('Y-m-d', strtotime('-' . (2 * $days - 1) . ' days'));
    $by = []; foreach (rows('SELECT day, COUNT(*) v, COUNT(DISTINCT vid) u FROM visits WHERE day>=? GROUP BY day', [$pfrom]) as $r) $by[$r['day']] = [(int)$r['v'], (int)$r['u']];
    $series = []; $v = $u = $pv = $pu = 0;
    for ($i = $days - 1; $i >= 0; $i--) { $d = date('Y-m-d', strtotime("-$i days")); $x = $by[$d] ?? [0, 0]; $series[] = ['day' => $d, 'v' => $x[0], 'u' => $x[1]]; $v += $x[0]; $u += $x[1]; }
    for ($i = 2 * $days - 1; $i >= $days; $i--) { $x = $by[date('Y-m-d', strtotime("-$i days"))] ?? [0, 0]; $pv += $x[0]; $pu += $x[1]; }
    $pages = array_map(fn($r) => ['path' => $r['path'], 'title' => stats_title($r['path']), 'n' => (int)$r['c']], rows('SELECT path, COUNT(*) c FROM visits WHERE day>=? GROUP BY path ORDER BY c DESC LIMIT 8', [$from]));
    $refs = rows('SELECT ref, COUNT(*) c FROM visits WHERE day>=? AND ref IS NOT NULL GROUP BY ref ORDER BY c DESC LIMIT 6', [$from]);
    $today = $series ? end($series) : ['v' => 0, 'u' => 0];
    return compact('series', 'v', 'u', 'pv', 'pu', 'pages', 'refs', 'today');
}

function stats_delta(int $now, int $prev): string {
    if ($prev === 0) return $now > 0 ? '<span class="dl up">nové</span>' : '<span class="dl">–</span>';
    $p = (int)round(($now - $prev) / $prev * 100);
    return '<span class="dl ' . ($p >= 0 ? 'up' : 'dn') . '">' . ($p >= 0 ? '▲ +' : '▼ ') . $p . ' %</span>';
}

function stats_card(): string {
    if (!stats_on()) return can('system') ? '<div class="card" style="margin-bottom:16px"><div class="mono">Návštevnosť</div><p class="mut" style="margin:8px 0 0">Meranie návštev je vypnuté. Zapnete ho v <a href="' . e(url('admin/settings')) . '">Nastaveniach</a>.</p></div>' : '';
    $days = in_array((int)($_GET['r'] ?? 30), [7, 30, 90], true) ? (int)($_GET['r'] ?? 30) : 30;
    $s = stats_summary($days);
    $max = max(1, max(array_column($s['series'], 'v')));
    $chart = function (int $H, bool $labels) use ($s, $days, $max) {
        $W = 720; $bw = $W / $days; $bars = ''; $line = []; $pad = $labels ? 18 : 2; $top = $labels ? 22 : 4;
        foreach ($s['series'] as $i => $x) {
            $h = $x['v'] / $max * ($H - $pad - $top); $hu = $x['u'] / $max * ($H - $pad - $top); $px = $i * $bw;
            $bars .= '<rect x="' . round($px + $bw * .12, 2) . '" y="' . round($H - $pad - $h, 2) . '" width="' . round($bw * .76, 2) . '" height="' . round(max($h, $x['v'] ? 1.5 : 0), 2) . '" rx="2" fill="var(--acc)" opacity=".38"><title>' . e(date('j. n.', strtotime($x['day']))) . ': ' . $x['v'] . ' zobrazení, ' . $x['u'] . ' návštevníkov</title></rect>';
            $line[] = round($px + $bw / 2, 1) . ',' . round($H - $pad - $hu, 1);
        }
        $lab = '';
        if ($labels) foreach ([0, (int)floor(($days - 1) / 2), $days - 1] as $k => $i) $lab .= '<text x="' . ($k === 0 ? 0 : ($k === 1 ? $W / 2 : $W)) . '" y="' . ($H - 3) . '" text-anchor="' . ($k === 0 ? 'start' : ($k === 1 ? 'middle' : 'end')) . '" fill="var(--mut)" font-size="11">' . e(date('j. n.', strtotime($s['series'][$i]['day']))) . '</text>';
        return '<svg viewBox="0 0 ' . $W . ' ' . $H . '" width="100%" height="' . ($labels ? 'auto' : $H) . '" preserveAspectRatio="none" role="img" aria-label="Graf návštevnosti za ' . $days . ' dní" style="display:block"><line x1="0" x2="' . $W . '" y1="' . ($H - $pad) . '" y2="' . ($H - $pad) . '" stroke="var(--line)"/>' . $bars . '<polyline points="' . implode(' ', $line) . '" fill="none" stroke="var(--fg)" stroke-width="' . ($labels ? 1.6 : 1.2) . '" vector-effect="non-scaling-stroke" stroke-linejoin="round" opacity=".85"/>' . $lab . '</svg>';
    };
    $o = '<div class="card statc" id="stats"><div class="row" style="justify-content:space-between;gap:10px"><div class="mono">Návštevnosť</div><div class="row" style="gap:6px">';
    foreach ([7, 30, 90] as $r) $o .= '<a class="btn s' . ($r === $days ? ' p' : '') . '" href="?r=' . $r . '">' . $r . ' dní</a>';
    $o .= '<button type="button" class="btn s" id="statx" aria-expanded="false" aria-controls="statm"><span class="a">Zväčšiť</span><span class="b">Zmenšiť</span></button></div></div>'
        . '<div class="statk"><div><div class="mono">Dnes</div><div class="kv">' . $s['today']['v'] . '</div><div class="mut ks">' . $s['today']['u'] . ' návštevníkov</div></div>'
        . '<div><div class="mono">Zobrazenia · ' . $days . ' d</div><div class="kv">' . number_format($s['v'], 0, ',', ' ') . '</div>' . stats_delta($s['v'], $s['pv']) . '</div>'
        . '<div><div class="mono">Návštevníci · ' . $days . ' d</div><div class="kv">' . number_format($s['u'], 0, ',', ' ') . '</div>' . stats_delta($s['u'], $s['pu']) . '</div>'
        . '<div class="statspark">' . $chart(56, false) . '</div></div>'
        . '<div id="statm" class="statm"><div class="mut" style="font-size:12px;margin:14px 0 6px"><span class="lg a"></span> zobrazenia stránok <span class="lg b"></span> unikátni návštevníci (za deň) · priemer ' . number_format((int)round($s['v'] / $days), 0, ',', ' ') . ' zobrazení za deň</div>' . $chart(190, true)
        . '<div class="grid g2" style="gap:20px;margin-top:16px"><div><div class="mono" style="margin-bottom:6px">Najnavštevovanejšie stránky</div>';
    foreach ($s['pages'] as $p) $o .= '<div class="prow"><span>' . e(mb_strimwidth($p['title'], 0, 48, '…')) . '</span><b>' . $p['n'] . '</b></div>';
    if (!$s['pages']) $o .= '<p class="mut" style="font-size:14px">Zatiaľ žiadne údaje. Návštevy sa začnú počítať po zobrazení verejného webu (nie ako prihlásený používateľ).</p>';
    $o .= '</div><div><div class="mono" style="margin-bottom:6px">Odkiaľ prichádzajú</div>';
    foreach ($s['refs'] as $r) $o .= '<div class="prow"><span>' . e($r['ref']) . '</span><b>' . (int)$r['c'] . '</b></div>';
    if (!$s['refs']) $o .= '<p class="mut" style="font-size:14px">Priame návštevy alebo zdroj zatiaľ nie je známy.</p>';
    return $o . '</div></div></div><script>(function(){var c=document.getElementById("stats"),b=document.getElementById("statx");function s(o){c.classList.toggle("open",o);b.setAttribute("aria-expanded",o?"true":"false")}try{s(localStorage.getItem("orbita-stats")==="1")}catch(e){}b.addEventListener("click",function(){var o=!c.classList.contains("open");s(o);try{localStorage.setItem("orbita-stats",o?"1":"0")}catch(e){}})})();</script></div>';
}
