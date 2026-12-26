<?php
declare(strict_types=1);
// Inštalácia pluginov a tém zo ZIP súboru. Archív sa najprv rozbalí do dočasného priečinka a overí, až potom nahradí cieľ.

const PKG_EXT = ['php', 'json', 'css', 'js', 'md', 'txt', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'avif', 'svg', 'ico', 'woff', 'woff2', 'html'];
const PKG_CORE = ['plugin' => ['seo', 'mcp', 'starcache', 'code-injector'], 'theme' => ['default', 'light']]; // dodávané súčasti: nemožno zmazať

function pkg_dir(string $kind): string { return ORBITA_ROOT . ($kind === 'theme' ? '/themes' : '/plugins'); }
function pkg_rmdir(string $d): void {
    if (!is_dir($d)) return;
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($d, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $f) $f->isDir() && !$f->isLink() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
    @rmdir($d);
}

/** @return array{slug:string,name:string,version:string,files:int} */
function pkg_install(string $zipFile, string $kind): array {
    if (!class_exists('ZipArchive')) throw new RuntimeException('Na serveri chýba PHP rozšírenie zip.');
    $manifestName = $kind === 'theme' ? 'theme.json' : 'plugin.json';
    $z = new ZipArchive();
    if ($z->open($zipFile) !== true) throw new RuntimeException('Súbor nie je platný ZIP archív.');
    if ($z->numFiles < 1 || $z->numFiles > 600) throw new RuntimeException('Archív má neprijateľný počet súborov.');
    // 1) zoznam a korene
    $names = []; $total = 0;
    for ($i = 0; $i < $z->numFiles; $i++) {
        $st = $z->statIndex($i); $n = str_replace('\\', '/', (string)$st['name']);
        if ($n === '' || str_ends_with($n, '/') || str_starts_with($n, '__MACOSX/') || basename($n) === '.DS_Store') continue;
        if (str_contains($n, "\0") || str_starts_with($n, '/') || preg_match('~(^|/)\.\.?(/|$)~', $n) || preg_match('~^[A-Za-z]:~', $n)) throw new RuntimeException('Archív obsahuje nebezpečnú cestu: ' . $n);
        $total += (int)$st['size']; $names[$i] = $n;
    }
    if (!$names) throw new RuntimeException('Archív je prázdny.');
    if ($total > 25_000_000) throw new RuntimeException('Archív je po rozbalení väčší než 25 MB.');
    // manifest hľadáme v koreni alebo najviac o dve úrovne hlbšie (napr. archív s priečinkom navyše)
    $mi = false; $prefix = ''; $best = 99;
    foreach ($names as $i => $n) {
        if (basename($n) !== $manifestName) continue;
        $d = substr_count($n, '/'); if ($d <= 2 && $d < $best) { $best = $d; $mi = $i; $prefix = $d === 0 ? '' : dirname($n) . '/'; }
    }
    if ($mi === false) {
        $wp = false; foreach ($names as $n) if (preg_match('~(^|/)style\.css$~', $n) && ($c = (string)$z->getFromName(str_replace('\\', '/', $n))) && preg_match('~Theme Name:|Plugin Name:~', substr($c, 0, 2000))) $wp = true;
        $wp = $wp || (bool)array_filter($names, fn($n) => preg_match('~^[^/]+/[^/]+\.php$~', $n) && ($c = (string)$z->getFromName($n)) && str_contains(substr($c, 0, 2000), 'Plugin Name:'));
        $list = implode(', ', array_slice(array_values($names), 0, 6));
        throw new RuntimeException("V archíve chýba súbor $manifestName." . ($wp ? ' Vyzerá to na balík pre WordPress, ten v Orbite nefunguje.' : '') . " Našiel som: $list" . (count($names) > 6 ? ', …' : '') . '. Balík pre Orbitu musí mať ' . $manifestName . ' v koreni archívu alebo v jednom priečinku.');
    }
    $man = json_decode((string)$z->getFromIndex($mi), true);
    if (!is_array($man) || empty($man['name'])) throw new RuntimeException("$manifestName je neplatný (chýba pole name).");
    $slug = strtolower((string)($man['slug'] ?? ($prefix !== '' ? basename(rtrim($prefix, '/')) : slugify((string)$man['name']))));
    if (!preg_match('/^[a-z0-9][a-z0-9_-]{1,40}$/', $slug)) throw new RuntimeException('Neplatný identifikátor (slug): ' . $slug);
    // 2) rozbalenie do dočasného priečinka
    $tmp = ORBITA_STORAGE . '/tmp/' . bin2hex(random_bytes(6));
    if (!is_dir($tmp) && !@mkdir($tmp, 0750, true)) throw new RuntimeException('Dočasný priečinok storage/tmp sa nepodarilo vytvoriť.');
    $cnt = 0;
    try {
        foreach ($names as $i => $n) {
            $rel = $prefix !== '' ? substr($n, strlen($prefix)) : $n;
            if ($rel === '' || str_starts_with($n, $prefix) === false) continue;
            $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
            if (!in_array($ext, PKG_EXT, true) || str_starts_with(basename($rel), '.')) throw new RuntimeException('Nepovolený typ súboru v archíve: ' . $rel);
            $dest = $tmp . '/' . $rel;
            if (!is_dir(dirname($dest)) && !@mkdir(dirname($dest), 0750, true)) throw new RuntimeException('Nepodarilo sa vytvoriť priečinok pre ' . $rel);
            $in = $z->getStream($z->getNameIndex($i)); if (!$in) throw new RuntimeException('Nepodarilo sa prečítať ' . $rel);
            $out = fopen($dest, 'wb'); $w = 0;
            while (!feof($in)) { $b = fread($in, 65536); $w += strlen($b); if ($w > 10_000_000) throw new RuntimeException('Súbor je príliš veľký: ' . $rel); fwrite($out, $b); }
            fclose($in); fclose($out); $cnt++;
        }
        if ($kind === 'theme' && !is_file("$tmp/style.css") && !is_file("$tmp/layout.php")) throw new RuntimeException('Téma musí obsahovať style.css alebo layout.php.');
        if ($kind === 'plugin' && !is_file("$tmp/plugin.php")) throw new RuntimeException('Plugin musí obsahovať súbor plugin.php.');
        foreach (['plugin.php', 'layout.php', 'functions.php'] as $f) if (is_file("$tmp/$f")) { // kontrola syntaxe bez spustenia kódu
            try { token_get_all((string)file_get_contents("$tmp/$f"), TOKEN_PARSE); } catch (ParseError $e) { throw new RuntimeException("$f obsahuje chybu v kóde (riadok {$e->getLine()}): " . $e->getMessage()); }
        }
        // 3) výmena
        $target = pkg_dir($kind) . '/' . $slug; $bak = null;
        if (is_dir($target)) { $bak = $target . '.old-' . bin2hex(random_bytes(3)); if (!@rename($target, $bak)) throw new RuntimeException('Existujúci priečinok sa nepodarilo nahradiť (práva).'); }
        if (!@rename($tmp, $target)) { if ($bak) @rename($bak, $target); throw new RuntimeException('Priečinok sa nepodarilo presunúť na miesto (práva na ' . basename(pkg_dir($kind)) . '/).'); }
        if ($bak) pkg_rmdir($bak);
    } finally { pkg_rmdir($tmp); $z->close(); }
    return ['slug' => $slug, 'name' => (string)$man['name'], 'version' => (string)($man['version'] ?? '?'), 'files' => $cnt];
}

