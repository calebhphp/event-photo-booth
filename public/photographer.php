<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';
require_staff('photo');

$q = trim((string) ($_GET['q'] ?? ''));
$results = booth()->searchGuests($q);
$selected = isset($_GET['guest']) ? booth()->guest((int) $_GET['guest']) : (count($results) === 1 ? $results[0] : null);
$demo = is_demo_preview();
$keep = $demo ? '&demo=1' : '';

$js = [
    'guest'   => $selected ? (int) $selected['id'] : null,
    'frame'   => $theme['frame'],
    'strings' => [
        'sending' => t('ph.sending'),
        'sent'    => $selected ? t('ph.sent', ['email' => mask_email($selected['email'])]) : '',
        'badFile' => t('ph.bad_file'),
        'generic' => t('error.generic'),
    ],
];

page_open(t('ph.title'), 'photographer');
staff_bar('photo');
?>
<main id="conteudo" class="staff">
    <h1><?= e(t('ph.title')) ?></h1>
    <div class="ph">
        <section aria-labelledby="ph-find">
            <h2 id="ph-find"><?= e(t('ph.find')) ?></h2>
            <p class="hint" id="ph-hint"><?= e(t('ph.find_hint')) ?></p>
            <form class="ph__search" method="get" role="search">
                <?php if ($demo): ?><input type="hidden" name="demo" value="1"><?php endif ?>
                <input class="field" name="q" value="<?= e($q) ?>" aria-labelledby="ph-find" aria-describedby="ph-hint" autocomplete="off" autocapitalize="off" spellcheck="false" maxlength="80"<?= $selected ? '' : ' autofocus' ?>>
                <button class="btn btn--primary"><?= Icons::svg('search') ?><?= e(t('ph.search')) ?></button>
            </form>
            <?php if ($q !== '' && !$results): ?>
            <p class="notice notice--warn" role="status"><?= Icons::svg('alert') ?><span><?= e(t('ph.none', ['q' => $q])) ?></span></p>
            <?php endif ?>
            <ul class="people">
                <?php foreach ($results as $guest): $isSelected = $selected && $selected['id'] === $guest['id']; ?>
                <li class="person<?= $isSelected ? ' is-selected' : '' ?>">
                    <span class="person__code"><?= e($guest['code']) ?></span>
                    <span>
                        <span class="person__name"><?= e($guest['name']) ?></span><br>
                        <span class="person__meta"><?= e(mask_email($guest['email'])) ?>, <?= e(t('ph.registered', ['time' => date('H:i', strtotime($guest['created_at']))])) ?></span>
                    </span>
                    <?php if ($isSelected): ?>
                    <span class="status status--approved"><?= Icons::svg('check', 22) ?><?= e(t('ph.selected')) ?></span>
                    <?php else: ?>
                    <a class="btn btn--small" href="?q=<?= e(rawurlencode($q)) ?>&amp;guest=<?= (int) $guest['id'] ?><?= $keep ?>"><?= e(t('ph.select')) ?></a>
                    <?php endif ?>
                </li>
                <?php endforeach ?>
            </ul>
        </section>

        <?php if (!$selected): ?>
        <section class="ph__drop is-locked">
            <?= Icons::svg('user', 56) ?>
            <p><?= e(t('ph.pick_first')) ?></p>
        </section>
        <?php else: ?>
        <section class="ph__drop" aria-labelledby="ph-to">
            <h2 id="ph-to"><?= e(t('ph.to', ['name' => $selected['name']])) ?></h2>
            <p class="ph__meta">
                <span><?= Icons::svg('mail', 20) ?><?= e(mask_email($selected['email'])) ?></span>
                <span><?= Icons::svg('camera', 20) ?><?= e(t('ph.photos', ['n' => booth()->photoCount((int) $selected['id'])])) ?></span>
                <span><?= Icons::svg($selected['wall_opt_in'] ? 'wall' : 'x', 20) ?><?= e(t($selected['wall_opt_in'] ? 'ph.wall_yes' : 'ph.wall_no')) ?></span>
            </p>
            <div class="ph__preview" id="preview"<?= $demo ? '' : ' hidden' ?>>
                <?php if ($demo): ?><?= silhouette_svg(3) ?><img src="<?= e($theme['frame']) ?>" alt=""><?php endif ?>
                <canvas id="shot" width="1280" height="960" aria-label="<?= e(t('ph.preview_alt')) ?>"<?= $demo ? ' hidden' : '' ?>></canvas>
            </div>
            <div class="file">
                <span class="btn btn--wide"><?= Icons::svg('upload') ?><?= e(t('ph.file')) ?></span>
                <input type="file" id="file" accept="image/jpeg,image/png" aria-label="<?= e(t('ph.file')) ?>" aria-describedby="file-hint">
            </div>
            <p class="hint" id="file-hint"><?= e(t('ph.file_hint')) ?></p>
            <button class="btn btn--primary btn--wide" id="send" <?= $demo ? '' : 'disabled' ?>><?= Icons::svg('mail') ?><?= e(t('ph.send', ['email' => mask_email($selected['email'])])) ?></button>
            <p id="result" role="status"></p>
        </section>
        <?php endif ?>
    </div>
</main>
<script type="application/json" id="ph-config"><?= json_encode($js, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<?php if (!$demo): ?><script src="/assets/photographer.js"></script><?php endif ?>
</body>
</html>
