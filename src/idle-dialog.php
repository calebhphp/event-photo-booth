<?php /** Inactivity warning shared by the registration and camera screens. */ ?>
<dialog class="idle" id="idle" data-seconds="<?= (int) $config['idle_seconds'] ?>" aria-labelledby="idle-title">
    <h2 id="idle-title"><?= e(t('idle.title')) ?></h2>
    <p aria-live="polite" data-text="<?= e(t('idle.lead')) ?>"></p>
    <div class="panel__actions">
        <button class="btn btn--primary" type="button" data-idle-stay><?= e(t('idle.stay')) ?></button>
        <a class="btn" href="/reset.php"><?= e(t('idle.leave')) ?></a>
    </div>
</dialog>
