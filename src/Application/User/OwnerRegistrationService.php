<?php

namespace app\Application\User;

use app\Infrastructure\YiiActiveRecord\Users;
use app\Modules\SmsDelivery\Application\SmsDeliveryService;
use app\Modules\SmsDelivery\Infrastructure\YiiActiveRecord\SmsDeliveryEventRecord;
use app\Modules\SmsDelivery\Infrastructure\YiiActiveRecord\SmsDeliveryTaskRecord;
use app\Modules\Support\Application\Bot\TelegramManagerBotService;
use app\Modules\Support\Domain\SupportPhoneNumber;
use app\Modules\Support\Infrastructure\FirebaseHttpV1PushNotificationSender;
use app\Modules\Support\Infrastructure\TelegramBotApi;
use DomainException;
use Yii;
use yii\db\Query;

final class OwnerRegistrationService
{
    private const TABLE = 'sw_owner_registrations';
    private const MAX_ATTEMPTS = 5;

    public function __construct(private readonly SmsDeliveryService $sms)
    {
    }

    public function recordActivation(int $userId): void
    {
        Yii::$app->db->createCommand()->upsert(self::TABLE, [
            'user_id' => $userId, 'registered_at' => time(),
        ], false)->execute();
    }

    public function smsEnabled(): bool
    {
        $id = (int)($_ENV['SIGNUP_SMS_RECIPIENT_USER_ID'] ?? 0);
        return $id > 0 && Users::find()->where(['id' => $id, 'status' => Users::STATUS_ACTIVE])->exists();
    }

    public function phoneStatus(int $userId): array
    {
        $row = (new Query())->from(self::TABLE)->where(['user_id' => $userId])->one();
        $task = isset($row['task_id']) ? SmsDeliveryTaskRecord::findOne((int)$row['task_id']) : null;
        $expiresAt = $task ? strtotime((string)$task->expires_at) : 0;
        return [
            'eligible' => !empty($row['registered_at']),
            'phone' => $row['verified_phone'] ?? $task?->phone,
            'verified' => !empty($row['phone_verified_at']),
            'expiresAt' => (int)$expiresAt,
            'pending' => !empty($row['code_hash']) && $expiresAt > time() && (int)$row['attempts'] < self::MAX_ATTEMPTS,
        ];
    }

    public function requestCode(int $userId, string $input, string $ip): void
    {
        $recipient = (int)($_ENV['SIGNUP_SMS_RECIPIENT_USER_ID'] ?? 0);
        if (!$this->smsEnabled()) {
            throw new DomainException('Подтверждение по SMS пока недоступно. Можно продолжить без него.');
        }
        $phone = strlen($input) <= 64 && preg_match('/^\+?[0-9 ().-]+$/D', trim($input))
            ? SupportPhoneNumber::normalize($input) : null;
        if ($phone === null) {
            throw new DomainException('Введите действующий номер телефона.');
        }

        $db = Yii::$app->db;
        $db->transaction(function () use ($db, $userId, $recipient, $phone, $ip): void {
            // Serialize the short rate-limit check and insert across accounts and IPs.
            $db->createCommand('SELECT pg_advisory_xact_lock(26110601)')->queryScalar();
            $this->lockActiveOwner($userId);
            $row = (new Query())->from(self::TABLE)->where(['user_id' => $userId])->one($db);
            if (empty($row['registered_at'])) {
                throw new DomainException('Подтверждение доступно для новых регистраций.');
            }
            if (!empty($row['phone_verified_at'])) {
                throw new DomainException('Номер уже подтверждён.');
            }
            $last = isset($row['task_id']) ? SmsDeliveryTaskRecord::findOne((int)$row['task_id']) : null;
            if ($last && strtotime((string)$last->created_at) > time() - 60) {
                throw new DomainException('Новый код можно запросить через минуту.');
            }
            if (SmsDeliveryTaskRecord::find()->where(['public_key' => $userId])
                ->andWhere(['not', ['recipient_user_id' => null]])
                ->andWhere(['>=', 'created_at', date('Y-m-d H:i:s', time() - 3600)])->count() >= 5) {
                throw new DomainException('Слишком много запросов. Укажите номер позже.');
            }

            $code = (string)random_int(100000, 999999);
            $task = $this->sms->queueRegistrationCode($userId, $recipient, $phone, $code, $ip);
            $challenge = ['task_id' => $task->id, 'code_hash' => password_hash($code, PASSWORD_DEFAULT), 'attempts' => 0];
            $db->createCommand()->update(self::TABLE, $challenge, ['user_id' => $userId])->execute();
            if ($last !== null) {
                $this->invalidateTask((int)$last->id);
            }
        });
    }

    public function verifyCode(int $userId, string $code): void
    {
        $db = Yii::$app->db;
        $error = $db->transaction(function () use ($db, $userId, $code): ?string {
            $this->lockActiveOwner($userId);
            $row = (new Query())->from(self::TABLE)->where(['user_id' => $userId])->one($db);
            if (!empty($row['phone_verified_at'])) {
                return null;
            }
            $task = isset($row['task_id']) ? SmsDeliveryTaskRecord::findOne((int)$row['task_id']) : null;
            if (!$task || strtotime((string)$task->expires_at) <= time() || empty($row['code_hash'])) {
                return 'Срок кода истёк. Можно указать номер позже.';
            }
            if ((int)$row['attempts'] >= self::MAX_ATTEMPTS) {
                return 'Попытки закончились. Можно указать номер позже.';
            }
            if (!preg_match('/^[0-9]{6}$/D', $code) || !password_verify($code, $row['code_hash'])) {
                $attempts = (int)$row['attempts'] + 1;
                $changes = ['attempts' => $attempts];
                if ($attempts >= self::MAX_ATTEMPTS) {
                    $changes['code_hash'] = null;
                }
                $db->createCommand()->update(self::TABLE, $changes, ['user_id' => $userId])->execute();
                if ($attempts >= self::MAX_ATTEMPTS) {
                    $this->invalidateTask((int)$task->id);
                    return 'Попытки закончились. Можно указать номер позже.';
                }
                return 'Неверный код.';
            }
            $db->createCommand()->update(self::TABLE, [
                'verified_phone' => $task->phone, 'phone_verified_at' => time(), 'code_hash' => null,
            ], ['user_id' => $userId])->execute();
            $this->invalidateTask((int)$task->id);
            return null;
        });
        if ($error !== null) {
            throw new DomainException($error);
        }
    }

