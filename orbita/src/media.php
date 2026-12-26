<?php
declare(strict_types=1);
// Správa médií: úprava obrázka (zmena veľkosti, prevod na WebP) s opravou odkazov v obsahu.

/** Prekóduje obrázok: voliteľne zmenší (dlhšia strana max $maxSide, 0 = bez zmeny) a uloží ako webp/jpeg/png. */
function img_process(string $file, array $info, int $maxSide, string $fmt): ?string {
    if (!function_exists('imagewebp') || !function_exists('imagecreatefromwebp')) return null;
    [$w, $h] = $info;
    if ($w < 1 || $h < 1 || $w * $h > 60_000_000) return null;
    $lim = ini_get('memory_limit'); $lim = $lim === '-1' ? PHP_INT_MAX : (int)$lim * (str_ends_with(strtolower($lim), 'g') ? 1073741824 : (str_ends_with(strtolower($lim), 'm') ? 1048576 : (str_ends_with(strtolower($lim), 'k') ? 1024 : 1)));
    if ($lim > 0 && $w * $h * 6 > $lim - memory_get_usage()) return null;
    $im = match ($info['mime']) { 'image/png' => @imagecreatefrompng($file), 'image/jpeg' => @imagecreatefromjpeg($file), 'image/webp' => @imagecreatefromwebp($file), default => false };
    if (!$im) return null;
    if ($info['mime'] === 'image/jpeg' && function_exists('exif_read_data')) {
        $rot = [3 => 180, 6 => -90, 8 => 90][(int)(@exif_read_data($file)['Orientation'] ?? 1)] ?? 0;
        if ($rot && ($r = imagerotate($im, $rot, 0))) $im = $r;
    }
    $w = imagesx($im); $h = imagesy($im); $max = $maxSide > 0 ? min($maxSide, IMG_MAX_SIDE) : IMG_MAX_SIDE;
    if (max($w, $h) > $max) { $k = $max / max($w, $h); if ($s = imagescale($im, max(1, (int)round($w * $k)), max(1, (int)round($h * $k)), IMG_BICUBIC)) $im = $s; }
    imagepalettetotruecolor($im); imagealphablending($im, false); imagesavealpha($im, true);
    ob_start();
    $ok = $fmt === 'webp' ? imagewebp($im, null, IMG_WEBP_QUALITY) : ($fmt === 'png' ? imagepng($im, null, 9) : imagejpeg($im, null, 85));
    $out = (string)ob_get_clean();
    return $ok && $out !== '' ? $out : null;
}

function media_ext(string $f): string { return strtolower(pathinfo($f, PATHINFO_EXTENSION)); }

/** Upraví médium. Vráti [zmenené, správa]. $toWebp: previesť JPG/PNG na WebP; $maxSide: 0 = nemeniť rozmery. */
function media_optimize(array $m, int $maxSide, bool $toWebp, bool $force = false): array {
    $dir = ORBITA_ROOT . '/uploads/'; $path = $dir . $m['filename'];
    if (!is_file($path)) return [false, 'Súbor chýba.'];
    $info = @getimagesize($path); if (!$info) return [false, 'Nie je obrázok.'];
    $ext = media_ext($m['filename']); $isRaster = in_array($info['mime'], ['image/jpeg', 'image/png', 'image/webp'], true);
    if (!$isRaster) return [false, 'Tento formát sa nedá upravovať (GIF a AVIF sa nemenia).'];
    $same = ['image/jpeg' => 'jpeg', 'image/png' => 'png', 'image/webp' => 'webp'][$info['mime']]; $fmt = $toWebp ? 'webp' : $same;
    $shrink = $maxSide > 0 && max($info[0], $info[1]) > $maxSide;
    if (!$shrink && $fmt === $same && max($info[0], $info[1]) <= IMG_MAX_SIDE) return [false, 'Bez zmeny.'];
    $bytes = img_process($path, $info, $maxSide, $fmt);
    if ($bytes === null) return [false, 'Obrázok sa nepodarilo spracovať (chýba GD/WebP alebo je príliš veľký).'];
    $old = filesize($path);
    if (!$shrink && !$force && strlen($bytes) >= $old) return [false, 'Už je optimálny (WebP by nebol menší).'];
    $newExt = $fmt === 'jpeg' ? 'jpg' : $fmt; $curExt = $ext === 'jpeg' ? 'jpg' : $ext;
    $newName = $newExt === $curExt ? $m['filename'] : preg_replace('/\.[A-Za-z0-9]+$/', '', $m['filename']) . '.' . $newExt;
    if ($newName !== $m['filename'] && is_file($dir . $newName)) $newName = preg_replace('/\.[A-Za-z0-9]+$/', '', $m['filename']) . '-' . bin2hex(random_bytes(2)) . '.' . $newExt;
    if (file_put_contents($dir . $newName, $bytes) === false) return [false, 'Súbor sa nepodarilo zapísať.'];
    if ($newName !== $m['filename']) {
        @unlink($path);
        foreach (['body', 'excerpt'] as $col) q("UPDATE posts SET $col = REPLACE($col, ?, ?) WHERE $col LIKE ?", ['uploads/' . $m['filename'], 'uploads/' . $newName, '%uploads/' . $m['filename'] . '%']);
        q('UPDATE posts SET cover=? WHERE cover=?', [$newName, $m['filename']]); q('UPDATE posts SET seo_image=? WHERE seo_image=?', [$newName, $m['filename']]);
    }
    $ni = @getimagesize($dir . $newName);
    q('UPDATE media SET filename=?, mime=?, size=? WHERE id=?', [$newName, (string)($ni['mime'] ?? 'image/webp'), strlen($bytes), $m['id']]);
    return [true, 'Ušetrené ' . max(0, (int)round(($old - strlen($bytes)) / 1024)) . ' kB'];
}

function media_candidates(): array { return array_values(array_filter(rows('SELECT * FROM media ORDER BY id DESC'), fn($m) => in_array(media_ext($m['filename']), ['jpg', 'jpeg', 'png'], true))); }
function media_fmt_size(int $b): string { return $b >= 1048576 ? round($b / 1048576, 1) . ' MB' : max(1, (int)round($b / 1024)) . ' kB'; }
