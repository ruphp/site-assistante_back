<?php

use yii\helpers\Html;

/** @var array $menu */
/** @var bool $showProjects */
$icons = ['Виджет' => 'settings', 'Онлайн-чат' => 'comments', 'Все диалоги' => 'comments', 'Инструкции' => 'file-text', 'Онбординг' => 'sign-in', 'Анкеты' => 'list', 'Интеграции' => 'link', 'Клиенты' => 'users', 'Команда' => 'users'];
?>
<aside class="sw-admin-sidebar">
    <nav aria-label="Разделы управления">
        <?php if ($showProjects): ?>
            <a class="sw-admin-sidebar__projects" href="/manager"><span uk-icon="icon: grid; ratio: 0.85" aria-hidden="true"></span>Мои проекты</a>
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
</aside>
