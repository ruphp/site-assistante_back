<?php

use yii\helpers\Html;

$this->title = 'Подтверждение номера';
$seconds = max(0, $status['expiresAt'] - time());
if ($status['pending']) {
    $this->registerJs(<<<'JS'
const timer = document.querySelector('[data-phone-timer]');
const codeForm = document.querySelector('[data-phone-code]');
const expired = document.querySelector('[data-phone-expired]');
const deadline = Date.now() + Number(timer.dataset.phoneTimer) * 1000;
function tickPhoneTimer() {
    const seconds = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
    timer.textContent = Math.floor(seconds / 60) + ':' + String(seconds % 60).padStart(2, '0');
    if (seconds === 0) {
        codeForm.hidden = true;
        expired.hidden = false;
    } else {
        setTimeout(tickPhoneTimer, 250);
    }
}
tickPhoneTimer();
JS);
}
?>
<main class="uk-container uk-container-xsmall uk-margin-large-top uk-margin-large-bottom">
    <h1>Подтверждение номера</h1>
    <?php if ($status['verified']): ?>
        <p>Номер <?= Html::encode($status['phone']) ?> подтверждён.</p>
        <?= Html::a('В кабинет', '/manager', ['class' => 'uk-button uk-button-primary']) ?>
    <?php else: ?>
        <p>Аккаунт уже активен. Подтверждать номер необязательно.</p>
        <?php if ($error !== null): ?>
            <p class="uk-text-danger" role="alert"><?= Html::encode($error) ?></p>
        <?php endif; ?>
        <?php if ($status['pending']): ?>
            <?= Html::beginForm('/account/phone', 'post', ['data-phone-code' => true]) ?>
            <?= Html::hiddenInput('intent', 'verify') ?>
            <p>Запрос на SMS отправлен для номера <?= Html::encode($status['phone']) ?>.
                Код действует ещё <span data-phone-timer="<?= $seconds ?>"><?= gmdate('i:s', $seconds) ?></span>.</p>
            <label class="uk-form-label" for="signup-phone-code">Код из SMS</label>
            <?= Html::textInput('code', '', ['id' => 'signup-phone-code', 'class' => 'uk-input uk-margin-small-bottom', 'inputmode' => 'numeric', 'autocomplete' => 'one-time-code', 'pattern' => '[0-9]{6}', 'maxlength' => 6, 'required' => true]) ?>
            <?= Html::submitButton('Подтвердить номер', ['class' => 'uk-button uk-button-primary uk-margin-small-bottom']) ?>
            <?= Html::endForm() ?>
            <p data-phone-expired hidden role="status">Срок действия кода истёк.</p>
        <?php elseif ($enabled && $status['expiresAt'] === 0): ?>
            <?= Html::beginForm('/account/phone', 'post') ?>
            <?= Html::hiddenInput('intent', 'send') ?>
            <label class="uk-form-label" for="signup-phone">Номер телефона</label>
            <?= Html::textInput('phone', '', ['id' => 'signup-phone', 'class' => 'uk-input uk-margin-small-bottom', 'type' => 'tel', 'autocomplete' => 'tel', 'maxlength' => 64, 'required' => true]) ?>
            <?= Html::submitButton('Запросить код', ['class' => 'uk-button uk-button-primary uk-margin-small-bottom']) ?>
            <?= Html::endForm() ?>
        <?php elseif ($enabled): ?>
            <p>Предыдущий код больше не действует.</p>
            <?= Html::beginForm('/account/phone', 'post') ?>
            <?= Html::hiddenInput('intent', 'send') ?>
            <label class="uk-form-label" for="signup-phone-retry">Номер телефона</label>
            <?= Html::textInput('phone', $status['phone'], ['id' => 'signup-phone-retry', 'class' => 'uk-input uk-margin-small-bottom', 'type' => 'tel', 'autocomplete' => 'tel', 'maxlength' => 64, 'required' => true]) ?>
            <?= Html::submitButton('Запросить новый код', ['class' => 'uk-button uk-button-primary uk-margin-small-bottom']) ?>
            <?= Html::endForm() ?>
        <?php endif; ?>
        <?= Html::a('Указать номер позже', '/manager', ['class' => 'uk-button uk-button-default']) ?>
    <?php endif; ?>
</main>
