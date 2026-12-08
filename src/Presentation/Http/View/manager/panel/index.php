<?php

use app\Application\Panel\Dto\ClientProjectView;
use yii\helpers\Html;

/** @var ClientProjectView[] $projects */
/** @var bool $isOwner */

$this->title = 'Мои проекты';
$tourLaunch = $tourLaunch ?? null;
?>

<div class="uk-container uk-margin">
    <h1 class="uk-h3">Мои проекты</h1>
    <?php if ($tourLaunch !== null): ?>
        <div class="uk-alert-primary uk-padding-small uk-margin" role="status">Выберите проект для тура «<?= Html::encode($tourLaunch['title']) ?>».</div>
    <?php endif; ?>
    <?php if ($projects === []): ?>
        <p>Вам пока не назначены проекты. Обратитесь к владельцу аккаунта.</p>
    <?php endif; ?>

    <div class="uk-grid-small uk-child-width-1-3@m uk-child-width-1-2@s" uk-grid>
        <?php foreach ($projects as $project): ?>
            <div>
                <div class="uk-card uk-card-default uk-card-body">
                    <div class="uk-flex uk-flex-between uk-flex-middle">
                        <h4 class="uk-margin-remove uk-text-break"><?= Html::encode($project->name) ?></h4>
                    </div>
                    <?php if ($project->domain !== ''): ?>
                        <div class="uk-text-meta uk-text-break uk-margin-small-top"><?= Html::encode($project->domain) ?></div>
                    <?php endif; ?>
                    <div class="uk-margin-top">
                        <?= Html::a($tourLaunch !== null ? 'Продолжить тур' : 'Открыть проект', array_merge([
                            $tourLaunch['path'] ?? ($isOwner ? '/manager/params' : '/manager/support/conversations'),
                            'projectId' => $project->id,
                        ], $tourLaunch !== null ? [
                            'sitewidget_onboarding' => $tourLaunch['id'], 'sitewidget_step' => $tourLaunch['step'],
                        ] : []), ['class' => 'uk-button uk-button-primary uk-button-small', 'aria-label' => ($tourLaunch !== null ? 'Продолжить тур: ' : 'Открыть проект ') . $project->name]) ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>

    </div>
</div>
