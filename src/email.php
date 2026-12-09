<?php /** @var array $guest @var array $config */ ?>
<div style="font-family: Arial, sans-serif; max-width: 480px; margin: 0 auto; text-align: center; color: #1b1f24">
    <h1 style="font-size: 22px">Hi, <?= e($guest['name']) ?>!</h1>
    <p>Thanks for visiting us at <?= e($config['event_name']) ?>. Your photo is attached to this email.</p>
    <p style="font-size: 12px; color: #5f6b7a">This is an automatic message. Please do not reply.</p>
</div>
