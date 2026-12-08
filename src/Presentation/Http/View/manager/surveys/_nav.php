<?php

use app\Application\Panel\Dto\ClientProjectView;
use yii\helpers\Html;
use yii\helpers\Url;

/**
 * @var ClientProjectView $activeProject
 */

$projectParam = ['projectId' => $activeProject->id];
$formPage = preg_match('~/(?:create|update)$~', Yii::$app->request->pathInfo) === 1;
?>

<?php if ($formPage): ?>
<nav class="uk-margin" aria-label="Навигация по анкетам">
    <?= Html::a('<span uk-icon="icon: arrow-left; ratio: 0.9" aria-hidden="true"></span> Все анкеты', ['/manager/surveys'] + $projectParam) ?>
</nav>
<?php endif; ?>
