<?php
declare(strict_types=1);
// Téma Anjelské krídla – skladanie úvodnej stránky z blokov (panel ako v stavačoch stránok).

add_admin_page('vzhlad', 'Úvodná stránka', 'ak_admin_page', ['parent' => 'pages', 'icon' => 'home']);

// Úvodná stránka ako riadok priamo v zozname Stránok (jadro od 1.7.1; staršie ju majú len v menu).
if (function_exists('add_hook')) add_hook('admin_list_rows', function (string $typ): string {
    if ($typ !== 'page') return '';
    $pocet = count(array_filter(ak_blocks(), fn($b) => !empty($b['on'])));
    return '<tr><td><a href="' . e(url('admin/vzhlad')) . '"><b>Úvodná stránka</b></a></td>'
        . '<td class="mut">/</td><td class="mut">téma</td>'
        . '<td class="mut">' . $pocet . ' blokov</td>'
        . '<td><span class="tag ok">skladá sa z blokov</span></td></tr>';
});
add_admin_page('vzhlad-nastavenia', 'Nastavenia témy', 'ak_admin_nastavenia', ['parent' => 'themes', 'icon' => 'settings']);
add_admin_page('vzorove-clanky', 'Vzorové články', 'ak_admin_clanky', ['parent' => 'articles', 'icon' => 'articles']);
add_admin_page('pomoc', 'Potrebujú pomoc', 'ak_admin_pomoc', ['parent' => 'pages', 'icon' => 'heart']);
if (!function_exists('admin_menus'))     // jadro Orbity stránku Menu zatiaľ nemá, doplní ju téma
    add_admin_page('menu', 'Menu', 'ak_admin_menu', ['parent' => 'pages', 'icon' => 'menu']);

/** Nastavenia témy platné pre celý web. */
function ak_options_def(): array {
    return [
        'logo' => ['typ' => 'obrazok', 'label' => 'Logo v hlavičke', 'help' => 'PNG alebo SVG s priehľadným pozadím. Nahrajte ho v Médiách a vyberte zo zoznamu.'],
        'logo_vyska' => ['typ' => 'cislo', 'label' => 'Výška loga (px)', 'def' => '84'],
        'logo_pata' => ['typ' => 'obrazok', 'label' => 'Logo v pätičke', 'help' => 'Prázdne = použije sa logo z hlavičky.'],
        'favicon' => ['typ' => 'obrazok', 'label' => 'Favicon (ikona v záložke prehliadača)', 'help' => 'Štvorcový PNG, SVG alebo ICO, ideálne 512 × 512 px.'],
        'menu_info' => ['typ' => 'info', 'label' => 'Horné menu',
            'help' => 'Položky horného, rozbaľovacieho aj mobilného menu sa upravujú v <b>Obsah → Menu</b>.', 'odkaz' => ak_menu_stranka()],
        'cta_text' => ['typ' => 'text', 'label' => 'Tlačidlo v menu – text', 'def' => 'Podporiť'],
        'cta_odkaz' => ['typ' => 'text', 'label' => 'Tlačidlo v menu – odkaz', 'def' => '#podpora'],
        'pata_text' => ['typ' => 'textarea', 'label' => 'Pätička – text'],
        'pata_odkazy' => ['typ' => 'zoznam', 'label' => 'Pätička – odkazy', 'stlpce' => ['Názov', 'Odkaz']],
        'pata_udaje' => ['typ' => 'textarea', 'label' => 'Pätička – údaje pod čiarou'],
        'pomoc_stranka' => ['typ' => 'text', 'label' => 'Adresa stránky „Potrebujú pomoc"', 'def' => 'potrebuju-pomoc',
            'help' => 'Na stránke s touto adresou sa pod text vypíšu príbehy z Obsah → Potrebujú pomoc.'],
        'pata_registracia' => ['typ' => 'textarea', 'label' => 'Pätička – zápis v registri',
            'def' => ak_registracia_def(),
            'help' => 'Riadok celkom naspodku, pri copyrighte. Prázdne = nezobrazí sa.'],
        'pata_registracia_odkaz' => ['typ' => 'text', 'label' => 'Pätička – odkaz na register',
            'def' => ak_registracia_def('odkaz'), 'help' => 'Prázdne = text bude bez odkazu.'],
    ];
}

/** Nastavenia vzhľadu, ktoré má každý blok (záložka Štýl). */
function ak_style_def(): array {
    return [
        'pozadie' => ['label' => 'Pozadie sekcie', 'moznosti' => ['' => 'Podľa bloku', 'biele' => 'Biele', 'svetle' => 'Svetlé tyrkysové', 'tmave' => 'Tmavé']],
        'odsadenie' => ['label' => 'Výška sekcie', 'moznosti' => ['' => 'Normálna', 'male' => 'Nižšia', 'velke' => 'Vyššia']],
        'zarovnanie' => ['label' => 'Nadpis sekcie', 'moznosti' => ['' => 'Vľavo', 'stred' => 'Na stred']],
    ];
}

function ak_admin_page(): void {
    ak_menu_seed();                 // menu témy sa raz prenesie do CMS, ďalej sa upravuje tam
    $blocks = ak_blocks();
    $types = ak_block_types();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') { ak_admin_post($blocks, $types); return; }

    $bid = (string)($_GET['b'] ?? '');
    $i = $bid !== '' ? ak_find($blocks, $bid) : null;

    // časti panela pre stavidlo (načítava ich prehliadač cez fetch)
    if (isset($_GET['cast'])) {
        header('Content-Type: text/html; charset=utf-8');
        echo match ((string)$_GET['cast']) {
            'blok' => $i !== null ? ak_admin_form($blocks, $i, $types) : '',
            'pridat' => ak_admin_pridat($types),
            default => ak_admin_zoznam($blocks, $types),
        };
        exit;
    }

    $hlava = '<link rel="stylesheet" href="' . e(theme_url('assets/css/admin.css')) . '">';
    $pata = '<script src="' . e(theme_url('assets/js/admin.js')) . '" defer></script>' . ak_media_datalist();

    // bez JavaScriptu ostáva pôvodná úprava bloku na vlastnej stránke
    if ($i !== null && isset($_GET['samostatne'])) {
        admin_layout('Úprava bloku', 'vzhlad', $hlava . ak_admin_edit($blocks, $i, $types) . $pata);
        return;
    }
    admin_layout('Úvodná stránka', 'vzhlad', $hlava . ak_admin_build($blocks, $types, $bid) . $pata);
}

