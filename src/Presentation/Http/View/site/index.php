<?php

/* @var $this yii\web\View */

use yii\helpers\Html;

$this->registerCssFile('/css/home.css', ['depends' => [\app\Presentation\Yii\Asset\AppAsset::class]]);

$this->title = 'Онлайн-чат для сайта с уведомлениями на Android | SiteWidget';
$this->params['seoDescription'] = 'Бесплатный онлайн-чат для сайта. Приложение SiteWidget для Android уведомляет о новых обращениях и напоминает о диалогах без ответа.';
$this->params['seoCanonical'] = '/';
$this->params['seoSchemas'][] = [
    '@context' => 'https://schema.org',
    '@type' => 'WebApplication',
    'name' => 'SiteWidget',
    'alternateName' => 'Онлайн-чат для сайта',
    'applicationCategory' => 'BusinessApplication',
    'browserRequirements' => 'JavaScript',
    'url' => 'https://sitewidget.ru/',
    'description' => $this->params['seoDescription'],
    'featureList' => [
        'форма обратной связи на сайт',
        'онлайн-чат и консультант для сайта',
        'быстрые кнопки обращений',
        'уведомления, напоминания и ответы в приложении для Android',
        'FAQ и инструкции для пользователей сайта',
        'онбординг и подсказки на сайте',
        'опросы и анкеты для сайта',
        'подтверждение телефона при регистрации через SMS',
    ],
    'offers' => [
        '@type' => 'AggregateOffer',
        'lowPrice' => '0',
        'highPrice' => '999',
        'priceCurrency' => 'RUB',
        'availability' => 'https://schema.org/InStock',
    ],
];
$this->registerMetaTag([
        'name' => 'description',
        'content' => $this->params['seoDescription'],
]);
$this->registerMetaTag([
        'name' => 'keywords',
        'content' => 'онлайн-чат для сайта, чат для сайта, онлайн консультант для сайта, виджет поддержки, FAQ для сайта, SiteWidget',
]);
?>

