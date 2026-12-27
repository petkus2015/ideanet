<?php
declare(strict_types=1);
// Aktualizácia Orbity z administrácie: kontrola novej verzie, stiahnutie, overenie, záloha a výmena súborov.
require_once __DIR__ . '/import.php';

const UPD_DEFAULT_URL = 'https://raw.githubusercontent.com/petkus2015/ideanet/petrem/focused-pascal-wuhta8/orbita-dist/update.json'; // priamo z GitHubu
const UPD_OLD_URL = 'https://ideanet.sk/orbita/update.json';
const UPD_SKIP = ['storage', 'uploads']; // tieto priečinky aktualizácia nikdy neprepisuje

function upd_url(): string { $u = setting('update_url', UPD_DEFAULT_URL) ?: UPD_DEFAULT_URL; return $u === UPD_OLD_URL ? UPD_DEFAULT_URL : $u; }
function upd_info(): ?array { $d = json_decode(setting('update_info', ''), true); return is_array($d) ? $d : null; }

/** Stiahne manifest {version, zip, sha256, notes}. Výsledok (aj chybu) si pamätá, aby sa web nespomaľoval. */
function upd_check(): array {
    $r = ['at' => time(), 'ok' => false, 'error' => '', 'version' => '', 'zip' => '', 'sha256' => '', 'notes' => ''];
    $url = upd_url();
    if (!str_starts_with($url, 'https://')) $r['error'] = 'Adresa aktualizácií musí začínať https://';
    else {
        // parameter _ obchádza cache hostingu/CDN
        $raw = wp_safe_download($url . (str_contains($url, '?') ? '&' : '?') . '_=' . time(), 200000, true); $d = $raw ? json_decode($raw, true) : null;
        if (!is_array($d)) $r['error'] = 'Server aktualizácií neodpovedá alebo vrátil neplatné dáta.';
        elseif (!preg_match('/^\d+\.\d+\.\d+$/', (string)($d['version'] ?? '')) || !preg_match('~^https://~', (string)($d['zip'] ?? '')) || !preg_match('/^[a-f0-9]{64}$/i', (string)($d['sha256'] ?? ''))) $r['error'] = 'Manifest aktualizácie je neúplný (potrebuje version, zip na https a sha256).';
        else $r = ['ok' => true, 'error' => '', 'version' => $d['version'], 'zip' => $d['zip'], 'sha256' => strtolower($d['sha256']), 'notes' => mb_substr((string)($d['notes'] ?? ''), 0, 2000)] + $r;
    }
    set_setting('update_info', json_encode($r, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    return $r;
}
function upd_available(): ?array { $i = upd_info(); return $i && !empty($i['ok']) && version_compare($i['version'], ORBITA_VERSION, '>') ? $i : null; }
function upd_due(): bool { $i = upd_info(); return setting('update_auto', '1') === '1' && (!$i || time() - (int)($i['at'] ?? 0) > 43200); }

function upd_rmdir(string $d): void { pkg_rmdir($d); }

/** Rozbalí archív do dočasného priečinka a vráti cestu ku koreňu balíka. */
function upd_extract(string $zipFile, string $tmp): string {
    $z = new ZipArchive();
    if ($z->open($zipFile) !== true) throw new RuntimeException('Súbor nie je platný ZIP archív.');
    if ($z->numFiles < 5 || $z->numFiles > 2000) throw new RuntimeException('Archív má neočakávaný počet súborov.');
    $total = 0;
    for ($i = 0; $i < $z->numFiles; $i++) {
        $st = $z->statIndex($i); $n = str_replace('\\', '/', (string)$st['name']);
        if ($n === '' || str_ends_with($n, '/') || str_starts_with($n, '__MACOSX/')) continue;
        if (str_contains($n, "\0") || str_starts_with($n, '/') || preg_match('~(^|/)\.\.(/|$)~', $n) || preg_match('~^[A-Za-z]:~', $n)) throw new RuntimeException('Archív obsahuje nebezpečnú cestu: ' . $n);
        $base = basename($n); $ext = strtolower(pathinfo($n, PATHINFO_EXTENSION));
        if ($base !== '.htaccess' && (str_starts_with($base, '.') || !in_array($ext, PKG_EXT, true))) throw new RuntimeException('Nepovolený typ súboru v archíve: ' . $n);
        $total += (int)$st['size']; if ($total > 60_000_000) throw new RuntimeException('Archív je po rozbalení väčší než 60 MB.');
        $dest = $tmp . '/' . $n; if (!is_dir(dirname($dest)) && !@mkdir(dirname($dest), 0750, true)) throw new RuntimeException('Nepodarilo sa vytvoriť priečinok v storage/tmp.');
        $in = $z->getStream($z->getNameIndex($i)); if (!$in) throw new RuntimeException('Nepodarilo sa prečítať ' . $n);
        $out = fopen($dest, 'wb'); stream_copy_to_stream($in, $out); fclose($in); fclose($out);
    }
    $z->close();
    foreach ([$tmp, ...glob($tmp . '/*', GLOB_ONLYDIR) ?: []] as $root) if (is_file("$root/index.php") && is_file("$root/src/lib.php")) return $root;
    throw new RuntimeException('Archív nie je balík Orbity (chýba index.php a src/lib.php).');
}
function upd_version_of(string $root): string {
    return preg_match("~const ORBITA_VERSION\s*=\s*'(\d+\.\d+\.\d+)'~", (string)file_get_contents("$root/src/lib.php"), $m) ? $m[1] : '';
}
function upd_files(string $root): array {
    $out = []; $len = strlen($root) + 1;
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)) as $f) {
        if (!$f->isFile() || $f->isLink()) continue; $rel = substr($f->getPathname(), $len);
        if (in_array(explode('/', $rel)[0], UPD_SKIP, true)) continue;
        $out[] = $rel;
    }
    usort($out, fn($a, $b) => ($a === 'index.php') <=> ($b === 'index.php')); // index.php až nakoniec
    return $out;
}
function upd_backup(array $files): string {
    $dir = ORBITA_STORAGE . '/backup'; if (!is_dir($dir) && !@mkdir($dir, 0750, true)) throw new RuntimeException('Nepodarilo sa vytvoriť storage/backup.');
    @file_put_contents($dir . '/.htaccess', "Require all denied\n");
    $f = $dir . '/orbita-' . ORBITA_VERSION . '-' . date('Ymd-His') . '.zip'; $z = new ZipArchive();
    if ($z->open($f, ZipArchive::CREATE) !== true) throw new RuntimeException('Zálohu sa nepodarilo vytvoriť.');
    $z->addFromString('.version', ORBITA_VERSION);
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(ORBITA_ROOT, FilesystemIterator::SKIP_DOTS)) as $x) {
        if (!$x->isFile() || $x->isLink()) continue; $rel = substr($x->getPathname(), strlen(ORBITA_ROOT) + 1);
        if (in_array(explode('/', $rel)[0], UPD_SKIP, true)) continue; $z->addFile($x->getPathname(), $rel);
    }
    $z->close();
    $old = glob($dir . '/orbita-*.zip') ?: []; rsort($old); foreach (array_slice($old, 3) as $o) @unlink($o); // ponechá 3 posledné
    return $f;
}
function upd_restore(string $backup): void {
    $z = new ZipArchive(); if ($z->open($backup) !== true) return;
    for ($i = 0; $i < $z->numFiles; $i++) { $n = $z->getNameIndex($i); if ($n === '.version' || str_ends_with($n, '/') || str_contains($n, '..')) continue; @file_put_contents(ORBITA_ROOT . '/' . $n, $z->getFromIndex($i)); }
    $z->close();
}

