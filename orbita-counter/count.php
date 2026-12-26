<?php
declare(strict_types=1);
// Globálne počítadlo inštalácií Orbita CMS. Nahrajte na server (napr. https://ideanet.sk/orbita/count.php).
// Ukladá len náhodné ID inštalácie (32 hex znakov), verziu a čas. Žiadnu adresu webu, e-mail ani IP adresu.
//   POST id=<32 hex>&v=<verzia>            → započíta inštaláciu (opakovane sa nezapočíta dvakrát)
//   POST id=<32 hex>&forget=1               → odstráni inštaláciu z počítadla
//   GET                                     → {"installs":N}
header('Content-Type: application/json; charset=utf-8'); header('X-Content-Type-Options: nosniff');
$dir = __DIR__ . '/count-data'; if (!is_dir($dir)) { @mkdir($dir, 0750, true); @file_put_contents($dir . '/.htaccess', "Require all denied\nDeny from all\n"); }
try {
    $db = new PDO('sqlite:' . $dir . '/installs.sqlite'); $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec('CREATE TABLE IF NOT EXISTS installs (id TEXT PRIMARY KEY, v TEXT, first_seen INTEGER, last_seen INTEGER)');
    $db->exec('CREATE TABLE IF NOT EXISTS rl (h TEXT, ts INTEGER)');
} catch (Throwable $e) { http_response_code(500); exit('{"error":"db"}'); }
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $h = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . __FILE__); $db->prepare('DELETE FROM rl WHERE ts<?')->execute([time() - 3600]);
    $c = $db->prepare('SELECT COUNT(*) FROM rl WHERE h=?'); $c->execute([$h]);
    if ((int)$c->fetchColumn() >= 30) { http_response_code(429); exit('{"error":"rate"}'); }
    $db->prepare('INSERT INTO rl (h, ts) VALUES (?, ?)')->execute([$h, time()]);
    $id = (string)($_POST['id'] ?? ''); $v = (string)($_POST['v'] ?? '');
    if (!preg_match('/^[a-f0-9]{32}$/', $id)) { http_response_code(400); exit('{"error":"id"}'); }
    if (!empty($_POST['forget'])) { $db->prepare('DELETE FROM installs WHERE id=?')->execute([$id]); }
    else {
        if (!preg_match('/^\d{1,3}\.\d{1,3}\.\d{1,3}$/', $v)) $v = '';
        $db->prepare('INSERT OR IGNORE INTO installs (id, v, first_seen, last_seen) VALUES (?, ?, ?, ?)')->execute([$id, $v, time(), time()]);
        $db->prepare('UPDATE installs SET v=?, last_seen=? WHERE id=?')->execute([$v, time(), $id]);
    }
} else header('Cache-Control: public, max-age=300');
echo json_encode(['installs' => (int)$db->query('SELECT COUNT(*) FROM installs')->fetchColumn()]);
