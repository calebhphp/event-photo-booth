<?php

declare(strict_types=1);

/** Shared page shell for the kiosk, the wall and the staff screens. */
function page_open(string $title, string $screen): void
{
    global $config;
    ?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="csrf" content="<?= csrf_token() ?>">
    <title><?= e($title) ?> | <?= e($config['event_name']) ?></title>
    <link rel="stylesheet" href="/assets/booth.css">
</head>
<body data-theme="<?= e($config['theme']) ?>" data-screen="<?= e($screen) ?>">
<a class="skip" href="#conteudo"><?= e(t('app.skip')) ?></a>
<?php
}

/** Kiosk header: event name, where the guest is in the three steps, and a way out. */
function kiosk_bar(int $step): void
{
    global $config;
    ?>
<header class="bar">
    <p class="bar__event"><?= e($config['event_name']) ?></p>
    <ol class="steps" aria-label="<?= e(t('step.of', ['n' => $step])) ?>">
        <?php foreach ([1, 2, 3] as $n): ?>
        <li class="steps__item<?= $n === $step ? ' is-current' : ($n < $step ? ' is-done' : '') ?>"<?= $n === $step ? ' aria-current="step"' : '' ?>>
            <span class="steps__n"><?= $n < $step ? Icons::svg('check', 18) : $n ?></span><?= e(t('step.' . $n)) ?>
        </li>
        <?php endforeach ?>
    </ol>
    <p class="bar__queue" id="queue-badge" hidden><?= Icons::svg('offline', 22) ?><span></span></p>
    <a class="btn btn--quiet btn--small" href="/reset.php"><?= Icons::svg('x', 22) ?><?= e(t('action.restart')) ?></a>
</header>
<?php
}

function staff_bar(string $current): void
{
    global $config;
    $demo = is_demo_preview() ? '?demo=1' : '';
    ?>
<header class="bar bar--staff">
    <p class="bar__event"><?= e($GLOBALS['theme']['short']) ?></p>
    <nav class="tabs" aria-label="<?= e(t('staff.title')) ?>">
        <a class="tabs__item" href="/photographer.php<?= $demo ?>"<?= $current === 'photo' ? ' aria-current="page"' : '' ?>><?= Icons::svg('camera', 22) ?><?= e(t('staff.nav_photo')) ?></a>
        <a class="tabs__item" href="/admin.php<?= $demo ?>"<?= $current === 'queue' ? ' aria-current="page"' : '' ?>><?= Icons::svg('shield', 22) ?><?= e(t('staff.nav_queue')) ?></a>
    </nav>
    <?php if (is_staff()): ?>
    <form method="post" action="/staff-login.php">
        <?= csrf_field() ?>
        <button class="btn btn--quiet btn--small" name="logout" value="1"><?= Icons::svg('lock', 22) ?><?= e(t('staff.logout')) ?></button>
    </form>
    <?php else: ?>
    <p class="bar__note"><?= Icons::svg('alert', 22) ?><?= e(t('staff.preview')) ?></p>
    <?php endif ?>
</header>
<?php
}

/** Staff screens need the PIN. Without it this renders the PIN form and stops. */
function require_staff(string $screen): void
{
    global $config;
    if (is_staff() || is_demo_preview()) {
        return;
    }
    $error = $_SESSION['pin_error'] ?? null;
    unset($_SESSION['pin_error']);
    page_open(t('staff.title'), 'pin');
    ?>
<main id="conteudo" class="pin">
    <div class="pin__card">
        <span class="pin__icon"><?= Icons::svg('lock', 36) ?></span>
        <h1><?= e(t('staff.title')) ?></h1>
        <?php if ($config['staff_pin'] === ''): ?>
        <p class="notice notice--warn" role="alert"><?= Icons::svg('alert') ?><span><?= e(t('staff.disabled')) ?></span></p>
        <?php else: ?>
        <?php if ($error): ?><p class="notice notice--bad" role="alert"><?= Icons::svg('alert') ?><span><?= e(t($error)) ?></span></p><?php endif ?>
        <form method="post" action="/staff-login.php" class="pin__form">
            <?= csrf_field() ?>
            <input type="hidden" name="next" value="<?= e($screen) ?>">
            <label for="pin"><?= e(t('staff.pin')) ?></label>
            <input class="field" id="pin" name="pin" type="password" inputmode="numeric" autocomplete="off" required autofocus>
            <button class="btn btn--primary"><?= e(t('staff.enter')) ?><?= Icons::svg('arrow') ?></button>
        </form>
        <?php endif ?>
    </div>
</main>
</body>
</html>
<?php
    exit;
}

/** The illustrated placeholder person used wherever a real photo would be: demo mode and the attract screen. */
function silhouette_svg(int $variant = 0): string
{
    $v = $variant % 8;
    $back = ['#5b6b7c', '#6d5a7a', '#4f7068', '#7a6450', '#56698a', '#7b5563', '#5f6f55', '#665f85'][$v];
    $wall = ['#8794a3', '#9686a3', '#7f9c94', '#a38f7a', '#8395b3', '#a4808d', '#8c9b80', '#918bb0'][$v];
    $body = ['#273444', '#33263f', '#1f3a34', '#3d2f22', '#24324d', '#40242f', '#2c3a24', '#2d2848'][$v];
    $skin = '#e9e3da';
    $pair = in_array($v, [2, 5], true);
    $person = static function (float $x, float $s) use ($body, $skin, $v): string {
        // Hair sits behind the face; each variant changes only its outline.
        $hair = match ($v % 4) {
            0 => '<ellipse cx="0" cy="-312" rx="104" ry="112"/>',
            1 => '<ellipse cx="0" cy="-312" rx="110" ry="116"/><path d="M-110 -312h220l16 190h-252z"/>',
            2 => '<ellipse cx="0" cy="-312" rx="104" ry="112"/><circle cx="0" cy="-440" r="46"/>',
            default => '<circle cx="-70" cy="-360" r="62"/><circle cx="0" cy="-392" r="66"/><circle cx="70" cy="-360" r="62"/><circle cx="-96" cy="-292" r="50"/><circle cx="96" cy="-292" r="50"/>',
        };
        return '<g transform="translate(' . $x . ' 960) scale(' . $s . ')">'
            . '<g fill="' . $body . '">' . $hair . '</g>'
            . '<path fill="' . $body . '" d="M-300 0c0-150 90-214 196-232l104 60 104-60c106 18 196 82 196 232z"/>'
            . '<path fill="' . $skin . '" d="M-44 -230h88v56l-44 38-44-38z"/>'
            . '<ellipse fill="' . $skin . '" cx="0" cy="-282" rx="86" ry="104"/></g>';
    };

    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1280 960" width="1280" height="960">'
        . '<rect width="1280" height="960" fill="' . $wall . '"/>'
        . '<rect y="620" width="1280" height="340" fill="' . $back . '"/>'
        . '<circle cx="' . (220 + $v * 110) . '" cy="210" r="130" fill="#fff" opacity=".12"/>'
        . ($pair ? $person(430, 1.35) . $person(860, 1.45) : $person(640, 1.45))
        . '</svg>';
}
