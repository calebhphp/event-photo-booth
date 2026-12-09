<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

// Photos live outside the web root. Anyone may load a photo that is on the wall;
// everything else needs the staff PIN (or the BOOTH_DEMO preview).
$file = (string) ($_GET['f'] ?? '');
if (!preg_match('/^[a-f0-9]{32}\.png$/', $file)) {
    http_response_code(404);
    exit;
}
$allowed = booth()->isOnWall($file) || ((is_staff() || $config['demo']) && booth()->photoExists($file));
$path = $config['storage'] . '/photos/' . $file;
if (!$allowed || !is_file($path)) {
    http_response_code(404);
    exit;
}
session_write_close();
header('Content-Type: image/png');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=60');
header('Content-Length: ' . filesize($path));
readfile($path);
