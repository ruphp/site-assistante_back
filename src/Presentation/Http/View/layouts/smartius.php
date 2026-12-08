<?php

/* @var $this \yii\web\View */

/* @var $content string */

use app\Application\Panel\ClientProjectService;
use app\Presentation\Http\Controller\ManagerController;
use app\Presentation\Yii\Asset\AppAsset;
use app\Presentation\Yii\Asset\CodemirrorAsset;
use app\Presentation\Yii\Widget\Alert;
use ruwmapps\yii2_uikit3\Nav;
use ruwmapps\yii2_uikit3\NavBar;
use ruwmapps\yii2_uikit3\Offcanvas;
use ruwmapps\yii2_uikit3\UikitAsset;
use yii\helpers\Html;
use yii\helpers\Json;
use yii\helpers\Url;

UikitAsset::register($this);
AppAsset::register($this);
CodemirrorAsset::register($this);

$email_user = '';
$name_user = '';
$id_user = null;
$isOwner = false;
$isAdmin = false;
$workspaceMenu = [];
$accountItems = [];
$projectItems = [];
$activeProject = $this->params['activeProject'] ?? null;
$projectParam = $activeProject === null ? [] : ['projectId' => $activeProject->id];
$route = Yii::$app->requestedRoute ?? '';
$controllerRoute = Yii::$app->controller?->route ?? '';
$requestPath = trim((string)(parse_url(Yii::$app->request->url, PHP_URL_PATH) ?? ''), '/');
$requestRoutePath = trim((string)Yii::$app->request->pathInfo, '/');
$isAdminSurface = preg_match('~^(?:manager|admin)(?:/|$)~', $requestPath) === 1
    || preg_match('~^(?:manager|admin)(?:/|$)~', $route) === 1
    || (!Yii::$app->user->isGuest && (
        preg_match('~^service(?:/(?:index|terms|details))?$~', $requestPath) === 1
        || in_array($route, ['service/index', 'service/terms', 'service/details'], true)
    ));
if ($isAdminSurface) {
    $this->registerCssFile('/css/admin.css?v=20261208-tour-menu', ['depends' => [AppAsset::class]]);
    $this->registerJsFile('/js/admin-tour-navigation.js?v=20261208-projects', ['depends' => [AppAsset::class]]);
}
$isAuthPage = in_array($route, ['site/login', 'site/join', 'site/send-email', 'site/auth'], true);
$isLandingPage = in_array($route, ['site/index', 'site/index/'], true)
    || in_array($controllerRoute, ['site/index', 'site/index/'], true)
    || $requestRoutePath === 'site/index'
    || $requestPath === ''
    || $requestPath === 'index.php';
$isPublicModulePage = in_array($route, ['site/faq-instructions', 'site/onboarding', 'site/surveys'], true)
    || in_array($controllerRoute, ['site/faq-instructions', 'site/onboarding', 'site/surveys'], true)
    || in_array($requestRoutePath, ['faq-instructions', 'onboarding', 'surveys'], true)
    || in_array($requestPath, ['faq-instructions', 'onboarding', 'surveys'], true);

if (Yii::$app->user->isGuest) {
    $role = [1];
} else {
    $role = [2];
}
$role = Yii::$app->request->get()['roles'] ?? $role;
$testchatbots = Yii::$app->request->get()['testchatbots'] ?? 0;
$str_role = implode(",", $role);