/** Stavidlo úvodnej stránky: vľavo bloky, vpravo živý náhľad webu. */
function ak_admin_build(array $blocks, array $types, string $bid = ''): string {
    $nahlad = url('') . (str_contains(url(''), '?') ? '&' : '?') . 'ak_stavitel=1';
    $o = '<div class="ak-build" id="ak-build" data-zaklad="' . e(url('admin/vzhlad')) . '" data-blok="' . e($bid) . '">'
       . '<aside class="ak-panel">'
       . '<div class="ak-panel__hd"><div><div class="mono">Téma · ' . e(ak_nazov_temy()) . '</div><b>Úvodná stránka</b></div>'
       . '<a class="ak-ib" href="' . e(url('admin/vzhlad-nastavenia')) . '" title="Nastavenia témy">' . ak_icon('nastavenia') . '</a></div>'
       . '<div class="ak-panel__body" id="ak-panel">' . ak_admin_zoznam($blocks, $types) . '</div>'
       . '</aside>'
       . '<div class="ak-stage">'
       . '<div class="ak-stage__bar">'
       . '<div class="ak-zar" role="group" aria-label="Šírka náhľadu">'
       . '<button type="button" class="on" data-sirka="" title="Počítač">Počítač</button>'
       . '<button type="button" data-sirka="820" title="Tablet">Tablet</button>'
       . '<button type="button" data-sirka="390" title="Mobil">Mobil</button></div>'
       . '<div class="row"><span class="ak-stav" id="ak-stav" role="status"></span>'
       . '<button type="button" class="btn s" id="ak-obnovit">Obnoviť náhľad</button>'
       . '<a class="btn s" href="' . e(url('')) . '" target="_blank" rel="noopener">Web ↗</a></div></div>'
       . '<div class="ak-ramec-wrap"><iframe class="ak-ramec" id="ak-ramec" title="Náhľad úvodnej stránky" src="' . e($nahlad) . '"></iframe></div>'
       . '</div></div>'
       . '<noscript><p class="mut" style="margin-top:14px">Stavidlo potrebuje JavaScript. Bloky upravíte aj bez neho — '
       . '<a href="' . e(url('admin/vzhlad?samostatne=1&b=' . ($blocks[0]['id'] ?? ''))) . '">otvorte prvý blok</a>.</p></noscript>';
    return $o;
}

function ak_nazov_temy(): string {
    return function_exists('themes_available') ? (themes_available()[ak_slug()]['name'] ?? 'Anjelské krídla') : 'Anjelské krídla';
}

/** Ponuka typov blokov na pridanie (panel stavidla). */
function ak_admin_pridat(array $types): string {
    $o = '<div class="ak-panel__sec"><div class="ak-panel__nav"><button type="button" class="btn s" data-spat>← Späť</button></div>'
       . '<h3>Pridať blok</h3><p class="mut">Nový blok sa pridá na koniec stránky, potom ho presuniete.</p><div class="ak-add">';
    foreach ($types as $slug => $t)
        $o .= '<form method="post" data-ak>' . csrf_field() . '<input type="hidden" name="akcia" value="pridat"><input type="hidden" name="typ" value="' . e($slug) . '">'
            . '<button><span class="ak-ico">' . ak_icon($t['ikona'] ?? 'dokument') . '</span><span><b>' . e($t['nazov']) . '</b><span>' . e($t['popis']) . '</span></span></button></form>';
    return $o . '</div></div>';
}

/** Spracovanie všetkých akcií panela. Stavidlo volá to isté cez fetch. */
function ak_admin_post(array $blocks, array $types): void {
    $akcia = (string)($_POST['akcia'] ?? '');
    $id = (string)($_POST['id'] ?? '');
    $i = ak_find($blocks, $id);
    $novy = fn(string $t) => ['id' => bin2hex(random_bytes(4)), 'typ' => $t, 'on' => 1, 'styl' => [], 'data' => []];

    if ($akcia === 'pridat' && isset($types[$t = (string)($_POST['typ'] ?? '')])) {
        $b = $novy($t); $blocks[] = $b; ak_save_blocks($blocks);
        ak_hotovo('Blok „' . $types[$t]['nazov'] . '" pridaný.', 'admin/vzhlad?b=' . $b['id'], 'ok', $b['id']);
    }
    if ($akcia === 'poradie') {
        $poradie = array_filter(explode(',', (string)($_POST['poradie'] ?? '')));
        $map = []; foreach ($blocks as $b) $map[$b['id']] = $b;
        $out = []; foreach ($poradie as $pid) if (isset($map[$pid])) { $out[] = $map[$pid]; unset($map[$pid]); }
        foreach ($map as $b) $out[] = $b;
        if ($out) ak_save_blocks($out);
        ak_hotovo('Poradie uložené.', 'admin/vzhlad');
    }
    if ($i !== null) {
        switch ($akcia) {
            case 'zmazat':
                $n = $types[$blocks[$i]['typ']]['nazov'] ?? ''; array_splice($blocks, $i, 1);
                ak_save_blocks($blocks); ak_hotovo('Blok „' . $n . '" zmazaný.', 'admin/vzhlad');
            case 'kopia':
                $k = $blocks[$i]; $k['id'] = bin2hex(random_bytes(4));
                array_splice($blocks, $i + 1, 0, [$k]); ak_save_blocks($blocks);
                ak_hotovo('Blok zduplikovaný.', 'admin/vzhlad?b=' . $k['id'], 'ok', $k['id']);
            case 'skryt':
                $blocks[$i]['on'] = empty($blocks[$i]['on']) ? 1 : 0; ak_save_blocks($blocks);
                ak_hotovo(empty($blocks[$i]['on']) ? 'Blok je skrytý.' : 'Blok je zobrazený.', 'admin/vzhlad');
            case 'hore': case 'dole':
                $j = $akcia === 'hore' ? $i - 1 : $i + 1;
                if (isset($blocks[$j])) { [$blocks[$i], $blocks[$j]] = [$blocks[$j], $blocks[$i]]; ak_save_blocks($blocks); }
                ak_hotovo('Poradie uložené.', 'admin/vzhlad');
            case 'ulozit':
                $data = [];
                foreach ($types[$blocks[$i]['typ']]['polia'] as $k => $f)
                    $data[$k] = $f['typ'] === 'prepinac' ? (empty($_POST['p'][$k]) ? '' : '1') : trim((string)($_POST['p'][$k] ?? ''));
                $styl = [];
                foreach (ak_style_def() as $k => $st) $styl[$k] = (string)($_POST['s'][$k] ?? '');
                $blocks[$i]['data'] = $data; $blocks[$i]['styl'] = $styl;
                ak_save_blocks($blocks);
                ak_hotovo('Blok uložený.', isset($_POST['zostat']) ? 'admin/vzhlad?samostatne=1&b=' . $id : 'admin/vzhlad', 'ok', $id);
        }
    }
    if ($akcia === 'vzorove-clanky') {
        [$n, $p, $sekcia] = ak_vytvor_vzorove_clanky((int)(user()['id'] ?? 1));
        $kde = ['pridana' => ' Na úvodnú stránku som pridal sekciu Naše aktivity, ktorá ich zobrazuje.',
                'upravena' => ' Sekcia Naše aktivity na úvodnej stránke ich už zobrazuje.',
                'bola' => ' Zobrazujú sa v sekcii Naše aktivity na úvodnej stránke.'][$sekcia] ?? '';
        ak_hotovo($n ? "Vytvorených vzorových článkov: $n." . ($p ? " Už existovali: $p." : '') . $kde
                     : 'Vzorové články už v Článkoch sú.' . $kde, 'admin/vzhlad', 'ok');
    }
    if ($akcia === 'stranky-o-nas') {
        [$n, $p] = ak_vytvor_stranky_o_nas((int)(user()['id'] ?? 1));
        $uz = $p ? ' Už existovali a nechal som ich tak: ' . implode(', ', $p) . '.' : '';
        ak_hotovo($n ? "Vytvorených stránok: $n." . $uz : 'Tieto stránky už v Stránkach sú.', 'admin/pages', $n ? 'ok' : 'err');
    }
    if ($akcia === 'menu-do-cms') {
        $n = ak_menu_do_cms(true);
        ak_hotovo("Menu má $n položiek. Ďalej ho upravujte v Menu.", ak_menu_stranka(), 'ok');
    }
    if ($akcia === 'opravit-texty') {
        [$n, $z] = ak_opravit_texty();
        ak_hotovo($n ? "Opravené stránky a články: $n (zmien: $z)." : 'Nenašiel som nič na opravu — texty sú v poriadku.',
            'admin/pages', $n ? 'ok' : 'err');
    }
    if ($akcia === 'obnovit') { set_theme_setting('blocks', ''); cache_purge(); ak_hotovo('Obnovené pôvodné bloky témy.', 'admin/vzhlad'); }
    ak_hotovo('', 'admin/vzhlad');
}

