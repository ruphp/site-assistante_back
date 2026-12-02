<?php

use app\Modules\Support\Domain\SupportPlanLimit;
use yii\helpers\Html;

/** @var SupportPlanLimit $projectLimit */
/** @var bool $canCreateProject */

$this->title = 'Создать проект';
?>

<div class="uk-container uk-margin">
    <p><?= Html::a('← Мои проекты', ['/manager']) ?></p>
    <h1 class="uk-h3">Создать проект</h1>
    <?php if ($canCreateProject): ?>
        <?= Html::beginForm(['/manager/project-create'], 'post', ['class' => 'uk-form-stacked']) ?>
            <div class="uk-margin">
                <?= Html::label('Название проекта', 'project-name', ['class' => 'uk-form-label']) ?>
                <?= Html::textInput('name', '', [
                    'id' => 'project-name',
                    'class' => 'uk-input uk-form-width-large',
                    'maxlength' => 255,
                    'placeholder' => 'Интернет-магазин',
                ]) ?>
            </div>
            <div class="uk-margin">
                <?= Html::label('Домен', 'project-domain', ['class' => 'uk-form-label']) ?>
                <?= Html::textInput('domain', '', [
                    'id' => 'project-domain',
                    'class' => 'uk-input uk-form-width-large',
                    'maxlength' => 255,
                    'placeholder' => 'example.ru',
                ]) ?>
            </div>
            <?= Html::submitButton('Создать проект', ['class' => 'uk-button uk-button-primary']) ?>
        <?= Html::endForm() ?>
    <?php else: ?>
        <p>Вы достигли лимита проектов на текущем тарифе (<?= Html::encode((string)$projectLimit->maxProjects) ?>). Если вам нужно подключить ещё один сайт, напишите в поддержку.</p>
        <button class="uk-button uk-button-primary" type="button" data-sitewidget-open-support>Написать в поддержку</button>
    <?php endif; ?>
</div>
