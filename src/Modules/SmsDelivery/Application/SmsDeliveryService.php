<?php

namespace app\Modules\SmsDelivery\Application;

use app\Modules\SmsDelivery\Infrastructure\YiiActiveRecord\SmsDeliveryEventRecord;
use app\Modules\SmsDelivery\Infrastructure\YiiActiveRecord\SmsDeliveryProjectRecord;
use app\Modules\SmsDelivery\Infrastructure\YiiActiveRecord\SmsDeliveryTaskRecord;
use app\Modules\Support\Application\Contract\SupportPushDeviceRepositoryInterface;
use app\Modules\Support\Application\Contract\SupportPushNotificationSenderInterface;
use app\Modules\Support\Application\Service\SupportOperatorProjectAccessService;
use app\Modules\Support\Domain\SupportPhoneNumber;
use app\Modules\Support\Domain\SupportPlan;
use app\Modules\Support\Infrastructure\YiiActiveRecord\SupportProjectRecord;
use app\Modules\Support\Infrastructure\YiiActiveRecord\SupportSettingsRecord;
use Yii;
use yii\httpclient\Client;

final class SmsDeliveryService
{
    public const STATUS_QUEUED = 'queued';
    public const STATUS_NOTIFIED = 'notified';
    public const STATUS_SMS_OPENED = 'sms_opened';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_FAILED = 'failed';

    public function __construct(
        private readonly SupportPushDeviceRepositoryInterface $pushDevices,
        private readonly SupportPushNotificationSenderInterface $pushSender,
        private readonly SupportOperatorProjectAccessService $projectAccess,
    ) {
    }

    public function projectSettings(int $publicKey): array
    {
        $record = SmsDeliveryProjectRecord::findOne(['public_key' => $publicKey]);

        return [
            'configured' => $record instanceof SmsDeliveryProjectRecord,
            'enabled' => $record !== null && (int)$record->enabled === 1,
            'tokenPrefix' => $record === null ? '' : (string)$record->api_token_prefix,
            'callbackUrl' => $record === null ? '' : (string)$record->callback_url,
            'callbackSecret' => $record === null ? '' : (string)$record->callback_secret,
            'counts' => $this->statusCounts($publicKey),
        ];
    }

    public function rotateToken(int $publicKey): array
    {
        $this->assertPlanAvailable($publicKey);
        $token = 'sw_sms_' . Yii::$app->security->generateRandomString(48);
        $record = SmsDeliveryProjectRecord::findOne(['public_key' => $publicKey]) ?? new SmsDeliveryProjectRecord();
        $record->public_key = $publicKey;
        $record->api_token_hash = hash('sha256', $token);
        $record->api_token_prefix = substr($token, 0, 15);
        $record->callback_secret = (string)($record->callback_secret ?: Yii::$app->security->generateRandomString(48));
        $record->enabled = 1;
        $record->created_at = $record->created_at ?: date('Y-m-d H:i:s');
        $record->updated_at = date('Y-m-d H:i:s');
        $record->save(false);

        return ['token' => $token, 'callbackSecret' => (string)$record->callback_secret];
    }

    public function saveSettings(int $publicKey, string $callbackUrl, bool $enabled): void
    {
        $record = SmsDeliveryProjectRecord::findOne(['public_key' => $publicKey]);
        if (!$record instanceof SmsDeliveryProjectRecord) {
            throw new \RuntimeException('Сначала создайте токен проекта');
        }

        $callbackUrl = trim($callbackUrl);
        if ($callbackUrl !== '' && !$this->validCallbackUrl($callbackUrl)) {
            throw new \InvalidArgumentException('Callback должен быть публичным HTTPS-адресом');
        }

        $record->callback_url = $callbackUrl !== '' ? $callbackUrl : null;
        $record->enabled = $enabled ? 1 : 0;
        $record->updated_at = date('Y-m-d H:i:s');
        $record->save(false);
    }

