<?php

namespace app\Presentation\Http\Controller\manager;

use app\Modules\SmsDelivery\Application\SmsDeliveryService;
use app\Presentation\Http\Controller\ManagerController;
use Yii;
use yii\web\Response;

final class SmsDeliveryController extends ManagerController
{
    public function __construct(
        $id,
        $module,
        private readonly SmsDeliveryService $smsDelivery,
        $config = [],
    ) {
        parent::__construct($id, $module, $config);
    }

    public function actionIndex(): string|Response
    {
        if (!$this->isOwner()) {
            return $this->redirect('/manager/support/conversations');
        }

        $projectId = $this->activeProject->id;
        $publicKey = $this->activeProject->publicKey;
        return $this->render('index', [
            'settings' => $this->smsDelivery->projectSettings($publicKey),
            'newToken' => Yii::$app->session->getFlash('smsDeliveryToken:' . $projectId),
            'newCallbackSecret' => Yii::$app->session->getFlash('smsDeliveryCallbackSecret:' . $projectId),
            'activeProject' => $this->activeProject,
        ]);
    }

    public function actionToken(): Response
    {
        Yii::$app->request->validateCsrfToken();
        if (!$this->isOwner()) {
            return $this->redirect('/manager/support/conversations');
        }

        $projectId = $this->activeProject->id;
        $publicKey = $this->activeProject->publicKey;
        try {
            $credentials = $this->smsDelivery->rotateToken($publicKey);
            Yii::$app->session->setFlash('smsDeliveryToken:' . $projectId, $credentials['token']);
            Yii::$app->session->setFlash('smsDeliveryCallbackSecret:' . $projectId, $credentials['callbackSecret']);
            Yii::$app->session->setFlash('success', 'Новый API-токен создан. Сохраните его сейчас: повторно он не показывается.');
        } catch (\Throwable $exception) {
            Yii::$app->session->setFlash('error', $exception->getMessage());
        }

        return $this->redirect(['/manager/sms-delivery', 'projectId' => $projectId]);
    }

    public function actionSave(): Response
    {
        Yii::$app->request->validateCsrfToken();
        if (!$this->isOwner()) {
            return $this->redirect('/manager/support/conversations');
        }

        $projectId = $this->activeProject->id;
        $publicKey = $this->activeProject->publicKey;
        try {
            $this->smsDelivery->saveSettings(
                $publicKey,
                (string)Yii::$app->request->post('callbackUrl', ''),
                (bool)Yii::$app->request->post('enabled', false),
            );
            Yii::$app->session->setFlash('success', 'Настройки SMS-кодов сохранены');
        } catch (\Throwable $exception) {
            Yii::$app->session->setFlash('error', $exception->getMessage());
        }

        return $this->redirect(['/manager/sms-delivery', 'projectId' => $projectId]);
    }

    private function isOwner(): bool
    {
        return (int)Yii::$app->user->id === (int)Yii::$app->user->identity->getPublicKey();
    }
}
