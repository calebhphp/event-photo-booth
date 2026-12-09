<?php

declare(strict_types=1);

if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require __DIR__ . '/../vendor/autoload.php';
}
require __DIR__ . '/Photo.php';
require __DIR__ . '/Mailer.php';

$config = [
    'storage'     => getenv('BOOTH_STORAGE') ?: __DIR__ . '/../storage',
    'event_name'  => getenv('BOOTH_EVENT_NAME') ?: 'Demo Event',
    'mail_driver' => getenv('MAIL_DRIVER') ?: 'log',
    'mail_from'   => getenv('MAIL_FROM') ?: 'no-reply@example.com',
    'smtp_host'   => getenv('SMTP_HOST') ?: '',
    'smtp_port'   => (int) (getenv('SMTP_PORT') ?: 587),
    'smtp_user'   => getenv('SMTP_USER') ?: '',
    'smtp_pass'   => getenv('SMTP_PASS') ?: '',
];

session_start();

function db(): PDO
{
    static $pdo = null;
    global $config;

    if ($pdo === null) {
        $path = $config['storage'] . '/booth.sqlite';
        $isNew = !file_exists($path);
        @mkdir($config['storage'], 0775, true);
        $pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        if ($isNew) {
            $pdo->exec(file_get_contents(__DIR__ . '/../database/schema.sql'));
        }
    }

    return $pdo;
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}