    public function createTask(string $token, array $payload, string $remoteAddress): array
    {
        $project = $this->projectByToken($token);
        $publicKey = (int)$project->public_key;
        $this->assertPlanAvailable($publicKey);

        $requestId = trim((string)($payload['requestId'] ?? $payload['request_id'] ?? ''));
        if ($requestId === '' || strlen($requestId) > 128 || !preg_match('/^[A-Za-z0-9._:-]+$/', $requestId)) {
            throw new \InvalidArgumentException('Некорректный requestId');
        }

        $existing = SmsDeliveryTaskRecord::findOne(['public_key' => $publicKey, 'request_id' => $requestId, 'recipient_user_id' => null]);
        if ($existing instanceof SmsDeliveryTaskRecord) {
            return $this->taskData($existing);
        }

        $phone = SupportPhoneNumber::normalize((string)($payload['phone'] ?? ''));
        if ($phone === null) {
            throw new \InvalidArgumentException('Некорректный номер телефона');
        }

        $text = trim((string)($payload['text'] ?? $payload['smsText'] ?? ''));
        if ($text === '' || mb_strlen($text) > 480) {
            throw new \InvalidArgumentException('Текст SMS обязателен и не должен превышать 480 символов');
        }

        $expiresAt = $this->expiresAt($payload['expiresAt'] ?? $payload['expires_at'] ?? null);
        $this->assertRateLimits($publicKey, $phone, $remoteAddress);

        $task = new SmsDeliveryTaskRecord();
        $task->public_key = $publicKey;
        $task->request_id = $requestId;
        $task->phone = $phone;
        $task->sms_text = $text;
        $task->status = self::STATUS_QUEUED;
        $task->expires_at = $expiresAt->format('Y-m-d H:i:s');
        $task->request_ip_hash = $remoteAddress === '' ? null : hash('sha256', $publicKey . ':' . $remoteAddress);
        $task->created_at = date('Y-m-d H:i:s');
        $task->updated_at = date('Y-m-d H:i:s');
        Yii::$app->db->transaction(function () use ($task): void {
            $task->save(false);
            $this->event((int)$task->id, self::STATUS_QUEUED);
            (new \app\Modules\Support\Application\Service\NotificationJobQueue())->enqueue('sms',(int)$task->id,['fcm','telegram','max'],[],(string)$task->expires_at);
            $this->queueCallback($task);
        });
        return $this->taskData($task);
    }

    public function deliverQueued(int $taskId,string $channel,array $payload=[]): ?bool
    {
        $task=SmsDeliveryTaskRecord::findOne($taskId);
        if(!$task)return null;
        if($channel==='callback'){
            $project=SmsDeliveryProjectRecord::findOne(['public_key'=>(int)$task->public_key]);
            if(!$project||trim((string)$project->callback_url)==='')return null;
            if(isset($payload['status']))$task->status=$payload['status'];
            return $this->sendCallback($project,$task);
        }
        if(strtotime((string)$task->expires_at)<=time()||!in_array($task->status,[self::STATUS_QUEUED,self::STATUS_NOTIFIED],true))return null;
        $name=$this->projectName((int)$task->public_key);
        if(in_array($channel,['telegram','max'],true)){
            $bot=$channel==='telegram'?\app\Modules\Support\Application\Bot\TelegramManagerBotService::class:\app\Modules\Support\Application\Bot\MaxManagerBotService::class;
            return Yii::$container->get($bot)->notifySmsTask((int)$task->public_key,$taskId,$name,$task->recipient_user_id===null?null:(int)$task->recipient_user_id);
        }
        if($channel!=='fcm')throw new \InvalidArgumentException('Unknown SMS notification channel');
        $ids=$task->recipient_user_id===null?$this->projectAccess->operatorIdsForProject((int)$task->public_key):[(int)$task->recipient_user_id];
        $tokens=$this->pushDevices->activeTokensForUsers($ids);
        if(!$this->pushSender->isConfigured()||$tokens===[])return null;
        $accepted=0;
        foreach($tokens as $token){
            try{$accepted+=(int)$this->pushSender->sendToToken($token,'Нужно отправить SMS-код',$name.': откройте SMS-задание в приложении.',[
                'type'=>'sms.delivery','sms_task_id'=>(string)$taskId,'notification_event'=>'sms:'.$taskId,
                'expires_at'=>(string)$task->expires_at,
            ]);}catch(\Throwable $e){Yii::warning(['task_id'=>$taskId,'exception'=>$e::class],'sms-delivery-push');}
        }
        if($accepted>0&&SmsDeliveryTaskRecord::updateAll(['status'=>self::STATUS_NOTIFIED,'updated_at'=>date('Y-m-d H:i:s')],['id'=>$taskId,'status'=>self::STATUS_QUEUED])===1){
            $this->event($taskId,self::STATUS_NOTIFIED,['devices'=>count($tokens),'configured'=>true,'accepted'=>$accepted]);
            $task->status=self::STATUS_NOTIFIED;
            $this->queueCallback($task);
        }
        return $accepted===count($tokens);
    }

