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

echo $form->field($params, 'leftbutton')->label('Где показывать кнопку виджета')->radioList([
    0 => 'Справа',
    1 => 'Слева',
]);

echo Html::submitButton('Сохранить положение кнопки', ['class' => 'uk-button uk-button-primary']);
ActiveForm::end();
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
