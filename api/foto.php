<?php
// Shows a website photo: the team's replacement from the portal, or the original in assets/.
// Browsers check every time whether it changed (ETag), so a new photo shows immediately.
declare(strict_types=1);

require __DIR__ . '/agenda-store.php';
require __DIR__ . '/foto-store.php';

$name = $_GET['f'] ?? '';
if (!is_string($name) || !isset(FOTOS[$name]) || !is_file($file = fotoFile($name))) {
    http_response_code(404);
    exit;
}

clearstatcache();
$etag = '"' . md5($file . '|' . filemtime($file) . '|' . filesize($file)) . '"';
header('ETag: ' . $etag);
header('Cache-Control: no-cache');
header('X-Content-Type-Options: nosniff');
if (str_contains($_SERVER['HTTP_IF_NONE_MATCH'] ?? '', trim($etag, '"'))) {
    http_response_code(304);
    exit;
}
header('Content-Type: image/jpeg');
header('Content-Length: ' . filesize($file));
readfile($file);