if ($isLandingPage) {
    $menu = [
        [
            'label' => 'Модули',
            'url' => '/#modules',
            'items' => [
                ['label' => 'Онлайн-поддержка', 'url' => '/#support'],
                ['label' => 'FAQ и инструкции', 'url' => ['/faq-instructions']],
                ['label' => 'Онбординг', 'url' => ['/onboarding']],
                ['label' => 'Опросы и анкеты', 'url' => ['/surveys']],
            ],
        ],
        ['label' => 'Как работает', 'url' => '/#how'],
        ['label' => 'Тарифы', 'url' => '/#pricing'],
        ['label' => 'Интеграции', 'url' => '/#integrations'],
    ];
} elseif ($isPublicModulePage) {
    $menu = [
        ['label' => 'Главная', 'url' => ['/']],
        [
            'label' => 'Модули',
            'url' => '/#modules',
            'items' => [
                ['label' => 'Онлайн-поддержка', 'url' => '/#support'],
                ['label' => 'FAQ и инструкции', 'url' => ['/faq-instructions']],
                ['label' => 'Онбординг', 'url' => ['/onboarding']],
                ['label' => 'Опросы и анкеты', 'url' => ['/surveys']],
            ],
        ],
        ['label' => 'Как работает', 'url' => '#how'],
        ['label' => 'Для чего', 'url' => '#use-cases'],
    ];
} elseif (Yii::$app->user->isGuest) {
    if ($isAuthPage) {
        $menu = [
            ['label' => 'Регистрация', 'url' => ['/join']],
            ['label' => 'Главная', 'url' => ['/']],
        ];
    } else {
        $menu = [
            ['label' => 'Главная', 'url' => ['/']],
        ];
    }
} else {
    $email_user = Yii::$app->user->identity->email;
    $name_user = Yii::$app->user->identity->name;
    $id_user = Yii::$app->user->identity->id;
    $isOwner = (int)$id_user === (int)Yii::$app->user->identity->getPublicKey();
    $assignments = Yii::$app->authManager === null ? [] : Yii::$app->authManager->getAssignments(Yii::$app->user->id);
    $isAdmin = isset($assignments['admin']);
    if (!$isAdmin && Yii::$app->controller instanceof ManagerController) {
        $availableProjects = $this->params['projectMenuProjects'] ?? Yii::$container->get(ClientProjectService::class)
            ->projectsForUser((int)Yii::$app->user->identity->getPublicKey(), (int)$id_user);
        $projectRoute = $isOwner ? '/manager/params' : '/manager/support/conversations';
        foreach ($availableProjects as $project) {
            $projectItems[] = [
                'label' => $project->name,
                'url' => [$projectRoute, 'projectId' => $project->id],
                'current' => $activeProject?->id === $project->id,
            ];
        }
    }
    if (!$isAdmin && $isOwner) {
        $projectItems[] = [
            'label' => 'Создать проект',
            'create' => true,
            'url' => ['/manager/project-create'],
            'current' => $requestPath === 'manager/project-create',
        ];
    }
    $conversations = ['label' => 'Диалоги', 'url' => ['/manager/support/conversations'] + $projectParam];
    $supportItems = [$conversations];
    if ($isOwner && $activeProject !== null) {
        $supportItems[] = ['label' => 'Быстрые обращения', 'url' => ['/manager/support/entry-points'] + $projectParam];
        $supportItems[] = ['label' => 'Настройки поддержки', 'url' => ['/manager/support'] + $projectParam];
    }
    $menu = $isAdmin ? [
        ['label' => 'Клиенты', 'url' => ['/admin/clients']],
    ] : [
        $activeProject === null
            ? ['label' => 'Все диалоги', 'url' => $conversations['url']]
            : ['label' => 'Онлайн-чат', 'url' => $conversations['url'], 'items' => $supportItems],
    ];
    if (!$isAdmin && $isOwner && $activeProject === null) {
        $menu[] = ['label' => 'Команда', 'url' => ['/manager/operators']];
    }
    if (!$isAdmin && $isOwner && $activeProject !== null) {
        array_unshift($menu, [
            'label' => 'Виджет',
            'items' => [
                ['label' => 'Подключение', 'url' => ['/manager/params'] + $projectParam],
                ['label' => 'Оформление', 'url' => ['/manager/designe'] + $projectParam],
            ],
        ]);
        $menu[] = [
            'label' => 'Инструкции',
            'url' => ['/manager/instructions'] + $projectParam,
            'items' => [
                ['label' => 'Все инструкции', 'url' => ['/manager/instructions'] + $projectParam],
                ['label' => 'Разделы', 'url' => ['/manager/instructions/sections'] + $projectParam],
            ],
        ];
        $menu[] = [
            'label' => 'Онбординг',
            'url' => ['/manager/onboarding'] + $projectParam,
            'items' => [
                ['label' => 'Сценарии', 'url' => ['/manager/onboarding'] + $projectParam],
                ['label' => 'Подсказки', 'url' => ['/manager/onboarding/hints'] + $projectParam],
            ],
        ];
        $menu[] = [
            'label' => 'Анкеты',
            'url' => ['/manager/surveys'] + $projectParam,
        ];
        $menu[] = [
            'label' => 'Интеграции',
            'items' => [
                ['label' => 'SMS-коды', 'url' => ['/manager/sms-delivery'] + $projectParam],
            ],
        ];
    }

    $menuPath = match ($controllerRoute) {
        'service/index', 'service/terms', 'service/details' => 'service',
        'manager-support/conversation' => 'manager/support/conversations',
        'manager/instructions/create', 'manager/instructions/update', 'manager/instructions/stats' => 'manager/instructions',
        'manager/onboarding/create', 'manager/onboarding/update', 'manager/onboarding/sections', 'manager/onboarding/steps' => 'manager/onboarding',
        'manager/onboarding/hint-create', 'manager/onboarding/hint-update' => 'manager/onboarding/hints',
        'manager/surveys/create', 'manager/surveys/update' => 'manager/surveys',
        default => $requestPath,
    };
    $matchesMenuPath = static fn(array $item): bool => isset($item['url'])
        && trim((string)parse_url(Url::to($item['url']), PHP_URL_PATH), '/') === $menuPath;

    foreach ($menu as &$item) {
        $item['current'] = $matchesMenuPath($item);
        foreach ($item['items'] ?? [] as $index => $child) {
            if ($matchesMenuPath($child) && !array_key_exists('current', $child)) {
                $item['items'][$index]['current'] = true;
                $item['current'] = true;
            }
        }
    }
    unset($item);
    if ($isAdmin) {
        $accountItems = [['label' => 'Услуги и оплата', 'url' => '/service', 'current' => $menuPath === 'service']];
    } else {
        $workspaceMenu = [
            ['label' => 'Мои проекты', 'url' => ['/manager']],
            ['label' => 'Диалоги всех проектов', 'url' => ['/manager/support/conversations']],
        ];
        if ($isOwner) $workspaceMenu[] = ['label' => 'Команда', 'url' => ['/manager/operators']];
        $accountItems = [['label' => 'Профиль', 'url' => ['/manager/profile']]];
        if ($isOwner && Yii::$app->user->can('manager')) $accountItems[] = ['label' => 'Услуги и оплата', 'url' => '/service'];
        foreach ($workspaceMenu as &$item) $item['current'] = $matchesMenuPath($item);
        unset($item);
        foreach ($accountItems as &$item) $item['current'] = $matchesMenuPath($item);
        unset($item);
    }
}
$adminNavigation = ['menu' => $activeProject !== null || $isAdmin ? $menu : [], 'workspaceMenu' => $workspaceMenu, 'projectItems' => $projectItems, 'accountItems' => $accountItems, 'activeProject' => $activeProject];

