<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

$demo = is_demo_preview();
if ($demo) {
    // Headless screenshots have no camera: ?demo=1&state=... renders any state with the illustrated placeholder.
    $guest = ['name' => 'Juliana Prado', 'email' => 'juliana@exemplo.com', 'code' => 'KM47', 'wall_opt_in' => 1, 'retakes' => 1, 'upload_token' => ''];
} else {
    $guest = empty($_SESSION['guest_id']) ? null : booth()->guest((int) $_SESSION['guest_id']);
    if (!$guest || $guest['upload_token'] === null) {
        redirect('/reset.php');
    }
}

$first = explode(' ', $guest['name'])[0];
$masked = mask_email($guest['email']);
$left = Booth::retakesLeft((int) $guest['retakes']);

$js = [
    'demo'       => $demo,
    'demoState'  => $demo ? (string) ($_GET['state'] ?? 'camera') : null,
    'frame'      => $theme['frame'],
    'secret'     => $theme['secret'],
    'still'      => $config['demo'] && isset($_GET['still']),
    'token'      => $guest['upload_token'],
    'retakesLeft' => $left,
    'strings'    => [
        'countSay'  => t('count.say'),
        'left'      => t('review.left'),
        'limit'     => t('review.limit'),
        'auto'      => t('sent.auto'),
        'retryIn'   => t('offline.retry_in'),
        'generic'   => t('error.generic'),
        'secret'    => t('egg.frame'),
        'secretOff' => t('egg.frame_off'),
    ],
];

