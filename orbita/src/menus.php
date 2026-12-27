<?php
declare(strict_types=1);
// Menu webu: horné, pätička, mobilné. Uložené ako JSON v nastavení `menus`.
const MENU_LOCS = ['header' => 'Horné menu', 'footer' => 'Pätička', 'mobile' => 'Mobilné menu', 'tabbar' => 'Spodné menu (mobil)'];
const MENU_TAB_MAX = 5;
const MENU_ICONS = [
    'home' => ['Domov', '<path d="M3 11l9-8 9 8M5 10v10h5v-6h4v6h5V10"/>'], 'grid' => ['Kategórie', '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>'],
    'file' => ['Stránka', '<path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5"/>'], 'doc' => ['Články', '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>'],
    'search' => ['Hľadať', '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>'], 'user' => ['Účet', '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>'],
    'mail' => ['E-mail', '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>'], 'phone' => ['Telefón', '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2A16 16 0 013 6a2 2 0 012-2z"/>'],
    'heart' => ['Obľúbené', '<path d="M12 21s-8-5-8-11a4.5 4.5 0 018-2.5A4.5 4.5 0 0120 10c0 6-8 11-8 11z"/>'], 'info' => ['Info', '<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7.5v.5"/>'],
    'cart' => ['Košík', '<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M3 4h3l2.5 11h10L21 7H7"/>'], 'map' => ['Mapa', '<path d="M12 21s-7-6-7-11a7 7 0 0114 0c0 5-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>'],
    'star' => ['Hviezda', '<path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9z"/>'], 'bell' => ['Upozornenia', '<path d="M6 16V11a6 6 0 0112 0v5l2 2H4zM10 20a2 2 0 004 0"/>'],
    'link' => ['Odkaz', '<path d="M10 14a4 4 0 005.7 0l3-3a4 4 0 00-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 00-5.7 0l-3 3a4 4 0 005.7 5.7l1-1"/>'],
];
function menu_icon(string $k, int $s = 22): string { $d = MENU_ICONS[$k][1] ?? MENU_ICONS['link'][1]; return '<svg viewBox="0 0 24 24" width="' . $s . '" height="' . $s . '" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>'; }

function menu_all(): array { $d = json_decode(setting('menus', ''), true); return is_array($d) ? $d : []; }
function menu_raw(string $loc): array { $a = menu_all()[$loc] ?? []; return is_array($a) ? $a : []; }

/** Doplní chýbajúce https:// alebo úvodné lomítko, aby sa ručne zadaný odkaz nestratil. */
function menu_norm_url(string $u): string {
    $u = trim($u); if (!preg_match('~^(mailto:|tel:)~i', $u)) $u = str_replace(' ', '%20', $u);
    if ($u === '' || preg_match('~^(https?://|mailto:|tel:|/|#)~i', $u)) return $u;
    if (preg_match('~^(www\.)?[a-z0-9-]+(\.[a-z0-9-]+)*\.[a-z]{2,}(:\d+)?([/?#].*)?$~i', $u)) return 'https://' . $u;
    if (preg_match('~^[A-Za-z0-9_./-]+$~', $u)) return '/' . ltrim($u, '/');
    return $u;
}

/** Overí a vyčistí položky z formulára. */
function menu_clean(array $in): array {
    $out = [];
    foreach (array_slice($in, 0, 60) as $i) {
        if (!is_array($i)) continue;
        $t = (string)($i['t'] ?? ''); $k = (string)($i['k'] ?? ''); $l = mb_substr(trim(strip_tags((string)($i['l'] ?? ''))), 0, 80); $u = trim((string)($i['u'] ?? ''));
        if ($t === 'custom') $u = menu_norm_url($u);
        $d = $out && (int)($i['d'] ?? 0) === 1 ? 1 : 0;
        if ($t === 'page' && val("SELECT COUNT(*) FROM posts WHERE type='page' AND slug=?", [$k])) {}
        elseif ($t === 'article' && val("SELECT COUNT(*) FROM posts WHERE type='article' AND slug=?", [$k])) {}
        elseif ($t === 'category' && val('SELECT COUNT(*) FROM categories WHERE slug=?', [$k])) {}
        elseif ($t === 'anchor' && $k === 'home:' && preg_match('~^[A-Za-z][A-Za-z0-9_-]{0,59}$~', $u)) {}
        elseif ($t === 'anchor' && preg_match('~^(page|article):([^:]+)$~', $k, $km) && val('SELECT COUNT(*) FROM posts WHERE type=? AND slug=?', [$km[1], $km[2]]) && preg_match('~^[A-Za-z][A-Za-z0-9_-]{0,59}$~', $u)) {}
        elseif ($t === 'home') { $k = ''; }
        elseif ($t === 'group' && $l !== '') { $k = ''; }
        elseif ($t === 'custom' && preg_match('~^(https?://[^\s"<>]+|mailto:[^\s"<>]+|tel:[+0-9 ()-]+|/[^\s"<>]*|#[^\s"<>]*)$~i', $u)) { $k = ''; }
        else continue;
        if ($t === 'custom' && $l === '') $l = $u;
        $ic = isset(MENU_ICONS[(string)($i['i'] ?? '')]) ? (string)$i['i'] : '';
        $out[] = ['t' => $t, 'k' => $k, 'l' => $l, 'u' => in_array($t, ['custom', 'anchor'], true) ? $u : '', 'n' => $t === 'group' ? 0 : (!empty($i['n']) ? 1 : 0), 'd' => $d, 'i' => $ic, 'c' => $t === 'group' || !empty($i['c']) ? 1 : 0];
    }
    return $out;
}

