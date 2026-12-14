<?php
// Public feed of the upcoming sales moments that the team entered in the portal (admin/).
// agenda.js on the home page combines this with data/agenda.csv.
declare(strict_types=1);

require __DIR__ . '/agenda-store.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, max-age=0');
header('X-Content-Type-Options: nosniff');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    echo '[]';
    exit;
}

echo json_encode(upcomingMoments(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
