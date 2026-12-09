<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

$pages = ['photo' => '/photographer.php', 'queue' => '/admin.php'];
$next = $pages[$_POST['next'] ?? ''] ?? '/photographer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_ok($_POST['csrf'] ?? null)) {
    redirect($next);
}
if (isset($_POST['logout'])) {
    unset($_SESSION['staff']);
    redirect('/');
}

$ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
if ($config['staff_pin'] === '') {
    redirect($next);
}
if (booth()->pinLocked($ip)) {
    $_SESSION['pin_error'] = 'staff.locked';
} elseif (hash_equals($config['staff_pin'], (string) ($_POST['pin'] ?? ''))) {
    session_regenerate_id(true);
    $_SESSION['staff'] = true;
} else {
    booth()->recordPinFailure($ip);
    $_SESSION['pin_error'] = 'staff.wrong';
}
redirect($next);