<main class="site-landing sw-home">
    <section class="sw-home__hero">
        <div class="sw-home__intro">
            <p class="sw-home__brand"><img src="/img/sitewidget-logo.svg" width="36" height="40" alt=""> SiteWidget</p>
            <h1>Онлайн-чат для сайта</h1>
            <p class="sw-home__headline">Отвечайте на заявки, пока клиент на сайте.</p>
            <p class="site-landing__lead">
                SiteWidget для Android помогает не пропустить горячее обращение. Приложение уведомляет менеджера, когда клиент пишет в чат, и в активном режиме напоминает о сообщении, если клиент ждёт ответа.
            </p>
            <div class="site-landing__actions">
                <?= Html::a('Начать бесплатно', ['/join'], ['class' => 'site-landing__button site-landing__button--primary']) ?>
                <a class="site-landing__button site-landing__button--ghost" href="#android-app">Приложение для Android</a>
            </div>
            <p class="sw-home__free-note">10 дней Start бесплатно, затем Free. Без привязки карты.</p>
        </div>

        <figure class="sw-home__conversation" aria-label="Пример общения посетителя сайта с менеджером">
            <div class="sw-home__visitor">
                <div class="sw-home__surface-label">На вашем сайте</div>
                <div class="sw-home__chat">
                    <div class="sw-home__chat-header"><img src="/img/sitewidget-module-support.svg" width="27" height="27" alt=""><div><strong>Онлайн консультант</strong><span><i></i> На связи</span></div></div>
                    <div class="sw-home__chat-body">
                        <p class="sw-home__bubble sw-home__bubble--visitor">Здравствуйте! Можно заказать доставку на завтра?<small>12:40</small></p>
                        <p class="sw-home__bubble sw-home__bubble--reply">Да, конечно. Подскажите ваш город - проверю время доставки.<small>Менеджер · 12:41</small></p>
                    </div>
                    <button type="button" class="sw-home__try-chat" data-sitewidget-open-support>Задать свой вопрос <span aria-hidden="true">↗</span></button>
                </div>
            </div>
            <div class="sw-home__connection" aria-hidden="true"><span>Тот же диалог</span>↔</div>
            <div class="sw-home__manager">
                <div class="sw-home__surface-label">У менеджера в Android</div>
                <div class="sw-home__phone">
                    <div class="sw-home__phone-head"><img src="/img/sitewidget-logo.svg" width="26" height="29" alt=""><strong>SiteWidget Менеджер</strong><span aria-hidden="true">•••</span></div>
                    <div class="sw-home__phone-toolbar">Диалог с посетителем <span>Ваш сайт</span></div>
                    <div class="sw-home__phone-message"><strong>Посетитель</strong><p>Здравствуйте! Можно заказать доставку на завтра?</p><small>12:40</small></div>
                    <div class="sw-home__phone-reply">Да, конечно. Подскажите ваш город - проверю время доставки.<small>Вы · 12:41</small></div>
                    <div class="sw-home__phone-compose">Ответ посетителю<span aria-hidden="true">➤</span></div>
                </div>
            </div>
            <figcaption>Пример диалога. Сообщения с сайта приходят в приложение менеджера, ответы возвращаются в виджет.</figcaption>
        </figure>
    </section>

    <section id="android-app" class="site-landing__section site-landing__section--tint">
        <div class="site-landing__inner">
            <div class="site-landing__app-head">
                <div>
                    <p class="sw-home__kicker">SiteWidget Менеджер для Android</p>
                    <h2>Напоминания о заявках без ответа</h2>
                    <p class="site-landing__section-lead">
                        В активном режиме приложение повторяет напоминание, пока клиент ждёт ответа. В пассивном режиме приходят уведомления о новых сообщениях.
                    </p>
                    <div class="site-landing__actions">
                        <?= Html::a('Открыть в RuStore', 'https://www.rustore.ru/catalog/app/com.site_assistante_rnative', [
                            'class' => 'site-landing__button site-landing__button--primary',
                        ]) ?>
                        <?= Html::a('Как настроить уведомления', '/support-setup#android', [
                            'class' => 'site-landing__button site-landing__button--ghost',
                        ]) ?>
                    </div>
                </div>
                <figure class="sw-home__alert-example">
                    <figcaption>Пример напоминания на Android</figcaption>
                    <p><strong>Есть неотвеченный диалог</strong><br>Посетитель ждёт ответа</p>
                </figure>
            </div>
        </div>
    </section>

    <section id="how" class="site-landing__section">
        <div class="site-landing__inner">
            <h2>Виджет обратной связи для сайта: от вопроса до ответа</h2>
            <div class="site-landing__steps">
                <div class="site-landing__step">
                    <strong>01. Посетитель спрашивает</strong>
                    <p>Посетитель открывает виджет и пишет вопрос прямо на сайте.</p>
                </div>
                <div class="site-landing__step">
                    <strong>02. Менеджер получает уведомление</strong>
                    <p>Менеджеру приходит уведомление на Android. Он открывает диалог и отвечает с телефона.</p>
                </div>
                <div class="site-landing__step">
                    <strong>03. Ответ остаётся в диалоге</strong>
                    <p>Посетитель видит ответ в чате на сайте. Переписка сохраняется в истории диалога.</p>
                </div>
            </div>
        </div>
    </section>

    <section id="modules" class="site-landing__section site-landing__section--tint">
        <div class="site-landing__inner">
            <h2>Дополнительные возможности виджета</h2>
            <p class="site-landing__section-lead">
                Посетитель может написать в чат, открыть инструкцию или заполнить анкету прямо на сайте.
            </p>
            <div class="site-landing__grid">
                <article class="site-landing__card" id="support">
                    <img class="site-landing__card-icon" src="/img/sitewidget-module-support.svg" alt="">
                    <h3>Онлайн-консультант для сайта</h3>
                    <p>Общение с менеджером прямо на странице. История диалогов сохраняется, а быстрые кнопки помогают сразу выбрать нужную тему.</p>
                </article>
                <article class="site-landing__card">
                    <img class="site-landing__card-icon" src="/img/sitewidget-module-instructions.svg" alt="">
                    <h3>FAQ и инструкции</h3>
                    <p>FAQ, справочные статьи и инструкции внутри виджета. Подсказка на странице может открыть нужную инструкцию в один клик.</p>
                    <?= Html::a('Подробнее об инструкциях', ['/faq-instructions'], ['class' => 'site-landing__link']) ?>
                </article>
                <article class="site-landing__card">
                    <img class="site-landing__card-icon" src="/img/sitewidget-module-onboarding.svg" alt="">
                    <h3>Онбординг на сайт</h3>
                    <p>Покажите, где оформить заказ или настроить аккаунт. Подсказка появляется рядом с нужной кнопкой, а не на отдельной странице.</p>
                    <?= Html::a('Подробнее об онбординге', ['/onboarding'], ['class' => 'site-landing__link']) ?>
                </article>
                <article class="site-landing__card">
                    <img class="site-landing__card-icon" src="/img/sitewidget-checkbox.svg" alt="">
                    <h3>Опросы и анкеты</h3>
                    <p>Уточните задачу, соберите контакты или спросите мнение. Посетитель заполняет форму внутри виджета и может вернуться к ней позже.</p>
                    <?= Html::a('Подробнее об анкетах', ['/surveys'], ['class' => 'site-landing__link']) ?>
                </article>
            </div>
        </div>
    </section>

    <section id="integrations" class="site-landing__section site-landing__section--tint">
        <div class="site-landing__inner site-landing__split">
            <div>
                <h2>Готовые модули для CMS и интернет-магазинов</h2>
                <p class="site-landing__section-lead">
                    Подключите онлайн-чат на WordPress, Joomla или OpenCart с помощью готового модуля. Для других сайтов используйте код из кабинета SiteWidget.
                </p>
            </div>
            <ul class="site-landing__list">
                <li>Интеграция авторизованного посетителя с виджетом без лишней настройки кода.</li>
                <li>Передача ролей пользователей для фильтрации контента модулей в тарифе Pro.</li>
            </ul>
            <div class="site-landing__download">
                <a href="/cms-plugins#wordpress">
                    <strong>WordPress</strong>
                    <span>Скачать плагин, установить и указать public key</span>
                </a>
                <a href="/cms-plugins#joomla">
                    <strong>Joomla</strong>
                    <span>Скачать system plugin и включить его в админке</span>
                </a>
                <a href="/cms-plugins#opencart">
                    <strong>OpenCart</strong>
                    <span>Установить модуль .ocmod.zip и настроить витрину</span>
                </a>
                <a href="/cms-plugins">
                    <strong>Модули и инструкции</strong>
                    <span>Все ссылки, версии и короткая инструкция по установке</span>
                </a>
            </div>
        </div>
    </section>

    <section id="sms-verification" class="site-landing__section">
        <div class="site-landing__inner">
            <h2>Подтверждение телефона через SMS</h2>
            <p class="site-landing__section-lead">
                На Start и Pro менеджер может отправить код подтверждения через Android-приложение. SMS отправляется вручную и расходуется по мобильному тарифу менеджера.
            </p>
            <?= Html::a('Как работает подтверждение', '/cms-plugins#sms-verification', ['class' => 'site-landing__link']) ?>
        </div>
    </section>

    <section id="pricing" class="site-landing__section site-landing__section--tint">
        <div class="site-landing__inner">
            <h2>Выберите тариф под вашу задачу</h2>
            <p class="site-landing__section-lead">
                При регистрации вы получаете 10 дней Start. После пробного периода проект переходит на Free.
            </p>

            <div class="site-landing__pricing">
                <article class="site-landing__price-card">
                    <div class="site-landing__price-head">
                        <span>Free</span>
                        <strong>0 ₽</strong>
                    </div>
                    <p>Принимайте обращения с сайта и публикуйте готовые ответы на частые вопросы бесплатно.</p>
                    <ul>
                        <li>Онлайн-чат и история обращений</li>
                        <li>Инструкции: разделы и статьи</li>
                        <li>Быстрая кнопка с автоответом или переходом к инструкции</li>
                        <li>Уведомления и ответы на сообщения с сайта в приложении для Android</li>
                    </ul>
                    <div class="site-landing__price-action">
                        <?= Html::a('Начать бесплатно', ['/join'], ['class' => 'site-landing__button site-landing__button--ghost']) ?>
                    </div>
                </article>

                <article class="site-landing__price-card site-landing__price-card--accent">
                    <div class="site-landing__price-head">
                        <span>Start</span>
                        <strong>499 ₽/мес</strong>
                    </div>
                    <p>Снижайте число повторных вопросов и помогайте посетителям быстрее находить нужное.</p>
                    <ul>
                        <li>Все возможности Free</li>
                        <li>Поиск по инструкциям и вложенные разделы</li>
                        <li>Модуль онбординга: подсказки и сценарии обучения навигации по сайту</li>
                        <li>Анкетирование: формы, вопросы и сбор данных</li>
                        <li>Несколько быстрых кнопок с автоответами и полезными инструкциями</li>
                        <li>Подтверждение телефона через SMS</li>
                    </ul>
                    <div class="site-landing__price-action">
                        <?= Html::a('Попробовать Start', ['/join'], ['class' => 'site-landing__button site-landing__button--primary']) ?>
                    </div>
                </article>

                <article class="site-landing__price-card">
                    <div class="site-landing__price-head">
                        <span>Pro</span>
                        <strong>999 ₽/мес</strong>
                    </div>
                    <p>Управляйте поддержкой нескольких сайтов и показывайте каждой группе пользователей подходящий контент.</p>
                    <ul>
                        <li>Все возможности Start</li>
                        <li>Единое управление поддержкой нескольких сайтов</li>
                        <li>Совместная работа команды менеджеров</li>
                        <li>Передача виджету ролей авторизованных пользователей сайта для фильтрации контента модулей</li>
                    </ul>
                    <div class="site-landing__price-action">
                        <button class="site-landing__button site-landing__button--ghost" type="button" data-sitewidget-open-support>Обсудить Pro</button>
                    </div>
                </article>
            </div>

            <div class="site-landing__business">
                <strong>Для высоконагруженных сайтов</strong>
                <span>
                    Подберём конфигурацию под большой поток обращений, команду менеджеров и несколько сайтов.
                </span>
                <span>Платные Start и Pro можно подключить через поддержку.</span>
                <div class="site-landing__actions">
                    <button class="site-landing__button site-landing__button--primary" type="button" data-sitewidget-open-support>
                        Написать в поддержку
                    </button>
                </div>
            </div>
        </div>
    </section>

    <section class="site-landing__section">
        <div class="site-landing__inner">
            <div class="site-landing__cta">
                <h2>Подключите чат и отправьте первое сообщение</h2>
                <p class="site-landing__section-lead">
                    Создайте проект, установите виджет и откройте SiteWidget на Android, чтобы проверить уведомления.
                </p>
                <?= Html::a('Создать проект', ['/join'], ['class' => 'site-landing__button site-landing__button--primary']) ?>
            </div>
        </div>
    </section>
</main>
