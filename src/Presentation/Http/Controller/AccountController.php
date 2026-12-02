<?php

namespace app\Presentation\Http\Controller;

use app\Application\User\DeleteOwnAccountService;
use app\Application\User\OwnerRegistrationService;
use app\Infrastructure\YiiActiveRecord\Users;
use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use yii\web\Response;
use yii\web\ForbiddenHttpException;

final class AccountController extends SmartiusController
{
    public function behaviors(): array
    {
        return [
            'access' => ['class' => AccessControl::class, 'rules' => [['allow' => true, 'roles' => ['@']]]],
            'verbs' => ['class' => VerbFilter::class, 'actions' => ['delete' => ['GET', 'POST'], 'phone' => ['GET', 'POST']]],
        ];
    }

    public function actionPhone(): Response|string
    {
        Yii::$app->response->headers->set('Cache-Control', 'no-store');
        Yii::$app->response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $user = Yii::$app->user;
        $id = (int)$user->id;
        if (!$user->can('manager') || (int)$user->identity->public_key !== $id) {
            throw new ForbiddenHttpException();
        }
        $service = Yii::$container->get(OwnerRegistrationService::class);
        $error = null;
        if (Yii::$app->request->isPost) {
            $request = Yii::$app->request;
            try {
                if ($request->post('intent') === 'send') {
                    $phone = $request->post('phone');
                    $service->requestCode($id, is_string($phone) ? $phone : '', (string)$request->userIP);
                } elseif ($request->post('intent') === 'verify') {
                    $code = $request->post('code');
                    $service->verifyCode($id, is_string($code) ? trim($code) : '');
                }
                return $this->redirect('/account/phone');
            } catch (\DomainException $exception) {
                $error = $exception->getMessage();
            } catch (\Throwable) {
                Yii::error('Owner phone verification failed for user ' . $id, __METHOD__);
                $error = 'Не удалось обработать запрос. Можно указать номер позже.';
            }
        }
        $status = $service->phoneStatus($id);
        return $this->render('phone', [
            'status' => $status, 'enabled' => $status['eligible'] && $service->smsEnabled(), 'error' => $error,
        ]);
    }

    public function actionDelete(): Response|string
    {
        Yii::$app->response->headers->set('Cache-Control', 'no-store');
        Yii::$app->response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $user = Users::findOne((int)Yii::$app->user->id);
        if ($user === null) {
            Yii::$app->user->logout();
            return $this->redirect('/login');
        }
        $error = null;
        $confirmation = '';
        if (Yii::$app->request->isPost) {
            $confirmation = (string)Yii::$app->request->post('confirmation', '');
            if (Yii::$app->request->post('acknowledge') !== '1') {
                $error = 'Подтвердите, что понимаете последствия удаления.';
            } else {
                try {
                    Yii::$container->get(DeleteOwnAccountService::class)->delete((int)$user->id, $confirmation);
                    Yii::$app->user->logout();
                    Yii::$app->session->setFlash('success', 'Аккаунт удалён.');
                    return $this->redirect('/login');
                } catch (\DomainException $exception) {
                    $error = $exception->getMessage();
                } catch (\Throwable $exception) {
                    Yii::error($exception, __METHOD__);
                    $error = 'Не удалось удалить аккаунт. Данные не удалены. Попробуйте ещё раз.';
                }
            }
        }
        return $this->render('delete', [
            'email' => $user->email === 'rustore-review@sitewidget.ru' ? 'test@test.ru' : (string)$user->email,
            'isOwner' => (int)$user->public_key === (int)$user->id,
            'error' => $error,
            'confirmation' => $confirmation,
        ]);
    }
}
