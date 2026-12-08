<?php

use app\Application\Panel\Dto\ClientProjectView;
use app\Infrastructure\YiiActiveRecord\Roles;
use app\Modules\Onboarding\Infrastructure\YiiActiveRecord\OnboardingRecord;
use yii\helpers\ArrayHelper;
use yii\helpers\Html;

/**
 * @var OnboardingRecord $onboarding
 * @var array $structure
 * @var Roles[] $roles
 * @var int[] $selectedRoleIds
 * @var ClientProjectView[] $projects
 * @var ClientProjectView $activeProject
 */

$this->title = $onboarding->isNewRecord ? 'Создать сценарий' : 'Редактировать сценарий';
?>

<div class="uk-container uk-margin">
    <?= $this->render('_nav', compact('activeProject')) ?>

    <h3><?= Html::encode($this->title) ?></h3>
    <?= Html::beginForm('', 'post', ['class' => 'uk-form-stacked sw-form-panel sw-help-form']) ?>
        <?= Html::errorSummary($onboarding, ['class' => 'uk-alert uk-alert-danger']) ?>
        <div class="uk-margin">
            <?= Html::label('Название сценария', 'nav-title', ['class' => 'uk-form-label']) ?>
            <?= Html::input('text', 'Onboarding[title]', $onboarding->title, ['id' => 'nav-title', 'class' => 'uk-input', 'required' => true]) ?>
        </div>
        <div class="uk-grid-small uk-child-width-1-2@m" uk-grid>
            <div>
                <?= Html::label('Задержка запуска, мс', 'nav-timeout', ['class' => 'uk-form-label']) ?>
                <?= Html::input('number', 'Onboarding[timeout]', (string)$onboarding->timeout, ['id' => 'nav-timeout', 'class' => 'uk-input']) ?>
            </div>
            <div>
                <?= Html::label('Порядок', 'nav-order', ['class' => 'uk-form-label']) ?>
                <?= Html::input('number', 'Onboarding[sort_order]', (string)$onboarding->sort_order, ['id' => 'nav-order', 'class' => 'uk-input']) ?>
            </div>
        </div>
        <div class="uk-margin">
            <?= Html::label('Тип тура', 'nav-interaction-mode', ['class' => 'uk-form-label']) ?>
            <?= Html::dropDownList('Onboarding[interaction_mode]', $onboarding->interaction_mode ?? 'informational', ['informational' => 'Ознакомительный', 'interactive' => 'Интерактивный'], ['id' => 'nav-interaction-mode', 'class' => 'uk-select']) ?>
        </div>
        <div class="uk-margin">
            <label><?= Html::checkbox('Onboarding[is_blur]', (bool)$onboarding->is_blur) ?> Затемнять страницу вокруг активного элемента</label>
        </div>
        <div class="uk-margin">
            <label><?= Html::checkbox('Onboarding[auto_start]', (bool)$onboarding->auto_start) ?> Запускать автоматически, если посетитель ещё не проходил этот онбординг</label>
        </div>
        <div class="uk-margin" data-onboarding-invitation-settings>
            <label><?= Html::checkbox('Onboarding[invitation_enabled]', (bool)$onboarding->getAttribute('invitation_enabled'), ['uncheck' => '0']) ?> Показать приглашение перед автозапуском</label>
            <div class="uk-text-meta">Только для ознакомительных туров. При ручном запуске шаги открываются сразу. Если выключено, автозапуск тоже сразу открывает шаги.</div>
            <?= Html::label('Текст приглашения', 'nav-invitation-text', ['class' => 'uk-form-label']) ?>
            <?= Html::textarea('Onboarding[invitation_text]', $onboarding->getAttribute('invitation_text') ?? '', ['id' => 'nav-invitation-text', 'class' => 'uk-textarea', 'rows' => 3, 'maxlength' => 2000]) ?>
            <div class="uk-text-meta">Можно оставить пустым: виджет предложит пройти тур, подставив его название. Кнопки: «Начать» и «Не сейчас». Для интерактивного тура приглашение не применяется.</div>
        </div>
        <details class="uk-margin">
            <summary>Если нужный элемент скрыт</summary>
            <label><?= Html::checkbox('Onboarding[requires_before_step]', (bool)$onboarding->getAttribute('requires_before_step'), ['uncheck' => '0']) ?> Раскрывать меню или вкладку перед показом шага</label>
            <div class="uk-text-meta">Например, сначала открыть мобильное меню, а затем показать подсказку внутри него. Включайте после настройки разработчиком сайта через <code>beforeStep</code>.</div>
        </details>
        <?php if ($roles !== []): ?>
            <div class="uk-margin">
                <div class="uk-form-label">Показывать ролям</div>
                <?= Html::checkboxList('role_ids', $selectedRoleIds, ArrayHelper::map($roles, 'id', 'name'), ['separator' => '<br>']) ?>
                <div class="uk-text-meta">Если роли не выбраны, сценарий доступен всем посетителям.</div>
            </div>
        <?php endif; ?>
        <div class="sw-form-footer uk-margin-top">
            <label class="sw-form-enabled" for="nav-active"><?= Html::checkbox('Onboarding[is_active]', (bool)$onboarding->is_active, ['id' => 'nav-active', 'class' => 'uk-checkbox']) ?> Сценарий включён</label>
            <div class="sw-form-footer__actions">
            <?= Html::submitButton('Сохранить', ['class' => 'uk-button uk-button-primary']) ?>
            <?= Html::a('Отмена', ['/manager/onboarding', 'projectId' => $activeProject->id], ['class' => 'uk-button uk-button-default']) ?>
            </div>
        </div>
    <?= Html::endForm() ?>

    <?php if (!$onboarding->isNewRecord): ?>
        <section class="sw-instruction-card uk-margin-top">
            <?= $this->render('_structure', compact('onboarding', 'structure', 'activeProject')) ?>
        </section>
    <?php endif; ?>
</div>
<?php $this->registerJs(<<<'JS'
(() => {
    const mode = document.getElementById('nav-interaction-mode');
    const settings = document.querySelector('[data-onboarding-invitation-settings]');
    if (!mode || !settings) return;
    const update = () => {
        const enabled = mode.value === 'informational';
        settings.hidden = !enabled;
        settings.querySelectorAll('input,textarea').forEach(input => { input.disabled = !enabled; });
    };
    mode.addEventListener('change', update);
    update();
})();
JS); ?>
