<?php
use yii\helpers\Html;
$this->title = 'Удаление аккаунта — SiteWidget';
$this->registerMetaTag(['name' => 'robots', 'content' => 'noindex, nofollow']);
?>
<main class="uk-container uk-container-small uk-margin-large-top uk-margin-large-bottom">
    <h1>Удалить аккаунт</h1>
    <p>Вы вошли как <strong><?= Html::encode($email) ?></strong>.</p>
    <?php if ($isOwner): ?>
        <p class="uk-text-danger">Будут безвозвратно удалены ваш аккаунт, все ваши проекты/сайты, учётные записи приглашённых менеджеров, переписка, статьи, подсказки, сценарии и SMS-задания. Виджеты ваших проектов перестанут работать.</p>
    <?php else: ?>
        <p class="uk-text-danger">Будут удалены ваша учётная запись менеджера, личные контакты, аватар и подключения уведомлений. Проекты владельца и переписка сохранятся без привязки к вашему аккаунту.</p>
    <?php endif; ?>
    <p>Восстановить аккаунт и удалённые данные нельзя. Это не выход из приложения.</p>
    <?php if ($error !== null): ?>
        <div class="uk-alert-danger" role="alert"><?= Html::encode($error) ?></div>
    <?php endif; ?>
    <?= Html::beginForm('/account/delete', 'post', ['class' => 'uk-form-stacked']) ?>
        <div class="uk-margin">
            <label class="uk-form-label" for="delete-account-email">Для подтверждения введите email этого аккаунта</label>
            <?= Html::textInput('confirmation', $confirmation, ['id' => 'delete-account-email', 'class' => 'uk-input', 'type' => 'email', 'required' => true, 'autocomplete' => 'off', 'autocapitalize' => 'none']) ?>
            <p class="uk-text-meta">При входе через Яндекс укажите email аккаунта SiteWidget, показанный выше, а не имя профиля Яндекса.</p>
        </div>
        <label class="uk-display-block uk-margin">
            <?= Html::checkbox('acknowledge', false, ['value' => '1', 'class' => 'uk-checkbox', 'required' => true]) ?>
            Я понимаю, что аккаунт и перечисленные данные будут удалены навсегда
        </label>
        <div class="uk-flex uk-flex-wrap uk-flex-middle" style="gap:12px">
            <?= Html::submitButton('Удалить аккаунт навсегда', ['class' => 'uk-button uk-button-danger']) ?>
            <?= Html::a('Отмена', '/manager/profile', ['class' => 'uk-button uk-button-default']) ?>
        </div>
    <?= Html::endForm() ?>
</main>
