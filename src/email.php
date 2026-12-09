<?php /** @var array $guest @var array $config */ ?>
<div style="font-family: 'Segoe UI', Arial, sans-serif; max-width: 480px; margin: 0 auto; color: #14213a">
    <h1 style="font-size: 22px"><?= e(t('mail.hello', ['name' => $guest['name']])) ?></h1>
    <p><?= e(t('mail.body', ['event' => $config['event_name']])) ?></p>
    <p style="font-size: 12px; color: #4a5868"><?= e(t('mail.footer')) ?></p>
</div>
