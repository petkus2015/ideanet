<?php
/**
 * Orbita – diagnostika inštalácie
 * Nahrajte tento súbor vedľa index.php a otvorte ho v prehliadači.
 * Po vyriešení problému ho, prosím, zmažte.
 */
declare(strict_types=1);
header('Content-Type: text/html; charset=utf-8');

$root = __DIR__;
$zaklad = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
$host = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost');
$ok = []; $zle = []; $info = [];
$zapis = function (bool $dobre, string $text) use (&$ok, &$zle, &$info): void { $dobre ? $ok[] = $text : $zle[] = $text; };
$pozn = function (bool $dobre, string $text) use (&$ok, &$info): void { $dobre ? $ok[] = $text : $info[] = $text; };

// ── PHP ────────────────────────────────────────────────────────────────
$zapis(version_compare(PHP_VERSION, '8.1', '>='), 'PHP ' . PHP_VERSION . (version_compare(PHP_VERSION, '8.1', '>=') ? '' : ' — Orbita potrebuje aspoň 8.1'));
foreach (['mbstring' => 'práca s textom', 'dom' => 'čistenie HTML', 'pdo' => 'databáza'] as $m => $naco)
    $zapis(extension_loaded($m), "Rozšírenie $m ($naco)");
$ovladace = array_values(array_intersect(['sqlite', 'mysql', 'pgsql'], PDO::getAvailableDrivers()));
$zapis((bool)$ovladace, 'Databázové ovládače: ' . ($ovladace ? implode(', ', $ovladace) : 'žiadny'));
foreach (['gd' => 'prevod obrázkov na WebP', 'intl' => 'triedenie podľa abecedy'] as $m => $naco)
    if (!extension_loaded($m)) $info[] = "Rozšírenie $m chýba ($naco) — Orbita beží aj bez neho.";

// ── Súbory a práva ─────────────────────────────────────────────────────
$nainstalovane = is_file($root . '/storage/config.php');
$pozn($nainstalovane, $nainstalovane ? 'Orbita je nainštalovaná (storage/config.php existuje)' : 'Orbita zatiaľ nie je nainštalovaná — otvorte install.php');
foreach (['storage', 'uploads'] as $d) {
    if (!is_dir($root . '/' . $d)) { $zle[] = "Chýba priečinok $d/"; continue; }
    $zapis(is_writable($root . '/' . $d), "Priečinok $d/ je zapisovateľný");
}
$zapis(is_file($root . '/.htaccess'), 'Súbor .htaccess je nahratý');

// ── Prepisovanie adries ────────────────────────────────────────────────
function skus(string $url): ?int {
    $c = function_exists('curl_init') ? curl_init($url) : null;
    if ($c) {
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 6, CURLOPT_FOLLOWLOCATION => false, CURLOPT_SSL_VERIFYPEER => false]);
        curl_exec($c);
        $kod = (int)curl_getinfo($c, CURLINFO_HTTP_CODE);
        curl_close($c);
        return $kod ?: null;
    }
    $h = @get_headers($url);
    return $h && preg_match('~\s(\d{3})\s~', $h[0], $m) ? (int)$m[1] : null;
}
$adrAdmin = $host . $zaklad . '/admin';
$adrZaloha = $host . $zaklad . '/index.php/admin';
$kodA = skus($adrAdmin);
$kodB = skus($adrZaloha);
$prepisFunguje = $kodA !== null && $kodA < 400;
$zalohaFunguje = $kodB !== null && $kodB < 400;

// ── Téma ───────────────────────────────────────────────────────────────
$temy = [];
foreach (glob($root . '/themes/*/theme.json') ?: [] as $f) {
    $m = json_decode((string)file_get_contents($f), true);
    $temy[basename(dirname($f))] = is_array($m) && !empty($m['name']) ? $m['name'] : basename(dirname($f));
}
$aktivna = '';
if ($nainstalovane) {
    try {
        $cfg = require $root . '/storage/config.php';
        $db = $cfg['db'] ?? [];
        $pdo = match ($db['driver'] ?? '') {
            'sqlite' => new PDO('sqlite:' . $db['path']),
            'mysql' => new PDO("mysql:host={$db['host']};port={$db['port']};dbname={$db['name']};charset=utf8mb4", $db['user'], $db['pass']),
            'pgsql' => new PDO("pgsql:host={$db['host']};port={$db['port']};dbname={$db['name']}", $db['user'], $db['pass']),
            default => null,
        };
        if ($pdo) {
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $aktivna = (string)($pdo->query("SELECT v FROM settings WHERE k='theme'")->fetchColumn() ?: '');
            $spravcov = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
            $zapis($spravcov > 0, "Účtov správcu v databáze: $spravcov");
        }
    } catch (Throwable $e) {
        $zle[] = 'Databáza sa neotvorila: ' . $e->getMessage();
    }
}

