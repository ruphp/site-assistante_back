<?php

use yii\helpers\Html;

$notificationEmails = $settings->notificationEmails !== '' ? $settings->notificationEmails : $defaultNotificationEmail;
?>
    <div class="uk-margin">
        <?php if ($managerRecipients === []): ?>
            <div class="uk-alert-warning" uk-alert>
                <p>Добавьте адрес для уведомлений. В аккаунте пока нет активных менеджеров.</p>
            </div>
        <?php else: ?>
            <div class="uk-margin-small">
                <div class="uk-text-meta">Менеджеры аккаунта</div>
                <ul class="uk-list uk-list-small uk-margin-small-top">
                    <?php foreach ($managerRecipients as $recipient): ?>
                        <li>
                            <?= Html::encode($recipient->name !== '' ? $recipient->name : ('#' . $recipient->id)) ?>
                            <span class="uk-text-muted"><?= Html::encode($recipient->email) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        <label class="uk-display-block">
            <?= Html::hiddenInput('SupportSettings[notifyEmail]', '0') ?>
            <?= Html::checkbox('SupportSettings[notifyEmail]', $settings->notifyEmail, ['value' => '1']) ?>
            Отправлять уведомления по email
        </label>
        <div class="uk-margin-small-top">
            <?= Html::label('Адреса получателей через запятую', 'support-notification-emails', ['class' => 'uk-form-label']) ?>
            <?= Html::textarea('SupportSettings[notificationEmails]', $notificationEmails, [
                'id' => 'support-notification-emails',
                'class' => 'uk-textarea',
                'rows' => 2,
                'placeholder' => 'manager@example.ru, support@example.ru',
            ]) ?>
        </div>
    </div>