/** Položky menu s vyriešenými adresami; nepublikované a zmazané cieľe sa preskočia. */
function menu_items(string $loc): array {
    $res = [];
    foreach (menu_raw($loc) as $i) {
        $u = ''; $l = (string)$i['l'];
        switch ($i['t']) {
            case 'home': $u = url(''); $l = $l ?: 'Domov'; break;
            case 'custom': $u = (string)$i['u']; if (isset($u[0]) && $u[0] === '#') $u = url('') . $u; break; // #kotva v menu = kotva na úvodnej stránke
            case 'group': $u = ''; break;
            case 'anchor':
                if ($i['k'] === 'home:') { $u = url('') . '#' . $i['u']; $l = $l ?: $i['u']; break; }
                [$pt, $ps] = explode(':', $i['k'], 2); $p = row('SELECT slug FROM posts WHERE type=? AND slug=? AND ' . published_where(), [$pt, $ps]); if (!$p) continue 2;
                $u = post_url(['type' => $pt, 'slug' => $p['slug']]) . '#' . $i['u']; $l = $l ?: $i['u']; break;
            case 'page': case 'article':
                $p = row("SELECT title, slug FROM posts WHERE type=? AND slug=? AND " . published_where(), [$i['t'], $i['k']]);
                if (!$p) continue 2; $u = post_url(['type' => $i['t'], 'slug' => $p['slug']]); $l = $l ?: $p['title']; break;
            case 'category':
                $c = row('SELECT name, slug FROM categories WHERE slug=?', [$i['k']]); if (!$c) continue 2; $u = url('kategoria/' . $c['slug']); $l = $l ?: $c['name']; break;
            default: continue 2;
        }
        $def = ['home' => 'home', 'page' => 'file', 'article' => 'doc', 'category' => 'grid', 'custom' => 'link', 'anchor' => 'link'][$i['t']] ?? 'link';
        $res[] = ['label' => $l, 'url' => $u, 'new' => !empty($i['n']), 'depth' => (int)$i['d'], 'type' => $i['t'], 'key' => $i['k'], 'icon' => ($i['i'] ?? '') ?: $def, 'nolink' => !empty($i['c'])];
    }
    return $res;
}

function menu_is_cur(string $u, string $cur): bool { if ($u === '' || preg_match('~^([a-z]+:|#)~i', $u)) return false; return rtrim((string)parse_url($u, PHP_URL_PATH), '/') === rtrim($cur, '/'); }

/** HTML zoznam <ul> (jedna úroveň podpoložiek). */
function menu_html(string $loc, string $cls = 'mnav'): string {
    $it = menu_items($loc); if (!$it) return '';
    $cur = '/' . trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
    $a = function (array $x, bool $kids = false) use ($cur) {
        if ($x['type'] === 'group' || ($x['nolink'] && $kids)) return '<button type="button" class="nl" aria-haspopup="true" aria-expanded="false">' . e($x['label']) . '</button>';
        $act = menu_is_cur($x['url'], $cur) ? ' aria-current="page"' : ''; return '<a href="' . e($x['url']) . '"' . $act . ($x['new'] ? ' target="_blank" rel="noopener"' : '') . '>' . e($x['label']) . '</a>'; };
    $o = '<ul class="' . e($cls) . '">'; $n = count($it);
    for ($i = 0; $i < $n; $i++) {
        if ($it[$i]['depth'] === 1) continue;
        $kids = []; for ($j = $i + 1; $j < $n && $it[$j]['depth'] === 1; $j++) $kids[] = $it[$j];
        $o .= '<li' . ($kids ? ' class="has-sub"' : '') . '>' . $a($it[$i], (bool)$kids);
        if ($kids) { $o .= '<ul class="sub">'; foreach ($kids as $k) $o .= '<li>' . $a($k) . '</li>'; $o .= '</ul>'; }
        $o .= '</li>';
    }
    return $o . '</ul>';
}