function pkg_delete(string $kind, string $slug): void {
    if (!preg_match('/^[a-z0-9][a-z0-9_-]{1,40}$/', $slug) || !is_dir(pkg_dir($kind) . '/' . $slug)) throw new RuntimeException('Neexistuje.');
    if (in_array($slug, PKG_CORE[$kind], true)) throw new RuntimeException('Dodávanú súčasť nemožno zmazať' . ($kind === 'plugin' ? ', len vypnúť.' : '.'));
    pkg_rmdir(pkg_dir($kind) . '/' . $slug);
}

function themes_available(): array {
    $out = [];
    foreach (glob(ORBITA_ROOT . '/themes/*/theme.json') ?: [] as $f) {
        $slug = basename(dirname($f)); if (!preg_match('/^[a-z0-9][a-z0-9_-]{1,40}$/', $slug)) continue;
        $m = json_decode((string)file_get_contents($f), true);
        if (is_array($m)) $out[$slug] = $m + ['name' => $slug, 'version' => '?', 'description' => '', 'author' => ''];
    }
    return $out;
}
function active_theme(): string {
    $t = setting('theme', 'default');
    return preg_match('/^[a-z0-9][a-z0-9_-]{1,40}$/', $t) && is_dir(ORBITA_ROOT . "/themes/$t") ? $t : 'default';
}
