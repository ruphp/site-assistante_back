<?php

use yii\helpers\Html;

/** @var array $menu */
/** @var array $workspaceMenu */
/** @var array $projectItems */
/** @var array $accountItems */
/** @var \app\Application\Panel\Dto\ClientProjectView|null $activeProject */
$mobile ??= false;
$icons = ['Мои проекты' => 'grid', 'Диалоги всех проектов' => 'comments', 'Профиль' => 'user', 'Услуги и оплата' => 'credit-card', 'Виджет' => 'settings', 'Онлайн-чат' => 'comments', 'Все диалоги' => 'comments', 'Инструкции' => 'file-text', 'Онбординг' => 'sign-in', 'Анкеты' => 'list', 'Интеграции' => 'link', 'Клиенты' => 'users', 'Команда' => 'users'];
$link = static fn(array $item, string $icon): string => Html::a('<span uk-icon="icon: ' . Html::encode($icon) . '; ratio: 0.85" aria-hidden="true"></span>' . Html::encode($item['label']), $item['url'], ['aria-current' => !empty($item['current']) ? 'page' : null]);
?>
<?= $mobile ? '<div class="sw-admin-navigation sw-admin-mobile-navigation">' : '<aside class="sw-admin-navigation sw-admin-sidebar">' ?>
    <nav aria-label="Разделы управления">
        <?php if ($workspaceMenu !== []): ?>
            <ul class="sw-admin-sidebar__items sw-admin-sidebar__workspace">
                <?php foreach ($workspaceMenu as $item): ?>
                    <li><?= $link($item, $icons[$item['label']] ?? 'folder') ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <?php if ($projectItems !== []): ?>
            <details class="sw-admin-sidebar__project-list"<?= $activeProject === null ? ' open' : '' ?>>
                <summary>Проекты</summary>
                <ul class="sw-admin-sidebar__items">
                    <?php foreach ($projectItems as $item): ?>
                        <li><?= $link($item, !empty($item['create']) ? 'plus' : 'folder') ?></li>
                    <?php endforeach; ?>
                </ul>
            </details>
        <?php endif; ?>
        <ul class="sw-admin-sidebar__items">
            <?php foreach ($menu as $item): ?>
                <li class="sw-admin-sidebar__group">
                    <?php $icon = $icons[$item['label']] ?? 'folder'; ?>
                    <?php if (!empty($item['items'])): ?>
                        <div class="sw-admin-sidebar__heading"><span uk-icon="icon: <?= Html::encode($icon) ?>; ratio: 0.85" aria-hidden="true"></span><?= Html::encode($item['label']) ?></div>
                        <ul>
                            <?php foreach ($item['items'] as $child): ?>
                                <li><?= Html::a(Html::encode($child['label']), $child['url'], ['aria-current' => !empty($child['current']) ? 'page' : null]) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <?= Html::a('<span uk-icon="icon: ' . Html::encode($icon) . '; ratio: 0.85" aria-hidden="true"></span>' . Html::encode($item['label']), $item['url'], ['class' => 'sw-admin-sidebar__link', 'aria-current' => !empty($item['current']) ? 'page' : null]) ?>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>
    <?php if ($accountItems !== []): ?>
        <nav class="sw-admin-sidebar__account" aria-label="Аккаунт">
            <?php foreach ($accountItems as $item): ?>
                <?= $link($item, $icons[$item['label']] ?? 'user') ?>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>
<?= $mobile ? '</div>' : '</aside>' ?>