    private function queueCallback(SmsDeliveryTaskRecord $task): void
    {
        if($task->recipient_user_id!==null)return;
        (new \app\Modules\Support\Application\Service\NotificationJobQueue())->enqueue('callback',(int)$task->id,['callback'],['status'=>(string)$task->status],null,'callback:'.$task->id.':'.$task->status);
    }

    public function taskStatus(string $token, string $requestId): array
    {
        $project = $this->projectByToken($token);
        $this->expireTasks([(int)$project->public_key]);
        $task = SmsDeliveryTaskRecord::findOne([
            'public_key' => (int)$project->public_key,
            'request_id' => $requestId,
            'recipient_user_id' => null,
        ]);
        if (!$task instanceof SmsDeliveryTaskRecord) {
            throw new \RuntimeException('Задание не найдено');
        }

        return $this->taskData($task);
    }

    public function pendingTasks(array $publicKeys, ?int $userId = null): array
    {
        $publicKeys = array_values(array_unique(array_filter(array_map('intval', $publicKeys))));
        if ($publicKeys === [] && $userId === null) {
            return [];
        }

        $this->expireTasks($publicKeys);
        return array_map(
            fn(SmsDeliveryTaskRecord $task): array => $this->taskData($task),
            SmsDeliveryTaskRecord::find()
                ->where($this->taskScope($publicKeys, $userId))
                ->andWhere(['status' => [self::STATUS_QUEUED, self::STATUS_NOTIFIED]])
                ->andWhere(['>', 'expires_at', date('Y-m-d H:i:s')])
                ->orderBy(['created_at' => SORT_ASC, 'id' => SORT_ASC])
                ->limit(100)
                ->all(),
        );
    }

    public function expirePendingTasks(): int
    {
        $publicKeys = SmsDeliveryTaskRecord::find()
            ->select('public_key')
            ->where(['status' => [self::STATUS_QUEUED, self::STATUS_NOTIFIED]])
            ->andWhere(['<=', 'expires_at', date('Y-m-d H:i:s')])
            ->distinct()
            ->column();

        return $this->expireTasks(array_map('intval', $publicKeys));
    }

    public function markSmsOpened(int $taskId, int $userId, array $publicKeys): array
    {
        $task = SmsDeliveryTaskRecord::find()
            ->where(['id' => $taskId])
            ->andWhere($this->taskScope($publicKeys, $userId))
            ->one();
        if (!$task instanceof SmsDeliveryTaskRecord) {
            throw new \RuntimeException('Задание не найдено');
        }
        if (strtotime((string)$task->expires_at) <= time()) {
            $this->expireTasks([(int)$task->public_key]);
            throw new \RuntimeException('Срок задания истёк');
        }

        if ((string)$task->status !== self::STATUS_SMS_OPENED) {
            $task->status = self::STATUS_SMS_OPENED;
            $task->opened_at = date('Y-m-d H:i:s');
            $task->opened_by_user_id = $userId;
            $task->updated_at = date('Y-m-d H:i:s');
            $task->save(false, ['status', 'opened_at', 'opened_by_user_id', 'updated_at']);
            $this->event($taskId, self::STATUS_SMS_OPENED, ['userId' => $userId]);

            $project = SmsDeliveryProjectRecord::findOne(['public_key' => (int)$task->public_key]);
            if ($task->recipient_user_id === null && $project instanceof SmsDeliveryProjectRecord) {
                $this->queueCallback($task);
            }
        }

        return $this->taskData($task);
    }

