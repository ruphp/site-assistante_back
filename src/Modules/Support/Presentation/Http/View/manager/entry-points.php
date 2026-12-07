<?php

use app\Modules\Support\Domain\SupportEntryPoint;
use app\Modules\Support\Domain\SupportPlan;
use app\Modules\Support\Domain\SupportPlanLimit;
use app\Modules\Instructions\Infrastructure\YiiActiveRecord\InstructionArticleRecord;
use yii\helpers\Html;

/**
 * @var SupportEntryPoint[] $entryPoints
 * @var SupportPlanLimit $limit
 * @var string $plan
 * @var InstructionArticleRecord[] $instructions
 * @var \app\Application\Panel\Dto\ClientProjectView $activeProject
 */

$this->title = 'Быстрые обращения';
$planLabel = SupportPlan::labels()[$plan] ?? $plan;
$currentRankLimit = min($limit->entryPointRankLimit(), max(1, count($entryPoints)));
$newRankLimit = min($limit->entryPointRankLimit(), max(1, count($entryPoints) + 1));
$currentRankOptions = [];
for ($rank = 1; $rank <= $currentRankLimit; $rank++) {
    $currentRankOptions[$rank] = (string)$rank;
}
$newRankOptions = [];
for ($rank = 1; $rank <= $newRankLimit; $rank++) {
    $newRankOptions[$rank] = (string)$rank;
}
$responseTypeOptions = [
    SupportEntryPoint::RESPONSE_ANSWER => 'Готовый ответ',
    SupportEntryPoint::RESPONSE_QUESTION => 'Уточняющий вопрос',
    SupportEntryPoint::RESPONSE_VISITOR_QUESTION => 'Готовый вопрос менеджеру',
    SupportEntryPoint::RESPONSE_INSTRUCTION => 'Открыть инструкцию',
];
$actionHelp = Html::tag('div',
    Html::tag('p', '<strong>Готовый ответ.</strong> «Часы работы» - «Ежедневно с 9:00 до 18:00». Менеджеру уведомление не отправляется. Затем клиент выбирает «Проблема решена» или «Проблема не решена».') .
    Html::tag('p', '<strong>Уточняющий вопрос.</strong> «Рассчитать доставку» - «В какой город?». Менеджер получает уведомление, а клиент может сразу написать уточнение. Автоматический вопрос не считается ответом менеджера.') .
    Html::tag('p', '<strong>Готовый вопрос менеджеру.</strong> «Когда опубликуют магазин?» - вопрос сразу отправляется от клиента и уведомляет менеджера, без автоматического ответа клиенту. Обращение ждёт ответа менеджера.') .
    Html::tag('p', '<strong>Открыть инструкцию.</strong> «Как добавить товар?» - открывается выбранная статья, без создания диалога.'),
    ['class' => 'uk-text-small sw-entry-point-action-help']
);
$instructionOptions = ['' => 'Выберите статью'];
$functionHelp = 'Этот код запускает выбранную кнопку без нажатия внутри виджета: открывает чат и выполняет её действие. Для типа «Готовый вопрос менеджеру» сразу отправляется вопрос клиента и уведомление менеджеру. Код можно привязать к своей кнопке на сайте или вызвать после успешного действия, например отправки заявки на проверку. Не вызывайте его при каждом обновлении страницы, чтобы не отправлять вопрос повторно.';
foreach ($instructions as $instruction) {
    $instructionOptions[(int)$instruction->id] = (string)$instruction->title;
}
?>

