<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

$errors = [];
$old = ['name' => '', 'email' => '', 'state' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals(csrf_token(), (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(419);
        exit('Invalid form token. Reload the page and try again.');
    }

    $old = [
        'name'  => trim((string) ($_POST['name'] ?? '')),
        'email' => trim((string) ($_POST['email'] ?? '')),
        'state' => strtoupper(trim((string) ($_POST['state'] ?? ''))),
    ];

    if ($old['name'] === '' || mb_strlen($old['name']) > 80) {
        $errors[] = 'Please enter your name (up to 80 characters).';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email.';
    }
    if ($old['state'] !== '' && !preg_match('/^[A-Z]{2}$/', $old['state'])) {
        $errors[] = 'State must be a two-letter code.';
    }
    if (empty($_POST['privacy'])) {
        $errors[] = 'You need to accept the privacy notice to continue.';
    }

    if (!$errors) {
        db()->prepare('INSERT INTO guests (name, email, state, marketing_opt_in, created_at) VALUES (?, ?, ?, ?, ?)')
            ->execute([$old['name'], $old['email'], $old['state'] ?: null, empty($_POST['marketing']) ? 0 : 1, date('c')]);
        $_SESSION['guest_id'] = (int) db()->lastInsertId();
        redirect('/booth.php');
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($config['event_name']) ?> · Photo booth</title>
    <link rel="stylesheet" href="/style.css">
</head>
<body>
<main>
    <h1>Take a framed photo and get it by email</h1>
    <?php foreach ($errors as $error): ?><p class="error"><?= e($error) ?></p><?php endforeach ?>
    <form method="post" class="card">
        <?= csrf_field() ?>
        <label>Name *<input name="name" value="<?= e($old['name']) ?>" maxlength="80" required></label>
        <label>Email *<input name="email" type="email" value="<?= e($old['email']) ?>" required></label>
        <label>State (optional)<input name="state" value="<?= e($old['state']) ?>" maxlength="2" placeholder="SP"></label>
        <label class="check"><input type="checkbox" name="privacy" value="1" required>
            I agree that my name, email and photo are used to send me the picture and can be deleted on request.</label>
        <label class="check"><input type="checkbox" name="marketing" value="1">
            I want to receive news from the organizer (optional).</label>
        <button>Continue</button>
    </form>
</main>
</body>
</html>
