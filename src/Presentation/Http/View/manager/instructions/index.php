<?php

use app\Application\Panel\Dto\ClientProjectView;
use app\Modules\Instructions\Infrastructure\YiiActiveRecord\InstructionArticleRecord;
use app\Modules\Instructions\Infrastructure\YiiActiveRecord\InstructionCategoryRecord;
use app\Presentation\Http\View\Helper\RussianPlural;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;
use yii\helpers\Url;

/**
 * @var InstructionArticleRecord[] $articles
 * @var InstructionCategoryRecord[] $categories
 * @var ClientProjectView[] $projects
 * @var ClientProjectView $activeProject
 * @var int $totalViews
 * @var int $totalLikes
 * @var int $storageBytes
 * @var int $storageLimitBytes
 */

$this->title = 'Инструкции';
$categoryOptions = ['' => 'Все разделы'] + ArrayHelper::map($categories, 'id', 'name');
$statusOptions = ['' => 'Любой статус', 'active' => 'Включены', 'disabled' => 'Выключены'];
$feedbackCounts ??= [];
$articlesWithFeedback ??= count($feedbackCounts);
$withFeedback = Yii::$app->request->get('withFeedback') === '1';
$feedbackFilterUrl = ['/manager/instructions', 'projectId' => $activeProject->id, 'categoryId' => Yii::$app->request->get('categoryId'), 'status' => Yii::$app->request->get('status'), 'withFeedback' => 1];
$formatBytes = static function (int $bytes): string {
    if ($bytes >= 1024 * 1024 * 1024) {
        return round($bytes / 1024 / 1024 / 1024, 1) . ' ГБ';
    }

    if ($bytes >= 1024 * 1024) {
        return round($bytes / 1024 / 1024, 1) . ' МБ';
    }

    return round($bytes / 1024, 1) . ' КБ';
};
?>

<div class="uk-container uk-margin">
    <?= $this->render('_nav', compact('activeProject')) ?>

    <div class="uk-flex uk-flex-between uk-flex-middle uk-margin">
        <div>
            <h3 id="help-instructions-list" class="uk-margin-remove" style="width:fit-content;max-width:calc(100% - 28px);margin-right:28px">Инструкции</h3>
            <div class="uk-text-meta">Разделы, статьи, избранное и отзывы посетителей.</div>
        </div>
        <?= Html::a('Создать инструкцию', ['/manager/instructions/create', 'projectId' => $activeProject->id], ['class' => 'uk-button uk-button-primary']) ?>
    </div>

    <div class="sw-module-summary sw-instruction-summary">
        <div class="sw-module-stat sw-instruction-stat"><b><?= Html::encode((string)count($articles)) ?></b><span><?= Html::encode(RussianPlural::word(count($articles), 'инструкция', 'инструкции', 'инструкций')) ?></span></div>
        <div class="sw-module-stat sw-instruction-stat"><b><?= Html::encode((string)$totalViews) ?></b><span><?= Html::encode(RussianPlural::word($totalViews, 'просмотр', 'просмотра', 'просмотров')) ?></span></div>
        <div class="sw-module-stat sw-instruction-stat"><?= Html::a('<b>' . (int)$totalComments . '</b> ' . Html::encode(RussianPlural::word($totalComments, 'отзыв', 'отзыва', 'отзывов')), $feedbackFilterUrl, ['title' => 'Показать инструкции с отзывами']) ?><span class="uk-text-meta"> в <?= (int)$articlesWithFeedback ?> <?= Html::encode(RussianPlural::word($articlesWithFeedback, 'инструкции', 'инструкциях', 'инструкциях')) ?></span></div>
        <div class="sw-module-stat sw-instruction-stat"><b><?= Html::encode($formatBytes($storageBytes)) ?></b><span>из <?= Html::encode($formatBytes($storageLimitBytes)) ?></span></div>
    </div>

    <?= Html::beginForm(['/manager/instructions', 'projectId' => $activeProject->id], 'get', ['class' => 'uk-grid-small uk-margin', 'uk-grid' => true]) ?>
        <input type="hidden" name="projectId" value="<?= Html::encode((string)$activeProject->id) ?>">
        <div class="uk-width-1-3@m">
            <?= Html::dropDownList('categoryId', Yii::$app->request->get('categoryId'), $categoryOptions, ['class' => 'uk-select']) ?>
        </div>
        <div class="uk-width-1-3@m">
            <?= Html::dropDownList('status', Yii::$app->request->get('status'), $statusOptions, ['class' => 'uk-select']) ?>
        </div>
        <div class="uk-width-auto">
            <label class="uk-form-label"><?= Html::checkbox('withFeedback', $withFeedback, ['value' => '1', 'class' => 'uk-checkbox']) ?> С отзывами</label>
        </div>
        <div class="uk-width-auto">
            <button class="uk-button uk-button-default" type="submit">Показать</button>
        </div>
    <?= Html::endForm() ?>

    <div class="sw-instruction-grid">
        <?php foreach ($articles as $article): ?>
            <article class="sw-instruction-card">
                <div class="sw-instruction-card__top">
                    <h4><?= Html::encode($article->title) ?></h4>
                    <span class="uk-label <?= $article->is_active ? '' : 'uk-label-warning' ?>"><?= $article->is_active ? 'включена' : 'выключена' ?></span>
                </div>
                <div class="uk-text-meta">
                    <?= Html::encode(RussianPlural::word((int)$article->views, 'Просмотр', 'Просмотра', 'Просмотров')) ?>: <?= Html::encode((string)$article->views) ?> · <?= Html::encode(RussianPlural::word((int)$article->likes, 'Лайк', 'Лайка', 'Лайков')) ?>: <?= Html::encode((string)$article->likes) ?> · <?= round((int)$article->content_bytes / 1024, 1) ?> КБ
                    · <?= Html::a((int)($feedbackCounts[$article->id] ?? 0) . ' ' . RussianPlural::word((int)($feedbackCounts[$article->id] ?? 0), 'отзыв', 'отзыва', 'отзывов'), ['/manager/instructions/stats', 'projectId' => $activeProject->id, 'id' => $article->id, '#' => 'instruction-reviews']) ?>
                </div>
                <div class="sw-instruction-actions uk-margin-small-top">
                    <?= Html::a('Редактировать', ['/manager/instructions/update', 'id' => $article->id, 'projectId' => $activeProject->id], ['class' => 'uk-button uk-button-primary uk-button-small']) ?>
                    <?= Html::a('Статистика', ['/manager/instructions/stats', 'id' => $article->id, 'projectId' => $activeProject->id], ['class' => 'uk-button uk-button-default uk-button-small']) ?>
                    <?= Html::a('Удалить', ['/manager/instructions/article-delete', 'id' => $article->id, 'projectId' => $activeProject->id], [
                        'class' => 'uk-button uk-button-default uk-button-small',
                        'data' => ['method' => 'post', 'confirm' => 'Удалить инструкцию?'],
                    ]) ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
</div>
