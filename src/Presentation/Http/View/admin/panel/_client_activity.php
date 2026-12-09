<?php
use app\Application\User\NewClientActivityService;
use yii\helpers\Html;
$kinds = ['view' => 'Просмотр', 'create_attempt' => 'Попытка создания', 'submit' => 'Отправка формы'];
$outcomes = ['viewed' => 'Раздел открыт', 'created' => 'Создано', 'redirected' => 'Переход после отправки', 'shown_again' => 'Форма показана повторно'];
?>
<section class="uk-margin-large-top" aria-labelledby="client-activity-heading">
    <h4 id="client-activity-heading">Активность нового клиента</h4>
    <p class="uk-text-meta">Первые 30 дней после регистрации. История за 90 дней. Просмотры не означают прочтение, отправка формы не подтверждает создание.</p>
    <div class="uk-grid-small uk-child-width-1-2 uk-child-width-1-4@m" uk-grid>
        <div><div class="uk-text-meta">Просмотры разделов</div><strong><?= (int)$activity['viewCount'] ?></strong></div>
        <div><div class="uk-text-meta">Попытки создания</div><strong><?= (int)$activity['attemptCount'] ?></strong></div>
        <div><div class="uk-text-meta">Создано успешно</div><strong><?= (int)$activity['createdCount'] ?></strong></div>
        <div><div class="uk-text-meta">Другие отправки форм</div><strong><?= (int)$activity['submitCount'] ?></strong></div>
    </div>
    <?php if ($activity['events'] === []): ?>
        <p>Действий пока не зафиксировано. События до включения статистики недоступны.</p>
    <?php else: ?>
        <h5>Посещённые разделы</h5>
        <div class="uk-overflow-auto">
            <table class="uk-table uk-table-small uk-table-divider">
                <thead><tr><th>Раздел</th><th>Просмотры</th><th>Последний раз</th></tr></thead>
                <tbody><?php foreach ($activity['views'] as $row): ?>
                    <tr><td><?= Html::encode(NewClientActivityService::label($row['route'])) ?></td><td><?= (int)$row['total'] ?></td><td><?= Html::encode(Yii::$app->formatter->asDatetime((int)$row['last_at'], 'php:d.m.Y H:i:s')) ?></td></tr>
                <?php endforeach; ?></tbody>
            </table>
        </div>
        <h5>Последние 100 действий</h5>
        <div class="uk-overflow-auto">
            <table class="uk-table uk-table-small uk-table-divider">
                <thead><tr><th>Время</th><th>Раздел</th><th>Проект</th><th>Действие</th><th>Результат</th></tr></thead>
                <tbody><?php foreach ($activity['events'] as $row): ?>
                    <tr>
                        <td class="uk-text-nowrap"><?= Html::encode(Yii::$app->formatter->asDatetime((int)$row['created_at'], 'php:d.m.Y H:i:s')) ?></td>
                        <td><?= Html::encode(NewClientActivityService::label($row['route'])) ?></td>
                        <td><?= $row['project_id'] === null ? '-' : '#' . (int)$row['project_id'] ?></td>
                        <td><?= Html::encode($kinds[$row['kind']] ?? $row['kind']) ?></td>
                        <td><?= Html::encode($outcomes[$row['outcome']] ?? $row['outcome']) ?></td>
                    </tr>
                <?php endforeach; ?></tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
