<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    json_out(419, ['message' => t('err.csrf')]);
}
if (empty($_SESSION['guest_id'])) {
    json_out(401, ['message' => t('up.register')]);
}
try {
    json_out(200, ['left' => booth()->useRetake((int) $_SESSION['guest_id'])]);
} catch (DomainException) {
    json_out(409, ['left' => 0, 'message' => t('review.limit')]);
}
