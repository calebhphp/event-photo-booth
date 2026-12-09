<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

// Kiosk upload. The guest is identified by the one-time token issued at registration, so a photo
// queued while offline still reaches the right person after the kiosk moved on to the next guest.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    json_out(419, ['message' => t('err.csrf')]);
}

$payload = json_decode((string) file_get_contents('php://input'), true);
$guest = booth()->guestByUploadToken((string) ($payload['token'] ?? ''));
if (!$guest) {
    json_out(401, ['message' => t('up.register')]);
}

try {
    $bytes = Photo::fromDataUrl((string) ($payload['image'] ?? ''));
} catch (InvalidArgumentException) {
    json_out(422, ['message' => t('up.bad_image')]);
}

$result = deliver_photo($guest, $bytes, 'kiosk');
header('Content-Type: application/json');
if ($result['mailed']) {
    finish_response(json_encode(['message' => 'sent', 'wall' => $result['wall']]));
} else {
    http_response_code(502);
    finish_response(json_encode(['message' => t('up.saved_no_mail')], JSON_UNESCAPED_UNICODE));
}
moderate_photo($result['photo'], $bytes);
