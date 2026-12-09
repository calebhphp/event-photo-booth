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
<body data-theme="<?= e($config['theme']) ?>" data-screen="<?= e($screen) ?>"<?= $config['demo'] && isset($_GET['still']) ? ' data-still' : '' ?>>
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

/**
 * The illustrated placeholder people used wherever a real photo would be: demo mode and the start screen.
 * Drawn flat characters, never real faces. Eight variants change skin, hair, clothes, pose and backdrop.
 */
function silhouette_svg(int $variant = 0): string
{
    global $config;
    $v = (($variant % 8) + 8) % 8;
    $arena = ($config['theme'] ?? '') === 'arena';
    // Backdrop: the stand wall behind the guest.
    $walls = $arena
        ? [['#7fd4e8', '#4bb7d4'], ['#ffc2b8', '#f29a8c'], ['#ffe27a', '#f2c744'], ['#c9b8f2', '#a48fe0'], ['#a9e6c4', '#74cfa0'], ['#ffd0e2', '#f5a3c4'], ['#bfe3f5', '#8ec9e8'], ['#ffd9a8', '#f2b56b']]
        : [['#d9cfbb', '#b9ac93'], ['#c5cfc0', '#9fae9b'], ['#e2d6c3', '#c8b798'], ['#b8c4b4', '#93a48f'], ['#d6c7ad', '#b5a281'], ['#cbd3c4', '#a7b3a0'], ['#e0d2bc', '#bfae90'], ['#c2ccbb', '#9aa995']];
    [$wall, $floor] = $walls[$v];

    // skin, hair colour, hair style, clothes, clothes colour, extra, head tilt in degrees
    $cast = [
        ['#e8b48d', '#2a1d16', 'short',  'tee',    '#e4573d', 'lanyard',  -3],
        ['#8d5a3b', '#17120f', 'afro',   'blazer', '#27445c', 'earrings',  4],
        ['#f3cfb1', '#7a3e1d', 'long',   'shirt',  '#3f7d5a', 'glasses',  -2],
        ['#5c3a26', '#17120f', 'bald',   'hoodie', '#4a3f8f', 'beard',     3],
        ['#d99a6c', '#3b2a20', 'bun',    'tee',    '#c9892b', 'lanyard',  -4],
        ['#f6d7bd', '#b7b2ac', 'bob',    'blazer', '#6b3a4c', 'glasses',   2],
        ['#b97a50', '#1d1d24', 'cap',    'hoodie', '#1f6f78', 'phones',   -2],
        ['#704630', '#231913', 'tail',   'shirt',  '#b5453c', 'earrings',  5],
    ];
    $person = static function (float $x, float $s, int $who) use ($cast, $arena): string {
        [$skin, $hair, $style, $clothes, $cloth, $extra, $tilt] = $cast[$who % 8];
        $dark = '#1b1a20';
        $fringe = '<path d="M-86 -306C-96 -408 96 -408 86 -306C56 -352-30 -362-86 -306z"/>';
        [$back, $front] = match ($style) {
            'short' => ['<ellipse cx="0" cy="-322" rx="92" ry="92"/>', $fringe],
            'afro'  => ['<circle cx="-78" cy="-350" r="62"/><circle cx="0" cy="-392" r="70"/><circle cx="78" cy="-350" r="62"/><circle cx="-104" cy="-286" r="48"/><circle cx="104" cy="-286" r="48"/>', '<path d="M-84 -316C-70 -384 70 -384 84 -316C40 -346-40 -346-84 -316z"/>'],
            'long'  => ['<path d="M-104 -300C-116 -440 116 -440 104 -300L122 -130H-122z"/>', '<path d="M-86 -300C-96 -408 96 -408 86 -300C70 -356 10 -372-20 -372C-40 -350-66 -330-86 -300z"/>'],
            'bun'   => ['<ellipse cx="0" cy="-322" rx="92" ry="92"/><circle cx="0" cy="-436" r="44"/>', $fringe],
            'bob'   => ['<path d="M-106 -300C-116 -434 116 -434 106 -300L104 -206H-104z"/>', '<path d="M-86 -312C-90 -400 90 -400 86 -312z"/>'],
            'cap'   => ['<ellipse cx="0" cy="-316" rx="90" ry="84"/>', '<path fill="#17131f" d="M-92 -322C-92 -420 92 -420 92 -322z"/><path fill="#17131f" d="M-20 -334h150c14 0 14 18 0 18H-20z"/>'],
            'tail'  => ['<ellipse cx="0" cy="-322" rx="92" ry="92"/><ellipse cx="112" cy="-262" rx="30" ry="86" transform="rotate(-14 112 -262)"/>', $fringe],
            default => ['', ''],
        };
        $shade = 'rgba(0,0,0,.22)';
        $top = match ($clothes) {
            'blazer' => '<path fill="#f4f1ea" d="M-62 -206L0 -96 62 -206 0 -168z"/><path fill="' . $shade . '" d="M-100 -216-58 -210 0 -96-84 -150zM100 -216 58 -210 0 -96 84 -150z"/>',
            'shirt'  => '<path fill="#f4f1ea" d="M-66 -214-40 -236 0 -168-34 -150zM66 -214 40 -236 0 -168 34 -150z"/><path stroke="' . $shade . '" stroke-width="5" d="M0 -160V0"/>',
            'hoodie' => '<path fill="none" stroke="' . $shade . '" stroke-width="14" stroke-linecap="round" d="M-70 -212C-40 -150 40 -150 70 -212"/><path stroke="#f4f1ea" stroke-width="5" stroke-linecap="round" d="M-22 -160V-92M22 -160V-100"/>',
            default  => '<path fill="none" stroke="' . $shade . '" stroke-width="12" stroke-linecap="round" d="M-58 -214C-36 -168 36 -168 58 -214"/>',
        };
        $hood = $clothes === 'hoodie' ? '<ellipse fill="' . $cloth . '" cx="0" cy="-262" rx="128" ry="96"/><ellipse fill="rgba(0,0,0,.25)" cx="0" cy="-262" rx="104" ry="78"/>' : '';
        $face = '<circle cx="-30" cy="-296" r="7" fill="' . $dark . '"/><circle cx="30" cy="-296" r="7" fill="' . $dark . '"/>'
            . '<path d="M-26 -252Q0 -226 26 -252" fill="none" stroke="' . $dark . '" stroke-width="6" stroke-linecap="round"/>'
            . '<path d="M-44 -318q14 -10 28 -2M16 -320q14 -8 28 2" fill="none" stroke="' . $dark . '" stroke-width="5" stroke-linecap="round" opacity=".55"/>';
        $add = match ($extra) {
            'glasses'  => '<g fill="rgba(255,255,255,.25)" stroke="' . $dark . '" stroke-width="5"><rect x="-56" y="-316" width="46" height="38" rx="12"/><rect x="10" y="-316" width="46" height="38" rx="12"/><path fill="none" d="M-10 -300h20"/></g>',
            'earrings' => '<circle cx="-86" cy="-262" r="9" fill="#f2c744"/><circle cx="86" cy="-262" r="9" fill="#f2c744"/>',
            'beard'    => '<path fill="' . $hair . '" d="M-83 -262C-80 -168 80 -168 83 -262C58 -212-58 -212-83 -262z"/>',
            default    => '',
        };
        $below = match ($extra) {
            'lanyard' => '<path fill="none" stroke="' . ($arena ? '#17131f' : '#d9b061') . '" stroke-width="8" d="M-52 -206L0 -78 52 -206"/><rect x="-36" y="-84" width="72" height="92" rx="6" fill="#f4f1ea"/><path stroke="' . $dark . '" stroke-width="5" opacity=".5" d="M-20 -52h40M-20 -34h26"/>',
            'phones'  => '<path fill="none" stroke="#17131f" stroke-width="16" stroke-linecap="round" d="M-74 -196C-60 -128 60 -128 74 -196"/><rect x="-96" y="-222" width="36" height="58" rx="14" fill="#17131f"/><rect x="60" y="-222" width="36" height="58" rx="14" fill="#17131f"/>',
            default   => '',
        };

        return '<g transform="translate(' . $x . ' 960) scale(' . $s . ')">'
            . $hood
            . '<path fill="' . $cloth . '" d="M-292 0C-292 -132-204 -200-102 -220L0 -172 102 -220C204 -200 292 -132 292 0z"/>'
            . '<path fill="' . $skin . '" d="M-42 -236h84v52L0 -150-42 -184z"/>' . $top . $below
            . '<g transform="rotate(' . $tilt . ' 0 -210)">'
            . '<g fill="' . $hair . '">' . $back . '</g>'
            . '<circle fill="' . $skin . '" cx="-84" cy="-284" r="16"/><circle fill="' . $skin . '" cx="84" cy="-284" r="16"/>'
            . '<ellipse fill="' . $skin . '" cx="0" cy="-284" rx="84" ry="98"/>'
            . '<g fill="' . $hair . '">' . $front . '</g>' . $face . $add
            . '</g></g>';
    };
    // Two of the eight are a pair of friends, so the wall does not repeat one pose.
    $people = match ($v) {
        2       => $person(410, 1.3, 2) . $person(860, 1.42, 6),
        5       => $person(440, 1.38, 5) . $person(880, 1.28, 7),
        default => $person(600 + ($v % 3) * 50, 1.36 + ($v % 2) * .12, $v),
    };

    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1280 960" width="1280" height="960">'
        . '<rect width="1280" height="960" fill="' . $wall . '"/>'
        . '<rect y="640" width="1280" height="320" fill="' . $floor . '"/>'
        . '<circle cx="' . (200 + $v * 120) . '" cy="' . (170 + ($v % 3) * 50) . '" r="150" fill="#fff" opacity=".16"/>'
        . '<circle cx="' . (1100 - $v * 90) . '" cy="' . (420 - ($v % 2) * 120) . '" r="70" fill="#fff" opacity=".1"/>'
        . $people
        . '</svg>';
}
