<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

$photos = booth()->wallPhotos(7);
page_open(t('wall.title'), 'wall');
?>
<main id="conteudo" class="wall">
    <header class="wall__head">
        <div class="wall__title">
            <p class="wall__event"><?= e($config['event_name']) ?></p>
            <h1><?= e(t('wall.title')) ?></h1>
        </div>
        <p class="wall__note"><?= e(t('wall.note')) ?></p>
        <p class="wall__cta"><?= Icons::svg('camera', 40) ?><?= e(t('wall.cta')) ?></p>
    </header>
    <div class="wall__grid" id="grid" data-alt="<?= e(t('wall.photo_alt')) ?>">
        <?php foreach ($photos as $file): ?>
        <figure data-file="<?= e($file) ?>"><img src="/photo.php?f=<?= e($file) ?>" alt="<?= e(t('wall.photo_alt')) ?>"></figure>
        <?php endforeach ?>
        <div class="wall__empty" id="empty"<?= $photos ? ' hidden' : '' ?>>
            <?= Icons::svg('camera', 96) ?>
            <h2><?= e(t('wall.empty')) ?></h2>
            <p><?= e(t('wall.empty_lead')) ?></p>
        </div>
    </div>
</main>
<script src="/assets/wall.js"></script>
</body>
</html>
