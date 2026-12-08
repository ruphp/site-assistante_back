<?php

namespace app\Presentation\Http\Controller\api;

use app\Infrastructure\User\UserIdentity;
use app\Modules\Support\Application\Service\SupportOperatorProjectAccessService;
use app\Modules\Support\Application\Exception\SupportAccessDeniedException;
use app\Modules\Support\Application\Exception\SupportLimitExceededException;
use app\Modules\Support\Application\Contract\SupportPushDeviceRepositoryInterface;
use app\Modules\Support\Application\Contract\SupportPushNotificationSenderInterface;
use app\Modules\Support\Infrastructure\YiiSupportConversationRepository;
use app\Modules\Support\Application\UseCase\OperatorSupportUseCase;
use app\Modules\SmsDelivery\Application\SmsDeliveryService;
use app\Presentation\Http\MobileTokenAuth;
use Yii;
use yii\rest\Controller;
use yii\web\Response;

class SupportManagerController extends Controller
{
    public function __construct(
        $id,
        $module,
        private readonly OperatorSupportUseCase $operatorSupport,
        private readonly SupportPushDeviceRepositoryInterface $pushDevices,
        private readonly SupportPushNotificationSenderInterface $pushSender,
        private readonly SupportOperatorProjectAccessService $projectAccess,
        private readonly SmsDeliveryService $smsDelivery,
        $config = [],
    ) {
        parent::__construct($id, $module, $config);
    }

    public function behaviors()
    {
        return [
            'tokenAuth' => [
                'class' => MobileTokenAuth::class,
            ],
        ];
    }

    public function actionConversations(): array
    {
        try {
            Yii::$app->response->format = Response::FORMAT_JSON;

            $user = Yii::$app->user->identity;
            if (!$user instanceof UserIdentity) {
                return $this->errorResponse(401, 'Токен недействителен');
            }

            $repo = new YiiSupportConversationRepository();
            $status = (string)Yii::$app->request->get('status', 'open');
            if ($status === '') {
                $status = 'open';
            }

            $timeoutMinutes = (int)($_ENV['SUPPORT_AUTO_CLOSE_AFTER_OPERATOR_SEEN_MINUTES'] ?? 30);
            $repo->closeExpiredAfterOperatorSeen(max(60, $timeoutMinutes * 60));

            $response = $this->operatorSupport
                ->listConversationsForPublicKeys($this->projectPublicKeysFor($user), $status)
                ->toArray();
            $deliveries=(new \app\Modules\Support\Application\Service\NotificationDeliveryTracker())->latestForEntities((int)$user->id,'support.message',array_column($response['conversations']??[],'id'));

            return [
                'conversations' => array_map(
                    static fn(array $conversation): array => [
                        'deliveryId' => $deliveries[(string)$conversation['id']] ?? null,
                        'id' => $conversation['id'],
                        'visitorId' => $conversation['visitor_id'],
                        'visitorName' => $conversation['visitor_name'],
                        'visitorEmail' => $conversation['visitor_email'],
                        'visitorPhone' => $conversation['visitor_phone'],
                        'pageUrl' => $conversation['page_url'],
                        'projectName' => $conversation['project_name'],
                        'projectDomain' => $conversation['project_domain'],
                        'projectPublicKey' => $conversation['public_key'],
                        'status' => $conversation['status'],
                        'entryPointTitle' => $conversation['entry_point_title'],
                        'lastMessageAt' => $conversation['last_message_at'],
                        'lastSenderType' => $conversation['last_sender_type'],
                        'priority' => $conversation['priority'],
                        'waitsForOperator' => $conversation['waits_for_operator'],
                    ],
                    $response['conversations'] ?? [],
                ),
                'limits' => $response['limits'] ?? [],
            ];
        } catch (SupportAccessDeniedException $e) {
            return $this->errorResponse(403, $e->getMessage());
        } catch (\Throwable $e) {
            Yii::error($e->getMessage(), 'support-manager');
            return $this->errorResponse(500, 'Не удалось загрузить диалоги');
        }
    }

    public function actionMessages($conversationId): array
    {
        try {
            Yii::$app->response->format = Response::FORMAT_JSON;

            $user = Yii::$app->user->identity;
            if (!$user instanceof UserIdentity) {
                return $this->errorResponse(401, 'Токен недействителен');
            }

            return $this->operatorSupport
                ->listMessagesForPublicKeys($this->projectPublicKeysFor($user), (int)$conversationId)
                ->toArray()['messages'];
        } catch (\Throwable $e) {
            Yii::error($e->getMessage(), 'support-manager');
            return $this->errorResponse(500, 'Не удалось загрузить сообщения');
        }
    }

    public function actionSendMessage(): array
    {
        try {
            Yii::$app->response->format = Response::FORMAT_JSON;

            $user = Yii::$app->user->identity;
            if (!$user instanceof UserIdentity) {
                return $this->errorResponse(401, 'Токен недействителен');
            }

            $data = $this->requestData();
            $conversationId = (int)($data['conversationId'] ?? $data['conversation_id'] ?? 0);
            $body = trim((string)($data['body'] ?? ''));

            if (!$conversationId || !$body) {
                return $this->errorResponse(400, 'Заполните все поля');
            }

            $message = $this->operatorSupport->replyForPublicKeys(
                $this->projectPublicKeysFor($user),
                $conversationId,
                (int)$user->id,
                $body,
            );

            return [
                'success' => true,
                'message' => [
                    'id' => $message->id,
                    'body' => $message->body,
                    'senderType' => $message->senderType,
                    'createdAt' => $message->createdAt,
                ],
            ];
        } catch (SupportAccessDeniedException $e) {
            return $this->errorResponse(403, $e->getMessage());
        } catch (\InvalidArgumentException $e) {
            return $this->errorResponse(400, $e->getMessage());
        } catch (SupportLimitExceededException $e) {
            return $this->errorResponse(
                429,
                'Лимит ответов оператора на сегодня исчерпан. Обновите тариф или дождитесь следующего дня.'
            );
        } catch (\Throwable $e) {
            Yii::error($e->getMessage(), 'support-manager');
            return $this->errorResponse(500, 'Не удалось отправить сообщение');
        }
    }

