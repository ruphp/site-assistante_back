<?php

/* @var $this yii\web\View */

use yii\helpers\Html;

$this->title = 'Онбординг для сайта - пошаговый тур | SiteWidget';
$this->params['seoDescription'] = 'Создайте онбординг для сайта в SiteWidget. Показывайте подсказки у кнопок и полей, ведите посетителя по шагам. Попробуйте тур на этой странице.';
$this->params['seoCanonical'] = '/onboarding';
$this->params['seoBreadcrumbs'] = [
    ['name' => 'Главная', 'url' => '/'],
    ['name' => 'Онбординг', 'url' => '/onboarding'],
];
$this->params['seoSchemas'][] = [
    '@context' => 'https://schema.org',
    '@type' => 'Service',
    'name' => 'Онбординг для сайта',
    'provider' => [
        '@type' => 'Organization',
        'name' => 'SiteWidget',
        'url' => 'https://sitewidget.ru',
    ],
    'serviceType' => 'Онбординг и пошаговые туры по сайту',
    'url' => 'https://sitewidget.ru/onboarding',
    'description' => $this->params['seoDescription'],
];
$this->registerMetaTag([
    'name' => 'description',
    'content' => $this->params['seoDescription'],
]);
$this->registerMetaTag([
    'name' => 'keywords',
    'content' => 'онбординг, онбординг пользователей, подсказки на сайте, интерактивная инструкция, интерактивная подсказка, путеводитель по сайту, навигатор по сайту',
]);

$cards = [
    [
        'title' => 'Подсказки на сайте',
        'text' => 'Короткие пояснения появляются рядом с нужным элементом страницы и могут открыть подробную инструкцию.',
    ],
    [
        'title' => 'Ознакомительный тур',
        'text' => 'Покажите основные разделы и кнопки. Посетитель читает подсказку и сам нажимает «Далее».',
    ],
    [
        'title' => 'Интерактивный тур',
        'text' => 'Проведите посетителя через реальное действие, например заполнение формы. Следующий шаг откроется, когда сайт подтвердит выполнение.',
    ],
];

$steps = [
    'Вы выбираете страницу и элемент, к которому должна быть привязана подсказка.',
    'Добавляете короткий текст, кнопку, ссылку или переход к нужной инструкции внутри виджета.',
    'Собираете подсказки в сценарий онбординга и задаете порядок шагов.',
    'Посетитель проходит сценарий на сайте и быстрее понимает, куда нажимать.',
];
?>

<main class="site-landing site-docs">
    <section class="site-landing__section site-docs__hero">
        <div class="site-landing__inner">
            <div class="site-landing__eyebrow">Подсказки у элементов интерфейса</div>
            <h1>Онбординг для сайта - пошаговый тур</h1>
            <p class="site-landing__lead">
                SiteWidget показывает подсказки рядом с кнопками и полями и ведёт посетителя по шагам.
                Ознакомительный тур помогает освоить интерфейс, а интерактивный ведёт до результата
                и открывает следующий шаг после нужного действия.
            </p>
            <div class="site-landing__actions">
                <?= Html::a('Начать использовать', ['/join'], ['class' => 'site-landing__button site-landing__button--primary']) ?>
                <a class="site-landing__button site-landing__button--ghost" href="#live-demo">Попробовать на сайте</a>
            </div>
        </div>
    </section>

    <?= $this->render('_onboardingDemo', ['demoOnboardings' => $demoOnboardings, 'arrival' => false]) ?>

    <section class="site-landing__section site-landing__section--tint">
        <div class="site-landing__inner">
            <h2>Что такое онбординг простыми словами</h2>
            <p class="site-landing__section-lead">
                Пошаговый тур по сайту - это серия подсказок у элементов интерфейса.
                Он помогает найти нужный раздел, заполнить форму или оформить первый заказ.
            </p>
            <div class="site-landing__grid">
                <?php foreach ($cards as $card): ?>
                    <article class="site-landing__card">
                        <img class="site-landing__card-icon" src="/img/sitewidget-module-onboarding.svg" alt="">
                        <h3><?= Html::encode($card['title']) ?></h3>
                        <p><?= Html::encode($card['text']) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section id="how" class="site-landing__section">
        <div class="site-landing__inner">
            <h2>Как собрать пошаговый тур</h2>
            <div class="site-landing__steps">
                <?php foreach ($steps as $index => $step): ?>
                    <div class="site-landing__step">
                        <strong><?= str_pad((string)($index + 1), 2, '0', STR_PAD_LEFT) ?>. <?= Html::encode($index === 0 ? 'Элемент' : ($index === 1 ? 'Подсказка' : ($index === 2 ? 'Сценарий' : 'Результат'))) ?></strong>
                        <p><?= Html::encode($step) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section id="use-cases" class="site-landing__section site-landing__section--tint">
        <div class="site-landing__inner site-landing__split">
            <div>
                <h2>Где онбординг особенно полезен</h2>
                <p class="site-landing__section-lead">
                    Если посетитель не понимает, где начать, он часто закрывает страницу или пишет менеджеру.
                    Онбординг снимает часть вопросов до обращения в поддержку.
                </p>
            </div>
            <ul class="site-landing__list">
                <li>Первый вход в личный кабинет или сервис.</li>
                <li>Регистрация, авторизация и заполнение профиля.</li>
                <li>Оформление заказа, заявки или анкеты.</li>
                <li>Объяснение нового раздела, фильтра, тарифа или сложной формы.</li>
                <li>Подсказки для пользователей разных ролей на сайте.</li>
            </ul>
        </div>
    </section>

    <section class="site-landing__section">
        <div class="site-landing__inner site-landing__split">
            <div>
                <h2>Подсказки, инструкции и онбординг работают вместе</h2>
                <p class="site-landing__section-lead">
                    Один и тот же элемент страницы можно объяснить коротко или включить в пошаговый сценарий.
                    Если в подсказку не помещается весь ответ, кнопка открывает нужную инструкцию в виджете.
                </p>
            </div>
            <ul class="site-landing__list">
                <li>Самостоятельная подсказка отвечает на короткий вопрос рядом с элементом.</li>
                <li>Шаг онбординга ведет посетителя по заранее собранному маршруту.</li>
                <li>Кнопка «Подробнее» открывает инструкцию, не уводя человека со страницы.</li>
                <li>После инструкции посетитель может продолжить сценарий или написать менеджеру.</li>
            </ul>
        </div>
    </section>

    <section class="site-landing__section site-landing__section--tint">
        <div class="site-landing__inner">
            <div class="site-landing__cta">
                <h2>Онбординг работает вместе с обратной связью</h2>
                <p class="site-landing__section-lead">
                    Сначала виджет помогает посетителю разобраться самому. Если вопрос остался, он может
                    сразу написать в онлайн-поддержку, а менеджер увидит обращение в панели управления или Android-приложении<?= \app\Modules\Support\Application\Bot\TelegramManagerBotService::enabled() ? ' или Telegram-боте' : '' ?>.
                </p>
                <?= Html::a('Подключить SiteWidget', ['/join'], ['class' => 'site-landing__button site-landing__button--primary']) ?>
            </div>
        </div>
    </section>
</main>