<div class="uk-container uk-position-relative">
    <h1 class="uk-h3">Быстрые обращения</h1>

    <div class="uk-alert-primary" uk-alert>
        <p><?= Html::encode($planLabel) ?>-тариф: количество кнопок быстрых обращений - <?= Html::encode((string)$limit->maxEntryPoints) ?>. Обычный чат без кнопки остается доступен всегда с приоритетом 0.</p>
    </div>

    <?php if (count($entryPoints) < $limit->maxEntryPoints): ?>
        <h4>Новая кнопка</h4>
        <?php $form = \ruwmapps\yii2_uikit3\ActiveForm::begin([
            'action' => '/manager/support/entry-points?projectId=' . $activeProject->id,
            'options' => ['class' => 'uk-form-stacked'],
        ]); ?>
        <?= Html::hiddenInput('SupportEntryPoint[id]', '') ?>
        <?= $actionHelp ?>
        <div class="uk-grid-small" uk-grid>
            <div class="uk-width-1-3@s">
                <?= Html::label('Название', 'support-entry-title', ['class' => 'uk-form-label']) ?>
                <?= Html::textarea('SupportEntryPoint[title]', '', [
                    'id' => 'support-entry-title',
                    'class' => 'uk-textarea',
                    'rows' => 2,
                    'maxlength' => 255,
                    'placeholder' => 'Не работает сервис',
                ]) ?>
            </div>
            <div class="uk-width-1-3@s sw-entry-point-response">
                <?= Html::label('Ответ', 'support-entry-description', ['class' => 'uk-form-label']) ?>
                <?= Html::textarea('SupportEntryPoint[description]', '', [
                    'id' => 'support-entry-description',
                    'class' => 'uk-textarea',
                    'rows' => 3,
                    'placeholder' => 'Готовый ответ или уточняющий вопрос',
                ]) ?>
                <div class="uk-text-meta">Для переноса строки используйте Enter. Ссылку можно вставить обычным URL.</div>
            </div>
            <div class="uk-width-1-6@s">
                <?= Html::label('Действие кнопки', 'support-entry-response-type', ['class' => 'uk-form-label']) ?>
                <?= Html::dropDownList('SupportEntryPoint[responseType]', SupportEntryPoint::RESPONSE_ANSWER, $responseTypeOptions, [
                    'id' => 'support-entry-response-type',
                    'class' => 'uk-select',
                ]) ?>
            </div>
            <div class="uk-width-1-6@s">
                <?= Html::label('Приоритет', 'support-entry-priority', ['class' => 'uk-form-label']) ?>
                <?= Html::dropDownList('SupportEntryPoint[priority]', $newRankLimit, $newRankOptions, [
                    'id' => 'support-entry-priority',
                    'class' => 'uk-select',
                ]) ?>
            </div>
            <div class="uk-width-1-6@s">
                <?= Html::label('Порядок', 'support-entry-sort', ['class' => 'uk-form-label']) ?>
                <?= Html::dropDownList('SupportEntryPoint[sortOrder]', $newRankLimit, $newRankOptions, [
                    'id' => 'support-entry-sort',
                    'class' => 'uk-select',
                ]) ?>
            </div>
        </div>
        <div class="uk-margin-small sw-entry-point-instruction">
            <?= Html::label('Статья инструкции', 'support-entry-instruction', ['class' => 'uk-form-label']) ?>
            <?= Html::dropDownList('SupportEntryPoint[instructionId]', '', $instructionOptions, [
                'id' => 'support-entry-instruction',
                'class' => 'uk-select',
            ]) ?>
            <div class="uk-text-meta">Посетитель откроет выбранную статью внутри виджета без создания диалога.</div>
        </div>
        <div class="uk-margin">
            <?= Html::hiddenInput('SupportEntryPoint[enabled]', '0') ?>
            <label><?= Html::checkbox('SupportEntryPoint[enabled]', true, ['value' => '1']) ?> Показывать в виджете</label>
        </div>
        <?= Html::submitButton('Добавить кнопку', ['class' => 'uk-button uk-button-primary']) ?>
        <?php \ruwmapps\yii2_uikit3\ActiveForm::end(); ?>
        <hr>
    <?php endif; ?>

    <?php if ($entryPoints !== []): ?>
        <div class="sw-entry-point-grid">
            <?php foreach ($entryPoints as $entryPoint): ?>
                <div class="sw-entry-point-card">
                    <?php $form = \ruwmapps\yii2_uikit3\ActiveForm::begin([
                        'action' => '/manager/support/entry-points?projectId=' . $activeProject->id,
                        'options' => ['class' => 'uk-form-stacked sw-entry-point-card__form'],
                    ]); ?>
                    <?= Html::hiddenInput('SupportEntryPoint[id]', (string)$entryPoint->id) ?>
                    <div class="uk-text-meta">ID обращения: <?= Html::encode((string)$entryPoint->id) ?></div>

                    <div class="uk-margin-small">
                        <?= Html::label('Название', null, ['class' => 'uk-form-label']) ?>
                        <?= Html::textarea('SupportEntryPoint[title]', $entryPoint->title, [
                            'class' => 'uk-textarea',
                            'rows' => 2,
                            'maxlength' => 255,
                        ]) ?>
                    </div>

                    <div class="uk-margin-small sw-entry-point-response">
                        <?= Html::label('Ответ', null, ['class' => 'uk-form-label']) ?>
                        <?= Html::textarea('SupportEntryPoint[description]', $entryPoint->description, [
                            'class' => 'uk-textarea',
                            'rows' => 4,
                        ]) ?>
                        <div class="uk-text-meta">Для переноса строки используйте Enter. Ссылку можно вставить обычным URL.</div>
                    </div>

                    <div class="sw-entry-point-card__controls">
                        <div>
                            <?= Html::label('Действие кнопки', null, ['class' => 'uk-form-label']) ?>
                            <?= Html::dropDownList('SupportEntryPoint[responseType]', $entryPoint->responseType, $responseTypeOptions, [
                                'class' => 'uk-select',
                            ]) ?>
                        </div>
                        <div>
                            <?= Html::label('Приоритет', null, ['class' => 'uk-form-label']) ?>
                            <?= Html::dropDownList('SupportEntryPoint[priority]', min($entryPoint->priority, $currentRankLimit), $currentRankOptions, [
                                'class' => 'uk-select',
                            ]) ?>
                        </div>
                        <div>
                            <?= Html::label('Порядок', null, ['class' => 'uk-form-label']) ?>
                            <?= Html::dropDownList('SupportEntryPoint[sortOrder]', min($entryPoint->sortOrder, $currentRankLimit), $currentRankOptions, [
                                'class' => 'uk-select',
                            ]) ?>
                        </div>
                    </div>
                    <?php if (in_array($entryPoint->responseType, [SupportEntryPoint::RESPONSE_ANSWER, SupportEntryPoint::RESPONSE_QUESTION, SupportEntryPoint::RESPONSE_VISITOR_QUESTION], true)): ?>
                        <?php $callInputId = 'support-entry-call-' . (int)$entryPoint->id; ?>
                        <div class="uk-margin-small sw-entry-point-usage">
                            <div class="uk-flex uk-flex-middle">
                                <label class="uk-form-label" for="<?= Html::encode($callInputId) ?>">Вызов кнопки из кода сайта</label>
                                <?= Html::button('<span uk-icon="icon: question; ratio: 0.8" aria-hidden="true"></span>', ['type' => 'button', 'class' => 'uk-button uk-button-text uk-margin-small-left', 'aria-label' => 'О вызове кнопки из кода сайта', 'title' => $functionHelp, 'uk-tooltip' => json_encode(['title' => $functionHelp, 'pos' => 'top-left'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]) ?>
                            </div>
                            <div class="uk-flex uk-flex-middle uk-grid-small" uk-grid>
                                <div class="uk-width-expand">
                                    <?= Html::input('text', null, 'window.SiteWidget.api.openSupportEntryPoint(' . (int)$entryPoint->id . ');', ['id' => $callInputId, 'class' => 'uk-input uk-form-small', 'readonly' => true]) ?>
                                </div>
                                <div>
                                    <?= Html::button('<span uk-icon="icon: copy" aria-hidden="true"></span>', ['type' => 'button', 'class' => 'uk-button uk-button-default uk-button-small', 'title' => 'Скопировать вызов', 'aria-label' => 'Скопировать вызов', 'data-support-entry-copy' => $callInputId]) ?>
                                </div>
                            </div>
                            <div class="uk-text-meta" role="status" data-support-entry-copy-status></div>
                        </div>
                    <?php endif; ?>

                    <div class="uk-margin-small sw-entry-point-instruction">
                        <?= Html::label('Статья инструкции', null, ['class' => 'uk-form-label']) ?>
                        <?= Html::dropDownList('SupportEntryPoint[instructionId]', $entryPoint->instructionId, $instructionOptions, [
                            'class' => 'uk-select',
                        ]) ?>
                        <div class="uk-text-meta">Посетитель откроет выбранную статью внутри виджета без создания диалога.</div>
                    </div>

                    <div class="sw-entry-point-card__footer">
                        <label class="sw-entry-point-card__enabled">
                            <?= Html::hiddenInput('SupportEntryPoint[enabled]', '0') ?>
                            <?= Html::checkbox('SupportEntryPoint[enabled]', $entryPoint->enabled, ['value' => '1']) ?>
                            <span>Показывать в виджете</span>
                        </label>
                        <div class="sw-entry-point-card__actions">
                            <?= Html::submitButton('Сохранить', ['class' => 'uk-button uk-button-primary uk-button-small']) ?>
                            <?= Html::a('Удалить', '/manager/support/entry-point/delete?id=' . $entryPoint->id . '&projectId=' . $activeProject->id, [
                                'class' => 'uk-button uk-button-danger uk-button-small',
                                'data-method' => 'post',
                                'data-confirm' => 'Удалить кнопку обращения?',
                            ]) ?>
                        </div>
                    </div>

                    <?php \ruwmapps\yii2_uikit3\ActiveForm::end(); ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="uk-alert-primary" uk-alert>
            <p>Кнопок пока нет. Посетитель сможет начать обычный чат через поле сообщения.</p>
        </div>
    <?php endif; ?>


</div>

<?php
$instructionType = SupportEntryPoint::RESPONSE_INSTRUCTION;
$visitorQuestionType = SupportEntryPoint::RESPONSE_VISITOR_QUESTION;
$this->registerJs(<<<JS
function toggleEntryPointInstruction(form) {
    const type = form.querySelector('[name="SupportEntryPoint[responseType]"]');
    const instruction = form.querySelector('.sw-entry-point-instruction');
    const response = form.querySelector('.sw-entry-point-response');
    const usage = form.querySelector('.sw-entry-point-usage');
    if (!type || !instruction) return;
    const opensInstruction = type.value === '{$instructionType}';
    instruction.hidden = !opensInstruction;
    if (response) response.hidden = opensInstruction || type.value === '{$visitorQuestionType}';
    if (usage) usage.hidden = opensInstruction;
}

document.addEventListener('click', async function (event) {
    const button = event.target instanceof Element && event.target.closest('[data-support-entry-copy]');
    if (!button) return;
    const input = document.getElementById(button.dataset.supportEntryCopy);
    const status = button.closest('.sw-entry-point-usage').querySelector('[data-support-entry-copy-status]');
    if (!(input instanceof HTMLInputElement)) return;
    try {
        await navigator.clipboard.writeText(input.value);
        status.textContent = 'Вызов скопирован';
    } catch (_) {
        input.focus();
        input.select();
        status.textContent = 'Не удалось скопировать автоматически. Код выделен для копирования.';
    }
});

document.querySelectorAll('form').forEach(toggleEntryPointInstruction);
document.addEventListener('change', function (event) {
    if (event.target && event.target.matches('[name="SupportEntryPoint[responseType]"]')) {
        toggleEntryPointInstruction(event.target.closest('form'));
    }
});
JS);
?>
