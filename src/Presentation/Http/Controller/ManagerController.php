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
    protected bool $clientActivityCreationSucceeded = false;

    public function afterAction($action, $result)
    {
        $result = parent::afterAction($action, $result);
        try {
            $identity = Yii::$app->user->identity;
            $route = $this->getUniqueId() . '/' . $action->id;
            if ($identity !== null && (int)$identity->getId() === (int)$identity->getPublicKey()
                && \app\Application\User\NewClientActivityService::accepts($route, Yii::$app->request->method, Yii::$app->response->statusCode)) {
                $db = Yii::$app->db;
                // Telemetry must not poison an unfinished business transaction.
                if ($db->getTransaction() === null) {
                    $db->transaction(function ($db) use ($identity, $route): void {
                        if ($db->driverName === 'pgsql') {
                            $db->createCommand("SET LOCAL statement_timeout='250ms'")->execute();
                            $db->createCommand("SET LOCAL lock_timeout='100ms'")->execute();
                        }
                        Yii::$container->get(\app\Application\User\NewClientActivityService::class)->record(
                            (int)$identity->getId(), $route,
                            Yii::$app->request->method, Yii::$app->response->statusCode, $this->activeProject?->id,
                            created: $this->clientActivityCreationSucceeded,
                        );
                    });
                }
            }
        } catch (\Throwable) {
            Yii::warning('New client activity could not be recorded.', __METHOD__);
        }
        return $result;
    }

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
            $launch = $this->adminOnboardingLaunch('/' . ltrim($request->pathInfo, '/'));
            $this->redirect($launch === null ? '/manager' : [
                '/manager',
                'sitewidget_onboarding' => $launch['id'],
                'sitewidget_step' => $launch['step'],
                'onboardingPath' => $launch['path'],
            ]);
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

    protected function adminOnboardingLaunch(mixed $path): ?array
    {
        $paths = ['/manager/instructions', '/manager/onboarding', '/manager/onboarding/hints',
            '/manager/support/entry-points', '/manager/surveys', '/manager/params'];
        if (!is_string($path) || !in_array($path, $paths, true)) return null;
        $rawId = Yii::$app->request->get('sitewidget_onboarding');
        $id = $rawId === null ? null : filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $step = filter_var(Yii::$app->request->get('sitewidget_step', 0), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 999]]);
        if ($id === false || $step === false) return null;
        if ($id === null && Yii::$app->request->get('onboardingPath') !== $path) return null;
        $query = (new \yii\db\Query())->select(['t.id', 't.title'])->distinct()
            ->from(['s' => 'sw_onboarding_sections'])
            ->innerJoin(['t' => 'sw_onboardings'], 't.id=s.onboarding_id')
            ->where(['t.public_key' => (int)($_ENV['PK_WIDGET'] ?? 0),
                't.is_active' => true, 's.is_active' => true, 's.url' => $path]);
        if ($id !== null) $query->andWhere(['t.id' => $id]);
        // The SDK consumes launch parameters before a project is chosen.
        $rows = $query->limit(2)->all();
        $row = count($rows) === 1 ? $rows[0] : null;
        return $row ? ['id' => (int)$row['id'], 'step' => $step, 'path' => $path, 'title' => (string)$row['title']] : null;
    }
}