/** Odpoveď na akciu: stavidlu JSON, bežnému formuláru presmerovanie s hláškou. */
function ak_hotovo(string $sprava, string $cesta, string $stav = 'ok', string $blok = ''): void {
    if (($_SERVER['HTTP_X_AK'] ?? '') === '1') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $stav === 'ok', 'sprava' => $sprava, 'blok' => $blok], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($sprava !== '') flash($sprava, $stav);
    redirect($cesta);
}

/** Zoznam blokov v paneli stavidla: presúvanie, skrývanie, kópia, mazanie. */
function ak_admin_zoznam(array $blocks, array $types): string {
    $o = '<div class="ak-panel__sec">'
       . '<form method="post" id="ak-order" data-ak hidden>' . csrf_field() . '<input type="hidden" name="akcia" value="poradie"><input type="hidden" name="poradie" value=""></form>'
       . '<div class="ak-blocks" id="ak-blocks">';
    if (!$blocks) $o .= '<p class="mut">Zatiaľ tu nie je žiadny blok. Pridajte prvý nižšie.</p>';
    foreach ($blocks as $b) {
        $t = $types[$b['typ']] ?? ['nazov' => $b['typ'], 'popis' => 'Neznámy typ bloku — zrejme z inej verzie témy.', 'ikona' => 'dokument'];
        $nahlad = trim((string)($b['data']['nadpis'] ?? '')) ?: trim((string)($b['data']['nadpisik'] ?? '')) ?: $t['popis'];
        $tl = fn(string $a, string $zn, string $titul, string $cls = 'ak-ib') => '<form method="post" data-ak>' . csrf_field()
            . '<input type="hidden" name="akcia" value="' . $a . '"><input type="hidden" name="id" value="' . e($b['id']) . '">'
            . '<button class="' . $cls . '" title="' . e($titul) . '"' . ($a === 'zmazat' ? ' data-potvrd="Naozaj zmazať tento blok?"' : '') . '>' . $zn . '</button></form>';
        $o .= '<div class="ak-block' . (empty($b['on']) ? ' off' : '') . '" draggable="true" data-id="' . e($b['id']) . '">'
            . '<span class="ak-grip" title="Presunúť">⠿</span>'
            . '<button type="button" class="ak-block__open" data-otvor="' . e($b['id']) . '">'
            . '<span class="ak-ico">' . ak_icon($t['ikona'] ?? 'dokument') . '</span>'
            . '<span class="ak-main"><b>' . e($t['nazov']) . '</b><span>' . e(mb_substr($nahlad, 0, 60)) . '</span></span></button>'
            . '<div class="ak-acts">' . $tl('kopia', '⧉', 'Zduplikovať')
            . $tl('skryt', empty($b['on']) ? '○' : '●', empty($b['on']) ? 'Zobraziť' : 'Skryť')
            . $tl('zmazat', '✕', 'Zmazať', 'ak-ib d') . '</div></div>';
    }
    $o .= '</div><button type="button" class="ak-pridat" data-pridat>' . ak_icon('plus') . ' Pridať blok</button>';

    $pocetClankov = (int)val("SELECT COUNT(*) FROM posts WHERE type='article' AND status='published'");
    $stranky = ak_stranky_o_nas();
    $chybaju = 0;
    foreach ($stranky as $st) if (!val('SELECT COUNT(*) FROM posts WHERE slug=?', [$st[1]])) $chybaju++;
    $o .= '<details class="ak-det"><summary>Pripravený obsah</summary>'
        . '<p class="mut">Téma vie vytvoriť vzorové články a podstránky o nadácii. Vytvorí ich ako bežný obsah na úpravu v Článkoch a Stránkach; čo už existuje, nechá tak. '
          . 'Sekcia Naše aktivity na úvodnej stránke berie karty z <b>Článkov</b>.</p>'
        . '<form method="post" data-ak>' . csrf_field() . '<input type="hidden" name="akcia" value="vzorove-clanky">'
        . '<button class="btn s" style="width:100%">Vytvoriť vzorové články (' . $pocetClankov . ' článkov na webe)</button></form>'
        . '<form method="post">' . csrf_field() . '<input type="hidden" name="akcia" value="stranky-o-nas">'
        . '<button class="btn s" style="width:100%;margin-top:8px"' . ($chybaju ? '' : ' disabled') . '>Vytvoriť stránky pod „O nás" (chýba ' . $chybaju . ' z ' . count($stranky) . ')</button></form>'
        . '<form method="post">' . csrf_field() . '<input type="hidden" name="akcia" value="menu-do-cms">'
        . '<button class="btn s" style="width:100%;margin-top:8px" data-potvrd="Prepísať menu položkami z témy?">Naplniť menu podľa témy</button></form>'
        . '<form method="post">' . csrf_field() . '<input type="hidden" name="akcia" value="opravit-texty">'
        . '<button class="btn s" style="width:100%;margin-top:8px" data-potvrd="Opraviť preklepy, čiarky a medzery v textoch stránok?">Opraviť preklepy v textoch</button></form>'
        . '<p class="mut" style="margin:8px 0 0;font-size:12px">Opraví len preklepy, čiarky a medzery v textoch prebratých zo starého webu (napr. „Výročna“ → „Výročná“, dátumy, medzery pred dvojbodkou). Vlastné texty nechá tak.</p>'
        . '</details>'
        . '<details class="ak-det"><summary>Pôvodné bloky</summary>'
        . '<p class="mut">Vráti úvodnú stránku do podoby, v akej téma prišla. Vaše úpravy blokov sa stratia.</p>'
        . '<form method="post" data-ak>' . csrf_field() . '<input type="hidden" name="akcia" value="obnovit">'
        . '<button class="btn s d" style="width:100%" data-potvrd="Naozaj obnoviť pôvodné bloky? Vaše úpravy sa stratia.">Obnoviť pôvodné bloky</button></form></details>'
        . '</div>';
    return $o;
}

