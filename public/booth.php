<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

if (empty($_SESSION['guest_id'])) {
    redirect('/');
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf" content="<?= csrf_token() ?>">
    <title><?= e($config['event_name']) ?> · Photo booth</title>
    <link rel="stylesheet" href="/style.css">
</head>
<body>
<main class="booth">
    <h1 id="title">Press the button and strike a pose</h1>
    <div class="stage">
        <video id="video" playsinline autoplay muted></video>
        <canvas id="canvas" width="1280" height="960" hidden></canvas>
        <img id="frame" src="/frame.svg" alt="">
        <div id="countdown" class="countdown" hidden></div>
    </div>
    <p id="status" class="muted"></p>
    <div class="actions">
        <button id="shoot">Take photo</button>
        <button id="retake" class="secondary" hidden>Take again</button>
        <button id="send" hidden>Send to my email</button>
    </div>
</main>
<script src="/booth.js"></script>
</body>
</html>