    public function processNotices(): int
    {
        $db = Yii::$app->db;
        $expired = ['and', ['not', ['recipient_user_id' => null]], ['<=', 'expires_at', date('Y-m-d H:i:s')]];
        SmsDeliveryTaskRecord::updateAll(['sms_text' => ''], ['and', $expired, ['<>', 'sms_text', '']]);
        $db->createCommand()->update(self::TABLE, ['code_hash' => null], [
            'task_id' => SmsDeliveryTaskRecord::find()->select('id')->where($expired),
        ])->execute();
        $oldTasks = ['and', $expired, ['<', 'created_at', date('Y-m-d H:i:s', time() - 86400)]];
        SmsDeliveryEventRecord::deleteAll(['task_id' => SmsDeliveryTaskRecord::find()->select('id')->where($oldTasks)]);
        SmsDeliveryTaskRecord::deleteAll($oldTasks);

        $bot = new TelegramBotApi();
        $chat = trim((string)($_ENV['SIGNUP_ADMIN_TELEGRAM_CHAT_ID'] ?? ''));
        $url = rtrim((string)($_ENV['SIGNUP_PUBLIC_BASE_URL'] ?? 'https://sitewidget.ru'), '/');
        $telegramEnabled = TelegramManagerBotService::enabled() && $bot->isConfigured() && preg_match('/^[1-9][0-9]*$/D', $chat);
        $recipient = (int)($_ENV['SIGNUP_SMS_RECIPIENT_USER_ID'] ?? 0);
        $push = Yii::$container->get(FirebaseHttpV1PushNotificationSender::class);
        $devices = $recipient > 0 && $push->isConfigured()
            ? (new Query())->from('support_push_devices')->select('token')
                ->where(['user_id' => $recipient, 'platform' => 'android', 'is_active' => 1])
                ->orderBy(['last_seen_at' => SORT_DESC, 'id' => SORT_DESC])->limit(5)->column()
            : [];
        if (!$telegramEnabled && $devices === []) {
            return 0;
        }
        if ((int)$db->createCommand('SELECT CASE WHEN pg_try_advisory_lock(26110602) THEN 1 ELSE 0 END')->queryScalar() !== 1) {
            return 0;
        }
        try {
            $rows = (new Query())->from(['r' => self::TABLE])->innerJoin(['u' => 'users'], 'u.id = r.user_id')
                ->select(['r.user_id', 'r.phone_verified_at', 'u.firm'])
                ->where(['r.notice_sent_at' => null, 'u.status' => Users::STATUS_ACTIVE])
                ->andWhere(['not', ['r.registered_at' => null]])
                ->andWhere(['<=', 'r.notice_retry_at', time()])
                ->orderBy('r.registered_at')->limit(10)->all($db);
            $sent = 0;
            foreach ($rows as $row) {
                $id = (int)$row['user_id'];
                $status = empty($row['phone_verified_at']) ? 'Телефон пока не подтверждён.' : 'Телефон подтверждён.';
                $firm = mb_substr(trim(preg_replace('/[\r\n]+/', ' ', (string)$row['firm'])), 0, 100);
                $ok = false;
                if ($telegramEnabled) {
                    $ok = $bot->call('sendMessage', [
                        'chat_id' => $chat,
                        'text' => "Новый владелец SiteWidget: {$firm}\n{$status}\n{$url}/admin/clients/view?id={$id}",
                        'disable_web_page_preview' => true,
                    ]) !== null;
                }
                if (!$ok) {
                    foreach ($devices as $device) {
                        $ok = $push->sendToTokenWithResult(
                            (string)$device,
                            'Новый владелец SiteWidget',
                            "Аккаунт #{$id} активирован. " . $status,
                            ['type' => 'owner.registration'],
                        );
                        if ($ok) {
                            break;
                        }
                    }
                }
                $db->createCommand()->update(self::TABLE, $ok
                    ? ['notice_sent_at' => time()]
                    : ['notice_retry_at' => time() + 300], ['user_id' => $id])->execute();
                if (!$ok) {
                    Yii::warning('Registration notice will retry for user ' . $id, __METHOD__);
                }
                $sent += (int)$ok;
            }
            return $sent;
        } finally {
            $db->createCommand('SELECT pg_advisory_unlock(26110602)')->queryScalar();
        }
    }

    private function lockActiveOwner(int $id): void
    {
        if (!Yii::$app->db->createCommand(
            'SELECT id FROM users WHERE id = :id AND public_key = id AND status = :status FOR UPDATE',
            [':id' => $id, ':status' => Users::STATUS_ACTIVE]
        )->queryScalar()) {
            throw new DomainException('Подтверждение доступно владельцу аккаунта.');
        }
    }

    private function invalidateTask(int $id): void
    {
        SmsDeliveryTaskRecord::updateAll([
            'sms_text' => '', 'status' => SmsDeliveryService::STATUS_EXPIRED, 'expires_at' => date('Y-m-d H:i:s'),
        ], ['id' => $id]);
    }
}
