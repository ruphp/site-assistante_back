<?php

use app\Modules\Support\Application\SupportSettingsSection;
use app\Modules\Support\Domain\SupportPlan;
use yii\helpers\Html;

$this->title = 'Настройки поддержки';
$sections = [
    SupportSettingsSection::Messages->value => 'Сообщения в чате',
    SupportSettingsSection::Schedule->value => 'График и контакты',
    SupportSettingsSection::AutoOpen->value => 'Автооткрытие',
    SupportSettingsSection::Notifications->value => 'Уведомления',
];
$action = ['/manager/support', 'projectId' => $activeProject->id, 'section' => $section->value];

// Keep saved links to the question from the previous settings page working.
if ($section === SupportSettingsSection::Messages) {
    $this->registerJs(<<<'JS'
        const supportSettingsUrl = new URL(window.location.href);
        if (!supportSettingsUrl.searchParams.has('section') && ['#auto-open', '#manager-question'].includes(supportSettingsUrl.hash)) {
            supportSettingsUrl.searchParams.set('section', 'auto-open');
            supportSettingsUrl.hash = 'manager-question';
            window.location.replace(supportSettingsUrl);
        }
        JS);
}
?>

<div class="uk-container uk-position-relative">
    <h1 class="uk-h3">Настройки поддержки</h1>

    <nav aria-label="Настройки поддержки">
        <ul class="uk-subnav uk-subnav-pill sw-support-settings-nav">
            <?php foreach ($sections as $key => $label): ?>
                <?php $selected = $key === $section->value; ?>
                <li class="<?= $selected ? 'uk-active' : '' ?>">
                    <?= Html::a($label, array_replace($action, ['section' => $key]), [
                        'aria-current' => $selected ? 'page' : null,
                    ]) ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </nav>

    <h2 class="uk-h4"><?= Html::encode($section === SupportSettingsSection::AutoOpen ? 'Автооткрытие чата' : $sections[$section->value]) ?></h2>
    <?php if ($section === SupportSettingsSection::AutoOpen): ?>
        <?= $this->render('_settings-auto-open', compact('settings', 'action', 'managerQuestions')) ?>
    <?php else: ?>
        <?= Html::beginForm($action, 'post', ['class' => 'uk-form-stacked']) ?>
        <?= $this->render('_settings-' . $section->value, compact('settings', 'managerRecipients', 'defaultNotificationEmail')) ?>
        <?= Html::submitButton('Сохранить', ['class' => 'uk-button uk-button-primary']) ?>
        <?= Html::endForm() ?>
    <?php endif; ?>

    <?php if ($section === SupportSettingsSection::Messages): ?>
        <details class="uk-margin-medium-top">
            <summary>Лимиты тарифа <?= Html::encode(SupportPlan::labels()[$settings->plan] ?? $settings->plan) ?></summary>
            <ul class="uk-list uk-list-bullet uk-margin-small-top">
                <li>Менеджеры — <?= $limit->maxOperators ?></li>
                <li>Диалоги в месяц — <?= $limit->maxConversationsPerMonth ?></li>
                <li>Сообщения в месяц — <?= $limit->maxMessagesPerMonth ?></li>
                <li>Хранение истории, в днях — <?= $limit->historyDays ?></li>
            </ul>
        </details>
    <?php endif; ?>
</div>