/** Adresa stránky s menu: v jadre Orbity, inak tá z témy. */
function ak_menu_stranka(): string { return function_exists('admin_menus') ? 'admin/menus' : 'admin/menu'; }

/** Menu webu: horné menu s podpoložkami a mobilné menu. Dopĺňa jadro, kým stránku Menu nemá. */
function ak_admin_menu(): void {
    $zoznamy = ak_menu_zoznamy();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
        $ktore = (string)($_POST['menu'] ?? 'main');
        if (!isset($zoznamy[$ktore])) redirect('admin/menu');
        $riadky = [];
        foreach ((array)($_POST['label'] ?? []) as $k => $label)
            $riadky[] = ['label' => (string)$label, 'url' => (string)($_POST['url'][$k] ?? ''), 'level' => (int)($_POST['level'][$k] ?? 0)];

        if (isset($_POST['zmazat'])) { unset($riadky[(int)$_POST['zmazat']]); $riadky = array_values($riadky); }
        if (isset($_POST['hore']) && ($i = (int)$_POST['hore']) > 0) [$riadky[$i - 1], $riadky[$i]] = [$riadky[$i], $riadky[$i - 1]];
        if (isset($_POST['dole']) && isset($riadky[($i = (int)$_POST['dole']) + 1])) [$riadky[$i + 1], $riadky[$i]] = [$riadky[$i], $riadky[$i + 1]];
        if (isset($_POST['pridat'])) $riadky[] = ['label' => 'Nová položka', 'url' => '/', 'level' => 0];
        if (isset($_POST['stranky'])) {
            $mam = array_column($riadky, 'url');
            foreach (rows("SELECT title, slug FROM posts WHERE type='page' AND status='published' ORDER BY title") as $p)
                if (!in_array('/' . $p['slug'], $mam, true)) $riadky[] = ['label' => $p['title'], 'url' => '/' . $p['slug'], 'level' => 0];
        }
        if (isset($_POST['z-temy'])) { ak_menu_do_cms(true); flash('Menu naplnené podľa témy.'); redirect('admin/menu'); }

        ak_menu_uloz($ktore, $riadky);
        set_theme_setting('menu_preneseny', '1');
        flash(isset($_POST['ulozit']) ? 'Menu uložené.' : 'Zmena uložená.');
        redirect('admin/menu?m=' . $ktore);
    }

    $akt = (string)($_GET['m'] ?? 'main');
    if (!isset($zoznamy[$akt])) $akt = 'main';
    $riadky = ak_menu_ploche($akt);

    $o = '<div class="top"><div><div class="mono">Obsah</div><h1>Menu</h1>'
       . '<p class="mut" style="margin:6px 0 0;max-width:72ch">Položky menu webu. Podpoložka sa zobrazí v rozbaľovacom menu pod položkou, ktorá je nad ňou. '
       . 'Adresa môže byť stránka (<code>/poslanie</code>), kotva na úvodnej stránke (<code>#kontakt</code>) alebo celý odkaz.</p></div></div>'
       . '<div class="row" style="margin-bottom:16px">';
    foreach ($zoznamy as $k => $l) $o .= '<a class="btn s' . ($akt === $k ? ' p' : '') . '" href="?m=' . e($k) . '">' . e($l) . '</a>';
    $o .= '</div><form method="post" class="card">' . csrf_field() . '<input type="hidden" name="menu" value="' . e($akt) . '">'
        . '<table><tr><th style="width:34%">Názov</th><th>Adresa</th><th style="width:150px">Úroveň</th><th style="width:130px"></th></tr>';
    foreach ($riadky as $i => $r) {
        $o .= '<tr><td><input type="text" name="label[]" value="' . e($r['label']) . '" required></td>'
            . '<td><input type="text" name="url[]" value="' . e($r['url']) . '"></td>'
            . '<td><select name="level[]"><option value="0"' . ($r['level'] ? '' : ' selected') . '>Položka</option>'
            . '<option value="1"' . ($r['level'] ? ' selected' : '') . '>Podpoložka</option></select></td>'
            . '<td style="text-align:right;white-space:nowrap">'
            . '<button class="btn s" name="hore" value="' . $i . '" title="Vyššie"' . ($i === 0 ? ' disabled' : '') . '>↑</button> '
            . '<button class="btn s" name="dole" value="' . $i . '" title="Nižšie"' . ($i === count($riadky) - 1 ? ' disabled' : '') . '>↓</button> '
            . '<button class="btn s d" name="zmazat" value="' . $i . '" title="Zmazať">✕</button></td></tr>';
    }
    if (!$riadky) $o .= '<tr><td colspan="4" class="mut">Menu je zatiaľ prázdne — pridajte položku, naplňte ho zo Stránok alebo podľa témy.</td></tr>';
    $o .= '</table><div class="row" style="margin-top:16px">'
        . '<button class="btn p" name="ulozit" value="1">Uložiť menu</button>'
        . '<button class="btn" name="pridat" value="1">Pridať položku</button>'
        . '<button class="btn" name="stranky" value="1">Doplniť zo Stránok</button>'
        . '<button class="btn" name="z-temy" value="1">Naplniť podľa témy</button></div></form>';

    admin_layout('Menu', 'menu', $o);
}

/** Vzorové články — podstránka pod Článkami. Články sa vytvoria v Článkoch a sekcia na úvodnej stránke ich odtiaľ ťahá. */
function ak_admin_clanky(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
        [$n, $p, $sekcia] = ak_vytvor_vzorove_clanky((int)(user()['id'] ?? 1));
        $kde = ['pridana' => ' Na úvodnú stránku som pridal sekciu Naše aktivity, ktorá ich zobrazuje.',
                'upravena' => ' Sekcia Naše aktivity na úvodnej stránke ich už zobrazuje.',
                'bola' => ' Zobrazujú sa v sekcii Naše aktivity na úvodnej stránke.'][$sekcia] ?? '';
        flash($n ? "Vytvorených vzorových článkov: $n." . ($p ? " Už existovali: $p." : '') . $kde : 'Vzorové články už v Článkoch sú.' . $kde);
        redirect('admin/articles');
    }

    $kat = val("SELECT id FROM categories WHERE slug='aktivity'");
    $mam = (int)val("SELECT COUNT(*) FROM posts WHERE type='article' AND status='published'");
    $vKat = $kat ? (int)val("SELECT COUNT(*) FROM posts WHERE type='article' AND category_id=?", [$kat]) : 0;

    $o = '<div class="top"><div><div class="mono">Obsah</div><h1>Vzorové články</h1>'
       . '<p class="mut" style="margin:6px 0 0;max-width:72ch">Téma vytvorí šesť vzorových článkov v <b>Článkoch</b> — v kategórii Aktivity, každý so štítkom, '
       . 'ktorý sa na karte zobrazí ako príznak. Sekcia <b>Naše aktivity a nezištná pomoc</b> na úvodnej stránke ich ťahá práve odtiaľ, nie zo stránok. '
       . 'Upravujte ich ako bežné články; čo už existuje, nechám tak.</p></div></div>'
       . '<div class="card" style="margin-bottom:16px"><table>'
       . '<tr><td>Publikovaných článkov</td><td><b>' . $mam . '</b></td></tr>'
       . '<tr><td>Z toho v kategórii Aktivity</td><td><b>' . $vKat . '</b></td></tr></table></div>'
       . '<form method="post" class="card">' . csrf_field()
       . '<button class="btn p">Vytvoriť vzorové články</button> '
       . '<a class="btn s" href="' . e(url('admin/articles')) . '">Otvoriť Články</a> '
       . '<a class="btn s" href="' . e(url('admin/vzhlad')) . '">Úvodná stránka</a></form>';

    admin_layout('Vzorové články', 'vzorove-clanky', $o);
}

