<?php
/**
 * Serveert de film en het stilstaande beeld uit de map media/ (naast dit bestand).
 * Oud adres media.php?file=... blijft zo werken; nieuw is gewoon media/<bestand>.
 * Werkt in elke opzet (Docker, XAMPP, Herd, submap), met ondersteuning voor
 * doorspoelen (HTTP Range).
 *
 *   media.php?file=oudegracht-film-v1.mp4
 */
declare(strict_types=1);

$types = ['mp4' => 'video/mp4', 'webm' => 'video/webm', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];

$name = basename((string) ($_GET['file'] ?? ''));          // geen mappen, alleen een bestandsnaam
$ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
$dir = realpath(__DIR__ . '/media');
$file = $dir ? realpath($dir . '/' . $name) : false;

if ($name === '' || !isset($types[$ext]) || !$file || !str_starts_with($file, $dir . DIRECTORY_SEPARATOR) || !is_file($file)) {
    http_response_code(404);
    exit('Bestand niet gevonden.');
}

$size = filesize($file);
$start = 0;
$end = $size - 1;

header('Content-Type: ' . $types[$ext]);
header('Accept-Ranges: bytes');
header('Cache-Control: public, max-age=86400');
header('X-Content-Type-Options: nosniff');

if (preg_match('/bytes=(\d*)-(\d*)/', $_SERVER['HTTP_RANGE'] ?? '', $m)) {
    $start = $m[1] === '' ? max(0, $size - (int) $m[2]) : (int) $m[1];
    $end = ($m[1] !== '' && $m[2] !== '') ? min((int) $m[2], $size - 1) : $size - 1;
    if ($start > $end || $start >= $size) {
        http_response_code(416);
        header("Content-Range: bytes */$size");
        exit;
    }
    http_response_code(206);
    header("Content-Range: bytes $start-$end/$size");
}
header('Content-Length: ' . ($end - $start + 1));

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') {
    exit;
}

@set_time_limit(0);
while (ob_get_level() > 0) {
    ob_end_clean();
}
$fh = fopen($file, 'rb');
fseek($fh, $start);
$left = $end - $start + 1;
while ($left > 0 && !feof($fh) && !connection_aborted()) {
    $chunk = fread($fh, (int) min(1 << 16, $left));
    if ($chunk === false) {
        break;
    }
    echo $chunk;
    flush();
    $left -= strlen($chunk);
}
fclose($fh);
