<?php

declare(strict_types=1);

if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require __DIR__ . '/../vendor/autoload.php';
}
require __DIR__ . '/Photo.php';
require __DIR__ . '/Mailer.php';
require __DIR__ . '/Booth.php';
require __DIR__ . '/Icons.php';
require __DIR__ . '/Moderation/Verdict.php';
require __DIR__ . '/Moderation/AiClient.php';
require __DIR__ . '/Moderation/DemoClient.php';
require __DIR__ . '/Moderation/ClaudeClient.php';
require __DIR__ . '/Moderation/Moderation.php';

require __DIR__ . '/view.php';
require __DIR__ . '/deliver.php';

$themes = require __DIR__ . '/themes.php';
$strings = require __DIR__ . '/lang/pt-BR.php';

$config = [
    'storage'      => getenv('BOOTH_STORAGE') ?: __DIR__ . '/../storage',
    'theme'        => getenv('BOOTH_THEME') ?: 'arena',
    'event_name'   => getenv('BOOTH_EVENT_NAME') ?: '',
    'staff_pin'    => (string) (getenv('BOOTH_STAFF_PIN') ?: ''),
    'ai'           => getenv('BOOTH_AI') ?: 'off', // off | demo | claude
    'ai_model'     => getenv('BOOTH_AI_MODEL') ?: 'claude-opus-5-5',
    'idle_seconds' => max(20, (int) (getenv('BOOTH_IDLE_SECONDS') ?: 60)),
    'demo'         => getenv('BOOTH_DEMO') === '1',
    'mail_driver'  => getenv('MAIL_DRIVER') ?: 'log',
    'mail_from'    => getenv('MAIL_FROM') ?: 'no-reply@example.com',
    'smtp_host'    => getenv('SMTP_HOST') ?: '',
    'smtp_port'    => (int) (getenv('SMTP_PORT') ?: 587),
    'smtp_user'    => getenv('SMTP_USER') ?: '',
    'smtp_pass'    => getenv('SMTP_PASS') ?: '',
];

if (PHP_SAPI !== 'cli') {
    session_start();
    // BOOTH_DEMO=1 lets ?theme= switch the look, so both themes can be previewed from one server.
    // It also enables ?still=1, which freezes every animation on its final frame (used for the screenshots).
    if ($config['demo'] && isset($_GET['theme'])) {
        $config['theme'] = (string) $_GET['theme'];
    }
}
if (!isset($themes[$config['theme']])) {
    $config['theme'] = 'arena';
}
$theme = $themes[$config['theme']];
if ($config['event_name'] === '') {
    $config['event_name'] = $theme['event'];
}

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

function booth(): Booth
{
    static $booth = null;

    return $booth ??= new Booth(db());
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Interface text. Strings live in src/lang/pt-BR.php (a theme may replace some in src/themes.php); {name} placeholders are replaced, not escaped. */
function t(string $key, array $vars = []): string
{
    global $strings;
    $text = $GLOBALS['theme']['copy'][$key] ?? $strings[$key] ?? $key;
    foreach ($vars as $name => $value) {
        $text = str_replace('{' . $name . '}', (string) $value, $text);
    }

    return $text;
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_ok(?string $token): bool
{
    return is_string($token) && hash_equals(csrf_token(), $token);
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function is_staff(): bool
{
    return !empty($_SESSION['staff']);
}

/** Read-only preview of staff screens for screenshots. Needs BOOTH_DEMO=1; never set it at a real event. */
function is_demo_preview(): bool
{
    global $config;

    return $config['demo'] && isset($_GET['demo']);
}

function mask_email(string $email): string
{
    [$user, $domain] = explode('@', $email, 2) + ['', ''];

    return mb_substr($user, 0, 1) . '•••@' . $domain;
}

/** Which automated check runs before a wall photo appears: off, demo or claude. */
function ai_mode(): string
{
    global $config;

    return Moderation::mode($config);
}

/** Sends the response to the browser now so slow work (the AI check) does not hold the guest's screen. */
function finish_response(string $body): void
{
    ignore_user_abort(true);
    session_write_close(); // do not hold the kiosk's session while the slow work runs
    if (function_exists('fastcgi_finish_request')) {
        echo $body;
        fastcgi_finish_request();
        return;
    }
    header('Connection: close');
    header('Content-Length: ' . strlen($body));
    echo $body;
    while (ob_get_level() > 0) {
        ob_end_flush();
    }
    flush();
}