/** Nainštaluje balík zo ZIP súboru. Vráti novú verziu. */
function upd_apply(string $zipFile, ?string $expectSha = null): string {
    if (!class_exists('ZipArchive')) throw new RuntimeException('Na serveri chýba PHP rozšírenie zip.');
    if ($expectSha !== null && !hash_equals(strtolower($expectSha), hash_file('sha256', $zipFile))) throw new RuntimeException('Kontrolný súčet (sha256) balíka nesedí, aktualizáciu som zastavil.');
    $lock = fopen(ORBITA_STORAGE . '/update.lock', 'c'); if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) throw new RuntimeException('Aktualizácia už beží.');
    $tmp = ORBITA_STORAGE . '/tmp/upd-' . bin2hex(random_bytes(6)); @mkdir($tmp, 0750, true); $backup = null; $started = false;
    try {
        $root = upd_extract($zipFile, $tmp); $new = upd_version_of($root);
        if ($new === '') throw new RuntimeException('V balíku sa nenašla verzia Orbity.');
        if (version_compare($new, ORBITA_VERSION, '<=')) throw new RuntimeException("Balík ($new) nie je novší než nainštalovaná verzia (" . ORBITA_VERSION . ').');
        $files = upd_files($root);
        foreach ($files as $rel) if (str_ends_with($rel, '.php')) { try { token_get_all((string)file_get_contents("$root/$rel"), TOKEN_PARSE); } catch (ParseError $e) { throw new RuntimeException("$rel v balíku obsahuje chybu v kóde, nič som nezmenil."); } }
        $backup = upd_backup($files); $started = true;
        foreach ($files as $rel) {
            $dest = ORBITA_ROOT . '/' . $rel; if (!is_dir(dirname($dest)) && !@mkdir(dirname($dest), 0755, true)) throw new RuntimeException("Nepodarilo sa vytvoriť priečinok pre $rel (práva).");
            $t = $dest . '.upd-' . bin2hex(random_bytes(3));
            if (!@copy("$root/$rel", $t) || !@rename($t, $dest)) { @unlink($t); throw new RuntimeException("Nepodarilo sa zapísať $rel (práva na súbory)."); }
            if (function_exists('opcache_invalidate') && str_ends_with($rel, '.php')) @opcache_invalidate($dest, true);
        }
        set_setting('update_info', ''); cache_purge();
        return $new;
    } catch (Throwable $e) {
        if ($started && $backup) { upd_restore($backup); }
        throw $e;
    } finally { upd_rmdir($tmp); flock($lock, LOCK_UN); fclose($lock); }
}