page_open(t('step.2'), 'booth');
kiosk_bar(2);
?>
<main id="conteudo" class="booth">
    <div class="stage-wrap">
        <div class="stage" id="stage">
            <?php if ($demo): ?>
            <img class="stage__demo" id="source" src="/demo-photo.php?v=0" alt="<?= e(t('cam.preview_alt')) ?>">
            <?php else: ?>
            <video id="source" playsinline autoplay muted aria-label="<?= e(t('cam.preview_alt')) ?>"></video>
            <?php endif ?>
            <canvas id="shot" width="1280" height="960" hidden></canvas>
            <img id="frame" src="<?= e($theme['frame']) ?>" alt="">
            <div class="stage__msg" id="stage-starting"><span class="spinner"></span><?= e(t('cam.starting')) ?></div>
            <div class="stage__msg" id="stage-nocam" hidden><?= Icons::svg('camera-off', 96) ?></div>
            <div class="count" id="count" hidden aria-hidden="true">
                <svg class="count__ring" viewBox="0 0 100 100"><circle cx="50" cy="50" r="46" pathLength="100"/></svg>
                <span id="count-n"></span>
            </div>
            <div class="flash" id="flash"></div>
            <?php if (t('snap.word') !== ''): ?><p class="snap" id="snap" aria-hidden="true"><?= e(t('snap.word')) ?></p><?php endif ?>
            <span class="stage__sweep" aria-hidden="true"></span>
            <p class="stamp" id="stamp" hidden><?= Icons::svg('check') ?><?= e(t('sent.title')) ?></p>
            <p class="stage__badge" id="saved" hidden><?= Icons::svg('offline') ?><?= e(t('offline.title')) ?></p>
        </div>
    </div>

    <div class="rail">
        <p class="sr" id="live" aria-live="assertive"></p>

        <section class="panel" data-panel="camera">
            <p class="panel__hello"><?= e(t('booth.hello', ['name' => $first])) ?></p>
            <h1 tabindex="-1"><?= e(t('cam.title')) ?></h1>
            <p><?= e(t('cam.lead')) ?></p>
            <div class="panel__actions">
                <button class="btn btn--primary btn--giant" id="shoot" disabled><?= Icons::svg('camera', 40) ?><?= e(t('cam.shoot')) ?></button>
            </div>
        </section>

        <section class="panel" data-panel="countdown" hidden>
            <h1 tabindex="-1"><?= e(t('count.title')) ?></h1>
            <p><?= e(t('count.lead')) ?></p>
        </section>

        <section class="panel" data-panel="review" hidden>
            <h1 tabindex="-1"><?= e(t('review.title')) ?></h1>
            <p><?= e(t('review.lead', ['email' => $masked])) ?></p>
            <div class="panel__actions">
                <button class="btn btn--primary" id="send"><?= Icons::svg('mail') ?><?= e(t('review.send')) ?></button>
                <button class="btn" id="retake"><?= Icons::svg('retake') ?><?= e(t('review.retake')) ?></button>
            </div>
            <p class="panel__fine" id="retake-note"></p>
        </section>

        <section class="panel" data-panel="sending" hidden>
            <span class="spinner"></span>
            <h1 tabindex="-1"><?= e(t('sending.title')) ?></h1>
            <p><?= e(t('sending.lead')) ?></p>
        </section>

        <section class="panel" data-panel="sent" hidden>
            <span class="panel__icon panel__icon--ok"><?= Icons::svg('check', 36) ?></span>
            <h1 tabindex="-1"><?= e(t('sent.title')) ?></h1>
            <p><?= e(t('sent.lead', ['email' => $masked])) ?></p>
            <?php if ($guest['wall_opt_in']): ?><p><?= e(t('sent.wall')) ?></p><?php endif ?>
            <div class="panel__actions">
                <a class="btn btn--primary" href="/reset.php"><?= e(t('sent.next')) ?><?= Icons::svg('arrow') ?></a>
            </div>
            <p class="panel__fine" id="auto-note"></p>
        </section>

        <section class="panel" data-panel="nocamera" hidden>
            <span class="panel__icon panel__icon--bad"><?= Icons::svg('camera-off', 36) ?></span>
            <h1 tabindex="-1"><?= e(t('nocam.title')) ?></h1>
            <p><?= e(t('nocam.lead')) ?></p>
            <p><?= e(t('nocam.alt', ['code' => $guest['code']])) ?></p>
            <div class="panel__actions">
                <button class="btn btn--primary" id="cam-retry"><?= Icons::svg('retake') ?><?= e(t('nocam.retry')) ?></button>
                <a class="btn" href="/reset.php"><?= e(t('nocam.end')) ?></a>
            </div>
        </section>

        <section class="panel" data-panel="offline" hidden>
            <span class="panel__icon panel__icon--warn"><?= Icons::svg('offline', 36) ?></span>
            <h1 tabindex="-1"><?= e(t('offline.title')) ?></h1>
            <p><?= e(t('offline.lead')) ?></p>
            <div class="panel__actions">
                <button class="btn btn--primary" id="net-retry"><?= Icons::svg('retake') ?><?= e(t('offline.retry')) ?></button>
                <a class="btn" href="/reset.php"><?= e(t('sent.next')) ?><?= Icons::svg('arrow') ?></a>
            </div>
            <p class="panel__fine" id="retry-note"></p>
        </section>

        <section class="panel" data-panel="error" hidden>
            <span class="panel__icon panel__icon--bad"><?= Icons::svg('alert', 36) ?></span>
            <h1 tabindex="-1"><?= e(t('error.title')) ?></h1>
            <p id="error-text"><?= e(t('error.generic')) ?></p>
            <div class="panel__actions">
                <button class="btn btn--primary" id="error-retry"><?= Icons::svg('mail') ?><?= e(t('error.retry')) ?></button>
                <a class="btn" href="/reset.php"><?= e(t('nocam.end')) ?></a>
            </div>
        </section>

        <div class="code" id="code">
            <span class="code__label"><?= e(t('booth.code')) ?></span>
            <strong class="code__value"><?= e($guest['code']) ?></strong>
            <span class="code__hint"><?= e(t('booth.code_hint')) ?></span>
        </div>
    </div>
</main>
<?php include __DIR__ . '/../src/idle-dialog.php' ?>
<script type="application/json" id="booth-config"><?= json_encode($js, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="/assets/queue.js"></script>
<script src="/assets/idle.js"></script>
<script src="/assets/fx.js"></script>
<script src="/assets/booth.js"></script>
</body>
</html>