    public function actionDeviceToken(): array
    {
        try {
            Yii::$app->response->format = Response::FORMAT_JSON;

            $user = Yii::$app->user->identity;
            if (!$user instanceof UserIdentity) {
                return $this->errorResponse(401, 'Токен недействителен');
            }

            $data = $this->requestData();
            $token = trim((string)($data['token'] ?? ''));
            $platform = trim((string)($data['platform'] ?? 'android'));

            if ($token === '') {
                return $this->errorResponse(400, 'Токен устройства не передан');
            }

            $this->pushDevices->upsertForUser($user, $token, $platform);

            return [
                'success' => true,
                'push_enabled' => $this->pushSender->isConfigured(),
            ];
        } catch (\Throwable $e) {
            Yii::error($e->getMessage(), 'support-manager');
            return $this->errorResponse(500, 'Не удалось сохранить токен устройства');
        }
    }

    public function actionDeviceTokenDelete(): array
    {
        try {
            Yii::$app->response->format = Response::FORMAT_JSON;

            $data = $this->requestData();
            $token = trim((string)($data['token'] ?? ''));
            if ($token === '') {
                return $this->errorResponse(400, 'Токен устройства не передан');
            }

            $this->pushDevices->deactivateByToken($token);

            return [
                'success' => true,
            ];
        } catch (\Throwable $e) {
            Yii::error($e->getMessage(), 'support-manager');
            return $this->errorResponse(500, 'Не удалось удалить токен устройства');
        }
    }

    public function actionSmsTasks(): array
    {
        try {
            Yii::$app->response->format = Response::FORMAT_JSON;
            $user = Yii::$app->user->identity;
            if (!$user instanceof UserIdentity) {
                return $this->errorResponse(401, 'Токен недействителен');
            }

            $tasks=$this->smsDelivery->pendingTasks($this->projectPublicKeysFor($user), (int)$user->id);
            $deliveries=(new \app\Modules\Support\Application\Service\NotificationDeliveryTracker())->latestForEntities((int)$user->id,'sms.delivery',array_column($tasks,'id'));
            foreach($tasks as &$task)$task['deliveryId']=$deliveries[(string)$task['id']]??null;unset($task);
            return ['tasks' => $tasks];
        } catch (\Throwable $exception) {
            Yii::error($exception, 'sms-delivery-manager');
            return $this->errorResponse(500, 'Не удалось загрузить SMS-задания');
        }
    }

    public function actionNotificationReceipt(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        $user = Yii::$app->user->identity;
        if (!$user instanceof UserIdentity) return $this->errorResponse(401, 'Токен недействителен');
        $data = $this->requestData();
        try {
            $accepted = (new \app\Modules\Support\Application\Service\NotificationDeliveryTracker())->receipt(
                (int)$user->id, (string)($data['deliveryId'] ?? ''), (string)($data['stage'] ?? ''),
                isset($data['error']) ? (string)$data['error'] : null,
                (string)($data['source'] ?? 'push'),
            );
            return $accepted ? ['success'=>true] : $this->errorResponse(404, 'Уведомление не найдено');
        } catch (\InvalidArgumentException) {
            return $this->errorResponse(400, 'Некорректное подтверждение уведомления');
        } catch (\Throwable $e) {
            Yii::warning(['event'=>'receipt_failed','exception'=>$e::class], 'support-push');
            return $this->errorResponse(503, 'Не удалось сохранить подтверждение');
        }
    }

    public function actionSmsTaskOpen(): array
    {
        try {
            Yii::$app->response->format = Response::FORMAT_JSON;
            $user = Yii::$app->user->identity;
            if (!$user instanceof UserIdentity) {
                return $this->errorResponse(401, 'Токен недействителен');
            }

            $data = $this->requestData();
            $taskId = (int)($data['taskId'] ?? $data['task_id'] ?? 0);
            if ($taskId <= 0) {
                return $this->errorResponse(400, 'Задание не указано');
            }

            return [
                'success' => true,
                'task' => $this->smsDelivery->markSmsOpened(
                    $taskId,
                    (int)$user->id,
                    $this->projectPublicKeysFor($user),
                ),
            ];
        } catch (\RuntimeException $exception) {
            return $this->errorResponse(404, $exception->getMessage());
        } catch (\Throwable $exception) {
            Yii::error($exception, 'sms-delivery-manager');
            return $this->errorResponse(500, 'Не удалось открыть SMS-задание');
        }
    }

    private function errorResponse(int $status, string $message): array
    {
        Yii::$app->response->statusCode = $status;

        return [
            'success' => false,
            'message' => $message,
        ];
    }

    private function projectPublicKeysFor(UserIdentity $user): array
    {
        return $this->projectAccess->publicKeysForOperator((int)$user->public_key, (int)$user->id);
    }


    private function requestData(): array
    {
        $data = Yii::$app->request->getBodyParams();
        if (is_array($data) && $data !== []) {
            return $data;
        }

        $raw = Yii::$app->request->getRawBody();
        if ($raw === '') {
            return Yii::$app->request->post();
        }

        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : Yii::$app->request->post();
    }
}
