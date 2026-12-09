<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

const STATES = ['AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA', 'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO'];

$errors = [];
$old = ['name' => '', 'email' => '', 'state' => '', 'privacy' => false, 'marketing' => false, 'wall' => false];
$registering = ($_GET['tela'] ?? '') === 'cadastro' || $_SERVER['REQUEST_METHOD'] === 'POST';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok($_POST['csrf'] ?? null)) {
        http_response_code(419);
        exit(e(t('err.csrf')));
    }

    $old = [
        'name'      => trim((string) ($_POST['name'] ?? '')),
        'email'     => trim((string) ($_POST['email'] ?? '')),
        'state'     => strtoupper(trim((string) ($_POST['state'] ?? ''))),
        'privacy'   => !empty($_POST['privacy']),
        'marketing' => !empty($_POST['marketing']),
        'wall'      => !empty($_POST['wall']),
    ];

    if ($old['name'] === '' || mb_strlen($old['name']) > 80) {
        $errors['name'] = t('err.name');
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 190) {
        $errors['email'] = t('err.email');
    }
    if ($old['state'] !== '' && !in_array($old['state'], STATES, true)) {
        $errors['state'] = t('err.state');
    }
    if (!$old['privacy']) {
        $errors['privacy'] = t('err.privacy');
    }

    if (!$errors) {
        $_SESSION['guest_id'] = booth()->registerGuest($old);
        redirect('/booth.php');
    }
} elseif ($config['demo'] && isset($_GET['demo']) && $registering) {
    // Filled-in example for screenshots.
    $old = ['name' => 'Juliana Prado', 'email' => 'juliana@exemplo.com', 'state' => 'SP', 'privacy' => true, 'marketing' => false, 'wall' => true];
}

$themeQuery = $config['demo'] && isset($_GET['theme']) ? '&theme=' . rawurlencode($config['theme']) : '';

if (!$registering) {
    page_open(t('app.title'), 'attract');
    ?>
<main id="conteudo" class="attract">
    <canvas class="attract__field" id="field" aria-hidden="true"></canvas>
    <div class="attract__copy">
        <p class="attract__event"><?= e($config['event_name']) ?></p>
        <h1><?= e(t('attract.title')) ?></h1>
        <p class="attract__lead"><?= e(t('attract.lead')) ?></p>
        <a class="btn btn--primary btn--giant start-pulse" href="/?tela=cadastro<?= e($themeQuery) ?>"><?= Icons::svg('camera', 40) ?><?= e(t('attract.start')) ?></a>
        <p class="attract__privacy"><?= Icons::svg('shield', 22) ?><?= e(t('attract.privacy')) ?></p>
    </div>
    <?php // A reel of sample prints that never stops. The list is doubled so the loop has no seam. ?>
    <div class="reel" role="img" aria-label="<?= e(t('attract.photo_alt')) ?>">
        <div class="reel__track">
            <?php foreach ([0, 5, 3, 6, 0, 5, 3, 6] as $v): ?>
            <div class="print"><?= silhouette_svg($v) ?><img src="<?= e($theme['frame']) ?>" alt=""></div>
            <?php endforeach ?>
        </div>
    </div>
</main>
<script src="/assets/queue.js"></script>
<script src="/assets/fx.js"></script>
<script src="/assets/attract.js"></script>
<script>Attract.egg(<?= json_encode(t('egg.attract'), JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) ?>);</script>
</body>
</html>
<?php
    exit;
}

$wallNote = t('reg.wall_' . ai_mode());
page_open(t('step.1'), 'registration');
kiosk_bar(1);
?>
<main id="conteudo" class="reg">
    <h1><?= e(t('reg.title')) ?></h1>
    <?php if ($errors): ?>
    <div class="notice notice--bad" role="alert" tabindex="-1" id="erros">
        <?= Icons::svg('alert') ?>
        <div><?= e(t('reg.errors', ['n' => count($errors)])) ?>
            <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach ?></ul>
        </div>
    </div>
    <?php endif ?>
    <form method="post" action="/<?= $themeQuery ? '?' . e(ltrim($themeQuery, '&')) : '' ?>" class="reg__grid" novalidate>
        <?= csrf_field() ?>
        <div class="reg__fields">
            <?php foreach ([['name', 'text', 'name', 'words'], ['email', 'email', 'email', 'off']] as [$field, $type, $auto, $caps]): ?>
            <div>
                <label class="label" for="<?= $field ?>"><?= e(t('reg.' . $field)) ?></label>
                <input class="field" id="<?= $field ?>" name="<?= $field ?>" type="<?= $type ?>" value="<?= e($old[$field]) ?>"
                       maxlength="<?= $field === 'name' ? 80 : 190 ?>" autocomplete="off" autocapitalize="<?= $caps ?>" spellcheck="false" required
                       <?= isset($errors[$field]) ? 'aria-invalid="true" aria-describedby="' . $field . '-erro"' : '' ?>>
                <?php if (isset($errors[$field])): ?><p class="field-error" id="<?= $field ?>-erro"><?= Icons::svg('alert', 20) ?><?= e($errors[$field]) ?></p><?php endif ?>
            </div>
            <?php endforeach ?>
            <div>
                <label class="label" for="state"><?= e(t('reg.state')) ?> <small><?= e(t('reg.optional')) ?></small></label>
                <select class="field" id="state" name="state">
                    <option value=""><?= e(t('reg.state_none')) ?></option>
                    <?php foreach (STATES as $uf): ?><option<?= $old['state'] === $uf ? ' selected' : '' ?>><?= $uf ?></option><?php endforeach ?>
                </select>
            </div>
        </div>
        <div>
            <fieldset class="consents">
                <legend><?= e(t('reg.consents')) ?></legend>
                <label class="consent">
                    <input type="checkbox" name="privacy" value="1" required<?= $old['privacy'] ? ' checked' : '' ?><?= isset($errors['privacy']) ? ' aria-invalid="true"' : '' ?>>
                    <span class="consent__box"><?= Icons::svg('check', 26) ?></span>
                    <span><span class="tag"><?= e(t('reg.required')) ?></span><?= e(t('reg.privacy')) ?></span>
                </label>
                <label class="consent">
                    <input type="checkbox" name="wall" value="1"<?= $old['wall'] ? ' checked' : '' ?>>
                    <span class="consent__box"><?= Icons::svg('check', 26) ?></span>
                    <span><span class="tag"><?= e(t('reg.optional')) ?></span><?= e(t('reg.wall')) ?><small><?= e($wallNote) ?></small></span>
                </label>
                <label class="consent">
                    <input type="checkbox" name="marketing" value="1"<?= $old['marketing'] ? ' checked' : '' ?>>
                    <span class="consent__box"><?= Icons::svg('check', 26) ?></span>
                    <span><span class="tag"><?= e(t('reg.optional')) ?></span><?= e(t('reg.marketing')) ?></span>
                </label>
            </fieldset>
            <button class="btn btn--primary btn--wide"><?= e(t('reg.submit')) ?><?= Icons::svg('arrow') ?></button>
        </div>
    </form>
</main>
<?php include __DIR__ . '/../src/idle-dialog.php' ?>
<script src="/assets/queue.js"></script>
<script src="/assets/idle.js"></script>
<script>document.getElementById('erros')?.focus();</script>
</body>
</html>