/** Potrebujú pomoc — zoznam príbehov, ktoré sa vypisujú na stránke webu. */
function ak_admin_pomoc(): void {
    $polia = ak_pomoc_polia();
    $zoznam = ak_pomoc_zoznam();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
        $akcia = (string)($_POST['akcia'] ?? '');
        $id = (string)($_POST['id'] ?? '');
        $i = null;
        foreach ($zoznam as $k => $p) if (($p['id'] ?? '') === $id) { $i = $k; break; }

        if ($akcia === 'pridat') {
            $novy = ['id' => bin2hex(random_bytes(4)), 'on' => '1'];
            $zoznam[] = $novy; ak_pomoc_uloz($zoznam);
            flash('Nový príbeh. Vyplňte meno a text.'); redirect('admin/pomoc?p=' . $novy['id']);
        }
        if ($i !== null && $akcia === 'ulozit') {
            foreach ($polia as $k => $pole)
                $zoznam[$i][$k] = $pole['typ'] === 'prepinac' ? (empty($_POST['p'][$k]) ? '' : '1') : trim((string)($_POST['p'][$k] ?? ''));
            ak_pomoc_uloz($zoznam); flash('Príbeh uložený.'); redirect('admin/pomoc?p=' . $id);
        }
        if ($i !== null && $akcia === 'zmazat') { array_splice($zoznam, $i, 1); ak_pomoc_uloz($zoznam); flash('Príbeh zmazaný.'); redirect('admin/pomoc'); }
        if ($i !== null && $akcia === 'skryt') { $zoznam[$i]['on'] = empty($zoznam[$i]['on']) ? '1' : ''; ak_pomoc_uloz($zoznam); redirect('admin/pomoc'); }
        if ($i !== null && ($akcia === 'hore' || $akcia === 'dole')) {
            $j = $akcia === 'hore' ? $i - 1 : $i + 1;
            if (isset($zoznam[$j])) { [$zoznam[$i], $zoznam[$j]] = [$zoznam[$j], $zoznam[$i]]; ak_pomoc_uloz($zoznam); }
            redirect('admin/pomoc');
        }
        if ($akcia === 'stranka') {
            $slug = ak_pomoc_slug();
            if (!val('SELECT COUNT(*) FROM posts WHERE slug=?', [$slug])) {
                insert('posts', ['type' => 'page', 'title' => 'Potrebujú pomoc', 'slug' => $slug,
                    'excerpt' => 'Príbehy detí a rodín, ktorým pomáhame. Zverejnené sú výhradne so súhlasom žiadateľa o pomoc.',
                    'body' => '<p>Nižšie nájdete rodiny a deti, ktorým práve pomáhame. Informácie, fotografie aj žiadosti o pomoc zverejňujeme '
                        . '<strong>výhradne so súhlasom žiadateľa alebo jeho zákonného zástupcu</strong> a pravidelne ich overujeme a aktualizujeme.</p>',
                    'category_id' => null, 'status' => 'published', 'author_id' => (int)(user()['id'] ?? 1),
                    'published_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
                ak_menu_doplnit_stranku('Potrebujú pomoc', $slug);
                cache_purge(); flash('Stránka „Potrebujú pomoc" vytvorená a doplnená do menu.');
            } else flash('Stránka s touto adresou už existuje.');
            redirect('admin/pomoc');
        }
        redirect('admin/pomoc');
    }

    $vybrany = (string)($_GET['p'] ?? '');
    $stranka = row("SELECT id, title, slug, status FROM posts WHERE slug=? AND type='page'", [ak_pomoc_slug()]);

    $o = '<div class="top"><div><div class="mono">Obsah</div><h1>Potrebujú pomoc</h1>'
       . '<p class="mut" style="margin:6px 0 0;max-width:74ch">Príbehy detí a rodín, ktorým nadácia pomáha. Na webe sa vypisujú ako karty na stránke '
       . ($stranka ? '<a href="' . e(url($stranka['slug'])) . '" target="_blank" rel="noopener">/' . e($stranka['slug']) . ' ↗</a>' : '<code>/' . e(ak_pomoc_slug()) . '</code>')
       . '; po kliknutí na kartu sa otvorí celý text.</p></div></div>';

    if (!$stranka)
        $o .= '<form method="post" class="card" style="margin-bottom:16px">' . csrf_field() . '<input type="hidden" name="akcia" value="stranka">'
            . '<p class="mut" style="margin:0 0 12px">Stránka s týmto zoznamom na webe zatiaľ nie je.</p>'
            . '<button class="btn p">Vytvoriť stránku „Potrebujú pomoc"</button></form>';

    if ($vybrany !== '' && ($p = ak_pomoc_najdi($vybrany))) {
        $o .= '<p style="margin-bottom:12px"><a class="btn s" href="' . e(url('admin/pomoc')) . '">← Späť na zoznam</a></p>'
            . '<form method="post" class="card">' . csrf_field()
            . '<input type="hidden" name="akcia" value="ulozit"><input type="hidden" name="id" value="' . e($vybrany) . '">';
        foreach ($polia as $k => $pole) $o .= ak_field($k, $pole, (string)($p[$k] ?? ''), 'p');
        $o .= ak_media_datalist()
            . '<div class="row" style="margin-top:16px"><button class="btn p">Uložiť príbeh</button>'
            . '</form><form method="post" onsubmit="return confirm(\'Naozaj zmazať tento príbeh?\')">' . csrf_field()
            . '<input type="hidden" name="akcia" value="zmazat"><input type="hidden" name="id" value="' . e($vybrany) . '">'
            . '<button class="btn s d">Zmazať</button></form></div>';
        admin_layout('Potrebujú pomoc', 'pomoc', $o);
        return;
    }

    $o .= '<form method="post" style="margin-bottom:16px">' . csrf_field() . '<input type="hidden" name="akcia" value="pridat">'
        . '<button class="btn p">Pridať príbeh</button></form><div class="card"><table>'
        . '<tr><th style="width:64px"></th><th>Meno</th><th>Miesto</th><th>Stav</th><th style="width:210px"></th></tr>';
    foreach ($zoznam as $i => $p) {
        $foto = trim((string)($p['foto'] ?? ''));
        $skryty = empty($p['on']);
        $o .= '<tr' . ($skryty ? ' style="opacity:.5"' : '') . '><td>'
            . ($foto !== '' ? '<img src="' . e(ak_img($foto)) . '" alt="" style="width:48px;height:48px;object-fit:cover;border-radius:10px">' : '')
            . '</td><td><a href="' . e(url('admin/pomoc?p=' . (string)$p['id'])) . '"><b>' . e(($p['meno'] ?? '') !== '' ? $p['meno'] : 'Bez mena') . '</b></a>'
            . ($skryty ? ' <span class="tag">skrytý</span>' : '') . '</td>'
            . '<td class="mut">' . e((string)($p['miesto'] ?? '')) . '</td>'
            . '<td class="mut">' . e((string)($p['stav'] ?? '')) . '</td>'
            . '<td style="text-align:right;white-space:nowrap">'
            . ak_pomoc_tlacidlo('hore', (string)$p['id'], '↑', $i === 0)
            . ak_pomoc_tlacidlo('dole', (string)$p['id'], '↓', $i === count($zoznam) - 1)
            . ak_pomoc_tlacidlo('skryt', (string)$p['id'], $skryty ? 'Zobraziť' : 'Skryť')
            . '<a class="btn s" href="' . e(url('admin/pomoc?p=' . (string)$p['id'])) . '">Upraviť</a></td></tr>';
    }
    if (!$zoznam) $o .= '<tr><td colspan="5" class="mut">Zatiaľ tu nie je žiadny príbeh. Pridajte prvý tlačidlom vyššie.</td></tr>';
    $o .= '</table></div>';

    admin_layout('Potrebujú pomoc', 'pomoc', $o);
}

/** Malé tlačidlo akcie v zozname príbehov. */
function ak_pomoc_tlacidlo(string $akcia, string $id, string $popis, bool $vypnute = false): string {
    return '<form method="post" style="display:inline">' . csrf_field()
        . '<input type="hidden" name="akcia" value="' . e($akcia) . '"><input type="hidden" name="id" value="' . e($id) . '">'
        . '<button class="btn s"' . ($vypnute ? ' disabled' : '') . '>' . e($popis) . '</button></form> ';
}

/** Nastavenia témy (logo, menu, pätička) — podmenu pod položkou Témy. */
function ak_admin_nastavenia(): void {
    ak_menu_seed();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
        if ((string)($_POST['akcia'] ?? '') === 'obnovit') { set_theme_setting('blocks', ''); cache_purge(); flash('Obnovené pôvodné bloky témy.'); redirect('admin/vzhlad'); }
        foreach (ak_options_def() as $k => $f) {
            if ($f['typ'] === 'info') continue;
            set_theme_setting('opt_' . $k, $f['typ'] === 'prepinac' ? (empty($_POST['o'][$k]) ? '' : '1') : trim((string)($_POST['o'][$k] ?? '')));
        }
        cache_purge(); flash('Nastavenia témy uložené.'); redirect('admin/vzhlad-nastavenia');
    }

    $o = '<div class="top"><div><div class="mono">Téma · ' . e(function_exists('themes_available') ? (themes_available()[ak_slug()]['name'] ?? 'Anjelské krídla') : 'Anjelské krídla') . '</div><h1>Nastavenia témy</h1>'
        . '<p class="mut" style="margin:6px 0 0;max-width:72ch">Platí pre celý web: logo v hlavičke, položky menu, tlačidlo v menu a pätička. Obsah úvodnej stránky sa skladá v <a href="' . e(url('admin/vzhlad')) . '">Stránky → Úvodná stránka</a>.</p></div>'
        . '<a class="btn" href="' . e(url('')) . '" target="_blank" rel="noopener">Zobraziť web ↗</a></div><div class="ak-wrap">';

    $o .= '<form method="post" class="card"><h3 style="margin-bottom:14px">Hlavička, menu a pätička</h3>' . csrf_field() . '<div class="ak-styl">';
    foreach (ak_options_def() as $k => $f) $o .= '<div>' . ak_field($k, $f, ak_opt($k), 'o') . '</div>';
    $o .= '</div><button class="btn p">Uložiť nastavenia</button></form>';

    $o .= '<form method="post" class="card">' . csrf_field() . '<input type="hidden" name="akcia" value="obnovit">'
        . '<h3 style="margin-bottom:6px">Pôvodné bloky</h3><p class="mut" style="margin:0 0 14px">Vráti úvodnú stránku do podoby, v akej téma prišla. Vaše úpravy blokov sa stratia.</p>'
        . '<button class="btn d" onclick="return confirm(\'Naozaj obnoviť pôvodné bloky? Vaše úpravy sa stratia.\')">Obnoviť pôvodné bloky</button></form></div>';

    admin_layout('Nastavenia témy', 'vzhlad-nastavenia',
        '<link rel="stylesheet" href="' . e(theme_url('assets/css/admin.css')) . '">' . $o
        . '<script src="' . e(theme_url('assets/js/admin.js')) . '" defer></script>' . ak_media_datalist());
}

