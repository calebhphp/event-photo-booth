<?php

declare(strict_types=1);

/**
 * Saves a validated PNG for a guest and emails it. Used by the kiosk and by the photographer upload.
 * @return array{photo:int, mailed:bool, wall:string}
 */
function deliver_photo(array $guest, string $bytes, string $source): array
{
    global $config;

    $dir = $config['storage'] . '/photos';
    $file = Photo::store($bytes, $dir);
    $photoId = booth()->addPhoto((int) $guest['id'], $file, $source);

    ob_start();
    include __DIR__ . '/email.php';
    $html = ob_get_clean();

    $mailed = true;
    try {
        (new Mailer($config))->sendPhoto($guest['email'], $guest['name'], $dir . '/' . $file, $html);
        booth()->markEmailed($photoId);
    } catch (Throwable $e) {
        error_log('Photo email failed: ' . $e->getMessage());
        $mailed = false;
    }

    return ['photo' => $photoId, 'mailed' => $mailed, 'wall' => $guest['wall_opt_in'] ? 'pending' : 'none'];
}

/** Runs the automated wall check for a photo that is waiting. Call it after the response went out. */
function moderate_photo(int $photoId, string $bytes): void
{
    global $config;

    $photo = booth()->photo($photoId);
    if (!$photo || $photo['wall_status'] !== 'pending') {
        return;
    }
    $verdict = Moderation::review(Moderation::client($config), $bytes);
    if ($verdict) {
        booth()->applyVerdict($photoId, $verdict);
    }
}

function json_out(int $status, array $data): never
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
