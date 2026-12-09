<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';
require_staff('queue');

$filters = ['all', 'pending', 'approved', 'rejected'];
$filter = in_array($_GET['f'] ?? '', $filters, true) ? $_GET['f'] : 'all';
$demo = is_demo_preview();
$keep = $demo ? '&demo=1' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!is_staff() || !csrf_ok($_POST['csrf'] ?? null)) {
        http_response_code(419);
        exit(e(t('err.csrf')));
    }
    booth()->decide((int) ($_POST['photo'] ?? 0), ($_POST['decision'] ?? '') === 'approve');
    redirect('/admin.php?f=' . $filter);
}

$counts = booth()->queueCounts();
$counts['all'] = array_sum($counts);
$photos = booth()->queue($filter === 'all' ? null : $filter);
$statusIcon = ['all' => 'wall', 'pending' => 'clock', 'approved' => 'check', 'rejected' => 'x'];

page_open(t('mod.title'), 'admin');
staff_bar('queue');
?>
<main id="conteudo" class="staff">
    <div class="mod__head">
        <h1><?= e(t('mod.title')) ?></h1>
        <p class="mod__mode"><?= Icons::svg('shield', 22) ?><span><?= e(t('mod.mode')) ?>: <b><?= e(t('mod.mode_' . ai_mode())) ?></b></span></p>
        <a class="btn btn--small" href="/wall.php" target="_blank" rel="noopener"><?= Icons::svg('wall', 22) ?><?= e(t('mod.open_wall')) ?></a>
    </div>
    <nav class="filters" aria-label="<?= e(t('mod.title')) ?>">
        <?php foreach ($filters as $f): ?>
        <a class="tabs__item" href="?f=<?= $f . $keep ?>"<?= $f === $filter ? ' aria-current="page"' : '' ?>>
            <?= Icons::svg($statusIcon[$f], 22) ?><?= e(t('mod.' . $f)) ?> <span class="count-pill"><?= $counts[$f] ?></span>
        </a>
        <?php endforeach ?>
    </nav>
    <div class="cards">
        <?php if (!$photos): ?>
        <p class="empty"><?= Icons::svg('check', 40) ?><?= e(t('mod.empty_' . $filter)) ?></p>
        <?php endif ?>
        <?php foreach ($photos as $photo): $by = $photo['moderated_by'] ?? 'none'; $status = $photo['wall_status']; ?>
        <article class="card">
            <img src="/photo.php?f=<?= e($photo['file']) ?>" alt="<?= e(t('mod.photo_alt', ['code' => $photo['code']])) ?>" loading="lazy">
            <div class="card__body">
                <p class="status status--<?= $status ?>"><?= Icons::svg($statusIcon[$status], 22) ?><?= e(t('mod.' . $status)) ?></p>
                <p class="card__reason"><b><?= e(t('mod.by_' . $by)) ?></b><?= e($photo['moderation_reason'] ?? t($by === 'human' ? 'mod.human_reason' : 'mod.none_reason')) ?></p>
                <p class="card__meta"><?= e($photo['code']) ?>, <?= e(t('mod.source_' . $photo['source'])) ?>, <?= e(date('H:i', strtotime($photo['created_at']))) ?></p>
            </div>
            <form method="post" action="?f=<?= $filter ?>" class="card__actions">
                <?= csrf_field() ?>
                <input type="hidden" name="photo" value="<?= (int) $photo['id'] ?>">
                <?php if ($status !== 'approved'): ?>
                <button class="btn btn--primary" name="decision" value="approve"><?= Icons::svg('check') ?><?= e(t($status === 'pending' ? 'mod.approve' : 'mod.restore')) ?></button>
                <?php endif ?>
                <?php if ($status !== 'rejected'): ?>
                <button class="btn" name="decision" value="reject"><?= Icons::svg('x') ?><?= e(t($status === 'pending' ? 'mod.reject_pending' : 'mod.reject')) ?></button>
                <?php endif ?>
            </form>
        </article>
        <?php endforeach ?>
    </div>
</main>
</body>
</html>
