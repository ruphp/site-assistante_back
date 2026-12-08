<?php

use ruwmapps\yii2_uikit3\ActiveForm;
use yii\helpers\Html;

/**
 * @var $params
 * @var array{canDisable: bool, enabled: bool} $branding
 * @var \app\Application\Panel\Dto\ClientProjectView $activeProject
 */

$this->title = 'Оформление';
?>

<div class="uk-container uk-position-relative">
    <h1 class="uk-h3">Оформление виджета</h1>
<?php
app\Presentation\Yii\Asset\AppAsset::register($this);
$form = ActiveForm::begin([
        'action' => ['/manager/designe', 'projectId' => $activeProject->id],
        'options' => ['id' => 'testForm', 'class' => 'uk-form-stacked'],
    ]);

echo $form->field($params, 'leftbutton')->label('Положение кнопки на вашем сайте')->radioList([
    0 => 'Справа',
    1 => 'Слева',
]);

$verticalPercent = $params->button_vertical_percent === null ? 50 : (int)$params->button_vertical_percent;
?>
    <div class="sw-widget-position uk-margin">
        <label class="uk-form-label" for="widget-position-range">Положение кнопки по высоте</label>
        <div class="sw-widget-position__controls">
            <?= Html::input('range', null, $verticalPercent, ['id' => 'widget-position-range', 'class' => 'uk-range', 'min' => 0, 'max' => 100, 'step' => 10]) ?>
            <?= Html::input('number', 'Params[button_vertical_percent]', $verticalPercent, ['id' => 'widget-position-number', 'class' => 'uk-input', 'min' => 0, 'max' => 100, 'step' => 10, 'required' => true, 'aria-label' => 'Положение кнопки в процентах']) ?>
            <span aria-hidden="true">%</span>
        </div>
        <div class="sw-widget-position__scale" aria-hidden="true"><span>Верх · 0%</span><span>Центр · 50%</span><span>Низ · 100%</span></div>
        <p class="uk-text-meta uk-margin-small-top" id="widget-position-preview-note" hidden>Кнопка виджета на этой странице показывает выбранное положение.</p>
    </div>
<?php

echo Html::submitButton('Сохранить положение кнопки', ['class' => 'uk-button uk-button-primary']);
ActiveForm::end();
$this->registerJs(<<<'JS'
(() => {
    const range = document.getElementById('widget-position-range');
    const number = document.getElementById('widget-position-number');
    if (!range || !number) return;
    const note = document.getElementById('widget-position-preview-note');
    const applyPreview = () => {
        const api = window.SiteWidget?.api;
        if (!api?.capabilities?.buttonPositionPreview || !number.validity.valid) return;
        const side = document.querySelector('input[name="Params[leftbutton]"]:checked')?.value === '1' ? 'left' : 'right';
        if (api.previewButtonPosition({side, percent: Number(number.value)}) && note) note.hidden = false;
    };
    range.addEventListener('input', () => { number.value = range.value; applyPreview(); });
    number.addEventListener('input', () => {
        if (number.value !== '' && number.validity.valid) { range.value = number.value; applyPreview(); }
    });
    document.querySelectorAll('input[name="Params[leftbutton]"]').forEach(input => input.addEventListener('change', applyPreview));
    document.addEventListener('smartiusready', applyPreview);
    window.addEventListener('pageshow', applyPreview);
    window.addEventListener('pagehide', () => window.SiteWidget?.api?.clearButtonPositionPreview?.());
    applyPreview();
})();
JS);
?>
    <section class="uk-margin-medium-top">
        <h2 class="uk-h4">Подпись SiteWidget</h2>
        <?php if ($branding['canDisable']): ?>
            <?= Html::beginForm(['/manager/designe', 'projectId' => $activeProject->id], 'post') ?>
                <label class="uk-display-block uk-margin-small-bottom">
                    <?= Html::checkbox('SupportSettings[showBranding]', $branding['enabled'], ['value' => '1', 'uncheck' => '0', 'class' => 'uk-checkbox']) ?>
                    Показывать ссылку SiteWidget.ru внизу виджета
                </label>
                <?= Html::submitButton('Сохранить подпись', ['class' => 'uk-button uk-button-primary']) ?>
            <?= Html::endForm() ?>
        <?php else: ?>
            <p>На бесплатном тарифе внизу виджета показывается ссылка SiteWidget.ru.</p>
        <?php endif; ?>
    </section>
</div>
