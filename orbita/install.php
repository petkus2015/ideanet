<?php
declare(strict_types=1);
// Inštalátor Orbita CMS: požiadavky → databáza → správca → hotovo. Po dokončení sa zamkne.
require __DIR__ . '/src/lib.php';
require __DIR__ . '/src/schema.php';
require __DIR__ . '/src/ui.php';
date_default_timezone_set('Europe/Bratislava');
start_session(); security_headers();
$justDone = installed() && (($_SESSION['inst']['step'] ?? 0) === 4) && !empty($_SESSION['uid']); // záverečná stránka sa zobrazí ešte raz
if (installed() && !$justDone) { http_response_code(403); exit('Orbita je už nainštalovaná. Inštalátor je zamknutý. Pre novú inštaláciu zmažte storage/config.php.'); }

$I = &$_SESSION['inst']; $I ??= ['step' => 1, 'db' => null, 'log' => []];
if (($_GET['reset'] ?? '') === '1' && !installed()) { $I = ['step' => 1, 'db' => null, 'log' => []]; redirect('install.php'); }
if ((int)$I['step'] === 4 && !installed()) { $I = ['step' => 1, 'db' => null, 'log' => []]; } // zostatok z neúspešného pokusu: začať odznova
$err = ''; $post = $_SERVER['REQUEST_METHOD'] === 'POST' && !$justDone;
if ($post) check_csrf();

function requirements(): array {
    $w = fn($d) => is_dir($d) ? is_writable($d) : @mkdir($d, 0755, true);
    return [
        ['PHP ' . PHP_VERSION . ' (potrebné 8.1+)', PHP_VERSION_ID >= 80100],
        ['Rozšírenie PDO a aspoň jeden ovládač (sqlite / mysql / pgsql)', extension_loaded('pdo') && (bool)array_intersect(['sqlite', 'mysql', 'pgsql'], PDO::getAvailableDrivers())],
        ['Rozšírenia mbstring, intl, dom, curl', extension_loaded('mbstring') && extension_loaded('intl') && extension_loaded('dom') && extension_loaded('curl')],
        ['Rozšírenie gd alebo getimagesize pre obrázky', function_exists('getimagesize')],
        ['Priečinok storage/ je zapisovateľný', $w(ORBITA_STORAGE) && is_writable(ORBITA_STORAGE)],
        ['Priečinok uploads/ je zapisovateľný', $w(ORBITA_ROOT . '/uploads') && is_writable(ORBITA_ROOT . '/uploads')],
    ];
}
$reqOk = !in_array(false, array_column(requirements(), 1), true);