/** Úprava jedného bloku v paneli stavidla – záložky Obsah a Štýl. */
function ak_admin_form(array $blocks, int $i, array $types): string {
    $b = $blocks[$i];
    $t = $types[$b['typ']] ?? null;
    if (!$t) return '<div class="ak-panel__sec"><p class="mut">Neznámy typ bloku.</p></div>';

    $o = '<div class="ak-panel__sec" data-upravuje="' . e($b['id']) . '">'
       . '<div class="ak-panel__nav"><button type="button" class="btn s" data-spat>← Bloky</button>'
       . '<span class="mono">Blok ' . ($i + 1) . ' z ' . count($blocks) . '</span></div>'
       . '<h3>' . e($t['nazov']) . '</h3><p class="mut">' . e($t['popis']) . '</p>'
       . '<form method="post" data-ak data-ulozit>' . csrf_field()
       . '<input type="hidden" name="akcia" value="ulozit"><input type="hidden" name="id" value="' . e($b['id']) . '"><input type="hidden" name="zostat" value="1">'
       . '<div class="ak-tabs"><button type="button" data-tab="obsah" class="on">Obsah</button><button type="button" data-tab="styl">Štýl</button></div>'
       . '<div class="ak-pane" data-pane="obsah">';
    foreach ($t['polia'] as $k => $f) $o .= ak_field($k, $f, (string)($b['data'][$k] ?? ''));
    $o .= '</div><div class="ak-pane" data-pane="styl" hidden><div class="ak-styl">';
    foreach (ak_style_def() as $k => $st) {
        $cur = (string)($b['styl'][$k] ?? '');
        $o .= '<div class="f"><label>' . e($st['label']) . '</label><div class="ak-seg">';
        foreach ($st['moznosti'] as $v => $popis)
            $o .= '<label><input type="radio" name="s[' . e($k) . ']" value="' . e($v) . '"' . ($cur === $v ? ' checked' : '') . '>' . e($popis) . '</label>';
        $o .= '</div></div>';
    }
    $o .= '</div></div><div class="ak-ulozit"><button class="btn p" style="width:100%">Uložiť blok</button></div></form></div>';
    return $o;
}