    public function queueRegistrationCode(int $ownerId, int $recipientId, string $phone, string $code, string $ip): SmsDeliveryTaskRecord
    {
        $ipHash = $ip === '' ? null : hash('sha256', 'registration:' . $ip);
        $recent = SmsDeliveryTaskRecord::find()->where(['not', ['recipient_user_id' => null]])
            ->andWhere(['>=', 'created_at', date('Y-m-d H:i:s', time() - 3600)]);
        if ((clone $recent)->andWhere(['recipient_user_id' => $recipientId])->count() >= 30
            || (clone $recent)->andWhere(['phone' => $phone])->count() >= 3
            || ($ipHash !== null && (clone $recent)->andWhere(['request_ip_hash' => $ipHash])->count() >= 12)) {
            throw new \DomainException('Слишком много запросов. Укажите номер позже.');
        }
        $task = new SmsDeliveryTaskRecord([
            'public_key' => $ownerId,
            'recipient_user_id' => $recipientId,
            'request_id' => 'registration:' . bin2hex(random_bytes(16)),
            'phone' => $phone,
            'sms_text' => 'Код подтверждения номера SiteWidget: ' . $code,
            'status' => self::STATUS_QUEUED,
            'expires_at' => date('Y-m-d H:i:s', time() + 300),
            'request_ip_hash' => $ipHash,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        if (!$task->save(false)) {
            throw new \RuntimeException('Could not queue registration code');
        }
        (new \app\Modules\Support\Application\Service\NotificationJobQueue())->enqueue('sms',(int)$task->id,['fcm','telegram','max'],[],(string)$task->expires_at);
        return $task;
    }

    public function processRegistrationPushes(): int
    {
        return 0;
    }

    private function taskScope(array $publicKeys, ?int $userId): array
    {
        $projectTasks = ['public_key' => array_map('intval', $publicKeys), 'recipient_user_id' => null];
        $recipient = (int)($_ENV['SIGNUP_SMS_RECIPIENT_USER_ID'] ?? 0);
        return $recipient > 0 && $userId === $recipient
            ? ['or', $projectTasks, ['recipient_user_id' => $recipient]]
            : $projectTasks;
    }

    private function projectByToken(string $token): SmsDeliveryProjectRecord
    {
        $token = trim(preg_replace('/^Bearer\s+/i', '', $token) ?? '');
        $project = $token === '' ? null : SmsDeliveryProjectRecord::findOne([
            'api_token_hash' => hash('sha256', $token),
            'enabled' => 1,
        ]);
        if (!$project instanceof SmsDeliveryProjectRecord) {
            throw new \DomainException('Токен проекта недействителен');
        }
        return $project;
    }

    private function assertPlanAvailable(int $publicKey): void
    {
        $ownerPublicKey = (int)(SupportProjectRecord::find()->select('owner_public_key')->where([
            'public_key' => $publicKey,
            'enabled' => 1,
        ])->scalar() ?: $publicKey);
        $plan = (string)(SupportSettingsRecord::find()->select('plan')->where(['public_key' => $ownerPublicKey])->scalar() ?: SupportPlan::FREE);
        if (SupportPlan::normalize($plan) === SupportPlan::FREE) {
            throw new \DomainException('SMS-коды доступны на тарифе Start или Pro');
        }
    }

    private function expiresAt(mixed $value): \DateTimeImmutable
    {
        try {
            $expiresAt = trim((string)$value) === '' ? new \DateTimeImmutable('+5 minutes') : new \DateTimeImmutable((string)$value);
        } catch (\Throwable) {
            throw new \InvalidArgumentException('Некорректный expiresAt');
        }
        $now = new \DateTimeImmutable();
        if ($expiresAt <= $now || $expiresAt > $now->modify('+30 minutes')) {
            throw new \InvalidArgumentException('expiresAt должен быть в пределах ближайших 30 минут');
        }
        return $expiresAt;
    }

    private function assertRateLimits(int $publicKey, string $phone, string $remoteAddress): void
    {
        $tenMinutesAgo = date('Y-m-d H:i:s', time() - 600);
        if ((int)SmsDeliveryTaskRecord::find()->where(['public_key' => $publicKey, 'phone' => $phone, 'recipient_user_id' => null])->andWhere(['>=', 'created_at', $tenMinutesAgo])->count() >= 5) {
            throw new \OverflowException('Слишком много запросов для этого номера');
        }
        if ($remoteAddress !== '') {
            $hash = hash('sha256', $publicKey . ':' . $remoteAddress);
            if ((int)SmsDeliveryTaskRecord::find()->where(['public_key' => $publicKey, 'request_ip_hash' => $hash, 'recipient_user_id' => null])->andWhere(['>=', 'created_at', $tenMinutesAgo])->count() >= 30) {
                throw new \OverflowException('Слишком много запросов с этого адреса');
            }
        }
    }

    private function expireTasks(array $publicKeys): int
    {
        if ($publicKeys === []) {
            return 0;
        }

        $tasks = SmsDeliveryTaskRecord::find()->where([
            'public_key' => $publicKeys,
            'status' => [self::STATUS_QUEUED, self::STATUS_NOTIFIED],
        ])->andWhere(['<=', 'expires_at', date('Y-m-d H:i:s')])->all();
        if ($tasks === []) {
            return 0;
        }

        foreach ($tasks as $task) {
            $task->status = self::STATUS_EXPIRED;
            $task->updated_at = date('Y-m-d H:i:s');
            $task->save(false, ['status', 'updated_at']);
            $this->event((int)$task->id, self::STATUS_EXPIRED);
            $project = SmsDeliveryProjectRecord::findOne(['public_key' => (int)$task->public_key]);
            if ($task->recipient_user_id === null && $project instanceof SmsDeliveryProjectRecord) {
                $this->queueCallback($task);
            }
        }

        return count($tasks);
    }

    private function taskData(SmsDeliveryTaskRecord $task): array
    {
        return [
            'id' => (int)$task->id,
            'requestId' => (string)$task->request_id,
            'projectPublicKey' => (int)$task->public_key,
            'projectName' => $task->recipient_user_id === null ? $this->projectName((int)$task->public_key) : 'Регистрация SiteWidget',
            'phone' => (string)$task->phone,
            'text' => (string)$task->sms_text,
            'status' => (string)$task->status,
            'expiresAt' => (string)$task->expires_at,
            'createdAt' => (string)$task->created_at,
        ];
    }

    private function projectName(int $publicKey): string
    {
        return (string)(SupportProjectRecord::find()->select('name')->where(['public_key' => $publicKey, 'enabled' => 1])->scalar() ?: ('Проект ' . $publicKey));
    }

    private function event(int $taskId, string $status, array $details = []): void
    {
        $event = new SmsDeliveryEventRecord();
        $event->task_id = $taskId;
        $event->status = $status;
        $event->details = $details === [] ? null : json_encode($details, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $event->created_at = date('Y-m-d H:i:s');
        $event->save(false);
    }

    private function statusCounts(int $publicKey): array
    {
        $rows = SmsDeliveryTaskRecord::find()->select(['status', 'count' => new \yii\db\Expression('COUNT(*)')])->where(['public_key' => $publicKey, 'recipient_user_id' => null])->groupBy('status')->asArray()->all();
        $counts = [];
        foreach ($rows as $row) {
            $counts[(string)$row['status']] = (int)$row['count'];
        }
        return $counts;
    }

    private function validCallbackUrl(string $url): bool
    {
        $parts = parse_url($url);
        $host = strtolower((string)($parts['host'] ?? ''));
        if (($parts['scheme'] ?? '') !== 'https' || $host === '' || $host === 'localhost' || str_ends_with($host, '.local')) {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        }

        return filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false;
    }

    private function sendCallback(SmsDeliveryProjectRecord $project, SmsDeliveryTaskRecord $task): bool
    {
        $url = trim((string)$project->callback_url);
        if ($url === '') {
            return true;
        }
        $payload = json_encode([
            'requestId' => (string)$task->request_id,
            'status' => (string)$task->status,
            'occurredAt' => date(DATE_ATOM),
        ], JSON_UNESCAPED_SLASHES);
        try {
            $response=(new Client())->createRequest()->setMethod('POST')->setUrl($url)->addHeaders([
                'Content-Type' => 'application/json',
                'X-SiteWidget-Signature' => hash_hmac('sha256', $payload, (string)$project->callback_secret),
            ])->setContent($payload)->setOptions(['timeout' => 3])->send();
            return $response->isOk;
        } catch (\Throwable $exception) {
            Yii::warning($exception->getMessage(), 'sms-delivery-callback');
            return false;
        }
    }
}