$id_user = Yii::$app->request->get()['id_user'] ?? $id_user;
$request = Yii::$app->request;
$siteBaseUrl = 'https://sitewidget.ru';
$isPublicSeoPage = $isLandingPage || $isPublicModulePage || in_array($requestPath, ['cms-plugins', 'privacy'], true);
$seoDescription = $this->params['seoDescription'] ?? null;
$seoCanonical = $this->params['seoCanonical'] ?? ($isLandingPage ? '/' : ('/' . $requestPath));
$seoCanonicalUrl = strpos((string)$seoCanonical, 'http') === 0
    ? (string)$seoCanonical
    : $siteBaseUrl . '/' . ltrim((string)$seoCanonical, '/');
$seoImageUrl = $siteBaseUrl . ($this->params['seoImage'] ?? '/img/sitewidget-og.png');
$seoRobots = $this->params['seoRobots'] ?? ($isPublicSeoPage ? 'index,follow' : 'noindex,nofollow');
$seoSchemas = $this->params['seoSchemas'] ?? [];

if ($isPublicSeoPage) {
    $seoSchemas[] = [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => 'SiteWidget',
        'url' => $siteBaseUrl,
        'logo' => $siteBaseUrl . '/img/sitewidget-logo.svg',
        'email' => 'sitewidget@ya.ru',
    ];
    $seoSchemas[] = [
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        'name' => 'SiteWidget',
        'url' => $siteBaseUrl,
    ];
}

