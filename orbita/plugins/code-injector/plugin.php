<?php
declare(strict_types=1);
// Code Injector pre Orbitu: vlastné úryvky kódu na verejnom webe. Spravuje ich len rola s právom „system“ (správca).

const CI_LOCATIONS = ['head' => 'Hlavička (&lt;head&gt;)', 'body_start' => 'Začiatok &lt;body&gt;', 'body_end' => 'Koniec stránky (pred &lt;/body&gt;)'];
const CI_SCOPES = ['all' => 'Celý web', 'home' => 'Len úvodná stránka', 'articles' => 'Len články', 'pages' => 'Len stránky', 'paths' => 'Len vybrané adresy'];
const CI_TEMPLATES = [
    'ga4' => ['Google Analytics 4', 'head', "<script async src=\"https://www.googletagmanager.com/gtag/js?id=G-XXXXXXXXXX\"></script>\n<script>\nwindow.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}\ngtag('js',new Date());gtag('config','G-XXXXXXXXXX');\n</script>"],
    'gtm' => ['Google Tag Manager', 'head', "<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s);j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','GTM-XXXXXXX');</script>"],
    'meta' => ['Meta Pixel', 'head', "<script>\n!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');\nfbq('init','0000000000');fbq('track','PageView');\n</script>"],
    'css' => ['Vlastné CSS', 'head', "<style>\n/* sem napíšte CSS */\n</style>"],
    'js' => ['Vlastný skript', 'body_end', "<script>\n// sem napíšte JavaScript\n</script>"],
];