/** Spodná lišta pre mobil (ako v aplikáciách): ikona + text, max. 5 položiek. */
function menu_tabbar_html(): string {
    $it = array_slice(array_values(array_filter(menu_items('tabbar'), fn($x) => $x['depth'] === 0 && $x['type'] !== 'group')), 0, MENU_TAB_MAX); if (!$it) return '';
    $cur = rtrim('/' . trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/'), '/');
    $o = '<nav class="tabbar" aria-label="Spodné menu">';
    foreach ($it as $x) { $act = menu_is_cur($x['url'], $cur) ? ' aria-current="page"' : ''; $o .= '<a href="' . e($x['url']) . '"' . $act . ($x['new'] ? ' target="_blank" rel="noopener"' : '') . '>' . menu_icon($x['icon']) . '<span>' . e(mb_strimwidth($x['label'], 0, 14, '…')) . '</span></a>'; }
    return $o . '</nav>';
}

function admin_menus(bool $post): void {
    $loc = isset(MENU_LOCS[$_GET['loc'] ?? '']) ? $_GET['loc'] : 'header';
    if ($post) {
        $loc = isset(MENU_LOCS[$_POST['loc'] ?? '']) ? $_POST['loc'] : 'header';
        $in = json_decode((string)($_POST['items'] ?? '[]'), true) ?: []; $all = menu_all(); $all[$loc] = menu_clean($in); $lost = count($in) - count($all[$loc]); if ($loc === 'tabbar') $all[$loc] = array_slice(array_values(array_filter($all[$loc], fn($x) => $x['d'] === 0 && $x['t'] !== 'group')), 0, MENU_TAB_MAX);
        set_setting('menus', json_encode($all, JSON_UNESCAPED_UNICODE)); cache_purge(); if ($lost > 0) flash(MENU_LOCS[$loc] . ' uložené, ale ' . $lost . ' ' . ($lost === 1 ? 'položku' : 'položiek') . ' sa nepodarilo uložiť (neplatná adresa alebo zmazaná stránka). Skontrolujte odkazy.', 'err'); else flash(MENU_LOCS[$loc] . ' uložené.'); redirect('admin/menus?loc=' . $loc);
    }
    $pages = rows("SELECT title, slug FROM posts WHERE type='page' AND " . published_where() . ' ORDER BY title LIMIT 300');
    $arts = rows("SELECT title, slug FROM posts WHERE type='article' AND " . published_where() . ' ORDER BY published_at DESC LIMIT 200');
    $cats = rows('SELECT name, slug FROM categories ORDER BY name');
    $fpb = front_page_slug() !== '' ? (string)val("SELECT body FROM posts WHERE type='page' AND slug=?", [front_page_slug()]) : ''; preg_match_all('~<(?:a|h[2-4])\\b[^>]*\\bid="([A-Za-z][A-Za-z0-9_-]*)"~', $fpb, $fm);
    $anch = [['k' => 'home:', 't' => 'Úvodná stránka', 'a' => array_values(array_unique($fm[1]))]]; foreach (array_merge(array_map(fn($x) => $x + ['ty' => 'page'], $pages), array_map(fn($x) => $x + ['ty' => 'article'], $arts)) as $x) { $b = (string)val('SELECT body FROM posts WHERE type=? AND slug=?', [$x['ty'], $x['slug']]); preg_match_all('~<(?:a|h[2-4])\b[^>]*\bid="([A-Za-z][A-Za-z0-9_-]*)"~', $b, $mm); $anch[] = ['k' => $x['ty'] . ':' . $x['slug'], 't' => ($x['ty'] === 'page' ? 'Stránka: ' : 'Článok: ') . $x['title'], 'a' => array_values(array_unique($mm[1]))]; }
    $cfg = ['anch' => $anch, 'items' => menu_raw($loc), 'pages' => $pages, 'arts' => $arts, 'cats' => $cats, 'loc' => $loc, 'icons' => array_map(fn($x) => ['n' => $x[0], 'd' => $x[1]], MENU_ICONS), 'max' => $loc === 'tabbar' ? MENU_TAB_MAX : 0];
    $o = '<div class="top"><div><div class="mono">Obsah</div><h1>Menu</h1></div></div><div class="row" style="margin-bottom:16px">';
    foreach (MENU_LOCS as $k => $l) $o .= '<a class="btn s' . ($k === $loc ? ' p' : '') . '" href="?loc=' . $k . '">' . e($l) . ' <span class="mut" style="font-size:11px">' . count(menu_raw($k)) . '</span></a>';
    $o .= '</div>' . ($loc === 'mobile' ? '<p class="mut" style="margin:-4px 0 14px">Ak je mobilné menu prázdne, na mobile sa použije horné menu.</p>' : ($loc === 'tabbar' ? '<p class="mut" style="margin:-4px 0 14px">Pevná lišta dole na mobile ako v aplikáciách: ikona a krátky text, najviac ' . MENU_TAB_MAX . ' položiek. Prázdna lišta sa nezobrazí.</p>' : '')) . '<form method="post" id="mform">' . csrf_field() . '<input type="hidden" name="loc" value="' . e($loc) . '"><input type="hidden" name="items" id="mitems">'
        . '<div class="mgrid"><div class="card"><div class="row" style="justify-content:space-between;margin-bottom:12px"><h3>' . e(MENU_LOCS[$loc]) . '</h3><button class="btn p">Uložiť menu</button></div><div id="mlist"></div><p class="mut" id="mempty" style="display:none">Menu je prázdne. Pridajte položky vpravo.</p>'
        . ($loc === 'header' ? '<button type="button" class="btn s" id="mfill" style="margin-top:12px">Vyplniť zo stránok</button>' : '') . '<div class="savebar"><button class="btn p">Uložiť menu</button></div></div>'
        . '<div class="card"><h3 style="margin-bottom:12px">Pridať do menu</h3>'
        . '<details class="mg" open><summary>Domov</summary><button type="button" class="btn s" id="madd-home">Pridať Domov</button></details>'
        . '<details class="mg"><summary>Stránky (' . count($pages) . ')</summary><div class="mpl" id="mp-page"></div><button type="button" class="btn s" data-add="page">Pridať vybrané</button></details>'
        . '<details class="mg"><summary>Kategórie (' . count($cats) . ')</summary><div class="mpl" id="mp-category"></div><button type="button" class="btn s" data-add="category">Pridať vybrané</button></details>'
        . '<details class="mg"><summary>Články (' . count($arts) . ')</summary><div class="mpl" id="mp-article"></div><button type="button" class="btn s" data-add="article">Pridať vybrané</button></details>'
        . '<details class="mg"><summary>Kotva na stránke</summary><p class="mut" style="font-size:13px;margin:0 0 8px">Odkaz na miesto v texte (napr. Cenník). Kotvu vložíte v editore tlačidlom s kotvou.</p><div class="f"><label for="ap">Stránka alebo článok</label><select id="ap"></select></div><div class="f"><label for="an">Kotva</label><input id="an" type="text" list="anl" autocomplete="off"><datalist id="anl"></datalist></div><div class="f"><label for="al">Text v menu (voliteľné)</label><input id="al" type="text"></div><button type="button" class="btn s" id="madd-anchor">Pridať kotvu</button></details>' . ($loc !== 'tabbar' ? '<details class="mg"><summary>Rozbaľovacia položka (bez odkazu)</summary><p class="mut" style="font-size:13px;margin:0 0 8px">Len názov, ktorý rozbalí podpoložky. Podpoložky pridáte potiahnutím doprava alebo tlačidlom ⇥.</p><div class="f"><label for="gl">Názov</label><input id="gl" type="text"></div><button type="button" class="btn s" id="madd-group">Pridať rozbaľovaciu položku</button></details>' : '') . '<details class="mg"><summary>Vlastný odkaz</summary><div class="f"><label for="cl">Text</label><input id="cl" type="text"></div><div class="f"><label for="cu">Adresa (https://…, /cesta, mailto:, tel:)</label><input id="cu" type="text"></div><button type="button" class="btn s" id="madd-custom">Pridať odkaz</button></details></div></div></form>'
        . '<script type="application/json" id="mcfg">' . json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';
    $o .= <<<'JS'
<script>
(function(){var C=JSON.parse(document.getElementById('mcfg').textContent),items=C.items.slice(),L=document.getElementById('mlist'),E=document.getElementById('mempty'),TAB=C.loc==='tabbar',NEST=!TAB&&C.loc!=='footer';
function nm(i){if(i.l)return i.l;if(i.t==='home')return'Domov';if(i.t==='custom'||i.t==='anchor')return i.u;var s=i.t==='page'?C.pages:i.t==='article'?C.arts:C.cats;for(var k=0;k<s.length;k++)if(s[k].slug===i.k)return s[k].title||s[k].name;return i.k}
var TL={home:'Domov',page:'Stránka',article:'Článok',category:'Kategória',custom:'Odkaz',anchor:'Kotva',group:'Rozbaľovacie'};
function el(t,c,x){var e=document.createElement(t);if(c)e.className=c;if(x!==undefined)e.textContent=x;return e}
function btn(txt,title,fn,dis){var b=el('button','ib sm',txt);b.type='button';b.title=title;b.setAttribute('aria-label',title);b.disabled=!!dis;if(dis)b.style.opacity='.35';b.onclick=fn;return b}
function kids(i){var n=0;while(items[i+1+n]&&items[i+1+n].d===1&&items[i].d===0)n++;return n}
function lim(){return C.max&&items.length>=C.max}
function norm(){if(items[0])items[0].d=0;if(!NEST)items.forEach(function(x){x.d=0})}
function mv(i,dir){var it=items[i];if(it.d===0){var n=1+kids(i),blk=items.splice(i,n),j=i;
  if(dir<0){j=i-1;while(j>0&&items[j].d===1)j--;if(i===0){items.splice(i,0,...blk);return}}else{j=i;if(items[j]){j+=1+kids(j)}else{items.splice(i,0,...blk);return}}
  items.splice(j,0,...blk)}else{var j=i+dir;if(!items[j]||items[j].d!==1)return;var t=items[i];items[i]=items[j];items[j]=t}norm();render()}
function render(){norm();L.innerHTML='';E.style.display=items.length?'none':'block';
 items.forEach(function(it,i){var r=el('div','mrow'+(it.d?' sub':'')+(it.t==='group'?' grp':''));r.dataset.i=i;
  var h=el('span','mdrag','⋮⋮');h.title='Potiahnuť (doprava = podpoložka)';h.setAttribute('aria-hidden','true');
  h.onmousedown=function(){r.draggable=true};h.ontouchstart=null;r.ondragend=function(){r.draggable=false;r.classList.remove('dragging');ind.style.display='none'};
  r.ondragstart=function(e){drag=i;r.classList.add('dragging');e.dataTransfer.effectAllowed='move';try{e.dataTransfer.setData('text/plain',String(i))}catch(x){}};
  var inp=el('input');inp.type='text';inp.value=it.l||'';inp.placeholder=nm({t:it.t,k:it.k,u:it.u,l:''});inp.setAttribute('aria-label','Text položky');inp.oninput=function(){it.l=inp.value};
  var tg=el('span','tag',TL[it.t]);
  if(TAB){var ic=el('select','mic');ic.setAttribute('aria-label','Ikona');var o0=el('option','','Ikona podľa typu');o0.value='';ic.appendChild(o0);Object.keys(C.icons).forEach(function(k){var o=el('option','',C.icons[k].n);o.value=k;if(it.i===k)o.selected=true;ic.appendChild(o)});ic.onchange=function(){it.i=ic.value;render()};
   var pv=el('span','mpv');var key=it.i||{home:'home',page:'file',article:'doc',category:'grid',custom:'link',anchor:'link'}[it.t];pv.innerHTML='<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">'+C.icons[key].d+'</svg>';r.appendChild(h);r.appendChild(pv);r.appendChild(inp);r.appendChild(ic);r.appendChild(tg)}
  else{r.appendChild(h);r.appendChild(inp);
   if(it.t==='custom'){var u=el('input','murl');u.type='text';u.value=it.u||'';u.placeholder='https://…';u.setAttribute('aria-label','Adresa odkazu');u.oninput=function(){it.u=u.value};r.appendChild(u)}
   r.appendChild(tg);
   if(it.t!=='group'&&NEST&&kids(i)){var cl=el('label','mnt');var c=el('input');c.type='checkbox';c.checked=!it.c;c.onchange=function(){it.c=c.checked?0:1};cl.appendChild(c);cl.appendChild(document.createTextNode(' klikateľné'));cl.title='Odškrtnuté = položka sa len rozbalí a nevedie na stránku';r.appendChild(cl)}
   if(it.t!=='group'){var nt=el('label','mnt');var cb=el('input');cb.type='checkbox';cb.checked=!!it.n;cb.onchange=function(){it.n=cb.checked?1:0};nt.appendChild(cb);nt.appendChild(document.createTextNode(' nové okno'));r.appendChild(nt)}}
  var ac=el('div','macs');ac.appendChild(btn('↑','Posunúť hore',function(){mv(i,-1)},i===0));ac.appendChild(btn('↓','Posunúť dole',function(){mv(i,1)},i===items.length-1));
  if(NEST)ac.appendChild(btn(it.d?'⇤':'⇥',it.d?'Presunúť na hlavnú úroveň':'Urobiť podpoložku',function(){var n=kids(i);if(!it.d&&n){alert('Položka s podpoložkami sa nedá vnoriť. Najprv presuňte jej podpoložky.');return}it.d=it.d?0:1;render()},i===0));
  ac.appendChild(btn('✕','Odstrániť'+(NEST&&kids(i)?' (aj s podpoložkami)':''),function(){var n=it.d?0:kids(i);if(n&&!confirm('Odstrániť aj '+n+' podpoložiek?'))return;items.splice(i,1+n);render()}));
  r.appendChild(ac);L.appendChild(r)})}
var drag=-1,ind=el('div','mind');ind.style.display='none';
function place(e){var rows=[].slice.call(L.querySelectorAll('.mrow')),idx=rows.length,top=0;
 for(var k=0;k<rows.length;k++){var b=rows[k].getBoundingClientRect();if(e.clientY<b.top+b.height/2){idx=k;break}}
 var lb=L.getBoundingClientRect(),dep=NEST&&idx>0&&(e.clientX-lb.left)>110?1:0;
 var y=idx<rows.length?rows[idx].offsetTop:(rows.length?rows[rows.length-1].offsetTop+rows[rows.length-1].offsetHeight:0);
 return{idx:idx,dep:dep,y:y}}
L.style.position='relative';L.appendChild(ind);
L.addEventListener('dragover',function(e){if(drag<0)return;e.preventDefault();var p=place(e);ind.style.display='block';ind.style.top=p.y+'px';ind.style.marginLeft=(p.dep?28:0)+'px'});
L.addEventListener('drop',function(e){if(drag<0)return;e.preventDefault();var p=place(e),from=drag;drag=-1;var it=items[from],n=it.d===0?1+kids(from):1;
 if(p.idx>from&&p.idx<from+n+0&&false)return;if(p.idx>=from&&p.idx<=from+n)return render();
 var blk=items.splice(from,n),to=p.idx>from?p.idx-n:p.idx;items.splice(to,0,...blk);blk[0].d=(n>1||!NEST)?0:p.dep;render()});
function fill(t){var s=t==='page'?C.pages:t==='article'?C.arts:C.cats,b=document.getElementById('mp-'+t);s.forEach(function(x){var l=el('label','row');l.style.margin='4px 0';var c=el('input');c.type='checkbox';c.value=x.slug;l.appendChild(c);l.appendChild(el('span','',x.title||x.name));b.appendChild(l)});if(!s.length)b.appendChild(el('p','mut','Nič tu zatiaľ nie je.'))}
['page','article','category'].forEach(fill);
document.querySelectorAll('[data-add]').forEach(function(b){b.onclick=function(){var t=b.dataset.add;document.querySelectorAll('#mp-'+t+' input:checked').forEach(function(c){if(lim()){c.checked=false;return}items.push({t:t,k:c.value,l:'',u:'',n:0,d:0,i:'',c:0});c.checked=false});if(C.max&&items.length>=C.max)alert('Spodné menu môže mať najviac '+C.max+' položiek.');render()}});
document.getElementById('madd-home').onclick=function(){if(lim())return;items.push({t:'home',k:'',l:'Domov',u:'',n:0,d:0,i:'',c:0});render()};
document.getElementById('madd-custom').onclick=function(){var u=document.getElementById('cu').value.trim(),l=document.getElementById('cl').value.trim();if(!u)return;if(lim())return;if(!/^(https?:\/\/|mailto:|tel:|\/|#)/i.test(u))u=/^(www\.)?[a-z0-9-]+(\.[a-z0-9-]+)*\.[a-z]{2,}(:\d+)?([\/?#].*)?$/i.test(u)?'https://'+u:(/^[A-Za-z0-9_.\/-]+$/.test(u)?'/'+u.replace(/^\/+/,''):u);items.push({t:'custom',k:'',l:l,u:u,n:/^https?:/i.test(u)?1:0,d:0,i:'',c:0});document.getElementById('cu').value='';document.getElementById('cl').value='';render()};
(function(){var s=document.getElementById('ap'),dl=document.getElementById('anl');C.anch.forEach(function(x){var o=el('option','',x.t+(x.a.length?' ('+x.a.length+')':''));o.value=x.k;s.appendChild(o)});function up(){dl.innerHTML='';var x=C.anch.filter(function(y){return y.k===s.value})[0];if(x)x.a.forEach(function(a){var o=el('option');o.value=a;dl.appendChild(o)})}s.onchange=up;up();
 document.getElementById('madd-anchor').onclick=function(){var a=document.getElementById('an').value.trim().replace(/^#/,'');if(!s.value||!/^[A-Za-z][A-Za-z0-9_-]*$/.test(a)){alert('Zadajte kotvu: písmená, čísla, pomlčky, začína písmenom.');return}if(lim())return;items.push({t:'anchor',k:s.value,l:document.getElementById('al').value.trim(),u:a,n:0,d:0,i:'',c:0});document.getElementById('an').value='';document.getElementById('al').value='';render()}})();
var g=document.getElementById('madd-group');if(g)g.onclick=function(){var l=document.getElementById('gl').value.trim();if(!l){document.getElementById('gl').focus();return}items.push({t:'group',k:'',l:l,u:'',n:0,d:0,i:'',c:1});document.getElementById('gl').value='';render()};
var f=document.getElementById('mfill');if(f)f.onclick=function(){if(items.length&&!confirm('Nahradiť súčasné položky Domovom a všetkými stránkami?'))return;items=[{t:'home',k:'',l:'Domov',u:'',n:0,d:0,i:'',c:0}].concat(C.pages.map(function(p){return{t:'page',k:p.slug,l:'',u:'',n:0,d:0,i:'',c:0}}));render()};
document.getElementById('mform').addEventListener('submit',function(e){var cu=document.getElementById('cu');if(cu&&cu.value.trim()){document.getElementById('madd-custom').click()}var an=document.getElementById('an');if(an&&an.value.trim()&&document.getElementById('ap').value){document.getElementById('madd-anchor').click()}var gl=document.getElementById('gl');if(gl&&gl.value.trim()){document.getElementById('madd-group').click()}items.forEach(function(x){if(x.t==='custom'){var u=(x.u||'').trim();if(u&&!/^(https?:\/\/|mailto:|tel:|\/|#)/i.test(u)){x.u=/^(www\.)?[a-z0-9-]+(\.[a-z0-9-]+)*\.[a-z]{2,}(:\d+)?([\/?#].*)?$/i.test(u)?'https://'+u:(/^[A-Za-z0-9_.\/-]+$/.test(u)?'/'+u.replace(/^\/+/,''):u)}}});var bad=items.filter(function(x){return x.t==='custom'&&!/^(https?:\/\/|mailto:|tel:|\/|#)/i.test((x.u||'').trim())});if(bad.length){e.preventDefault();alert('Vlastný odkaz musí začínať https://, /, mailto:, tel: alebo #. Skontrolujte: '+(bad[0].l||bad[0].u||'(prázdny)'));return}document.getElementById('mitems').value=JSON.stringify(items)});render()})();
</script>
JS;
    admin_layout('Menu', 'menus', $o);
}

/** Samostatné štýly menu pre témy s vlastným layout.php (ktoré menu samy nevypisujú). */
function menu_css(): string {
    return '.mauto{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap;position:relative;max-width:1100px;margin:0 auto;padding:14px 24px;font:15px/1.4 system-ui,sans-serif;color:inherit}.mauto a,.mfootw a{color:inherit;text-decoration:none}.mauto .mnav,.mfootw .mfoot{list-style:none;margin:0;padding:0;display:flex;gap:4px 18px;flex-wrap:wrap}.mauto .mnav a[aria-current],.mfootw a[aria-current]{text-decoration:underline;text-underline-offset:4px}.mauto .mnav a:hover,.mfootw a:hover{opacity:.7}'
        . '.mauto .has-sub{position:relative}.mauto .sub{display:none;position:absolute;left:-12px;top:100%;min-width:180px;list-style:none;margin:0;padding:8px 12px;background:#fff;color:#222;border:1px solid rgba(0,0,0,.12);border-radius:12px;z-index:30;flex-direction:column;gap:6px;box-shadow:0 8px 24px rgba(0,0,0,.12)}.mauto .has-sub:hover>.sub,.mauto .has-sub:focus-within>.sub,.mauto li.open>.sub{display:flex}.mauto .nl{background:none;border:0;color:inherit;font:inherit;cursor:pointer;padding:0}.mauto .nl::after{content:" ▾";font-size:11px}'
        . '.mfootw{max-width:1100px;margin:0 auto;padding:18px 24px;font:14px/1.4 system-ui,sans-serif}.mburger,.mpanel{display:none}.mburger{margin-left:auto;width:40px;height:40px;border:1px solid currentColor;border-radius:10px;background:transparent;color:inherit;cursor:pointer;flex-direction:column;gap:4px;align-items:center;justify-content:center;opacity:.8}.mburger span{display:block;width:18px;height:2px;background:currentColor;border-radius:2px}'
        . '@media(max-width:720px){.mauto .mdesk{display:none}.mburger{display:flex}.mpanel:not([hidden]){display:block;width:100%;padding:8px 0}.mpanel .mnav{flex-direction:column;gap:10px}.mpanel .sub{display:flex;position:static;border:0;box-shadow:none;background:none;color:inherit;padding:6px 0 0 14px}}'
        . '.tabbar{display:none}@media(max-width:720px){body.hastab{padding-bottom:calc(76px + env(safe-area-inset-bottom))}.tabbar{display:flex;position:fixed;left:12px;right:12px;bottom:calc(10px + env(safe-area-inset-bottom));z-index:9999;justify-content:space-around;gap:2px;padding:8px 6px;background:rgba(255,255,255,.9);backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);border:1px solid rgba(0,0,0,.12);border-radius:24px;box-shadow:0 10px 30px rgba(0,0,0,.18);font:500 11px system-ui,sans-serif}.tabbar a{flex:1;min-width:0;display:flex;flex-direction:column;align-items:center;gap:3px;padding:6px 2px;border-radius:16px;color:#6b6b6b;text-decoration:none;-webkit-tap-highlight-color:transparent}.tabbar a span{max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.tabbar a[aria-current]{color:#111;background:rgba(0,0,0,.06)}}';
}

/** Položky menu ako strom: [['i' => položka, 'k' => [podpoložky]], …]. */
function menu_tree(string $loc): array {
    $t = []; foreach (menu_items($loc) as $x) { if ($x['depth'] === 1 && $t) $t[count($t) - 1]['k'][] = $x; else $t[] = ['i' => $x, 'k' => []]; } return $t;
}
/** Odkaz v tvare pre témy s vlastnými miestami pre menu (nav__skupina…, foot__nav). */
function menu_a(array $x, string $cls = '', string $inner = ''): string {
    $cur = '/' . trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
    $none = $x['type'] === 'group' || ($x['nolink'] ?? false) && $inner !== '';
    $a = menu_is_cur($x['url'], $cur) ? ' is-active aria-current="page"' : '';
    $c = trim($cls . ($a ? ' is-active' : '')); $a = $a ? ' aria-current="page"' : '';
    return '<a' . ($c !== '' ? ' class="' . e($c) . '"' : '') . ' href="' . ($none || $x['url'] === '' ? '#' : e($x['url'])) . '"' . ($none || $x['url'] === '' ? ' onclick="return false"' : '') . ($x['new'] ? ' target="_blank" rel="noopener"' : '') . $a . '>' . e($x['label']) . $inner . '</a>';
}
function menu_slot_pc(): string {
    $o = ''; $sip = '<svg class="nav__sip" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
    foreach (menu_tree('header') as $n) {
        if (!$n['k']) { $o .= menu_a($n['i']); continue; }
        $o .= '<span class="nav__sdeti">' . menu_a($n['i'], '', $sip) . '<span class="nav__sub">'; foreach ($n['k'] as $k) $o .= menu_a($k); $o .= '</span></span>';
    }
    return $o;
}
function menu_slot_mobile(): string {
    $o = ''; foreach (menu_tree(menu_items('mobile') ? 'mobile' : 'header') as $n) { $o .= menu_a($n['i']); foreach ($n['k'] as $k) $o .= menu_a($k, 'nav__pod'); } return $o;
}
function menu_slot_footer(): string {
    $o = ''; foreach (menu_tree('footer') as $n) { $o .= menu_a($n['i']); foreach ($n['k'] as $k) $o .= menu_a($k); } return $o;
}
/** Vyplní prázdne miesta pre menu v téme; vráti upravené HTML a zoznam vyplnených miest. */
function menu_fill_slots(string $html, array &$done): string {
    $fill = function (string $cls, callable $gen) use (&$html, &$done) {
        $re = '~(<(?:span|div|ul|nav)\b[^>]*class="[^"]*\b' . preg_quote($cls, '~') . '\b[^"]*"[^>]*>)(\s*)(</(?:span|div|ul|nav)>)~i';
        if (preg_match($re, $html)) { $c = $gen(); if ($c !== '') { $html = preg_replace_callback($re, fn($m) => $m[1] . $c . $m[3], $html, 1); $done[] = $cls; } }
    };
    $fill('nav__skupina--pc', 'menu_slot_pc'); $fill('nav__skupina--mobil', 'menu_slot_mobile'); $fill('foot__nav', 'menu_slot_footer');
    return $html;
}

/** Ak téma s vlastným layout.php menu nevypísala, doplní ho (horné hneď za <body>, pätičku, spodnú lištu pred </body>). */
function menu_inject(string $html): string {
    if (stripos($html, '</body>') === false) return $html;
    $done = []; $html = menu_fill_slots($html, $done);
    $h = in_array('nav__skupina--pc', $done, true) ? '' : menu_html('header'); $m = menu_html('mobile') ?: $h; $f = in_array('foot__nav', $done, true) ? '' : menu_html('footer', 'mfoot'); $t = menu_tabbar_html();
    $has = fn(string $c) => str_contains($html, 'class="' . $c) || str_contains($html, ' ' . $c . '"');
    $add = ['css' => '', 'top' => '', 'foot' => '', 'tab' => ''];
    if ($h !== '' && !$has('mnav') && !str_contains($html, 'class="mauto"')) $add['top'] = '<div class="mauto"><nav class="mdesk" aria-label="Hlavné menu">' . $h . '</nav><button type="button" class="mburger" id="mburger" aria-expanded="false" aria-controls="mpanel" aria-label="Menu"><span></span><span></span><span></span></button><nav class="mpanel" id="mpanel" aria-label="Mobilné menu" hidden>' . $m . '</nav></div><script data-sc-skip>(function(){var b=document.getElementById("mburger"),p=document.getElementById("mpanel");if(!b)return;b.addEventListener("click",function(){var o=p.hidden;p.hidden=!o;b.setAttribute("aria-expanded",o?"true":"false")});document.addEventListener("click",function(e){var n=e.target.closest(".mnav .nl");if(!n)return;var li=n.parentNode,o=li.classList.toggle("open");n.setAttribute("aria-expanded",o?"true":"false")})})();</script>';
    if ($f !== '' && !str_contains($html, 'mfootw')) $add['foot'] = '<nav class="mfootw" aria-label="Pätička">' . $f . '</nav>';
    if ($t !== '' && !str_contains($html, 'class="tabbar"')) $add['tab'] = $t;
    if (!array_filter($add)) return $html;
    $style = '<style>' . menu_css() . '</style>';
    $html = preg_replace('~</head>~i', $style . '</head>', $html, 1) ?? $html;
    if ($add['top'] !== '') $html = preg_replace('~(<body\b[^>]*>)~i', '$1' . str_replace('$', '\\$', $add['top']), $html, 1) ?? $html;
    if ($add['foot'] !== '') { $n = 0; $html = preg_replace('~</footer>~i', str_replace('$', '\\$', $add['foot']) . '</footer>', $html, 1, $n) ?? $html; if (!$n) $html = preg_replace('~</body>~i', str_replace('$', '\\$', $add['foot']) . '</body>', $html, 1) ?? $html; }
    if ($add['tab'] !== '') { $html = preg_replace('~</body>~i', str_replace('$', '\\$', $add['tab']) . '</body>', $html, 1) ?? $html; $html = preg_replace_callback('~<body\b([^>]*)>~i', fn($m) => preg_match('~\bclass\s*=\s*"~i', $m[1]) ? '<body' . preg_replace('~\bclass\s*=\s*"~i', 'class="hastab ', $m[1], 1) . '>' : '<body class="hastab"' . $m[1] . '>', $html, 1) ?? $html; }
    return $html;
}