if (!empty($this->params['seoBreadcrumbs']) && is_array($this->params['seoBreadcrumbs'])) {
    $seoSchemas[] = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => array_map(
            static fn(array $item, int $index): array => [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => (string)($item['name'] ?? ''),
                'item' => $siteBaseUrl . '/' . ltrim((string)($item['url'] ?? '/'), '/'),
            ],
            $this->params['seoBreadcrumbs'],
            array_keys($this->params['seoBreadcrumbs'])
        ),
    ];
}

$this->registerJs(<<<'JS'
document.getElementById('sw-header')?.addEventListener('keydown', (event) => {
    const group = event.target.closest('.uk-inline');
    const panel = group?.querySelector('[uk-dropdown]');
    const drop = panel && window.UIkit?.getComponent(panel, 'dropdown');
    if (!drop) return;

    const trigger = group.querySelector('.sw-header__nav-button, .sw-header__nav-group, .sw-admin-project__toggle');
    if (!trigger) return;
    if (event.key === 'Escape' && drop.isToggled()) {
        event.preventDefault();
        drop.hide(false);
        trigger.focus();
    } else if (event.target === trigger && (event.key === 'ArrowDown'
        || (trigger.tagName === 'BUTTON' && ['Enter', ' '].includes(event.key)))) {
        event.preventDefault();
        drop.show(undefined, false);
        requestAnimationFrame(() => panel.querySelector('a')?.focus());
    }
});
JS);

$this->registerJs(<<<'JS'
function openSiteWidgetSupport(attempt) {
    attempt = attempt || 0;
    if (window.SiteWidget && window.SiteWidget.api && typeof window.SiteWidget.api.openSupport === 'function') {
        window.siteWidgetSupportOpenPending = false;
        window.SiteWidget.api.openSupport();
        if (typeof window.SiteWidget.api.open === 'function') {
            window.SiteWidget.api.open();
        }
        return;
    }

    if (window.SiteWidget && window.SiteWidget.api && typeof window.SiteWidget.api.open === 'function') {
        window.siteWidgetSupportOpenPending = false;
        window.SiteWidget.api.open();
        return;
    }

    var widgetRoot = document.getElementById('smartius-widget');
    if (widgetRoot && widgetRoot.shadowRoot && widgetRoot.shadowRoot.childNodes.length > 0) {
        window.siteWidgetSupportOpenPending = false;
        document.dispatchEvent(new CustomEvent('smartiusopensupportwidget'));
        var launcher = widgetRoot.shadowRoot.querySelector('button[data-draggable="true"]');
        if (launcher && launcher.getBoundingClientRect().width > 0) {
            launcher.click();
        } else {
            document.dispatchEvent(new CustomEvent('smartiusopenwidget'));
        }
        return;
    }

    if (attempt < 50) {
        window.setTimeout(function () {
            openSiteWidgetSupport(attempt + 1);
        }, 100);
        return;
    }

    window.siteWidgetSupportOpenPending = false;
}

document.addEventListener('click', function (event) {
    var target = event.target;
    if (!target || typeof target.closest !== 'function') {
        return;
    }

    var trigger = target.closest('[data-sitewidget-open-support]');
    if (!trigger) {
        return;
    }

    event.preventDefault();
    if (window.siteWidgetSupportOpenPending) {
        return;
    }
    window.siteWidgetSupportOpenPending = true;
    openSiteWidgetSupport(0);
});
JS, \yii\web\View::POS_END);