function ci_all(): array { $d = json_decode(setting('injector', '[]'), true); return is_array($d) ? array_values(array_filter($d, 'is_array')) : []; }
function ci_save(array $l): void { set_setting('injector', json_encode(array_values($l), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); cache_purge(); }

function ci_matches(array $s, string $path): bool {
    $cur = $GLOBALS['orbita_current'] ?? null;
    switch ($s['scope'] ?? 'all') {
        case 'home': return $path === '';
        case 'articles': return $cur && ($cur['type'] ?? '') === 'article';
        case 'pages': return $cur && ($cur['type'] ?? '') === 'page';
        case 'paths':
            foreach (preg_split('/\R/', (string)($s['paths'] ?? '')) ?: [] as $p) {
                if (trim($p) === '') continue;
                $p = trim($p, " \t/");
                if (str_ends_with($p, '*') ? str_starts_with($path, rtrim($p, '*')) : $p === $path) return true;
            }
            return false;
    }
    return true;
}
function ci_output(string $loc): string {
    if (!empty($GLOBALS['orbita_ci_off'])) return '';
    $path = (string)($GLOBALS['orbita_path'] ?? '');
    $admin = !empty($_SESSION['uid']);
    $o = '';
    foreach (ci_all() as $s) {
        if (empty($s['enabled']) || ($s['location'] ?? '') !== $loc || ($admin && !empty($s['skip_admin']))) continue;
        if (!ci_matches($s, $path)) continue;
        $o .= "\n<!-- ci:" . preg_replace('/[^a-zA-Z0-9 _.\-áäčďéíĺľňóôŕšťúýžÁÄČĎÉÍĹĽŇÓÔŔŠŤÚÝŽ]/u', '', (string)$s['name']) . " -->\n" . $s['code'] . "\n";
    }
    return $o;
}
foreach (['head', 'body_start', 'body_end'] as $loc) add_hook($loc, fn() => ci_output($loc));

/** Domény z kódu (src/href s https), ktoré treba povoliť v CSP, aby sa skript spustil. */
function ci_hosts_from(string $code): array {
    preg_match_all('~(?:src|href)\s*=\s*["\']?https://([a-z0-9.-]+\.[a-z]{2,})~i', $code, $m);
    $h = array_map('strtolower', $m[1] ?? []);
    foreach ($h as $x) {
        if (str_ends_with($x, 'googletagmanager.com')) array_push($h, '*.google-analytics.com', '*.analytics.google.com', '*.googletagmanager.com', 'www.google.com');
        if (str_ends_with($x, 'facebook.net')) array_push($h, '*.facebook.com', '*.facebook.net');
    }
    return array_values(array_unique($h));
}

add_admin_page('injector', 'Code Injector', function () {
    $list = ci_all();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $do = (string)($_POST['do'] ?? ''); $id = (string)($_POST['id'] ?? '');
        if ($do === 'csp') {
            $hosts = []; foreach (preg_split('/[\s,]+/', trim((string)($_POST['csp_hosts'] ?? ''))) ?: [] as $h) if ($h !== '') $hosts[] = $h;
            $ok = array_filter($hosts, fn($h) => preg_match('~^(https://)?(\*\.)?[a-z0-9-]+(\.[a-z0-9-]+)*\.[a-z]{2,}(:\d{1,5})?$~i', $h));
            set_setting('csp_hosts', implode(' ', $ok)); cache_purge();
            flash('Povolené domény uložené.' . (count($ok) < count($hosts) ? ' Neplatné záznamy som vynechal.' : ''));
        } elseif ($do === 'toggle' || $do === 'delete') {
            foreach ($list as $i => $s) if ($s['id'] === $id) { if ($do === 'delete') unset($list[$i]); else $list[$i]['enabled'] = empty($s['enabled']); }
            ci_save($list); flash($do === 'delete' ? 'Úryvok odstránený.' : 'Zmenené.');
        } elseif ($do === 'save') {
            $code = str_replace("\r\n", "\n", (string)($_POST['code'] ?? '')); $err = null;
            if (trim($code) === '') $err = 'Kód je prázdny.';
            elseif (strlen($code) > 100000) $err = 'Kód je väčší než 100 kB.';
            elseif (preg_match('/<\?(php|=)?/i', $code)) $err = 'PHP kód nie je povolený, vkladá sa len HTML, CSS a JavaScript.';
            elseif (preg_match_all('/<script\b/i', $code) !== preg_match_all('/<\/script\s*>/i', $code)) $err = 'Počet značiek <script> a </script> nesedí.';
            elseif (preg_match_all('/<style\b/i', $code) !== preg_match_all('/<\/style\s*>/i', $code)) $err = 'Počet značiek <style> a </style> nesedí.';
            if ($err) { flash($err, 'err'); redirect('admin/injector' . ($id !== '' ? '?edit=' . rawurlencode($id) : '?new=1')); }
            $item = ['id' => $id !== '' ? $id : bin2hex(random_bytes(5)), 'name' => mb_substr(trim((string)($_POST['name'] ?? '')) ?: 'Bez názvu', 0, 80),
                'location' => array_key_exists($_POST['location'] ?? '', CI_LOCATIONS) ? $_POST['location'] : 'head', 'scope' => array_key_exists($_POST['scope'] ?? '', CI_SCOPES) ? $_POST['scope'] : 'all',
                'paths' => mb_substr((string)($_POST['paths'] ?? ''), 0, 2000), 'code' => $code, 'enabled' => !empty($_POST['enabled']), 'skip_admin' => !empty($_POST['skip_admin'])];
            $found = false; foreach ($list as $i => $s) if ($s['id'] === $item['id']) { $list[$i] = $item; $found = true; }
            if (!$found) $list[] = $item;
            ci_save($list);
            $have = preg_split('/\s+/', trim(setting('csp_hosts', ''))) ?: []; $need = array_diff(ci_hosts_from($code), array_map(fn($h) => preg_replace('~^https://~', '', $h), $have));
            if ($need) set_setting('csp_hosts', trim(implode(' ', array_merge(array_filter($have), $need))));
            flash('Úryvok uložený.' . ($need ? ' Do povolených domén som pridal: ' . implode(', ', $need) . '.' : ''));
        }
        redirect('admin/injector');
    }
    $edit = null;
    if (isset($_GET['edit'])) foreach ($list as $s) if ($s['id'] === $_GET['edit']) $edit = $s;
    if ($edit || isset($_GET['new'])) {
        $s = $edit ?? ['id' => '', 'name' => '', 'location' => $_GET['loc'] ?? 'head', 'scope' => 'all', 'paths' => '', 'code' => '', 'enabled' => true, 'skip_admin' => true];
        if (!$edit && isset($_GET['tpl'], CI_TEMPLATES[$_GET['tpl']])) { [$s['name'], $s['location'], $s['code']] = CI_TEMPLATES[$_GET['tpl']]; }
        $sel = fn(array $opts, string $cur) => implode('', array_map(fn($k, $v) => '<option value="' . e($k) . '"' . ($k === $cur ? ' selected' : '') . '>' . $v . '</option>', array_keys($opts), $opts));
        $o = '<div class="top"><div><div class="mono">Systém · plugin</div><h1>' . ($edit ? 'Upraviť úryvok' : 'Nový úryvok') . '</h1></div><a class="btn" href="' . e(url('admin/injector')) . '">← Späť</a></div>';
        if (!$edit) { $o .= '<p class="mut">Šablóny: '; foreach (CI_TEMPLATES as $k => $t) $o .= '<a class="btn s" style="margin:0 6px 6px 0" href="' . e(url('admin/injector?new=1&tpl=' . $k)) . '">' . e($t[0]) . '</a>'; $o .= '</p>'; }
        $o .= '<form class="card" method="post">' . csrf_field() . '<input type="hidden" name="do" value="save"><input type="hidden" name="id" value="' . e($s['id']) . '">'
            . '<div class="f"><label for="ci-n">Názov</label><input id="ci-n" name="name" value="' . e($s['name']) . '" maxlength="80" required></div>'
            . '<div class="row"><div class="f" style="flex:1"><label for="ci-l">Kam vložiť</label><select id="ci-l" name="location">' . $sel(CI_LOCATIONS, $s['location']) . '</select></div>'
            . '<div class="f" style="flex:1"><label for="ci-s">Kde sa zobrazí</label><select id="ci-s" name="scope">' . $sel(CI_SCOPES, $s['scope']) . '</select></div></div>'
            . '<div class="f"><label for="ci-p">Adresy (jedna na riadok, na konci môže byť <code>*</code>; úvodná stránka je <code>/</code>)</label><textarea id="ci-p" name="paths" rows="3" placeholder="clanok/moj-clanok&#10;kategoria/*">' . e($s['paths']) . '</textarea></div>'
            . '<div class="f"><label for="ci-c">Kód (HTML, CSS alebo JavaScript v značkách)</label><textarea id="ci-c" name="code" rows="14" spellcheck="false" style="font-family:ui-monospace,monospace;font-size:13px" required>' . e($s['code']) . '</textarea></div>'
            . '<label class="row" style="gap:8px"><input type="checkbox" name="enabled" value="1"' . (!empty($s['enabled']) ? ' checked' : '') . '> Zapnuté</label>'
            . '<label class="row" style="gap:8px;margin-top:6px"><input type="checkbox" name="skip_admin" value="1"' . (!empty($s['skip_admin']) ? ' checked' : '') . '> Nevkladať prihlásenému používateľovi (aby ste si nepočítali vlastné návštevy)</label>'
            . '<p class="wr" style="font-size:13px">Kód sa na verejnom webe vloží bez úprav. Vkladajte len kód od dôveryhodných služieb. Externé domény zo značiek <code>src</code> pridám do povolených domén automaticky.</p>'
            . '<button class="btn p">Uložiť</button></form>';
        admin_layout('Code Injector', 'injector', $o); return;
    }
    $o = '<div class="top"><div><div class="mono">Systém · plugin</div><h1>Code Injector</h1><p class="mut">Vlastný kód na verejnom webe: analytika, pixely, CSS, skripty.</p></div><a class="btn p" href="' . e(url('admin/injector?new=1')) . '">+ Nový úryvok</a></div>';
    if (!$list) $o .= '<div class="card"><p class="mut">Zatiaľ žiadny úryvok. Začnite šablónou: ' . implode(' ', array_map(fn($k, $t) => '<a class="btn s" href="' . e(url('admin/injector?new=1&tpl=' . $k)) . '">' . e($t[0]) . '</a>', array_keys(CI_TEMPLATES), CI_TEMPLATES)) . '</p></div>';
    else {
        $o .= '<div class="card" style="padding:0"><table><tr><th>Názov</th><th>Kam</th><th>Kde</th><th>Stav</th><th></th></tr>';
        foreach ($list as $s) {
            $o .= '<tr><td><a href="' . e(url('admin/injector?edit=' . $s['id'])) . '">' . e($s['name']) . '</a></td><td class="mono">' . strip_tags(CI_LOCATIONS[$s['location']] ?? '') . '</td><td>' . e(strip_tags(CI_SCOPES[$s['scope']] ?? '')) . '</td><td>' . (!empty($s['enabled']) ? '<span class="ok">● zapnuté</span>' : '<span class="mut">vypnuté</span>') . '</td>'
                . '<td><form method="post" class="row" style="gap:6px;justify-content:flex-end">' . csrf_field() . '<input type="hidden" name="id" value="' . e($s['id']) . '"><button class="btn s" name="do" value="toggle">' . (!empty($s['enabled']) ? 'Vypnúť' : 'Zapnúť') . '</button><button class="btn s d" name="do" value="delete" onclick="return confirm(\'Odstrániť úryvok?\')">Odstrániť</button></form></td></tr>';
        }
        $o .= '</table></div>';
    }
    $o .= '<form class="card" method="post" style="margin-top:20px">' . csrf_field() . '<input type="hidden" name="do" value="csp"><h3 style="margin-bottom:8px">Povolené externé domény (CSP)</h3><p class="mut" style="font-size:14px">Prehliadač spustí skripty a spojenia len z týchto domén. Zadajte jednu na riadok, napr. <code>www.googletagmanager.com</code> alebo <code>*.google-analytics.com</code>. Platí len pre verejný web, administrácia ostáva uzamknutá.</p>'
        . '<textarea name="csp_hosts" rows="4" spellcheck="false" style="font-family:ui-monospace,monospace" aria-label="Povolené domény">' . e(implode("\n", array_map(fn($h) => preg_replace('~^https://~', '', $h), csp_hosts()))) . '</textarea><p><button class="btn s">Uložiť domény</button></p></form>';
    admin_layout('Code Injector', 'injector', $o);
});
