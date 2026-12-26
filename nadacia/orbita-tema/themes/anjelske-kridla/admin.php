<?php
declare(strict_types=1);
// Téma Anjelské krídla – skladanie úvodnej stránky z blokov (panel ako v stavačoch stránok).

add_admin_page('vzhlad', 'Úvodná stránka', 'ak_admin_page', ['parent' => 'pages', 'icon' => 'home']);
add_admin_page('vzhlad-nastavenia', 'Nastavenia témy', 'ak_admin_nastavenia', ['parent' => 'themes', 'icon' => 'settings']);

/** Nastavenia témy platné pre celý web. */
function ak_options_def(): array {
    return [
        'logo' => ['typ' => 'obrazok', 'label' => 'Logo v hlavičke', 'help' => 'PNG alebo SVG s priehľadným pozadím. Nahrajte ho v Médiách a vyberte zo zoznamu.'],
        'logo_vyska' => ['typ' => 'cislo', 'label' => 'Výška loga (px)', 'def' => '84'],
        'logo_pata' => ['typ' => 'obrazok', 'label' => 'Logo v pätičke', 'help' => 'Prázdne = použije sa logo z hlavičky.'],
        'favicon' => ['typ' => 'obrazok', 'label' => 'Favicon (ikona v záložke prehliadača)', 'help' => 'Štvorcový PNG, SVG alebo ICO, ideálne 512 × 512 px.'],
        'menu' => ['typ' => 'zoznam', 'label' => 'Položky menu', 'stlpce' => ['Názov', 'Odkaz']],
        'cta_text' => ['typ' => 'text', 'label' => 'Tlačidlo v menu – text', 'def' => 'Podporiť'],
        'cta_odkaz' => ['typ' => 'text', 'label' => 'Tlačidlo v menu – odkaz', 'def' => '#podpora'],
        'pata_text' => ['typ' => 'textarea', 'label' => 'Pätička – text'],
        'pata_odkazy' => ['typ' => 'zoznam', 'label' => 'Pätička – odkazy', 'stlpce' => ['Názov', 'Odkaz']],
        'pata_udaje' => ['typ' => 'textarea', 'label' => 'Pätička – údaje pod čiarou'],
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
    $blocks = ak_blocks();
    $types = ak_block_types();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') { ak_admin_post($blocks, $types); return; }

    $hlava = '<link rel="stylesheet" href="' . e(theme_url('assets/css/admin.css')) . '">';
    $pata = '<script src="' . e(theme_url('assets/js/admin.js')) . '" defer></script>' . ak_media_datalist();

    if (($bid = (string)($_GET['b'] ?? '')) !== '' && ($i = ak_find($blocks, $bid)) !== null) {
        admin_layout('Úprava bloku', 'vzhlad', $hlava . ak_admin_edit($blocks, $i, $types) . $pata);
        return;
    }
    admin_layout('Vzhľad webu', 'vzhlad', $hlava . ak_admin_list($blocks, $types) . $pata);
}

/** Spracovanie všetkých akcií panela. */
function ak_admin_post(array $blocks, array $types): void {
    $akcia = (string)($_POST['akcia'] ?? '');
    $id = (string)($_POST['id'] ?? '');
    $i = ak_find($blocks, $id);
    $novy = fn(string $t) => ['id' => bin2hex(random_bytes(4)), 'typ' => $t, 'on' => 1, 'styl' => [], 'data' => []];

    if ($akcia === 'pridat' && isset($types[$t = (string)($_POST['typ'] ?? '')])) {
        $b = $novy($t); $blocks[] = $b; ak_save_blocks($blocks);
        flash('Blok „' . $types[$t]['nazov'] . '“ pridaný.');
        redirect('admin/vzhlad?b=' . $b['id']);
    }
    if ($akcia === 'poradie') {
        $poradie = array_filter(explode(',', (string)($_POST['poradie'] ?? '')));
        $map = []; foreach ($blocks as $b) $map[$b['id']] = $b;
        $out = []; foreach ($poradie as $pid) if (isset($map[$pid])) { $out[] = $map[$pid]; unset($map[$pid]); }
        foreach ($map as $b) $out[] = $b;
        if ($out) { ak_save_blocks($out); flash('Poradie blokov uložené.'); }
        redirect('admin/vzhlad');
    }
    if ($i !== null) {
        switch ($akcia) {
            case 'zmazat':
                $n = $types[$blocks[$i]['typ']]['nazov'] ?? ''; array_splice($blocks, $i, 1);
                ak_save_blocks($blocks); flash('Blok „' . $n . '“ zmazaný.'); redirect('admin/vzhlad');
            case 'kopia':
                $k = $blocks[$i]; $k['id'] = bin2hex(random_bytes(4));
                array_splice($blocks, $i + 1, 0, [$k]); ak_save_blocks($blocks);
                flash('Blok zduplikovaný.'); redirect('admin/vzhlad?b=' . $k['id']);
            case 'skryt':
                $blocks[$i]['on'] = empty($blocks[$i]['on']) ? 1 : 0; ak_save_blocks($blocks);
                flash(empty($blocks[$i]['on']) ? 'Blok je skrytý.' : 'Blok je zobrazený.'); redirect('admin/vzhlad');
            case 'hore': case 'dole':
                $j = $akcia === 'hore' ? $i - 1 : $i + 1;
                if (isset($blocks[$j])) { [$blocks[$i], $blocks[$j]] = [$blocks[$j], $blocks[$i]]; ak_save_blocks($blocks); }
                redirect('admin/vzhlad');
            case 'ulozit':
                $data = [];
                foreach ($types[$blocks[$i]['typ']]['polia'] as $k => $f)
                    $data[$k] = $f['typ'] === 'prepinac' ? (empty($_POST['p'][$k]) ? '' : '1') : trim((string)($_POST['p'][$k] ?? ''));
                $styl = [];
                foreach (ak_style_def() as $k => $s) $styl[$k] = (string)($_POST['s'][$k] ?? '');
                $blocks[$i]['data'] = $data; $blocks[$i]['styl'] = $styl;
                ak_save_blocks($blocks); flash('Blok uložený.');
                redirect(isset($_POST['zostat']) ? 'admin/vzhlad?b=' . $id : 'admin/vzhlad');
        }
    }
    if ($akcia === 'vzorove-clanky') {
        [$n, $p] = ak_vytvor_vzorove_clanky((int)(user()['id'] ?? 1));
        flash($n ? "Vytvorených vzorových článkov: $n." . ($p ? " Už existovali: $p." : '') : 'Vzorové články už v Článkoch sú.', $n ? 'ok' : 'err');
        redirect('admin/vzhlad');
    }
    if ($akcia === 'stranky-o-nas') {
        [$n, $p] = ak_vytvor_stranky_o_nas((int)(user()['id'] ?? 1));
        flash($n ? "Vytvorených stránok: $n." . ($p ? " Už existovali: $p." : '') : 'Tieto stránky už v Stránkach sú.', $n ? 'ok' : 'err');
        redirect('admin/pages');
    }
    if ($akcia === 'obnovit') { set_theme_setting('blocks', ''); cache_purge(); flash('Obnovené pôvodné bloky témy.'); redirect('admin/vzhlad'); }
    redirect('admin/vzhlad');
}

/** Zoznam blokov s presúvaním, duplikovaním a skrývaním. */
function ak_admin_list(array $blocks, array $types): string {
    $o = '<div class="top"><div><div class="mono">Téma · ' . e(function_exists('themes_available') ? (themes_available()[ak_slug()]['name'] ?? 'Anjelské krídla') : 'Anjelské krídla') . '</div><h1>Úvodná stránka</h1>'
        . '<p class="mut" style="margin:6px 0 0;max-width:72ch">Úvodnú stránku neskladá redakčný systém, ale téma — preto nie je medzi Stránkami a upravuje sa tu. Chytením za bodky bloky presuniete, ikonami upravíte, zduplikujete, skryjete alebo zmažete. Text písaný v Stránkach sem vložíte blokom <b>Obsah zo Stránok</b>.</p></div>'
        . '<a class="btn" href="' . e(url('')) . '" target="_blank" rel="noopener">Zobraziť web ↗</a></div><div class="ak-wrap">';

    $o .= '<form method="post" id="ak-order" style="display:none">' . csrf_field() . '<input type="hidden" name="akcia" value="poradie"><input type="hidden" name="poradie" value=""></form>';
    $o .= '<div class="ak-blocks" id="ak-blocks">';
    if (!$blocks) $o .= '<div class="card mut">Zatiaľ tu nie je žiadny blok. Pridajte prvý nižšie.</div>';
    foreach ($blocks as $n => $b) {
        $t = $types[$b['typ']] ?? ['nazov' => $b['typ'], 'popis' => 'Neznámy typ bloku — zrejme z inej verzie témy.', 'ikona' => 'dokument'];
        $nahlad = trim((string)($b['data']['nadpis'] ?? '')) ?: trim((string)($b['data']['nadpisik'] ?? '')) ?: $t['popis'];
        $tl = fn(string $a, string $zn, string $titul, string $cls = 'ak-ib') => '<form method="post">' . csrf_field()
            . '<input type="hidden" name="akcia" value="' . $a . '"><input type="hidden" name="id" value="' . e($b['id']) . '">'
            . '<button class="' . $cls . '" title="' . e($titul) . '"' . ($a === 'zmazat' ? ' onclick="return confirm(\'Naozaj zmazať tento blok?\')"' : '') . '>' . $zn . '</button></form>';
        $o .= '<div class="ak-block' . (empty($b['on']) ? ' off' : '') . '" draggable="true" data-id="' . e($b['id']) . '">'
            . '<div style="display:flex;align-items:center;gap:10px"><span class="ak-grip" title="Presunúť">⠿</span>'
            . '<span class="ak-ico">' . ak_icon($t['ikona'] ?? 'dokument') . '</span></div>'
            . '<div class="ak-main"><b>' . e($t['nazov']) . '</b><span>' . e(mb_substr($nahlad, 0, 90)) . '</span></div>'
            . '<div class="ak-acts"><a class="btn s" href="' . e(url('admin/vzhlad?b=' . $b['id'])) . '">Upraviť</a>'
            . ($n > 0 ? $tl('hore', '↑', 'Posunúť vyššie') : '') . ($n < count($blocks) - 1 ? $tl('dole', '↓', 'Posunúť nižšie') : '')
            . $tl('kopia', '⧉', 'Zduplikovať') . $tl('skryt', empty($b['on']) ? '○' : '●', empty($b['on']) ? 'Zobraziť' : 'Skryť')
            . $tl('zmazat', '✕', 'Zmazať', 'ak-ib d') . '</div></div>';
    }
    $o .= '</div>';

    $o .= '<div class="card"><h3 style="margin-bottom:4px">Pridať blok</h3><p class="mut" style="margin:0 0 14px">Nový blok sa pridá na koniec stránky, potom ho môžete presunúť.</p><div class="ak-add">';
    foreach ($types as $slug => $t)
        $o .= '<form method="post">' . csrf_field() . '<input type="hidden" name="akcia" value="pridat"><input type="hidden" name="typ" value="' . e($slug) . '">'
            . '<button><span class="ak-ico">' . ak_icon($t['ikona'] ?? 'dokument') . '</span><span><b>' . e($t['nazov']) . '</b><span>' . e($t['popis']) . '</span></span></button></form>';
    $o .= '</div></div>';

    $pocetClankov = (int)val("SELECT COUNT(*) FROM posts WHERE type='article' AND status='published'");
    $stranky = ak_stranky_o_nas();
    $chybaju = 0;
    foreach ($stranky as $st) if (!val('SELECT COUNT(*) FROM posts WHERE slug=?', [$st[1]])) $chybaju++;

    $o .= '<div class="card"><h3 style="margin-bottom:6px">Pripravený obsah</h3>'
        . '<p class="mut" style="margin:0 0 16px;max-width:72ch">Téma vie vytvoriť vzorové články a podstránky o nadácii. Vytvorí ich ako bežný obsah, takže ich potom upravíte v Článkoch a Stránkach. Čo už existuje, nechá tak — nič neprepisuje.</p>'
        . '<div class="ak-styl">'
        . '<div><form method="post">' . csrf_field() . '<input type="hidden" name="akcia" value="vzorove-clanky">'
        . '<b>Vzorové články pre sekciu Aktivity</b><p class="mut" style="margin:4px 0 12px;font-size:14px">Šesť článkov, ktoré sa hneď zobrazia v bloku „Aktivity z článkov". Publikovaných článkov teraz: ' . $pocetClankov . '.</p>'
        . '<button class="btn s p">Vytvoriť vzorové články</button></form></div>'
        . '<div><form method="post">' . csrf_field() . '<input type="hidden" name="akcia" value="stranky-o-nas">'
        . '<b>Stránky pod „O nás"</b><p class="mut" style="margin:4px 0 12px;font-size:14px">' . e(implode(', ', array_column($stranky, 0))) . '. Chýbajú: ' . $chybaju . ' z ' . count($stranky) . '.</p>'
        . '<button class="btn s p"' . ($chybaju ? '' : ' disabled') . '>Vytvoriť stránky</button></form></div>'
        . '</div></div>';

    $o .= '<p class="mut" style="margin-top:22px">Logo, menu a pätička sa nastavujú v <a href="' . e(url('admin/vzhlad-nastavenia')) . '">Témy → Nastavenia témy</a>.</p></div>';
    return $o;
}

/** Nastavenia témy (logo, menu, pätička) — podmenu pod položkou Témy. */
function ak_admin_nastavenia(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        check_csrf();
        if ((string)($_POST['akcia'] ?? '') === 'obnovit') { set_theme_setting('blocks', ''); cache_purge(); flash('Obnovené pôvodné bloky témy.'); redirect('admin/vzhlad'); }
        foreach (ak_options_def() as $k => $f)
            set_theme_setting('opt_' . $k, $f['typ'] === 'prepinac' ? (empty($_POST['o'][$k]) ? '' : '1') : trim((string)($_POST['o'][$k] ?? '')));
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

/** Úprava jedného bloku – záložky Obsah a Štýl. */
function ak_admin_edit(array $blocks, int $i, array $types): string {
    $b = $blocks[$i];
    $t = $types[$b['typ']] ?? null;
    if (!$t) { flash('Neznámy typ bloku.', 'err'); redirect('admin/vzhlad'); }

    $o = '<div class="top"><div><div class="mono">Blok ' . ($i + 1) . ' z ' . count($blocks) . '</div><h1>' . e($t['nazov']) . '</h1>'
        . '<p class="mut" style="margin:6px 0 0;max-width:62ch">' . e($t['popis']) . '</p></div>'
        . '<div class="row"><a class="btn" href="' . e(url('admin/vzhlad')) . '">← Späť na bloky</a><a class="btn" href="' . e(url('')) . '" target="_blank" rel="noopener">Zobraziť web ↗</a></div></div>'
        . '<form method="post" class="card" style="max-width:900px">' . csrf_field()
        . '<input type="hidden" name="akcia" value="ulozit"><input type="hidden" name="id" value="' . e($b['id']) . '">'
        . '<div class="ak-tabs"><button type="button" data-tab="obsah" class="on">Obsah</button><button type="button" data-tab="styl">Štýl</button></div>'
        . '<div class="ak-pane" data-pane="obsah">';
    foreach ($t['polia'] as $k => $f) $o .= ak_field($k, $f, (string)($b['data'][$k] ?? ''));
    $o .= '</div><div class="ak-pane" data-pane="styl" hidden><div class="ak-styl">';
    foreach (ak_style_def() as $k => $s) {
        $cur = (string)($b['styl'][$k] ?? '');
        $o .= '<div class="f"><label>' . e($s['label']) . '</label><div class="ak-seg">';
        foreach ($s['moznosti'] as $v => $popis)
            $o .= '<label><input type="radio" name="s[' . e($k) . ']" value="' . e($v) . '"' . ($cur === $v ? ' checked' : '') . '>' . e($popis) . '</label>';
        $o .= '</div></div>';
    }
    $o .= '</div></div><div class="row" style="margin-top:8px"><button class="btn p">Uložiť a späť</button><button class="btn" name="zostat" value="1">Uložiť a pokračovať</button></div></form>';
    return $o;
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
            $nahlad = $val !== '' ? '<img src="' . e(ak_img($val)) . '" alt="" style="max-height:54px;border-radius:8px;margin-top:8px">' : '';
            return '<div class="f">' . $label . '<input id="' . e($id) . '" type="text" name="' . e($name) . '" value="' . $v . '" list="ak-media" placeholder="súbor z Médií alebo celá adresa">'
                . ($hint ?: '<div class="ak-help">Vyberte súbor z Médií, vložte celú adresu alebo obrázok témy v tvare <code>theme:nazov.svg</code>.</div>') . $nahlad . '</div>';
        default:
            return '<div class="f">' . $label . '<input id="' . e($id) . '" type="text" name="' . e($name) . '" value="' . $v . '">' . $hint . '</div>';
    }
}

/** Ponuka súborov z Médií a z témy pre polia s obrázkom. */
function ak_media_datalist(): string {
    $o = '<datalist id="ak-media">';
    foreach (rows('SELECT filename FROM media ORDER BY id DESC LIMIT 200') as $m) $o .= '<option value="' . e($m['filename']) . '">';
    foreach (glob(theme_dir() . '/assets/img/*') ?: [] as $f) $o .= '<option value="theme:' . e(basename($f)) . '">';
    return $o . '</datalist>';
}