$this->beginPage();

?>
    <!DOCTYPE html>
    <html lang="<?= Yii::$app->language ?>">
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <?= Html::csrfMetaTags() ?>
        <?php $this->registerCsrfMetaTags() ?>
        <title><?= Html::encode($this->title) ?></title>
        <link rel="canonical" href="<?= Html::encode($seoCanonicalUrl) ?>">
        <meta name="robots" content="<?= Html::encode($seoRobots) ?>">
        <meta property="og:locale" content="ru_RU">
        <meta property="og:site_name" content="SiteWidget">
        <meta property="og:type" content="<?= Html::encode($this->params['seoOgType'] ?? 'website') ?>">
        <meta property="og:title" content="<?= Html::encode($this->title) ?>">
        <?php if ($seoDescription !== null): ?>
            <meta property="og:description" content="<?= Html::encode($seoDescription) ?>">
            <meta name="twitter:description" content="<?= Html::encode($seoDescription) ?>">
        <?php endif; ?>
        <meta property="og:url" content="<?= Html::encode($seoCanonicalUrl) ?>">
        <meta property="og:image" content="<?= Html::encode($seoImageUrl) ?>">
        <meta property="og:image:type" content="image/png">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="<?= Html::encode($this->title) ?>">
        <meta name="twitter:image" content="<?= Html::encode($seoImageUrl) ?>">
        <?php foreach ($seoSchemas as $schema): ?>
            <script type="application/ld+json"><?= Json::htmlEncode($schema) ?></script>
        <?php endforeach; ?>
        <link rel="icon" type="image/png" sizes="48x48" href="/favicon-48.png?v=2">
        <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=2">
        <link rel="icon" type="image/svg+xml" href="/favicon-dark.svg?v=2" media="(prefers-color-scheme: dark)">
        <link rel="shortcut icon" href="/favicon.ico?v=2">
        <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png?v=2">
        <?php $this->head() ?>
        <meta name="yandex-verification" content="7c5f49e6578a5ddc" />
    </head>
    <body<?= $isAdminSurface ? ' class="sw-admin"' : '' ?>>
    <?php $this->beginBody() ?>

    <div class="uk-offcanvas-content">

        <header class="sw-header<?= $activeProject !== null && $isOwner ? ' sw-header--project' : '' ?>" id="sw-header">
            <div class="sw-header__inner">
                <a href="/" class="sw-header__brand" aria-label="SiteWidget">
                    <span class="sw-header__mark" aria-hidden="true">
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="399 142 52 60" fill="none" class="sw-logo" width="46" height="46">
        <g class="sw-logo__puzzle">
            <path d="M447.035 164.164C447.035 162.375 445.933 161.663 444.609 161.268C444.609 161.268 435.667 162.153 432.486 162.523C429.977 162.814 428.662 160.898 430.634 157.752C431.953 155.649 432.486 154.869 432.486 153.063C432.486 149.144 429.23 145.968 425.213 145.968C421.195 145.968 417.941 149.144 417.941 153.063C417.941 154.842 418.555 156.059 419.758 157.757C422.031 160.972 420.667 162.708 417.941 162.523C414.954 162.321 405.816 161.268 405.816 161.268C404.224 161.008 403.581 162.338 403.392 164.09C403.392 164.09 402.899 166.117 402.127 176.368C402.066 176.604 402.122 176.867 402.141 176.973C402.559 179.118 404.78 177.787 407.072 176.16C408.547 175.113 410.097 174.35 411.921 174.35C415.938 174.35 419.195 177.524 419.195 181.444C419.195 185.364 415.938 188.539 411.921 188.539C409.988 188.539 408.651 187.938 406.944 186.594C405.233 185.249 402.899 183.772 402.217 185.435C402.095 185.73 402.064 186.323 402.126 186.703C402.835 194.083 403.116 194.434 403.389 195.634C403.667 196.836 404.477 198 405.815 198H443.699C445.859 198 447.035 196.707 447.035 194.749C447.035 193.715 447.035 165.951 447.035 164.164Z"
                  fill="#7C3AED" stroke="#2B245C" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
        </g>
    </svg>
