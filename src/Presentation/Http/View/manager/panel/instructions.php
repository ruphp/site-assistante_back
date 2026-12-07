<?php

use yii\helpers\Html;

$this->title = 'Инструкции SiteWidget';
?>

<div class="uk-container uk-position-relative">
    <h1>Инструкции</h1>

    <div class="uk-margin uk-flex uk-flex-wrap uk-grid-small" uk-grid>
        <div><?= Html::a('Подключение', '#connect', ['class' => 'uk-button uk-button-default']) ?></div>
        <div><?= Html::a('Android', '#android', ['class' => 'uk-button uk-button-default']) ?></div>
        <?php if (\app\Modules\Support\Application\Bot\TelegramManagerBotService::enabled()): ?>
            <div><?= Html::a('Telegram', '#telegram', ['class' => 'uk-button uk-button-default']) ?></div>
        <?php endif; ?>
        <div><?= Html::a('Онлайн-поддержка', '#support', ['class' => 'uk-button uk-button-default']) ?></div>
    </div>

    <section id="connect" class="uk-card uk-card-default uk-card-body uk-margin">
        <h2>Как подключить виджет вручную</h2>
        <p class="uk-text-muted">
            Этот способ нужен, если для сайта нет готовой CMS-интеграции или вы хотите вставить код самостоятельно.
        </p>
        <ol>
            <li>Откройте <?= Html::a('Мои проекты', ['/manager']) ?> и нажмите <strong>Открыть проект</strong>. Откроется раздел <strong>Подключение</strong>.</li>
            <li>Скопируйте код подключения с public key проекта.</li>
            <li>Разместите код на страницах сайта перед закрывающим тегом <code>&lt;/body&gt;</code> или <code>&lt;/head&gt;</code>.</li>
        </ol>

        <h3>Передача пользователя и ролей</h3>
        <p>
            Если сайт знает авторизованного пользователя, передавайте его данные в блоке <code>_user</code>.
            Это работает и для ручного подключения, и для CMS-модулей.
        </p>
        <pre><code>_user: {
    id: 1234,
    name: 'Имя пользователя',
    email: 'user@example.ru',
    role: [4, 5]
}</code></pre>
        <ul>
            <li><strong>id, name, email</strong> можно передавать в базовой версии.</li>
            <li><strong>role</strong> используется для дополнительной фильтрации контента и доступна в платных тарифах.</li>
        </ul>

        <h3>Где взять public key</h3>
        <p>Откройте <?= Html::a('Мои проекты', ['/manager']) ?>. Откройте нужный проект. Публичный ключ (Public key) указан вверху раздела <strong>Подключение</strong>.</p>

        <h3>Обновление на динамических страницах</h3>
        <p>Если сайт подгружает блоки без перезагрузки страницы, вызовите обновление виджета:</p>
        <pre><code>window.SiteWidget.api.update();</code></pre>
    </section>

    <section id="android" class="uk-card uk-card-default uk-card-body uk-margin">
        <h2>SiteWidget Менеджер в RuStore</h2>
        <p>
            Приложение нужно менеджеру, чтобы получать push-уведомления о новых обращениях и неотвеченных диалогах.
        </p>
        <p>
            <?= Html::a('Открыть в RuStore', 'https://www.rustore.ru/catalog/app/com.site_assistante_rnative', [
                'class' => 'uk-button uk-button-primary',
            ]) ?>
        </p>

        <?= $this->render('@app/src/Presentation/Http/View/shared/_androidInstall') ?>
    </section>

    <?php if (\app\Modules\Support\Application\Bot\TelegramManagerBotService::enabled()): ?>
    <section id="telegram" class="uk-card uk-card-default uk-card-body uk-margin">
        <h2>Как подключить Telegram-бота</h2>
        <p>
            Telegram-бот показывает новые обращения, позволяет ответить посетителю и владельцу закрыть диалог.
        </p>
        <p>
            <?= Html::a('Открыть @SiteWidgetBot', 'https://t.me/SiteWidgetBot', [
                'class' => 'uk-button uk-button-primary',
                'target' => '_blank',
                'rel' => 'noopener',
            ]) ?>
            <?= Html::a('Перейти к менеджерам', ['/manager/operators'], ['class' => 'uk-button uk-button-default']) ?>
        </p>
        <ol>
            <li>Откройте раздел <strong>Менеджеры</strong>.</li>
            <li>Скопируйте код Telegram-бота для нужного менеджера.</li>
            <li>Откройте <strong>@SiteWidgetBot</strong> и отправьте команду <code>/start CODE</code>.</li>
            <li>Команда <code>/dialogs</code> покажет открытые горячие диалоги.</li>
        </ol>
        <p>Если нужно открыть бота сразу с командой, используйте ссылку из таблицы менеджеров рядом с кодом активации.</p>
        <p class="uk-text-muted">
            Telegram показывает только открытые диалоги. Архив и закрытые обращения смотрите в панели управления.
        </p>
    </section>

    <?php endif; ?>

    <section id="support" class="uk-card uk-card-default uk-card-body uk-margin">
        <h2>Модуль онлайн-поддержки и быстрые кнопки</h2>
        <ul>
            <li><strong>Настройки</strong> - приветствие, расписание менеджеров, автооткрытие, контакты посетителя и уведомления.</li>
            <li><strong>Кнопки быстрых обращений</strong> - темы вроде “Не пришёл товар” или “Хочу подключить тариф”.</li>
            <li><strong>Готовый ответ</strong> - бот сразу показывает посетителю заготовленный ответ, но менеджер не получает лишнее уведомление, пока посетитель не продолжит вопрос.</li>
            <li><strong>Уточняющий вопрос</strong> - показывает посетителю заданный вопрос и уведомляет менеджера. Клиент может сразу написать уточнение; автоматический вопрос не считается ответом живого менеджера.</li>
            <li><strong>Готовый вопрос менеджеру</strong> - отправляет название кнопки как вопрос клиента и уведомляет менеджера. Автоматического ответа клиенту нет; обращение ждёт ответа менеджера.</li>
            <li><strong>Лимиты</strong> - ответы расходуются всеми менеджерами одного проекта одновременно.</li>
        </ul>
    </section>
</div>
