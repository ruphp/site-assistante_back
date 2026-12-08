<?php

use app\Application\Panel\Dto\ClientProjectView;
use yii\helpers\Html;
use yii\helpers\Url;

/**
 * @var ClientProjectView $activeProject
 */

$projectParam = ['projectId' => $activeProject->id];
$items = [
    ['label' => 'Все инструкции', 'url' => ['/manager/instructions'] + $projectParam],
    ['label' => 'Разделы', 'url' => ['/manager/instructions/sections'] + $projectParam],
];
?>

<nav class="sw-module-nav sw-instruction-nav uk-margin" aria-label="Разделы инструкций">
    <ul class="uk-tab">
        <?php $sectionsPage = str_contains(Yii::$app->request->pathInfo, 'sections'); ?>
        <?php foreach ($items as $index => $item): ?>
            <?php $current = $sectionsPage === ($index === 1); ?>
            <li<?= $current ? ' class="uk-active"' : '' ?>>
                <?= Html::a(Html::encode($item['label']), Url::to($item['url']), ['aria-current' => $current ? 'page' : null]) ?>
            </li>
        <?php endforeach; ?>
    </ul>
</nav>
