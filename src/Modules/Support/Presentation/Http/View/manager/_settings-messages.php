<?php

use yii\helpers\Html;
?>

    <div class="uk-margin">
        <?= Html::label('Название чата', 'support-title', ['class' => 'uk-form-label']) ?>
        <?= Html::input('text', 'SupportSettings[title]', $settings->title, [
            'id' => 'support-title',
            'class' => 'uk-input uk-form-width-large',
            'maxlength' => 255,
        ]) ?>
    </div>

    <div class="uk-margin">
        <?= Html::label('Приветствие в рабочее время', 'support-welcome', ['class' => 'uk-form-label']) ?>
        <?= Html::textarea('SupportSettings[welcomeMessage]', $settings->welcomeMessage, [
            'id' => 'support-welcome',
            'class' => 'uk-textarea',
            'rows' => 3,
        ]) ?>
    </div>

    <div class="uk-margin">
        <?= Html::label('Сообщение вне рабочего времени', 'support-offline', ['class' => 'uk-form-label']) ?>
        <?= Html::textarea('SupportSettings[offlineMessage]', $settings->offlineMessage, [
            'id' => 'support-offline',
            'class' => 'uk-textarea',
            'rows' => 3,
        ]) ?>
    </div>
