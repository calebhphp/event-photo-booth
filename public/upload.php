<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

header('Content-Type: application/json');

function respond(int $status, string $message): never
{
    http_response_code($status);
    echo json_encode(['message' => $message]);
    exit;
}

$guestId = $_SESSION['guest_id'] ?? null;
if (!$guestId) {
    respond(401, 'Please register first.');
}
if (!hash_equals(csrf_token(), (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''))) {
    respond(419, 'Session expired. Reload the page.');
}

$payload = json_decode((string) file_get_contents('php://input'), true);

try {
    $bytes = Photo::fromDataUrl((string) ($payload['image'] ?? ''));
} catch (InvalidArgumentException $e) {
    respond(422, $e->getMessage());
}

$dir = $config['storage'] . '/photos';
$file = Photo::store($bytes, $dir);

$stmt = db()->prepare('SELECT name, email FROM guests WHERE id = ?');
$stmt->execute([$guestId]);
$guest = $stmt->fetch();

ob_start();
include __DIR__ . '/../src/email.php';
$html = ob_get_clean();

try {
    (new Mailer($config))->sendPhoto($guest['email'], $guest['name'], $dir . '/' . $file, $html);
} catch (Throwable $e) {
    error_log('Photo email failed: ' . $e->getMessage());
    respond(502, 'Photo saved, but the email could not be sent. Please ask the staff.');
}

db()->prepare('UPDATE guests SET photo = ?, photo_sent_at = ? WHERE id = ?')->execute([$file, date('c'), $guestId]);
unset($_SESSION['guest_id']);

echo json_encode(['message' => 'sent']);
