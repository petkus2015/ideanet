<?php
declare(strict_types=1);
require_once __DIR__ . '/packages.php';
function css(): string { return <<<'CSS'
:root{--bg:#05070A;--panel:#0A0E13;--side:#070A0E;--line:rgba(255,255,255,.09);--fg:#F2F5F7;--mut:#8794A3;--txt:#C5CDD6;--acc:#3CFFD0;--warn:#F2C14E;--bad:#FF7A7A}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--fg);font:15px/1.5 Inter,system-ui,-apple-system,Segoe UI,sans-serif}
a{color:inherit;text-decoration:none}h1,h2,h3{font-family:Outfit,Inter,system-ui,sans-serif;font-weight:300;margin:0}
.mono{font-family:ui-monospace,'JetBrains Mono',monospace;font-size:11px;letter-spacing:.16em;text-transform:uppercase;color:var(--mut)}
.shell{display:flex;min-height:100vh}.side{width:264px;flex:none;background:var(--side);border-right:1px solid var(--line);padding:20px 14px 0;display:flex;flex-direction:column;position:sticky;top:0;height:100vh;overflow:hidden}.side .nav{flex:1;min-height:0;overflow-y:auto;overscroll-behavior:contain;scrollbar-width:thin;padding-bottom:12px}.who{flex:none;margin:0 -14px;padding:12px 18px 16px;border-top:1px solid var(--line);background:var(--side)}.who div:first-child{margin-bottom:2px}.grp summary{cursor:pointer;list-style:none}.grp summary::-webkit-details-marker{display:none}.grp summary::after{content:' ▾';color:#7C8896}.grp:not([open]) summary::after{content:' ▸'}
.logo{display:flex;gap:12px;align-items:center;padding:0 10px 14px;flex:none}.logo b{font:300 16px/1.25 Outfit,sans-serif;letter-spacing:.12em;display:block;overflow-wrap:anywhere}.logo>div{min-width:0}
.nav a{display:flex;gap:12px;align-items:center;height:36px;padding:0 12px;border-radius:10px;color:#AEB8C4;font-weight:500;font-size:14px}.nav a.on,.nav a:hover{background:rgba(255,255,255,.08);color:var(--fg)}
.nav .cnt{margin-left:auto;font-size:11px;color:#7C8896}.sec{padding:14px 10px 4px;display:block}
.main{flex:1;min-width:0;padding:36px 40px}.top{display:flex;justify-content:space-between;align-items:flex-end;margin-bottom:28px;gap:16px;flex-wrap:wrap}
h1{font-size:44px;font-weight:200;letter-spacing:-.01em;line-height:1.1}.card{background:var(--panel);border:1px solid var(--line);border-radius:16px;padding:22px 24px}
.grid{display:grid;gap:16px}.g4{grid-template-columns:repeat(4,minmax(0,1fr))}.g2{grid-template-columns:minmax(0,1.6fr) minmax(0,1fr)}
.big{font:200 44px/1.1 Outfit,sans-serif}.btn{display:inline-flex;align-items:center;gap:8px;height:42px;padding:0 22px;border-radius:999px;border:1px solid rgba(255,255,255,.2);background:transparent;color:var(--fg);font:600 14px Inter,sans-serif;cursor:pointer}
.btn.p{background:var(--fg);color:#05070A;border-color:var(--fg)}.btn.d{color:var(--bad);border-color:rgba(255,122,122,.4)}.btn.s{height:34px;padding:0 14px;font-size:13px}
table{width:100%;border-collapse:collapse}th{text-align:left;font:500 11px ui-monospace,monospace;letter-spacing:.14em;text-transform:uppercase;color:var(--mut);padding:10px 8px}td{padding:12px 8px;border-top:1px solid var(--line);vertical-align:middle}
.tag{font:11px ui-monospace,monospace;letter-spacing:.08em;text-transform:uppercase;padding:3px 10px;border-radius:99px;border:1px solid rgba(255,255,255,.2);color:#A3AEBB;white-space:nowrap}
.tag.published{color:var(--acc);border-color:rgba(60,255,208,.4)}.tag.review{color:var(--warn);border-color:rgba(242,193,78,.4)}
label{display:block;font:500 11px ui-monospace,monospace;letter-spacing:.14em;text-transform:uppercase;color:var(--mut);margin:0 0 8px}
input:not([type]),input[type=text],input[type=email],input[type=password],input[type=number],input[type=datetime-local],select,textarea,input[type=file]{width:100%;min-height:46px;border-radius:12px;border:1px solid rgba(255,255,255,.14);background:#0A0E13;color:var(--fg);padding:10px 16px;font:14px Inter,sans-serif}
label.row{font:14px Inter,sans-serif;text-transform:none;letter-spacing:0;color:var(--txt);display:flex;align-items:center}label.row input[type=checkbox]{width:18px;height:18px;accent-color:var(--acc);flex:none}input[type=file]{padding:5px 8px;min-height:50px;border-style:dashed;color:var(--mut);font:14px Inter,sans-serif;cursor:pointer;flex:1;min-width:220px;transition:border-color .15s,background .15s}input[type=file]:hover{border-color:var(--acc);background:rgba(60,255,208,.04)}input[type=file]:focus-visible{outline:2px solid var(--acc);outline-offset:2px}input[type=file]::file-selector-button{margin-right:14px;height:36px;padding:0 18px;border:0;border-radius:999px;background:rgba(255,255,255,.1);color:var(--fg);font:500 13px Inter,sans-serif;cursor:pointer;transition:background .15s}input[type=file]::file-selector-button:hover{background:rgba(255,255,255,.2)}
textarea{min-height:90px}.f{margin-bottom:16px}.row{display:flex;gap:16px;align-items:center;flex-wrap:wrap}
.flash{padding:12px 18px;border-radius:12px;margin-bottom:20px;border:1px solid rgba(60,255,208,.4);background:rgba(60,255,208,.06)}.flash.err{border-color:rgba(255,122,122,.5);background:rgba(255,122,122,.07)}
.ed{min-height:380px;padding:18px 20px;border:1px solid rgba(255,255,255,.14);border-radius:14px;background:#0A0E13;font-size:17px;line-height:1.7;color:var(--txt);outline:none}.ed:focus{border-color:var(--fg)}
.tb{display:flex;gap:6px;margin-bottom:8px;flex-wrap:wrap}.tb button{min-width:36px;height:34px;border-radius:8px;border:1px solid rgba(255,255,255,.14);background:#0A0E13;color:var(--fg);cursor:pointer}
.bar{height:4px;border-radius:99px;background:rgba(255,255,255,.1)}.bar i{display:block;height:100%;border-radius:99px;background:var(--acc)}
.thumbs{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:14px}.thumbs img{width:100%;height:120px;object-fit:cover;border-radius:10px;display:block}
.mut{color:var(--mut)}.ok{color:var(--acc)}.wr{color:var(--warn)}.bad{color:var(--bad)}.edit{display:grid;grid-template-columns:minmax(0,1fr) 340px;gap:24px}
.pub{max-width:760px;margin:0 auto;padding:48px 24px}.pub h1{font-size:50px}.pub .body{font-size:18px;line-height:1.75;color:var(--txt)}.pub .body img{max-width:100%;height:auto;border-radius:10px}.pub .body a{color:var(--acc)}
.answer{padding:16px 20px;border-radius:14px;border:1px solid rgba(60,255,208,.3);background:rgba(60,255,208,.05);margin:20px 0}
@media(max-width:900px){.shell{flex-direction:column}.side{width:auto;height:auto;position:static}.main{padding:24px 18px}.g4,.g2,.edit{grid-template-columns:1fr}h1{font-size:34px}}
CSS; }

function admin_layout(string $title, string $active, string $content): void {
    $u = user(); $f = flash();
    $items = [['overview', 'Prehľad', 'admin', null], ['articles', 'Články', 'admin/articles', 'write'], ['pages', 'Stránky', 'admin/pages', 'write'], ['media', 'Médiá', 'admin/media', 'media'], ['categories', 'Kategórie', 'admin/categories', 'media']];
    $look = [['themes', 'Témy', 'admin/themes', 'system'], ['plugins', 'Pluginy', 'admin/plugins', 'system']];
    $sys = [['users', 'Používatelia', 'admin/users', 'system'], ['import', 'Import z WordPressu', 'admin/import', 'system'], ['update', 'Aktualizácie', 'admin/update', 'system'], ['settings', 'Nastavenia', 'admin/settings', 'system'], ['profile', 'Môj účet', 'admin/profile', null]];
    $ext = []; foreach ($GLOBALS['orbita_admin_pages'] as $slug => [$label]) $ext[] = [$slug, $label, 'admin/' . $slug, 'system'];
    $nav = fn(array $l) => implode('', array_map(fn($i) => ($i[3] === null || can($i[3])) ? '<a href="' . e(url($i[2])) . '" class="' . ($active === $i[0] ? 'on' : '') . '">' . e($i[1]) . '</a>' : '', $l));
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="sk"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>' . e($title) . ' – Orbita</title><style>' . css() . '</style></head><body><div class="shell"><nav class="side" aria-label="Hlavné menu"><div class="logo"><svg width="34" height="34" viewBox="0 0 34 34" fill="none" aria-hidden="true"><circle cx="17" cy="17" r="5" fill="#F2F5F7"/><ellipse cx="17" cy="17" rx="15" ry="6" transform="rotate(-28 17 17)" stroke="rgba(255,255,255,.55)"/><circle cx="29" cy="10" r="2" fill="#3CFFD0"/></svg><div><b>' . e(mb_strtoupper(setting('site_name', 'ORBITA'), 'UTF-8')) . '</b><span class="mono" style="font-size:10px">Orbita CMS</span></div></div><div class="nav"><div class="mono sec">Obsah</div>' . $nav($items) . '<div class="mono sec">Vzhľad</div>' . $nav($look) . ($ext && can('system') ? '<details class="grp"' . (in_array($active, array_column($ext, 0), true) ? ' open' : '') . '><summary class="mono sec">Nástroje pluginov</summary>' . $nav($ext) . '</details>' : '') . '<div class="mono sec">Systém</div>' . $nav($sys) . '</div><div class="who"><div class="mono" style="font-size:10px">Prihlásený</div><div>' . e($u['name'] ?? '') . '</div><div class="mut" style="font-size:12px">' . e(ROLES[$u['role'] ?? ''] ?? '') . ' · Orbita ' . ORBITA_VERSION . '</div><form method="post" action="' . e(url('admin/logout')) . '" style="margin-top:8px">' . csrf_field() . '<button class="btn s">Odhlásiť</button></form></div></nav><main class="main">';
    if ($f) echo '<div class="flash ' . ($f[1] === 'err' ? 'err' : '') . '" role="status">' . e($f[0]) . '</div>';
    $banner = '';
    if (can('system') && $active !== 'update' && function_exists('upd_available') && ($av = upd_available())) $banner = '<div class="card" style="margin-bottom:16px;border-color:var(--acc)"><b>Dostupná aktualizácia Orbity ' . e($av['version']) . '.</b> <a href="' . e(url('admin/update')) . '">Zobraziť a aktualizovať →</a></div>';
    echo $banner . $content . '</main></div></body></html>';
}

function front_layout(string $title, string $content, string $desc = '', string $extraHead = ''): void {
    header('Content-Type: text/html; charset=utf-8');
    $site = setting('site_name', 'Orbita'); $tagline = setting('tagline', ''); $theme = active_theme();
    $head = run_hook('head') . $extraHead; $bodyStart = run_hook('body_start'); $bodyEnd = run_hook('body_end'); $css = css(); $pageTitle = $title === $site ? $site : "$title – $site";
    $themeCss = is_file(ORBITA_ROOT . "/themes/$theme/style.css") ? '<link rel="stylesheet" href="' . e(url("themes/$theme/style.css")) . '?v=' . filemtime(ORBITA_ROOT . "/themes/$theme/style.css") . '">' : '';
    if (is_file($l = ORBITA_ROOT . "/themes/$theme/layout.php")) { // vlastná štruktúra stránky z témy: dostane $title $pageTitle $content $desc $head $css $themeCss $site $tagline
        (function () use ($l, $title, $pageTitle, $content, $desc, $head, $css, $themeCss, $site, $tagline, $bodyStart, $bodyEnd) { include $l; })();
        return;
    }
    echo '<!doctype html><html lang="sk"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . e($pageTitle) . '</title>' . ($desc !== '' ? '<meta name="description" content="' . e($desc) . '">' : '') . $head . '<style>' . $css . '</style>' . $themeCss . '</head><body>' . $bodyStart . '<header class="pub" style="padding-bottom:0"><a href="' . e(url('')) . '" class="mono" style="font-size:14px;color:var(--fg)">' . e($site) . '</a></header>' . $content . '<footer class="pub mut" style="font-size:13px">' . e($tagline) . ' · <a href="' . e(url('admin')) . '">Správa</a></footer>' . $bodyEnd . '</body></html>';
}

function status_tag(string $s): string { $l = ['published' => 'Publikované', 'review' => 'Na schválenie', 'draft' => 'Koncept']; return '<span class="tag ' . e($s) . '">' . e($l[$s] ?? $s) . '</span>'; }
