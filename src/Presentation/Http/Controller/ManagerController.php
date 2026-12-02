<?php

namespace app\Presentation\Http\Controller;

use app\Application\Panel\ClientProjectService;
use app\Application\Panel\Dto\ClientProjectView;
use app\Modules\Support\Application\Service\SupportOperatorProjectAccessService;
use Yii;
use yii\web\BadRequestHttpException;
use yii\web\NotFoundHttpException;
use yii\filters\AccessControl;

class ManagerController extends SmartiusController
{
    protected ?ClientProjectView $activeProject = null;

    public function beforeAction($action): bool
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        $controller = $this->getUniqueId();
        $actionId = $action->id;
        $ownerProjectPage = match ($controller) {
            'manager/panel' => in_array($actionId, ['params', 'designe', 'instructions'], true),
            'manager/instructions', 'manager/onboarding', 'manager/surveys', 'manager/sms-delivery' => true,
            'manager-support' => in_array($actionId, ['index', 'entry-points', 'entry-point-delete'], true),
            default => false,
        };
        $supportConversationPage = $controller === 'manager-support' && in_array($actionId, [
            'conversations', 'conversation', 'reply', 'conversation-close', 'conversation-delete',
        ], true);
        if (!$ownerProjectPage && !$supportConversationPage) {
            return true;
        }

        $identity = Yii::$app->user->identity;
        $ownerPublicKey = (int)$identity->getPublicKey();
        $operatorId = (int)$identity->getId();
        if ($ownerProjectPage && $operatorId !== $ownerPublicKey) {
            $this->redirect('/manager/support/conversations');
            return false;
        }

        $request = Yii::$app->request;
        $rawProjectId = $request->get('projectId');
        if ($rawProjectId === null) {
            if (!$ownerProjectPage) {
                return true;
            }
            if (!$request->isGet && !$request->isHead) {
                throw new BadRequestHttpException('Откройте проект в разделе «Мои проекты» и повторите действие.');
            }
            $this->redirect('/manager');
            return false;
        }

        $projectId = filter_var($rawProjectId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $project = $projectId === false ? null : Yii::$container->get(ClientProjectService::class)
            ->activeProject($ownerPublicKey, $projectId);
        if ($project === null || ($operatorId !== $ownerPublicKey && !in_array(
            $project->publicKey,
            Yii::$container->get(SupportOperatorProjectAccessService::class)->publicKeysForOperator($ownerPublicKey, $operatorId),
            true,
        ))) {
            throw new NotFoundHttpException('Проект недоступен. Выберите проект в разделе «Мои проекты».');
        }

        $this->activeProject = $project;
        $this->getView()->params['activeProject'] = $project;
        return true;
    }

    public function behaviors(): array
    {
        Yii::$app->cache->flush();
        return [
            'access' => [
                'class' => AccessControl::class,
                'rules' => [
                    [
                        'allow'         => true,
                        'roles'         => ['manager'],
                    ],
                ],
            ]
        ];

    }
}
