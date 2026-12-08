<?php

use yii\helpers\Html;

/** @var \app\Application\Panel\Dto\ClientProjectView|null $activeProject */
/** @var array $projectItems */
?>
<div class="sw-admin-project">
    <?php if ($activeProject !== null && $projectItems !== []): ?>
        <div class="uk-inline">
            <button type="button" class="sw-admin-project__toggle" aria-label="Выбрать проект">
                <span class="sw-admin-project__label">Проект</span>
                <span class="sw-admin-project__name"><?= Html::encode($activeProject->name) ?></span>
                <span uk-icon="icon: chevron-down; ratio: 0.8" aria-hidden="true"></span>
            </button>
            <div uk-dropdown="mode: click; pos: bottom-left; offset: 10" class="sw-admin-project__menu">
                <?php foreach ($projectItems as $projectItem): ?>
                    <?= Html::a(Html::encode($projectItem['label']), $projectItem['url'], ['aria-current' => !empty($projectItem['current']) ? 'page' : null]) ?>
                <?php endforeach; ?>
            </div>
        </div>
        <?php if ($activeProject->domain !== ''): ?>
            <span class="sw-admin-project__domain"><?= Html::encode($activeProject->domain) ?></span>
        <?php endif; ?>
    <?php else: ?>
        <span class="sw-admin-project__name"><?= $activeProject !== null ? Html::encode($activeProject->name) : 'Управление' ?></span>
    <?php endif; ?>
</div>