/** Úprava bloku na samostatnej stránke – záloha pre prehliadač bez JavaScriptu. */
function ak_admin_edit(array $blocks, int $i, array $types): string {
    return '<div class="top"><div><h1>Úprava bloku</h1></div>'
        . '<a class="btn" href="' . e(url('admin/vzhlad')) . '">← Späť na stavidlo</a></div>'
        . '<div class="ak-wrap"><div class="card" style="max-width:900px">' . ak_admin_form($blocks, $i, $types) . '</div></div>';
}

function ak_find(array $blocks, string $id): ?int {
    foreach ($blocks as $i => $b) if (($b['id'] ?? '') === $id) return $i;
    return null;
}

/** Jedno pole formulára podľa definície poľa. */
function ak_field(string $k, array $f, string $val, string $ns = 'p'): string {
    $id = $ns . '_' . $k; $name = $ns . '[' . $k . ']';
    $label = '<label for="' . e($id) . '">' . e($f['label']) . '</label>';
    $hint = !empty($f['help']) ? '<div class="ak-help">' . $f['help'] . '</div>' : '';
    $v = e($val !== '' ? $val : (string)($f['def'] ?? ''));

    switch ($f['typ']) {
        case 'info':
            return '<div class="f">' . $label . '<div class="ak-help" style="margin-top:0">' . ($f['help'] ?? '')
                . (!empty($f['odkaz']) ? ' <a href="' . e(url($f['odkaz'])) . '">Otvoriť →</a>' : '') . '</div></div>';
        case 'textarea': case 'html':
            return '<div class="f">' . $label . '<textarea id="' . e($id) . '" name="' . e($name) . '" rows="4">' . $v . '</textarea>' . $hint . '</div>';
        case 'zoznam':
            $cols = $f['stlpce'] ?? ['Hodnota'];
            $popis = '<div class="ak-help">Položky: ' . e(implode(' · ', $cols)) . '. Bez JavaScriptu sa zoznam upravuje ako text, jedna položka na riadok, stĺpce oddelené zvislou čiarou.</div>';
            return '<div class="f">' . $label . $popis
                . '<div class="ak-rep" data-repeater data-cols=\'' . e(json_encode($cols, JSON_UNESCAPED_UNICODE)) . '\'></div>'
                . '<textarea id="' . e($id) . '" name="' . e($name) . '" rows="4">' . $v . '</textarea>'
                . '<button type="button" class="btn s" data-add style="margin-top:8px">+ Pridať položku</button>' . $hint . '</div>';
        case 'cislo':
            return '<div class="f">' . $label . '<input id="' . e($id) . '" type="number" name="' . e($name) . '" value="' . $v . '">' . $hint . '</div>';
        case 'prepinac':
            return '<div class="f"><label style="text-transform:none;letter-spacing:0;font:14px Inter,sans-serif;color:var(--txt)"><input type="checkbox" name="' . e($name) . '" value="1"'
                . ($val === '1' || ($val === '' && ($f['def'] ?? '') === '1') ? ' checked' : '') . '> ' . e($f['label']) . '</label>' . $hint . '</div>';
        case 'stranka':
            $moznosti = '<option value="">— vyberte stránku —</option>';
            foreach (rows("SELECT id, title, status FROM posts WHERE type='page' ORDER BY title") as $st)
                $moznosti .= '<option value="' . (int)$st['id'] . '"' . ((string)$st['id'] === $val ? ' selected' : '') . '>' . e($st['title']) . ($st['status'] !== 'published' ? ' (nepublikovaná)' : '') . '</option>';
            $odkaz = $val !== '' ? ' <a class="btn s" href="' . e(url('admin/pages/' . (int)$val)) . '">Upraviť stránku →</a>' : '';
            return '<div class="f">' . $label . '<select id="' . e($id) . '" name="' . e($name) . '">' . $moznosti . '</select>'
                . ($hint ?: '') . ($odkaz !== '' ? '<div style="margin-top:8px">' . $odkaz . '</div>' : '') . '</div>';
        case 'obrazok':
            return '<div class="f">' . $label . '<div class="ak-foto" data-foto>'
                . '<span class="ak-foto__nahlad" data-foto-nahlad>'
                . ($val !== '' ? '<img src="' . e(ak_img($val)) . '" alt="">' : '<span class="ak-foto__prazdny">bez fotky</span>')
                . '</span><span class="ak-foto__akcie">'
                . '<button type="button" class="btn p" data-foto-vybrat>' . ($val !== '' ? 'Zmeniť fotku' : 'Vybrať fotku') . '</button>'
                . '<button type="button" class="btn s" data-foto-zmazat' . ($val === '' ? ' hidden' : '') . '>Odstrániť</button>'
                . '<input id="' . e($id) . '" type="text" name="' . e($name) . '" value="' . $v . '" data-foto-hodnota placeholder="alebo vložte adresu obrázka">'
                . '</span></div>'
                . ($hint ?: '<div class="ak-help">Tlačidlom otvoríte fotky z Médií. Do poľa sa dá vložiť aj celá adresa obrázka.</div>') . '</div>';
        default:
            return '<div class="f">' . $label . '<input id="' . e($id) . '" type="text" name="' . e($name) . '" value="' . $v . '">' . $hint . '</div>';
    }
}

/** Okno s fotkami z Médií a z témy, ktoré sa otvára pri poliach s obrázkom. */
function ak_media_datalist(): string {
    $dlazdica = function (string $hodnota, string $nazov): string {
        return '<button type="button" class="ak-md__kus" data-md-kus data-hodnota="' . e($hodnota) . '" data-hladat="' . e(mb_strtolower($nazov)) . '">'
            . '<img src="' . e(ak_img($hodnota)) . '" alt="" loading="lazy"><span>' . e($nazov) . '</span></button>';
    };

    $media = '';
    foreach (rows("SELECT filename, original, mime FROM media ORDER BY id DESC LIMIT 300") as $m) {
        if (!str_starts_with((string)$m['mime'], 'image/')) continue;
        $media .= $dlazdica((string)$m['filename'], (string)($m['original'] ?: $m['filename']));
    }
    $temy = '';
    foreach (glob(theme_dir() . '/assets/img/*.{jpg,jpeg,png,webp,svg,gif}', GLOB_BRACE) ?: [] as $f)
        $temy .= $dlazdica('theme:' . basename($f), basename($f));

    $o = '<div class="ak-md" data-md hidden><div class="ak-md__pozadie" data-md-zavri></div>'
       . '<div class="ak-md__panel" role="dialog" aria-modal="true" aria-label="Výber fotky">'
       . '<div class="ak-md__hlava"><b>Vyberte fotku</b>'
       . '<input type="search" placeholder="Hľadať podľa názvu" data-md-hladanie>'
       . '<a class="btn s" href="' . e(url('admin/media')) . '" target="_blank" rel="noopener">Nahrať do Médií ↗</a>'
       . '<button type="button" class="btn s" data-md-zavri>Zavrieť</button></div>';

    if ($media === '' && $temy === '')
        $o .= '<p class="ak-md__prazdne">V Médiách zatiaľ nie je žiadny obrázok. Nahrajte ho v sekcii Médiá a vráťte sa sem.</p>';
    if ($media !== '') $o .= '<p class="ak-md__skupina">Z Médií</p><div class="ak-md__mriezka">' . $media . '</div>';
    if ($temy !== '') $o .= '<p class="ak-md__skupina">Obrázky témy</p><div class="ak-md__mriezka">' . $temy . '</div>';
    $o .= '<p class="ak-md__prazdne" data-md-nic hidden>Nič sa nenašlo.</p>';

    return $o . '</div></div>' . ak_media_styl();
}

