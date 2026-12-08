<?php

namespace app\Presentation\Http\Controller;

use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\ForbiddenHttpException;

final class ServiceController extends SmartiusController
{
    public function behaviors(): array
    {
        return [
            'access' => [
                'class' => AccessControl::class,
                'denyCallback' => static function (): void {
                    throw new ForbiddenHttpException('Раздел доступен только владельцу авторизованного кабинета.');
                },
                'rules' => [['allow' => true, 'roles' => ['admin']], [
                    'allow' => true,
                    'roles' => ['manager'],
                    'matchCallback' => static function (): bool {
                        $user = Yii::$app->user;
                        return !$user->isGuest
                            && (int)$user->id === (int)$user->identity->getPublicKey();
                    },
                ]],
            ],
            'verbs' => [
                'class' => VerbFilter::class,
                'actions' => ['index' => ['GET', 'HEAD'], 'terms' => ['GET', 'HEAD'], 'details' => ['GET', 'HEAD']],
            ],
        ];
    }

    public function beforeAction($action): bool
    {
        Yii::$app->response->headers->set('Cache-Control', 'private, no-store');
        Yii::$app->response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        return parent::beforeAction($action);
    }

    public function actionIndex(): string
    {
        return $this->render('page', ['section' => 'index', 'provider' => []]);
    }

    public function actionTerms(): string
    {
        return $this->render('page', ['section' => 'terms', 'provider' => []]);
    }

    public function actionDetails(): string
    {
        return $this->render('page', ['section' => 'details', 'provider' => require Yii::getAlias('@app/config/service.php')]);
    }
}
