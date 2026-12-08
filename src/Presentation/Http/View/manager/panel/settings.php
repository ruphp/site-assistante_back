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
        <p>Публичный ключ проекта (Public key) - <code><?= Html::encode((string)$activeProject->publicKey) ?></code></p>
        <?php if ($code !== ''): ?>
            <p>Вставьте код на нужных страницах сайта перед закрывающим тегом <code>&lt;/body&gt;</code> или <code>&lt;/head&gt;</code>.</p>
            <div class="sw-connection-code">
                <div class="sw-connection-code__toolbar">
                    <span class="uk-text-meta" data-connection-copy-status role="status" aria-live="polite"></span>
                    <button class="uk-icon-button" type="button" data-connection-copy aria-label="Скопировать код подключения" title="Скопировать код подключения" uk-icon="copy"></button>
                </div>
                <pre><code id="connection-code-content"><?= $code ?></code></pre>
            </div>
            <details class="uk-margin">
                <summary>Передача данных посетителя</summary>
                <p>Если сайт знает посетителя, передайте его данные в <code>_user</code>: <code>id</code>, <code>name</code>, <code>email</code>, <code>phone</code>. Неизвестные значения оставьте <code>null</code>. Контакты берутся из аккаунта посетителя, а не из настроек владельца проекта.</p>
                <p>Известные имя, email и телефон появятся в данных обращения у менеджера и не будут запрашиваться повторно. Переданный номер сам по себе не подтверждает личность и не восстанавливает переписку на другом устройстве.</p>
                <p>Для разных аккаунтов или магазинов используйте <code>supportContext</code> - отдельный непрозрачный ключ из 64 шестнадцатеричных символов, который выдаёт ваш сервер. Это разделение диалогов в браузере, не токен доступа. Если <code>id</code> - UUID, включите соответствующий параметр проекта выше.</p>
                <?= Html::a('Подробнее о подключении и данных пользователя', ['/support-setup', '#' => 'connect']) ?>
            </details>
        <?php endif; ?>
    </section>
    <section class="sw-connection-modules uk-margin-medium-top" id="connection-cms">
        <h2 class="uk-h4">Готовые модули CMS</h2>
        <p class="uk-text-meta">Можно установить модуль вместо ручной вставки кода. Выберите один способ подключения, чтобы не загружать виджет дважды.</p>
        <div class="sw-connection-modules__grid">
            <?php foreach ([['wordpress', 'WordPress', 'Плагин WordPress', 'code'], ['joomla', 'Joomla', 'Системный плагин Joomla', 'settings'], ['opencart', 'OpenCart', 'Модуль для OpenCart 4', 'cart']] as [$anchor, $name, $description, $icon]): ?>
                <article class="sw-connection-module">
                    <span class="sw-connection-module__icon" uk-icon="icon: <?= $icon ?>; ratio: 1.2" aria-hidden="true"></span>
                    <div><h3><?= Html::encode($name) ?></h3><p><?= Html::encode($description) ?></p></div>
                    <?= Html::a('<span uk-icon="arrow-right" aria-hidden="true"></span>', ['/cms-plugins', '#' => $anchor], ['class' => 'uk-icon-button', 'aria-label' => 'Установка модуля ' . $name, 'title' => 'Установка модуля ' . $name]) ?>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
</div>
<?php
$this->registerJs(<<<'JS'
document.querySelector('[data-connection-copy]')?.addEventListener('click', async () => {
    const code = document.getElementById('connection-code-content');
    const status = document.querySelector('[data-connection-copy-status]');
    if (!code || !status) return;
    try { await navigator.clipboard.writeText(code.textContent); status.textContent = 'Код скопирован'; }
    catch (_) { const selection = getSelection(); const range = document.createRange(); range.selectNodeContents(code); selection.removeAllRanges(); selection.addRange(range); status.textContent = 'Код выделен для копирования'; }
});
JS);
