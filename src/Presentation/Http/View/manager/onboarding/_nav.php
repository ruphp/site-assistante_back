<?php

use app\Application\Panel\Dto\ClientProjectView;
use yii\helpers\Html;
use yii\helpers\Url;

/**
 * @var ClientProjectView $activeProject
 */

$projectParam = ['projectId' => $activeProject->id];
$this->registerCss(<<<CSS
.sw-help-form .uk-form-label,
.sw-help-form label[id^="help-"],
h3[id^="help-"] {
    display: block;
    width: fit-content;
    max-width: calc(100% - 28px);
    margin-right: 28px;
    padding-right: 20px;
}
CSS);
$items = [
    ['label' => 'Сценарии', 'url' => ['/manager/onboarding'] + $projectParam],
    ['label' => 'Подсказки', 'url' => ['/manager/onboarding/hints'] + $projectParam],
];
$hintPage = str_contains(Yii::$app->requestedRoute ?? '', 'hint') || str_contains(Yii::$app->request->pathInfo, 'hint');
?>

<nav class="sw-module-nav sw-onboarding-nav uk-margin" aria-label="Разделы онбординга">
    <ul class="uk-tab">
    <?php foreach ($items as $index => $item): ?>
        <?php $current = $hintPage === ($index === 1); ?>
        <li<?= $current ? ' class="uk-active"' : '' ?>>
            <?= Html::a(Html::encode($item['label']), Url::to($item['url']), ['aria-current' => $current ? 'page' : null]) ?>
        </li>
    <?php endforeach; ?>
    </ul>
</nav>
