<?php

use ruwmapps\yii2_uikit3\ActiveForm;
use yii\helpers\Html;

$this->title = 'Подключение';
?>

<div class="uk-container uk-position-relative">
    <h1 class="uk-h3">Подключение</h1>

    <?php $form = ActiveForm::begin([
        'action' => ['/manager/params', 'projectId' => $activeProject->id],
        'options' => ['class' => 'uk-form-stacked'],
    ]); ?>

    <?= $form->field($params, 'domain')->label('Адрес сайта')->textInput([
        'class' => 'uk-input uk-form-width-large',
        'placeholder' => 'https://example.ru',
    ])->hint('Перечислите разрешённые домены через запятую. example.ru разрешает только этот домен, shop.example.ru - только указанный поддомен, *.example.ru - все его поддомены, но не сам example.ru. Основной домен и www указываются отдельно. Адрес с https:// также допустим.') ?>

    <details class="uk-margin">
        <summary>Дополнительные параметры</summary>
        <div class="uk-margin-small-top">
            <?= $form->field($params, 'timeout')->textInput(['class' => 'uk-input uk-form-width-large']) ?>
            <?= $form->field($params, 'is_uuid')->checkbox() ?>
            <?php if ($moduleAccess->allows('chatbots')): ?>
                <?= $form->field($params, 'default_answer')->textarea(['rows' => 6, 'id' => 'default_answer']) ?>
            <?php endif; ?>
            <?php if ($moduleAccess->allows('bigdata')): ?>
                <?= $form->field($params, 'chatbot_bigdata_system_id')->input('integer') ?>
                <?= $form->field($params, 'chatbot_bigdata_is_active')->checkbox() ?>
            <?php endif; ?>
        </div>
    </details>

    <?= Html::submitButton('Сохранить подключение', ['class' => 'uk-button uk-button-primary']) ?>
    <?php ActiveForm::end(); ?>

    <section class="uk-margin-medium-top" id="connection-code">
        <h2 class="uk-h4">Код подключения</h2>
        <p>Публичный ключ проекта (Public key) — <code><?= Html::encode((string)$activeProject->publicKey) ?></code></p>
        <?php if ($code !== ''): ?>
            <p>Вставьте код на нужных страницах сайта перед закрывающим тегом <code>&lt;/body&gt;</code> или <code>&lt;/head&gt;</code>.</p>
            <pre><code><?= $code ?></code></pre>
        <?php endif; ?>
    </section>
</div>
