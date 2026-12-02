<?php

use yii\helpers\Html;
use app\Modules\Support\Application\Bot\MaxManagerBotService;
use app\Modules\Support\Application\Bot\TelegramManagerBotService;

$telegramEnabled = TelegramManagerBotService::enabled();
$maxPilotAvailable = MaxManagerBotService::enabled();
$replyChannels = 'Android-приложения' . ($telegramEnabled ? ' или Telegram-бота' : '');
$replyChannels .= $maxPilotAvailable ? ' или бота MAX' : '';
$seoChannels = implode(', ', array_filter([
    $telegramEnabled ? 'Telegram' : null,
    $maxPilotAvailable ? 'MAX' : null,
]));

/* @var $this yii\web\View */

$this->title = 'Как подключить онлайн-чат и уведомления | SiteWidget';
$this->params['seoCanonical'] = '/support-setup';
$this->params['seoDescription'] = 'Подключение онлайн-чата SiteWidget, установка Android-приложения из RuStore и уведомления'
    . ($seoChannels !== '' ? ', ' . $seoChannels : '') . '.';
?>

<main class="site-landing">
    <section class="site-landing__section">
        <div class="site-landing__inner">
            <div class="site-landing__eyebrow">Инструкции SiteWidget</div>
            <h1>Подключение, приложение и модули</h1>
            <p class="site-landing__lead">
                Здесь собраны общие инструкции. Актуальный public key и готовый код подключения находятся в личном
                кабинете после регистрации.
            </p>
            <div class="site-landing__actions">
                <?= Html::a('Войти в панель', ['/login'], ['class' => 'site-landing__button site-landing__button--primary']) ?>
                <?= Html::a('Создать аккаунт', ['/join'], ['class' => 'site-landing__button site-landing__button--ghost']) ?>
                <?= Html::a('CMS-модули', ['/cms-plugins'], ['class' => 'site-landing__button site-landing__button--ghost']) ?>
            </div>
        </div>
    </section>

    <section id="connect" class="site-landing__section site-landing__section--tint">
        <div class="site-landing__inner">
            <h2>Как подключить виджет</h2>
            <div class="site-landing__steps">
                <div class="site-landing__step">
                    <strong>01. Создайте проект</strong>
                    <p>После регистрации откройте панель управления и создайте проект для сайта.</p>
                </div>
                <div class="site-landing__step">
                    <strong>02. Укажите домен</strong>
                    <p>В параметрах проекта укажите домен сайта, где будет работать виджет.</p>
                </div>
                <div class="site-landing__step">
                    <strong>03. Вставьте код</strong>
                    <p>Скопируйте код подключения с актуальным public key и разместите его перед закрывающим тегом <code>&lt;/body&gt;</code>.</p>
                </div>
            </div>
        </div>
    </section>

    <section id="android" class="site-landing__section">
        <div class="site-landing__inner">
            <div class="site-landing__app-head">
                <div>
                <h2>SiteWidget Менеджер для Android</h2>
                <p class="site-landing__section-lead">
                    Приложение показывает открытые диалоги, даёт отвечать посетителям и присылает push-уведомления о
                    новых и неотвеченных обращениях.
                </p>
                </div>
                <div class="site-landing__actions">
                    <?= Html::a('Открыть в RuStore', 'https://www.rustore.ru/catalog/app/com.site_assistante_rnative', [
                            'class' => 'site-landing__button site-landing__button--primary',
                    ]) ?>
                </div>
            </div>

            <?= $this->render('@app/src/Presentation/Http/View/shared/_androidInstall') ?>
        </div>
    </section>

    <?php if ($telegramEnabled || $maxPilotAvailable): ?>
    <section id="manager-messengers" class="site-landing__section site-landing__section--tint">
        <div class="site-landing__inner site-landing__split">
            <?php if ($telegramEnabled): ?>
            <div>
                <h2 id="telegram">Telegram-бот для менеджеров</h2>
                <p class="site-landing__section-lead">
                    Бот нужен как быстрый канал для уведомлений и ответов, когда Android-приложение неудобно или
                    недоступно.
                </p>
                <div class="site-landing__actions">
                    <?= Html::a('Открыть @SiteWidgetBot', 'https://t.me/SiteWidgetBot', [
                            'class' => 'site-landing__button site-landing__button--primary',
                            'target' => '_blank',
                            'rel' => 'noopener',
                    ]) ?>
                </div>
            </div>
            <ul class="site-landing__list">
                <li>В профиле SiteWidget нажмите «Подключить @SiteWidgetBot».</li>
                <li>Запустите бота по ссылке из профиля, чтобы привязать аккаунт.</li>
                <li>Команда <code>/dialogs</code> показывает горячие открытые диалоги.</li>
                <li>Ответы из Telegram уходят посетителю в тот же диалог виджета.</li>
            </ul>
            <?php endif; ?>
            <?php if ($maxPilotAvailable): ?>
            <div>
                <h2 id="max">Бот MAX для менеджеров</h2>
                <p class="site-landing__section-lead">
                    Посетитель пишет в чате на сайте; менеджер получает обращение и отвечает через бота MAX,
                    а ответ возвращается в тот же чат. Посетителю MAX не нужен.
                </p>
            </div>
            <ol class="site-landing__list">
                <li>В профиле SiteWidget нажмите «Подключить MAX» и запустите бота по ссылке.</li>
                <li>Когда придёт обращение, нажмите «Ответить» под ним и отправьте текст.</li>
                <li>Ответ появится в том же чате на сайте; посетитель продолжит общение на вашем сайте.</li>
            </ol>
            <?php endif; ?>
        </div>
    </section>

    <?php endif; ?>

    <section id="cms" class="site-landing__section">
        <div class="site-landing__inner">
            <h2>CMS-модули</h2>
            <p class="site-landing__section-lead">
                Для WordPress, Joomla и OpenCart есть готовые модули подключения. В настройках модуля достаточно
                указать public key проекта.
            </p>

            <div class="site-landing__steps">
                <div class="site-landing__step">
                    <strong>WordPress</strong>
                    <p>Скачайте ZIP-плагин, установите его через раздел «Плагины», активируйте и укажите public key.</p>
                </div>
                <div class="site-landing__step">
                    <strong>Joomla</strong>
                    <p>Установите ZIP-пакет как system plugin, включите плагин в админке и заполните public key проекта.</p>
                </div>
                <div class="site-landing__step">
                    <strong>OpenCart</strong>
                    <p>Загрузите модуль .ocmod.zip, обновите модификаторы, включите модуль и укажите public key витрины.</p>
                </div>
            </div>

            <div class="site-landing__business">
                <div>
                    <strong>Где взять public key</strong>
                    <p>Войдите в личный кабинет, выберите сайт в разделе «Мои проекты» и нажмите «Открыть проект». Код находится в разделе «Подключение».</p>
                </div>
            </div>

            <div class="site-landing__actions">
                <?= Html::a('Открыть модули CMS', ['/cms-plugins'], [
                        'class' => 'site-landing__button site-landing__button--ghost',
                ]) ?>
            </div>
        </div>
    </section>

    <section id="support" class="site-landing__section site-landing__section--tint">
        <div class="site-landing__inner">
            <h2>Онлайн-поддержка и быстрые кнопки</h2>
            <div class="site-landing__steps">
                <div class="site-landing__step">
                    <strong>Настройки поддержки</strong>
                    <p>В личном кабинете задаются приветствие, расписание менеджеров, настройка автооткрытия виджета и данные посетителя.</p>
                </div>
                <div class="site-landing__step">
                    <strong>Кнопки быстрых обращений</strong>
                    <p>Кнопки помогают посетителю начать диалог с понятной темой: доставка, оплата, подбор товара.</p>
                </div>
                <div class="site-landing__step">
                    <strong>Ответ менеджера</strong>
                    <p>Менеджер отвечает из <?= Html::encode($replyChannels) ?>. История обращений остаётся в SiteWidget.</p>
                </div>
            </div>
        </div>
    </section>
</main>