if ($post && ($_POST['go'] ?? '') === 'req' && $reqOk) { $I['step'] = 2; }
elseif ($post && ($_POST['go'] ?? '') === 'back') { $I['step'] = max(1, $I['step'] - 1); }
elseif ($post && ($_POST['go'] ?? '') === 'db') {
    $drv = $_POST['driver'] ?? 'sqlite';
    $c = ['driver' => $drv];
    try {
        if (!in_array($drv, ['sqlite', 'mysql', 'pgsql'], true) || !in_array($drv, PDO::getAvailableDrivers(), true)) throw new RuntimeException('Tento databázový ovládač PHP nemá nainštalovaný.');
        if ($drv === 'sqlite') {
            $path = trim((string)$_POST['path']);
            if ($path === '' || str_contains($path, "\0")) throw new RuntimeException('Zadajte cestu k súboru databázy.');
            if ($path[0] !== '/' && !preg_match('~^[A-Za-z]:[\\\\/]~', $path)) $path = ORBITA_ROOT . '/' . $path;
            if (!is_dir(dirname($path)) && !@mkdir(dirname($path), 0750, true)) throw new RuntimeException('Priečinok pre databázu sa nepodarilo vytvoriť.');
            $c['path'] = $path;
            $pdo = pdo_connect($c);
        } else {
            $c += ['host' => trim((string)$_POST['host']) ?: 'localhost', 'port' => (int)($_POST['port'] ?: ($drv === 'mysql' ? 3306 : 5432)), 'name' => trim((string)$_POST['name']), 'user' => (string)$_POST['user'], 'pass' => (string)$_POST['pass']];
            if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $c['name'])) throw new RuntimeException('Názov databázy môže mať len písmená, číslice a podčiarkovník.');
            if ($drv === 'mysql') { // skúsi databázu vytvoriť, ak ešte neexistuje a používateľ má právo
                try { $boot = new PDO("mysql:host={$c['host']};port={$c['port']};charset=utf8mb4", $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]); $boot->exec("CREATE DATABASE IF NOT EXISTS `{$c['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"); } catch (Throwable $e) {}
            }
            $pdo = pdo_connect($c);
        }
        $I['log'] = ['Pripojenie k databáze (' . $drv . ') funguje'];
        if ((int)$pdo->query("SELECT COUNT(*) FROM " . ($drv === 'sqlite' ? 'sqlite_master' : 'information_schema.tables') . ' WHERE ' . ($drv === 'sqlite' ? "name='users'" : ($drv === 'mysql' ? "table_schema=DATABASE() AND table_name='users'" : "table_name='users' AND table_schema='public'")))->fetchColumn() > 0) throw new RuntimeException('V databáze už existuje tabuľka users. Použite prázdnu databázu.');
        foreach (run_migrations($pdo) as $l) $I['log'][] = $l;
        $I['log'][] = 'Tabuľky: používatelia, články a stránky, médiá, kategórie, štítky, verzie, nastavenia, pluginy';
        $I['db'] = $c; $I['step'] = 3;
    } catch (Throwable $e) { $err = 'Databáza: ' . $e->getMessage(); }
}
elseif ($post && ($_POST['go'] ?? '') === 'admin' && !$I['db']) { $err = 'Relácia prehliadača sa stratila (PHP nemôže ukladať sessions alebo sú zablokované cookies). Začnite od kroku 1.'; $I['step'] = 1; }
elseif ($post && ($_POST['go'] ?? '') === 'admin') {
    $em = mb_strtolower(trim((string)$_POST['email'])); $pw = (string)$_POST['password'];
    if (!filter_var($em, FILTER_VALIDATE_EMAIL)) $err = 'Zadajte platný e-mail.';
    elseif (mb_strlen($pw) < 10) $err = 'Heslo musí mať aspoň 10 znakov.';
    elseif ($pw !== (string)$_POST['password2']) $err = 'Heslá sa nezhodujú.';
    elseif (!preg_match('/^[a-z0-9-]{3,30}$/', (string)($_POST['admin_path'] ?? 'admin')) || in_array($_POST['admin_path'], ['src', 'storage', 'uploads', 'plugins', 'install', 'index', 'mcp', 'clanok', 'kategoria'], true)) $err = 'Cesta administrácie: 3 až 30 znakov (malé písmená, číslice, pomlčka) a nie vyhradené slovo.';
    else {
        try {
            $pdo = pdo_connect($I['db']);
            insert('users', ['name' => mb_substr(trim((string)$_POST['name']), 0, 100) ?: 'Správca', 'email' => $em, 'password' => hash_pw($pw), 'role' => 'admin', 'created_at' => now()], $pdo);
            $cnt = !empty($_POST['counter']);
            foreach (['site_name' => trim((string)$_POST['site']) ?: 'Orbita', 'tagline' => '', 'cache' => '0', 'counter' => $cnt ? '1' : '0', 'install_id' => bin2hex(random_bytes(16))] as $k => $v) insert('settings', ['k' => $k, 'v' => $v], $pdo);
            foreach (['seo', 'mcp', 'starcache', 'code-injector'] as $pl) insert('plugins', ['slug' => $pl, 'enabled' => 1], $pdo);
            insert('categories', ['name' => 'Všeobecné', 'slug' => 'vseobecne'], $pdo);
            $cfg = ['installed' => true, 'app_key' => bin2hex(random_bytes(32)), 'db' => $I['db'], 'admin_path' => (string)($_POST['admin_path'] ?? 'admin'), 'index_urls' => ($_POST['index_urls'] ?? '0') === '1', 'version' => ORBITA_VERSION, 'installed_at' => now()];
            if (!is_dir(ORBITA_STORAGE) && !mkdir(ORBITA_STORAGE, 0750, true)) throw new RuntimeException('storage/ neexistuje');
            write_php_config(ORBITA_STORAGE . '/config.php', $cfg);
            $I['log'][] = 'Správca vytvorený, konfigurácia zapísaná, inštalátor zamknutý';
            if ($cnt) { try { $I['log'][] = counter_register() ? 'Inštalácia započítaná do globálneho počítadla' : 'Počítadlo je dočasne nedostupné (skúsi sa znova v Nastaveniach)'; } catch (Throwable $e) {} }
            $uid = (int)$pdo->query("SELECT id FROM users WHERE email=" . $pdo->quote($em))->fetchColumn();
            session_regenerate_id(true); $_SESSION['uid'] = $uid; $_SESSION['inst']['step'] = 4;
            redirect('install.php');
        } catch (Throwable $e) { $err = 'Chyba: ' . $e->getMessage(); }
    }
}
$step = (int)$I['step'];
if ($step === 3 && !$I['db']) { $step = $I['step'] = 1; }
$labels = ['Požiadavky', 'Databáza', 'Správca', 'Hotovo'];
header('Content-Type: text/html; charset=utf-8');
?><!doctype html><html lang="sk"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>Inštalácia – Orbita CMS</title><style><?= css() ?>
.wiz{display:flex;min-height:100vh}.wl{width:420px;background:var(--side);border-right:1px solid var(--line);padding:56px}.wr{flex:1;padding:56px 64px;max-width:860px}
.st{display:flex;align-items:center;gap:16px;height:46px;color:var(--mut)}.st i{width:30px;height:30px;border-radius:50%;border:1px solid rgba(255,255,255,.18);display:flex;align-items:center;justify-content:center;font:12px ui-monospace,monospace;font-style:normal}
.st.on{color:var(--fg);font-weight:500}.st.on i{background:var(--fg);color:#05070A}.st.done i{border-color:var(--acc);color:var(--acc)}
.opt{display:block;padding:18px;border-radius:16px;border:1px solid rgba(255,255,255,.12);cursor:pointer;margin:0;text-transform:none;letter-spacing:0;font:14px Inter,sans-serif;color:var(--txt)}.opt:has(input:checked){border:1.5px solid var(--fg);background:rgba(255,255,255,.05)}.opt b{font:300 20px Outfit,sans-serif;color:var(--fg);display:block}
.log{border:1px solid var(--line);background:var(--panel);border-radius:16px;padding:18px 22px;font:13px/1.9 ui-monospace,monospace;color:#AEB8C4;margin:20px 0}
@media(max-width:900px){.wiz{flex-direction:column}.wl{width:auto;padding:28px}.wr{padding:28px}}</style></head><body><div class="wiz">
<aside class="wl"><div class="logo" style="padding:0"><svg width="34" height="34" viewBox="0 0 34 34" fill="none" aria-hidden="true"><circle cx="17" cy="17" r="5" fill="#F2F5F7"/><ellipse cx="17" cy="17" rx="15" ry="6" transform="rotate(-28 17 17)" stroke="rgba(255,255,255,.55)"/><circle cx="29" cy="10" r="2" fill="#3CFFD0"/></svg><div><b>ORBITA</b><span class="mono" style="font-size:10px">CMS <?= ORBITA_VERSION ?></span></div></div>
<h1 style="margin:56px 0 14px;font-size:48px">Štart za<br>štyri minúty.</h1><p class="mut">Inštalátor vytvorí databázu, tabuľky, šifrovací kľúč aj účet správcu. Nepotrebujete phpMyAdmin.</p>
<ol style="list-style:none;padding:0;margin:40px 0 0"><?php foreach ($labels as $i => $l): $n = $i + 1; ?><li class="st <?= $n === $step ? 'on' : ($n < $step ? 'done' : '') ?>"><i><?= $n < $step ? '✓' : $n ?></i><?= e($l) ?></li><?php endforeach; ?></ol></aside>
<main class="wr"><div class="mono">Krok <?= $step ?> z 4</div><h1 style="margin:10px 0 24px;font-size:40px"><?= e($labels[$step - 1]) ?></h1>
<?php if ($err): ?><div class="flash err" role="alert"><?= e($err) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?>
<?php if ($step === 1): ?>
 <div class="log"><?php foreach (requirements() as [$t, $ok]): ?><div><span class="<?= $ok ? 'ok' : 'bad' ?>"><?= $ok ? '✓' : '✗' ?></span> <?= e($t) ?></div><?php endforeach; ?></div>
 <?php if (!$reqOk): ?><p class="wr">Opravte červené body a obnovte stránku.</p><?php endif; ?>
 <button class="btn p" name="go" value="req" <?= $reqOk ? '' : 'disabled' ?>>Pokračovať →</button>
<?php elseif ($step === 2): $av = PDO::getAvailableDrivers(); $dv = $_POST['driver'] ?? 'sqlite'; ?>
 <fieldset style="border:0;padding:0;margin:0;display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px"><legend class="mono" style="position:absolute;left:-9999px">Typ databázy</legend>
 <?php foreach (['sqlite' => ['SQLite', 'Jeden súbor, nulová konfigurácia. Odporúčané pre väčšinu webov.'], 'mysql' => ['MariaDB / MySQL', 'Pre hosting s databázovým serverom.'], 'pgsql' => ['PostgreSQL', 'Pre tímy, ktoré ho už používajú.']] as $k => [$n, $d]): ?>
 <label class="opt"><input type="radio" name="driver" value="<?= $k ?>" <?= $dv === $k ? 'checked' : '' ?> <?= in_array($k, $av, true) ? '' : 'disabled' ?> style="position:absolute;opacity:0"><b><?= $n ?><?= $k === 'sqlite' ? ' <span class="tag ok" style="font-size:10px;vertical-align:middle">odporúčané</span>' : '' ?></b><?= e($d) ?><?= in_array($k, $av, true) ? '' : ' <span class="bad">(ovládač nie je k dispozícii)</span>' ?></label>
 <?php endforeach; ?></fieldset>
 <div class="f" style="margin-top:20px"><label for="path">SQLite: umiestnenie súboru</label><input id="path" type="text" name="path" value="<?= e($_POST['path'] ?? ORBITA_STORAGE . '/orbita.sqlite') ?>"></div>
 <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(200px,1fr))">
  <div class="f"><label for="h">MySQL / PostgreSQL: server</label><input id="h" type="text" name="host" value="<?= e($_POST['host'] ?? 'localhost') ?>"></div>
  <div class="f"><label for="pt">Port (prázdne = predvolený)</label><input id="pt" type="text" name="port" value="<?= e($_POST['port'] ?? '') ?>"></div>
  <div class="f"><label for="dn">Názov databázy</label><input id="dn" type="text" name="name" value="<?= e($_POST['name'] ?? 'orbita') ?>"></div>
  <div class="f"><label for="du">Používateľ</label><input id="du" type="text" name="user" value="<?= e($_POST['user'] ?? '') ?>" autocomplete="off"></div>
  <div class="f"><label for="dp">Heslo databázy</label><input id="dp" type="password" name="pass" autocomplete="off"></div></div>
 <div class="row"><button class="btn" name="go" value="back" formnovalidate>← Späť</button><button class="btn p" name="go" value="db">Vytvoriť databázu a pokračovať →</button></div>
<?php elseif ($step === 3): ?>
 <div class="log"><?php foreach ($I['log'] as $l): ?><div><span class="ok">✓</span> <?= e($l) ?></div><?php endforeach; ?></div>
 <div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(240px,1fr))">
  <div class="f"><label for="s">Názov webu</label><input id="s" type="text" name="site" value="<?= e($_POST['site'] ?? '') ?>" placeholder="napr. RELIFE"></div>
  <div class="f"><label for="n">Vaše meno</label><input id="n" type="text" name="name" value="<?= e($_POST['name'] ?? '') ?>"></div>
  <div class="f"><label for="e">E-mail (prihlasovacie meno)</label><input id="e" type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" required></div>
  <div class="f"><label for="p1">Heslo (min. 10 znakov)</label><input id="p1" type="password" name="password" minlength="10" required autocomplete="new-password"></div>
  <div class="f"><label for="p2">Heslo znova</label><input id="p2" type="password" name="password2" minlength="10" required autocomplete="new-password"></div>
  <div class="f"><label for="ap">Adresa administrácie</label><input id="ap" type="text" name="admin_path" value="<?= e($_POST['admin_path'] ?? 'admin') ?>" pattern="[a-z0-9-]{3,30}" required></div></div>
 <label class="opt" style="margin:16px 0;display:flex;gap:12px;align-items:flex-start"><input type="checkbox" name="counter" value="1" checked style="margin-top:3px"><span><b>Započítať túto inštaláciu do globálneho počítadla Orbita CMS</b><br><span class="mut">Odošle sa len náhodné ID inštalácie a číslo verzie. Žiadna adresa webu, e-mail ani IP adresa. Dá sa vypnúť teraz aj neskôr v Nastaveniach.</span></span></label>
 <input type="hidden" name="index_urls" id="iu" value="0">
 <p class="wr" id="n1" hidden>Hosting nepodporuje prepisovanie adries. Orbita bude používať adresy v tvare <code>/index.php/…</code> (všetko funguje, len adresy sú dlhšie).</p>
 <p class="wr" id="n2" hidden>Hosting blokuje adresu /admin, preto je predvolená iná (<code>sprava</code>). Môžete ju zmeniť.</p>
 <script>
 fetch('rewrite-check',{cache:'no-store'}).then(function(r){return r.text()}).then(function(t){if(t.trim()!=='orbita-ok')throw 0}).catch(function(){document.getElementById('iu').value='1';document.getElementById('n1').hidden=false});
 fetch('admin/index.php',{redirect:'manual',cache:'no-store'}).then(function(r){if(r.status===509||r.status===403){var a=document.getElementById('ap');if(a.value==='admin')a.value='sprava';document.getElementById('n2').hidden=false}}).catch(function(){});
 </script>
 <button class="btn p" name="go" value="admin">Dokončiť inštaláciu →</button>
<?php else: ?>
 <div class="log"><?php foreach ($I['log'] as $l): ?><div><span class="ok">✓</span> <?= e($l) ?></div><?php endforeach; ?></div>
 <p>Orbita je pripravená a ste prihlásený. Odporúčame teraz: zapnúť HTTPS, v administrácii zapnúť dvojfázové overenie a vykonať import z WordPressu.</p>
 <div class="row"><a class="btn p" href="<?= e(url('admin')) ?>">Otvoriť administráciu →</a><a class="btn" href="<?= e(url('admin/import')) ?>">Importovať z WordPressu</a></div>
<?php endif; ?></form></main></div></body></html>