</span>
                    <span class="sw-header__logo-text">
    <span class="sw-header__logo-line">Site</span>
    <span class="sw-header__logo-line">Widget</span>
</span>
                </a>
                <?php if ($isAdminSurface): ?>
                    <?= $this->renderFile(__DIR__ . '/_admin_project.php', compact('activeProject', 'projectItems')) ?>
                <?php endif; ?>
                <nav class="sw-header__nav" aria-label="Основная навигация"<?= $isAdminSurface ? ' hidden' : '' ?>>
                    <?php foreach ($menu as $item): ?>
                        <?php if (isset($item['items'])): ?>
                            <div class="uk-inline">
                                <?php if (isset($item['url'])): ?>
                                    <?= Html::a(Html::encode($item['label']), $item['url'], [
                                        'class' => 'sw-header__nav-group' . (!empty($item['current']) ? ' sw-header__nav-current' : ''),
                                    ]) ?>
                                <?php else: ?>
                                    <button type="button" class="sw-header__nav-button<?= !empty($item['current']) ? ' sw-header__nav-current' : '' ?>">
                                        <?= Html::encode($item['label']) ?>
                                    </button>
                                <?php endif; ?>
                                <div uk-dropdown="mode: hover; pos: bottom-left; offset: 10" class="sw-header__nav-dropdown">
                                    <?php foreach ($item['items'] as $child): ?>
                                        <?= Html::a(Html::encode($child['label']), $child['url'], ['aria-current' => !empty($child['current']) ? 'true' : null]) ?>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php else: ?>
                            <?= Html::a(Html::encode($item['label']), $item['url'], [
                                'class' => !empty($item['current']) ? 'sw-header__nav-current' : null,
                                'aria-current' => !empty($item['current']) ? 'true' : null,
                            ]) ?>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </nav>
                <div class="sw-header__actions">
                    <?php if ($isLandingPage || $isPublicModulePage): ?>
                        <?php if (!Yii::$app->user->isGuest): ?>
                            <?php
                            $landingAssignments = Yii::$app->authManager === null ? [] : Yii::$app->authManager->getAssignments(Yii::$app->user->id);
                            $landingCabinetUrl = isset($landingAssignments['admin']) ? ['/admin/clients'] : ['/manager'];
                            ?>
                            <a class="sw-header__login" href="<?= Html::encode(Url::to($landingCabinetUrl)) ?>">Управление проектами</a>
                        <?php else: ?>
                            <a class="sw-header__login" href="/login">Войти</a>
                        <?php endif; ?>
                    <?php elseif (Yii::$app->user->isGuest): ?>
                        <a class="sw-header__login" href="/login">Войти</a>
                    <?php else: ?>
                        <?php if ($isAdmin ?? false): ?>
                            <a class="sw-header__user" href="/admin/clients"><?= Html::encode($name_user) ?></a>
                        <?php elseif ($isAdminSurface): ?>
                            <span class="sw-admin-user" title="<?= Html::encode($name_user) ?>"><?= Html::encode($name_user) ?></span>
                        <?php else: ?>
                            <div class="uk-inline sw-header__account">
                                <button type="button" class="sw-header__nav-button sw-header__account-toggle<?= in_array($requestPath, ['manager', 'manager/profile', 'manager/project-create'], true) ? ' sw-header__nav-current' : '' ?>" aria-label="<?= Html::encode($name_user . ' — меню аккаунта') ?>">
                                    <span class="sw-header__account-name"><?= Html::encode($name_user) ?></span>
                                    <span uk-icon="icon: chevron-down; ratio: 0.8" aria-hidden="true"></span>
                                </button>
                                <div uk-dropdown="mode: click; pos: bottom-right; offset: 10" class="sw-header__nav-dropdown">
                                    <?= Html::a('Профиль', ['/manager/profile'], ['aria-current' => $requestPath === 'manager/profile' ? 'true' : null]) ?>
                                    <?php if ($isOwner && Yii::$app->user->can('manager')): ?>
                                        <?= Html::a('Услуги и оплата', '/service') ?>
                                    <?php endif; ?>
                                    <?= Html::a('Мои проекты', ['/manager'], ['aria-current' => $requestPath === 'manager' ? 'true' : null]) ?>
                                    <?php if ($projectItems !== []): ?>
                                        <div class="sw-header__account-projects">
                                            <?php foreach ($projectItems as $projectItem): ?>
                                                <?= Html::a(Html::encode($projectItem['label']), $projectItem['url'], ['aria-current' => !empty($projectItem['current']) ? 'true' : null]) ?>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                    <a class="sw-header__account-logout" href="/logout">Выход</a>
                                </div>
                            </div>
                        <?php endif; ?>
                        <a class="sw-header__logout<?= $isAdmin || $isAdminSurface ? '' : ' sw-header__logout--desktop' ?>" href="/logout" aria-label="Выйти">
                            <span class="sw-header__logout-label">Выход</span>
                            <?php if ($isAdminSurface): ?><span class="sw-header__logout-icon" uk-icon="icon: sign-out; ratio: 0.85" aria-hidden="true"></span><?php endif; ?>
                        </a>
                    <?php endif; ?>
                    <button class="sw-header__burger" type="button" uk-toggle="target: #offcanvas"
                            aria-label="Открыть меню">
                        <span></span>
                    </button>
                </div>
            </div>
        </header>

        <?php if ($isAdminSurface): ?>
        <div class="sw-admin-workspace">
            <?= $this->renderFile(__DIR__ . '/_admin_navigation.php', $adminNavigation) ?>
            <main class="sw-admin-main" id="admin-content">
        <?php endif; ?>
        <div class="uk-container uk-margin">
            <?= Alert::widget() ?>
        </div>

        <section class="osn uk-section uk-section-default uk-margin-remove uk-padding-remove"
                 uk-height-viewport="expand:true">
            <div class="uk-container uk-container-medium">
                <div class="uk-width-1-1">
                    <?php if ($activeProject !== null && !$isAdminSurface): ?>
                        <div class="uk-container uk-margin-bottom">
                            <div class="uk-text-break">
                                <span class="uk-text-meta">Проект</span>
                                <strong><?= Html::encode($activeProject->name) ?></strong>
                                <?php if ($activeProject->domain !== ''): ?>
                                    <span class="uk-text-meta"> · <?= Html::encode($activeProject->domain) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    <?= $content ?>
                </div>
            </div>
        </section>
        <?php if ($isAdminSurface): ?>
            </main>
        </div>
        <?php endif; ?>
        <?php if (empty($this->params['hideLayoutFooter'])): ?>
            <footer class="sw-footer uk-margin-top">
                <div class="sw-footer__inner">
                    <div class="sw-footer__col">
                        <span class="sw-footer__brand">SiteWidget</span>
                        <span class="sw-footer__copy">&copy; <?= date('Y') ?></span>
                    </div>
                    <div class="sw-footer__col">
                        <div class="uk-text-center"><a href="mailto:sitewidget@ya.ru">sitewidget@ya.ru</a></div>
                    </div>
                    <div class="sw-footer__col">
                        <a href="/privacy">Политика конфиденциальности</a>
                    </div>
                </div>
            </footer>
        <?php endif; ?>
        <!-- Cookie consent -->
        <div class="sw-cookie" id="sw-cookie" style="display:none;">
            <div class="sw-cookie__inner">
                <div class="sw-cookie__text">
                    <strong>Мы используем куки</strong>
                    <p>Этот сайт использует куки для корректной работы и аналитики. Вы можете выбрать, какие куки разрешить.</p>
                </div>
                <div class="sw-cookie__options">
                    <label class="sw-cookie__option">
                        <input type="checkbox" checked disabled>
                        <span class="sw-cookie__check"></span>
                        <span>Обязательные (работа сайта)</span>
                    </label>
                    <label class="sw-cookie__option">
                        <input type="checkbox" id="sw-cookie-metrika">
                        <span class="sw-cookie__check"></span>
                        <span>Яндекс Метрика</span>
                    </label>
                </div>
                <div class="sw-cookie__actions">
                    <button class="sw-cookie__btn sw-cookie__btn--accept" id="sw-cookie-accept">Принять все</button>
                    <button class="sw-cookie__btn sw-cookie__btn--custom" id="sw-cookie-save">Принять выбранные</button>
                </div>
            </div>
        </div>
    </div>

    <div id="offcanvas" uk-offcanvas="overlay: true">
        <div class="uk-offcanvas-bar">
            <?php if ($isAdminSurface): ?>
                <button class="uk-offcanvas-close" type="button" uk-close aria-label="Закрыть меню"></button>
                <?= $this->renderFile(__DIR__ . '/_admin_navigation.php', $adminNavigation + ['mobile' => true]) ?>
            <?php else: ?>
            <ul class="uk-nav uk-nav-default">
                <?php foreach ($menu as $item): ?>
                    <li>
                        <?php if (isset($item['url'])): ?>
                            <?= Html::a(Html::encode($item['label']), $item['url'], [
                                'class' => !empty($item['current']) ? 'sw-header__nav-current' : null,
                                'aria-current' => !empty($item['current']) && empty($item['items']) ? 'true' : null,
                            ]) ?>
                        <?php else: ?>
                            <span class="uk-display-block uk-padding-small uk-padding-remove-horizontal<?= !empty($item['current']) ? ' sw-header__nav-current' : '' ?>"><?= Html::encode($item['label']) ?></span>
                        <?php endif; ?>
                        <?php if (!empty($item['items'])): ?>
                            <ul class="uk-nav-sub">
                                <?php foreach ($item['items'] as $child): ?>
                                    <li>
                                        <?= Html::a(Html::encode($child['label']), $child['url'], ['aria-current' => !empty($child['current']) ? 'true' : null]) ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </div>
    </div>

    <?php $this->endBody() ?>

    <?php if ((bool)$_ENV['ISADMINSCRIPT']): ?>
        <script type="text/javascript">
            window.SiteWidget = {
                apiUrl: '<?= $_ENV['DOMAINAPIWIDGET'] . '/api' ?>',
                staticUrl: '<?= $_ENV['DOMAINSTATICWIDGET'] ?>',
                customUrl: '<?= $_ENV['DOMAINCUSTOMWIDGET'] ?>',
                supportWsUrl: '<?= $_ENV['DOMAINWSWIDGET'] ?? '' ?>',
                publicKey: '<?= $_ENV['PK_WIDGET'] ?>',
                _user: {
                    <?php if (!is_null($id_user)): ?>
                    id: <?= $id_user ?>,
                    <?php else: ?>
                    id: null,
                    <?php endif; ?>
                    role: [<?= $str_role ?>],
                    name: <?= Json::htmlEncode($name_user ?: null) ?>,
                    email: <?= Json::htmlEncode($email_user ?: null) ?>
                }
            };

            var script = document.createElement('script');
            script.src = '<?= $_ENV['DOMAINSTATICWIDGET'] . '/lib.js?v=20261209-target-link' ?>', document.head.appendChild(script);
        </script>
    <?php endif; ?>

    </body>
    </html>
<?php $this->endPage() ?>
