<?php

use yii\helpers\Html;
?>

<?= Html::beginForm($action, 'post', ['class' => 'uk-form-stacked']) ?>
    <fieldset class="uk-fieldset uk-margin">
            <legend class="uk-legend uk-text-small uk-text-bold">Когда открывать</legend>
            <label class="uk-display-block">
                <?= Html::hiddenInput('SupportSettings[keepWidgetOpenWhenOnline]', '0') ?>
                <?= Html::checkbox('SupportSettings[keepWidgetOpenWhenOnline]', $settings->keepWidgetOpenWhenOnline, [
                    'value' => '1',
                    'id' => 'support-keep-widget-open',
                ]) ?>
                Открывать чат автоматически через 10 секунд
            </label>
            <label class="uk-display-block uk-margin-small-top">
                <?= Html::checkbox('SupportSettings[autoOpenOnExit]', $settings->autoOpenOnExit, [
                    'value' => '1', 'uncheck' => '0', 'id' => 'support-auto-open-on-exit',
                ]) ?>
                Открывать, когда курсор уходит за верхний край окна
            </label>
            <div class="uk-text-meta">Сработает первое из включённых событий. Уход курсора работает только на устройствах с мышью.</div>
    </fieldset>

    <div class="uk-margin" id="support-auto-open-snooze-field">
            <?= Html::label('Пауза после ручного закрытия, мин', 'support-auto-open-snooze', ['class' => 'uk-form-label']) ?>
            <?= Html::input('number', 'SupportSettings[autoOpenSnoozeMinutes]', (string)$settings->autoOpenSnoozeMinutes, [
                'id' => 'support-auto-open-snooze',
                'class' => 'uk-input uk-form-width-small',
                'min' => 0,
                'max' => 1440,
                'step' => 1,
            ]) ?>
            <div class="uk-text-meta">Действует при переходе или обновлении страницы. При 0 паузы нет, но на той же странице чат повторно не откроется.</div>
    </div>

    <?= Html::submitButton('Сохранить автооткрытие', ['class' => 'uk-button uk-button-primary']) ?>
<?= Html::endForm() ?>

<section class="uk-margin-medium-top" id="manager-question">
    <h3 class="uk-h5">Первая реплика в чате</h3>
    <p class="uk-text-meta">Для каждой страницы можно задать один вопрос. Вопрос на всём сайте исключает другие вопросы.</p>
    <?php $hasSitewide = array_filter($managerQuestions, static fn($question) => $question->promptPaths === []) !== []; ?>
    <?php foreach ($hasSitewide ? $managerQuestions : [...$managerQuestions, null] as $managerQuestion): ?>
    <?php $key = $managerQuestion?->id ?? 'new'; ?>
    <?php if ($managerQuestion === null && $managerQuestions !== []): ?>
        <details class="uk-margin-top"><summary>Добавить вопрос</summary>
    <?php endif; ?>
    <?= Html::beginForm($action, 'post', ['class' => 'uk-form-stacked uk-margin', 'data-question-form' => true]) ?>
    <?= Html::hiddenInput('SupportEntryPoint[id]', $managerQuestion?->id) ?>
    <label class="uk-display-block uk-margin-small">
        <?= Html::checkbox('SupportEntryPoint[enabled]', $managerQuestion?->enabled ?? false, ['value' => '1']) ?>
        Показывать вопрос менеджера при автооткрытии
    </label>
    <div class="uk-margin-small">
        <?= Html::label('Текст вопроса', 'support-manager-question-' . $key, ['class' => 'uk-form-label']) ?>
        <?= Html::textarea('SupportEntryPoint[description]', $managerQuestion?->description, [
            'id' => 'support-manager-question-' . $key, 'class' => 'uk-textarea', 'rows' => 2,
            'maxlength' => 255, 'required' => true, 'placeholder' => 'Подсказать, сколько стоит доставка?',
        ]) ?>
    </div>
    <label class="uk-display-block uk-margin-small">
        <?= Html::checkbox('SupportEntryPoint[sitewide]', ($managerQuestion?->promptPaths ?? []) === [] && count($managerQuestions) < ($managerQuestion ? 2 : 1), [
            'data-question-sitewide' => true, 'value' => '1',
            'disabled' => count($managerQuestions) > ($managerQuestion ? 1 : 0),
        ]) ?>
        На всём сайте
    </label>
    <div class="uk-margin-small" data-question-pages>
        <?= Html::label('Адреса страниц, по одному на строку', 'support-manager-question-paths-' . $key, ['class' => 'uk-form-label']) ?>
        <?= Html::textarea('SupportEntryPoint[promptPaths]', implode("\n", $managerQuestion?->promptPaths ?? []), [
            'id' => 'support-manager-question-paths-' . $key, 'class' => 'uk-textarea', 'rows' => 3,
            'placeholder' => "/catalog\n/delivery",
        ]) ?>
    </div>
    <?= Html::submitButton('Сохранить вопрос', ['class' => 'uk-button uk-button-primary uk-button-small']) ?>
    <?php if ($managerQuestion !== null): ?>
        <?= Html::submitButton('Удалить', [
            'class' => 'uk-button uk-button-default uk-button-small',
            'name' => 'SupportEntryPoint[delete]', 'value' => '1', 'formnovalidate' => true,
            'onclick' => "return confirm('Удалить вопрос?');",
        ]) ?>
    <?php endif; ?>
    <?= Html::endForm() ?>
    <?php if ($managerQuestion === null && $managerQuestions !== []): ?></details><?php endif; ?>
    <?php endforeach; ?>
</section>

<?php
$this->registerJs(<<<'JS'
const keepWidgetOpen = document.getElementById('support-keep-widget-open');
const autoOpenSnoozeField = document.getElementById('support-auto-open-snooze-field');
const openOnExit = document.getElementById('support-auto-open-on-exit');
function syncAutoOpenFields() {
    autoOpenSnoozeField.hidden = !keepWidgetOpen.checked && !openOnExit.checked;
}
keepWidgetOpen.addEventListener('change', syncAutoOpenFields);
openOnExit.addEventListener('change', syncAutoOpenFields);
syncAutoOpenFields();
document.querySelectorAll('[data-question-form]').forEach(form => {
    const sitewide = form.querySelector('[data-question-sitewide]');
    const pages = form.querySelector('[data-question-pages]');
    const sync = () => { pages.hidden = sitewide.checked; };
    sitewide.addEventListener('change', sync);
    sync();
});
JS);
?>