$e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
?><!doctype html>
<html lang="sk"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Orbita – diagnostika</title>
<style>
 body{margin:0;background:#05070A;color:#E8EDF3;font:15px/1.6 system-ui,-apple-system,Segoe UI,sans-serif}
 .w{max-width:760px;margin:0 auto;padding:40px 20px 80px}
 h1{font-size:26px;margin:0 0 6px}h2{font-size:17px;margin:34px 0 10px}
 .mut{color:#8A98A8}
 .box{background:#0A0E13;border:1px solid rgba(255,255,255,.1);border-radius:14px;padding:16px 18px;margin:10px 0}
 ul{margin:0;padding-left:20px}li{margin:4px 0}
 .ok{color:#3CFFD0}.bad{color:#FF7A7A}.warn{color:#FFC978}
 a.btn{display:inline-block;margin:6px 8px 0 0;padding:10px 16px;border-radius:10px;background:#3CFFD0;color:#05070A;font-weight:600;text-decoration:none}
 a.btn.alt{background:transparent;border:1px solid rgba(255,255,255,.25);color:#E8EDF3}
 code{background:rgba(255,255,255,.07);padding:2px 6px;border-radius:5px;font-size:13px}
</style></head><body><div class="w">
<h1>Orbita — diagnostika</h1>
<p class="mut">Kontrola servera, inštalácie a adresy administrácie.</p>

<h2>Administrácia</h2>
<div class="box">
<?php if ($prepisFunguje): ?>
  <p class="ok">✓ Adresy fungujú normálne. Administrácia je tu:</p>
  <p><a class="btn" href="<?= $e($adrAdmin) ?>">Otvoriť administráciu</a></p>
<?php elseif ($zalohaFunguje): ?>
  <p class="warn">! Hosting nemá zapnuté prepisovanie adries (mod_rewrite alebo <code>AllowOverride</code>), preto <code><?= $e($zaklad) ?>/admin</code> hlási chybu <?= $e($kodA ?? '—') ?>.</p>
  <p>Funguje náhradná adresa cez <code>index.php</code>:</p>
  <p><a class="btn" href="<?= $e($adrZaloha) ?>">Otvoriť administráciu</a></p>
  <p class="mut">Trvalé riešenie: požiadajte hosting o zapnutie <code>mod_rewrite</code> a <code>AllowOverride All</code>. Na nginxe treba pravidlo <code>try_files $uri $uri/ /index.php?$query_string;</code></p>
<?php elseif ($kodA === null && $kodB === null): ?>
  <p class="warn">! Server sa nevie spýtať sám seba (odchádzajúce spojenia sú zakázané alebo beží jednovláknovo), preto adresu neviem overiť. Skúste obe adresy otvoriť ručne — stačí, keď funguje jedna:</p>
  <p><a class="btn" href="<?= $e($adrAdmin) ?>">/admin</a><a class="btn alt" href="<?= $e($adrZaloha) ?>">/index.php/admin</a></p>
<?php else: ?>
  <p class="bad">✗ Administrácia neodpovedá (<?= $e($adrAdmin) ?> → <?= $e($kodA ?? 'bez odpovede') ?>, <?= $e($adrZaloha) ?> → <?= $e($kodB ?? 'bez odpovede') ?>).</p>
  <p class="mut">Skúste obe adresy otvoriť ručne:</p>
  <p><a class="btn" href="<?= $e($adrAdmin) ?>">/admin</a><a class="btn alt" href="<?= $e($adrZaloha) ?>">/index.php/admin</a></p>
<?php endif; ?>
<?php if (!$nainstalovane): ?>
  <p class="warn">! Orbita ešte nie je nainštalovaná: <a href="<?= $e($host . $zaklad) ?>/install.php">spustiť inštaláciu</a></p>
<?php endif; ?>
</div>

<h2>Téma</h2>
<div class="box">
  <?php if ($temy): ?>
    <ul><?php foreach ($temy as $slug => $nazov): ?>
      <li><?= $e($nazov) ?> <code><?= $e($slug) ?></code><?= $aktivna === $slug ? ' <span class="ok">— zapnutá</span>' : '' ?></li>
    <?php endforeach; ?></ul>
    <?php if ($aktivna === ''): ?><p class="mut">Žiadna téma nie je zapnutá — Orbita vykresľuje vstavaný vzhľad. Zapnete ju v <em>Nastavenia → Vzhľad (téma)</em>.</p><?php endif; ?>
  <?php else: ?>
    <p class="mut">Priečinok <code>themes/</code> je prázdny alebo chýba.</p>
  <?php endif; ?>
</div>

<h2>Server</h2>
<div class="box"><ul>
  <?php foreach ($ok as $r): ?><li><span class="ok">✓</span> <?= $e($r) ?></li><?php endforeach; ?>
  <?php foreach ($zle as $r): ?><li><span class="bad">✗</span> <?= $e($r) ?></li><?php endforeach; ?>
  <?php foreach ($info as $r): ?><li><span class="warn">!</span> <?= $e($r) ?></li><?php endforeach; ?>
</ul></div>

<p class="mut">Hotovo? Tento súbor, prosím, zo servera zmažte.</p>
</div></body></html>