/** Vzhľad výberu fotky a okna s fotkami. */
function ak_media_styl(): string {
    return '<style>
.ak-foto{display:flex;gap:14px;align-items:flex-start;margin-top:6px}
.ak-foto__nahlad{flex:0 0 108px;height:108px;border-radius:14px;overflow:hidden;background:rgba(255,255,255,.04);border:1px solid var(--line,rgba(255,255,255,.12));display:grid;place-items:center}
.ak-foto__nahlad img{width:100%;height:100%;object-fit:cover}
.ak-foto__prazdny{font-size:12px;opacity:.5}
.ak-foto__akcie{flex:1;display:flex;flex-wrap:wrap;gap:8px;align-items:center}
.ak-foto__akcie input{flex:1 1 220px;min-width:180px}
.ak-md{position:fixed;inset:0;z-index:300;display:grid;place-items:center;padding:24px}
.ak-md[hidden]{display:none}
.ak-md__pozadie{position:absolute;inset:0;background:rgba(0,0,0,.6)}
.ak-md__panel{position:relative;width:min(960px,100%);max-height:84vh;overflow:auto;background:var(--pan,#0f1518);border:1px solid var(--line,rgba(255,255,255,.12));border-radius:18px;padding:18px 20px 22px}
.ak-md__hlava{display:flex;gap:10px;align-items:center;flex-wrap:wrap;position:sticky;top:-18px;background:inherit;padding:4px 0 12px;margin:-4px 0 6px;z-index:2}
.ak-md__hlava b{font-size:16px;margin-right:auto}
.ak-md__hlava input{width:min(260px,46vw)}
.ak-md__skupina{margin:14px 0 8px;font-size:12px;letter-spacing:.08em;text-transform:uppercase;opacity:.55}
.ak-md__mriezka{display:grid;grid-template-columns:repeat(auto-fill,minmax(136px,1fr));gap:12px}
.ak-md__kus{display:flex;flex-direction:column;gap:6px;padding:0;border:1px solid var(--line,rgba(255,255,255,.12));border-radius:12px;overflow:hidden;background:rgba(255,255,255,.03);cursor:pointer;text-align:left}
.ak-md__kus:hover{border-color:#28afc3;transform:translateY(-2px)}
.ak-md__kus img{width:100%;aspect-ratio:1;object-fit:cover;display:block}
.ak-md__kus span{padding:0 8px 8px;font-size:11px;opacity:.7;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.ak-md__kus[hidden]{display:none}
.ak-md__prazdne{opacity:.6;font-size:14px;padding:18px 2px}
</style>' . ak_media_skript();
}

/** Správanie výberu fotky: otvorenie okna, hľadanie, dosadenie do poľa. */
function ak_media_skript(): string {
    return '<script>
(function () {
	if (window.akFotoHotovo) return;
	window.akFotoHotovo = true;
	var okno = document.querySelector("[data-md]"), pole = null;
	function nahlad(obal, hodnota) {
		var n = obal.querySelector("[data-foto-nahlad]"), zmazat = obal.querySelector("[data-foto-zmazat]"),
		    vybrat = obal.querySelector("[data-foto-vybrat]"), adresa = hodnota;
		if (adresa.indexOf("theme:") === 0) adresa = ' . json_encode(theme_url('assets/img/')) . ' + adresa.slice(6);
		else if (adresa && !/^(https?:)?\/\//.test(adresa) && adresa.indexOf("data:") !== 0) adresa = ' . json_encode(url('uploads/')) . ' + adresa.replace(/^\//, "");
		n.innerHTML = hodnota ? "<img alt=\"\">" : "<span class=\"ak-foto__prazdny\">bez fotky</span>";
		if (hodnota) n.firstChild.src = adresa;
		if (zmazat) zmazat.hidden = !hodnota;
		if (vybrat) vybrat.textContent = hodnota ? "Zmeniť fotku" : "Vybrať fotku";
	}
	function zavri() { if (okno) okno.hidden = true; pole = null; }
	document.addEventListener("click", function (e) {
		var vybrat = e.target.closest("[data-foto-vybrat]");
		if (vybrat && okno) { pole = vybrat.closest("[data-foto]"); okno.hidden = false; var h = okno.querySelector("[data-md-hladanie]"); if (h) h.focus(); return; }
		var zmazat = e.target.closest("[data-foto-zmazat]");
		if (zmazat) {
			var o = zmazat.closest("[data-foto]"), vst = o.querySelector("[data-foto-hodnota]");
			vst.value = ""; nahlad(o, "");
			vst.dispatchEvent(new Event("input", { bubbles: true }));
			vst.dispatchEvent(new Event("change", { bubbles: true }));
			return;
		}
		var kus = e.target.closest("[data-md-kus]");
		if (kus && pole) {
			var v = kus.getAttribute("data-hodnota"), vstup = pole.querySelector("[data-foto-hodnota]");
			vstup.value = v; nahlad(pole, v);
			vstup.dispatchEvent(new Event("input", { bubbles: true }));
			vstup.dispatchEvent(new Event("change", { bubbles: true }));
			zavri(); return;
		}
		if (e.target.closest("[data-md-zavri]")) zavri();
	});
	document.addEventListener("input", function (e) {
		if (e.target.matches("[data-foto-hodnota]")) { var o = e.target.closest("[data-foto]"); nahlad(o, e.target.value.trim()); return; }
		if (e.target.matches("[data-md-hladanie]") && okno) {
			var q = e.target.value.trim().toLowerCase(), vidno = 0;
			okno.querySelectorAll("[data-md-kus]").forEach(function (k) {
				var sedi = q === "" || (k.getAttribute("data-hladat") || "").indexOf(q) !== -1;
				k.hidden = !sedi; if (sedi) vidno++;
			});
			var nic = okno.querySelector("[data-md-nic]"); if (nic) nic.hidden = vidno !== 0;
		}
	});
	document.addEventListener("keydown", function (e) { if (e.key === "Escape") zavri(); });
})();
</script>';
}