function admin_update(bool $post): void {
    $info = upd_info();
    if ($post) {
        $do = (string)($_POST['do'] ?? '');
        try {
            if ($do === 'check') { $r = upd_check(); flash($r['ok'] ? (upd_available() ? 'Je dostupná novšia verzia ' . $r['version'] . ' (máte ' . ORBITA_VERSION . ').' : 'Používate najnovšiu verziu. Server aktualizácií ponúka ' . $r['version'] . ', nainštalovaná je ' . ORBITA_VERSION . '.') : $r['error'], $r['ok'] ? 'ok' : 'err'); }
            elseif ($do === 'settings') {
                $u = trim((string)($_POST['update_url'] ?? '')); if ($u !== '' && !preg_match('~^https://[^\s]+$~', $u)) throw new RuntimeException('Adresa musí začínať https://');
                set_setting('update_url', $u); set_setting('update_auto', empty($_POST['auto']) ? '0' : '1'); set_setting('update_info', ''); flash('Nastavenia uložené.');
            } elseif ($do === 'install') {
                $i = upd_available(); if (!$i) throw new RuntimeException('Nie je dostupná žiadna novšia verzia. Skontrolujte aktualizácie.');
                $raw = wp_safe_download($i['zip'], 40_000_000, true); if (!$raw) throw new RuntimeException('Balík sa nepodarilo stiahnuť.');
                $f = ORBITA_STORAGE . '/tmp/dl-' . bin2hex(random_bytes(5)) . '.zip'; @mkdir(dirname($f), 0750, true); file_put_contents($f, $raw);
                try { $v = upd_apply($f, $i['sha256']); } finally { @unlink($f); }
                flash("Orbita bola aktualizovaná na verziu $v. Databáza sa doplní pri nasledujúcom načítaní.");
            } elseif ($do === 'upload') {
                $f = $_FILES['pkg'] ?? null; if (!$f || $f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Súbor sa nenahral (limit ' . ini_get('upload_max_filesize') . ').');
                $v = upd_apply($f['tmp_name']); flash("Orbita bola aktualizovaná na verziu $v.");
            }
        } catch (Throwable $e) { flash('Aktualizácia zlyhala: ' . $e->getMessage(), 'err'); }
        redirect('admin/update');
    }
    $av = upd_available(); $auto = setting('update_auto', '1') === '1';
    $o = '<div class="top"><div><div class="mono">Systém</div><h1>Aktualizácie</h1></div><form method="post">' . csrf_field() . '<button class="btn ' . ($av ? 'bad' : ($info && !empty($info['ok']) ? 'good' : '')) . '" name="do" value="check">' . ($av ? 'Dostupná aktualizácia ' . e($av['version']) : ($info && !empty($info['ok']) ? '✓ Aktuálna verzia, skontrolovať znova' : 'Skontrolovať aktualizácie')) . '</button></form></div>';
    $o .= '<div class="card" style="margin-bottom:16px"><div class="row" style="justify-content:space-between"><div><div class="mono">Nainštalovaná verzia</div><h2 style="margin:4px 0 0;font:300 28px Outfit,sans-serif">Orbita ' . e(ORBITA_VERSION) . '</h2></div>'
        . ($av ? '<span class="tag">Dostupná ' . e($av['version']) . '</span>' : ($info && !empty($info['ok']) ? '<span class="ok">● Najnovšia verzia (server ponúka ' . e($info['version']) . ')</span>' : '')) . '</div>';
    if ($av) $o .= ($av['notes'] ? '<p class="mut" style="white-space:pre-wrap">' . e($av['notes']) . '</p>' : '') . '<form method="post" style="margin-top:12px">' . csrf_field() . '<button class="btn bad" name="do" value="install" onclick="return confirm(\'Aktualizovať Orbitu na ' . e($av['version']) . '? Pred zmenou sa vytvorí záloha kódu.\')">Aktualizovať na ' . e($av['version']) . '</button> <span class="mut" style="font-size:13px">Pred zmenou sa vytvorí záloha kódu v storage/backup (databáza a nahraté súbory sa nemenia).</span></form>';
    elseif ($info && empty($info['ok']) && !empty($info['error'])) $o .= '<p class="bad">' . e($info['error']) . '</p>';
    elseif (!$info) $o .= '<p class="mut">Dostupnosť novej verzie ešte nebola overená.</p>';
    if ($info) $o .= '<p class="mut" style="font-size:12px;margin:10px 0 0">Naposledy skontrolované: ' . e(date('j. n. Y H:i', (int)$info['at'])) . '</p>';
    $o .= '</div><form class="card" method="post" enctype="multipart/form-data" style="margin-bottom:16px">' . csrf_field() . '<h3 style="margin-bottom:10px">Ručná aktualizácia zo súboru</h3><p class="mut" style="font-size:14px">Nahrajte balík <code>orbita-update-X.Y.Z.zip</code>. Povolená je len novšia verzia.</p><div class="row"><input type="file" name="pkg" accept=".zip" required aria-label="Balík aktualizácie"><button class="btn p" name="do" value="upload">Nahrať a aktualizovať</button></div></form>'
        . '<form class="card" method="post">' . csrf_field() . '<h3 style="margin-bottom:10px">Nastavenia</h3><div class="f"><label for="uu">Adresa manifestu aktualizácií (https)</label><input id="uu" name="update_url" value="' . e(setting('update_url', '')) . '" placeholder="' . e(UPD_DEFAULT_URL) . '"></div>'
        . '<label class="row" style="gap:8px"><input type="checkbox" name="auto" value="1"' . ($auto ? ' checked' : '') . '> Kontrolovať novú verziu automaticky (raz za 12 hodín pri otvorení prehľadu)</label>'
        . '<p class="mut" style="font-size:13px">Manifest je JSON: <code>{"version":"1.5.0","zip":"https://…/orbita-update-1.5.0.zip","sha256":"…","notes":"…"}</code>. Balík sa nainštaluje len ak súhlasí sha256. Na server sa neposielajú žiadne údaje o vašom webe.</p><button class="btn s" name="do" value="settings">Uložiť</button></form>';
    admin_layout('Aktualizácie', 'update', $o);
}
