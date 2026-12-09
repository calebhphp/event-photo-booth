<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

// Illustrated placeholder person (no real faces), used in demo mode in place of the camera.
// ?framed=1 returns a page with the event frame on top, used to render the sample wall photos.
if (!$config['demo']) {
    http_response_code(404);
    exit;
}
$variant = (int) ($_GET['v'] ?? 0);
if (isset($_GET['framed'])) {
    echo '<!doctype html><meta charset="utf-8"><style>*{margin:0}body{width:1280px;height:960px;position:relative;overflow:hidden}body>*{position:absolute;inset:0;width:1280px;height:960px}</style>'
        . silhouette_svg($variant) . '<img src="' . e($theme['frame']) . '" alt="">';
    exit;
}
header('Content-Type: image/svg+xml');
echo silhouette_svg($variant);
