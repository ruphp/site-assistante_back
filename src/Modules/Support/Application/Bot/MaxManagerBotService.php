<?php

namespace app\Modules\Support\Application\Bot;

use app\Infrastructure\YiiActiveRecord\Users;
use app\Modules\Support\Application\Exception\SupportConversationNotFoundException;
use app\Modules\Support\Application\Exception\SupportLimitExceededException;
use app\Modules\Support\Application\Service\SupportOperatorProjectAccessService;
use app\Modules\Support\Application\UseCase\OperatorSupportUseCase;
use app\Modules\Support\Domain\SupportConversation;
use app\Modules\Support\Domain\SupportMessage;
use app\Modules\Support\Infrastructure\MaxBotApi;
use app\Modules\Support\Infrastructure\YiiActiveRecord\SupportProjectRecord;
use Yii;
use yii\db\Expression;
use yii\db\IntegrityException;
use yii\db\Query;

final class MaxManagerBotService
{
    private const LINKS = 'support_max_manager_links';
    private const REPLY_WINDOW_MS = 300_000;

    public function __construct(
        private readonly OperatorSupportUseCase $support,
        private readonly SupportOperatorProjectAccessService $projectAccess,
        private readonly MaxBotApi $api,
    ) {
    }

    public static function enabled(): bool
    {
        return filter_var($_ENV['MAX_MANAGER_ENABLED'] ?? false, FILTER_VALIDATE_BOOLEAN)
            && trim((string)($_ENV['MAX_MANAGER_BOT_TOKEN'] ?? '')) !== ''
            && preg_match('/^[a-zA-Z0-9_-]{32,256}$/D', (string)($_ENV['MAX_MANAGER_WEBHOOK_SECRET'] ?? '')) === 1
            && preg_match('/^[a-zA-Z0-9_]+$/D', (string)($_ENV['MAX_MANAGER_BOT_NAME'] ?? '')) === 1;
    }

    public static function advertised(): bool
    {
        return self::enabled() && filter_var($_ENV['MAX_MANAGER_PUBLIC'] ?? false, FILTER_VALIDATE_BOOLEAN);
    }

    public function profile(int $userId): array
    {
        if (!self::enabled() || $this->manager($userId) === null) {
            return ['visible' => false, 'linked' => false, 'url' => null];
        }
        $linked = (new Query())->from(self::LINKS)->where(['user_id' => $userId])
            ->andWhere(['not', ['max_user_id' => null]])->exists();
        if ($linked) {
            return ['visible' => true, 'linked' => true, 'url' => null];
        }

        $code = bin2hex(random_bytes(24));
        Yii::$app->db->createCommand(
            "INSERT INTO support_max_manager_links (user_id, link_hash, link_expires_at)
             VALUES (:user, :hash, CURRENT_TIMESTAMP + INTERVAL '10 minutes')
             ON CONFLICT (user_id) DO UPDATE SET
                link_hash = EXCLUDED.link_hash, link_expires_at = EXCLUDED.link_expires_at
             WHERE support_max_manager_links.max_user_id IS NULL",
            [':user' => $userId, ':hash' => hash('sha256', $code)],
        )->execute();

        return [
            'visible' => true,
            'linked' => false,
            'url' => 'https://max.ru/' . $_ENV['MAX_MANAGER_BOT_NAME'] . '?start=' . $code,
        ];
    }

    public function unlink(int $userId): void
    {
        Yii::$app->db->createCommand()->delete(self::LINKS, ['user_id' => $userId])->execute();
    }

    public function notifyVisitorMessage(SupportConversation $conversation, SupportMessage $message, bool $includeContacts=true): ?bool
    {
        $url=preg_split('/[?#]/',(string)$conversation->pageUrl,2)[0];
        $text="Новое обращение в SiteWidget\nПроект: ".($conversation->projectName?:$conversation->publicKey)."\nДиалог: ".$conversation->id;
        if($includeContacts)$text.="\n".\app\Modules\Support\Domain\VisitorContactSummary::text($conversation);
        if($url!=='')$text.="\nСтраница: ".mb_substr($url,0,500);
        $text.="\n\n".mb_substr($message->body,0,2000);
        return $this->sendProjectNotice($conversation->publicKey,$text,(int)$conversation->id,'message:'.$message->id);
    }

    public function notifySmsTask(int $publicKey,int $taskId,string $projectName,?int $recipientId=null): ?bool
    {
        return $this->sendProjectNotice($publicKey,"Новая SMS-задача для ".$projectName.".\nОткройте приложение SiteWidget, чтобы отправить код. Если задания нет, проверьте срок действия или запросите новый код на сайте.",null,'sms:'.$taskId,$recipientId);
    }

    public function notifyContactUpdate(SupportConversation $conversation,string $eventKey): ?bool
    {
        return $this->sendProjectNotice($conversation->publicKey,"Пользователь обновил контактную информацию\nПроект: ".($conversation->projectName?:$conversation->publicKey)."\nДиалог: ".$conversation->id."\n".\app\Modules\Support\Domain\VisitorContactSummary::text($conversation),(int)$conversation->id,$eventKey);
    }

    private function sendProjectNotice(int $publicKey,string $text,?int $conversationId,string $eventKey,?int $recipientId=null): ?bool
    {
        if(!self::enabled())return null;
        $project=SupportProjectRecord::findOne(['public_key'=>$publicKey,'enabled'=>1]);if(!$project)return null;
        $links=(new Query())->from(self::LINKS)->where(['user_id'=>$this->projectAccess->operatorIdsForProject($publicKey)])->andWhere(['not',['max_user_id'=>null]])->all();
        $tracker=new \app\Modules\Support\Application\Service\NotificationDeliveryTracker();$attempted=0;$accepted=true;
        foreach($links as $link){
            $userId=(int)$link['user_id'];if($recipientId!==null&&$recipientId!==$userId)continue;
            $manager=$this->manager($userId);if($manager===null||(int)$manager->public_key!==(int)$project->owner_public_key)continue;
            $attempted++;if($tracker->acceptedForEvent('max',$userId,$eventKey))continue;
            $id=$tracker->start('max',$userId,$conversationId===null?'sms.delivery':'support.message',$conversationId===null?substr($eventKey,4):(string)$conversationId,null,$eventKey);
            try{$ok=$this->api->send((int)$link['max_user_id'],$text,$conversationId);}catch(\Throwable){$ok=false;}
            $tracker->providerResult($id,$ok);$accepted=$accepted&&$ok;
        }
        return $attempted?$accepted:null;
    }

    public function handleUpdate(array $update): void
    {
        if (!self::enabled()) {
            return;
        }
        $type = $update['update_type'] ?? null;
        if ($type === 'bot_started') {
            $this->pair($this->actorId($update['user'] ?? []), (string)($update['payload'] ?? ''));
            return;
        }
        $message = $update['message'] ?? [];
        if (($message['recipient']['chat_type'] ?? '') !== 'dialog') {
            return;
        }
        if ($type === 'message_callback') {
            $callback = $update['callback'] ?? [];
            $this->selectConversation($callback, (int)($callback['timestamp'] ?? $update['timestamp'] ?? 0));
        } elseif ($type === 'message_created') {
            $this->reply($message);
        }
    }

    private function pair(int $maxId, string $code): void
    {
        if ($maxId <= 0) {
            return;
        }
        $linked = false;
        if (preg_match('/^[a-f0-9]{48}$/D', $code) === 1) {
            $condition = ['link_hash' => hash('sha256', $code), 'max_user_id' => null];
            $validUntil = ['>', 'link_expires_at', new Expression('CURRENT_TIMESTAMP')];
            $userId = (int)(new Query())->select('user_id')->from(self::LINKS)
                ->where($condition)->andWhere($validUntil)->scalar();
            if ($userId > 0 && $this->manager($userId) !== null) {
                try {
                    $linked = Yii::$app->db->createCommand()->update(self::LINKS, [
                        'max_user_id' => $maxId,
                        'link_hash' => null,
                        'link_expires_at' => null,
                        'last_selection_ms' => $this->nowMs(),
                    ], ['and', ['user_id' => $userId] + $condition, $validUntil])->execute() === 1;
                } catch (IntegrityException) {
                    // A MAX account cannot be silently moved to another manager.
                }
            }
        }
        if (!$linked && $this->linkedManager($maxId) !== null) {
            $this->api->send($maxId, 'MAX уже подключён к SiteWidget.');
            return;
        }
        $this->api->send($maxId, $linked
            ? 'MAX подключён. Здесь будут обращения с ваших сайтов.'
            : 'Для подключения откройте профиль SiteWidget и нажмите «Подключить MAX».');
    }

    private function selectConversation(array $callback, int $timestamp): void
    {
        $callbackId = (string)($callback['callback_id'] ?? '');
        $maxId = $this->actorId($callback['user'] ?? []);
        if ($callbackId === '' || $maxId <= 0 || !preg_match('/^reply:([1-9][0-9]{0,9})$/D', (string)($callback['payload'] ?? ''), $matches)) {
            return;
        }
        $id = (int)$matches[1];
        $manager = $this->linkedManager($maxId);
        if ($manager === null || !$this->isRecent($timestamp) || !$this->isOpenFor($manager, $id)) {
            $this->api->answer($callbackId, 'Диалог недоступен.');
            return;
        }

        $selected = Yii::$app->db->createCommand()->update(self::LINKS, [
            'pending_conversation_id' => $id,
            'last_selection_ms' => $timestamp,
        ], ['and', ['user_id' => (int)$manager->id, 'max_user_id' => $maxId], ['<', 'last_selection_ms', $timestamp]])->execute() === 1;

        $this->api->answer($callbackId, $selected ? "Диалог #$id выбран." : 'Этот выбор уже обработан.');
        if ($selected) {
            $this->api->send($maxId, "Диалог #$id выбран. Напишите ответ здесь, и он появится в чате на сайте.");
        }
    }

    private function reply(array $message): void
    {
        $maxId = $this->actorId($message['sender'] ?? []);
        $text = trim((string)($message['body']['text'] ?? ''));
        $timestamp = (int)($message['timestamp'] ?? 0);
        if ($maxId <= 0 || $text === '' || !$this->isRecent($timestamp)) {
            return;
        }
        $manager = $this->linkedManager($maxId);
        if ($manager === null) {
            return;
        }
        $link = (new Query())->from(self::LINKS)->where(['user_id' => (int)$manager->id, 'max_user_id' => $maxId])->one();
        $id = (int)($link['pending_conversation_id'] ?? 0);
        $selectedAt = (int)($link['last_selection_ms'] ?? 0);
        if ($timestamp <= $selectedAt) {
            return;
        }
        if ($id <= 0 || !$this->isRecent($selectedAt)) {
            $this->api->send($maxId, 'Сначала нажмите «Ответить» под нужным обращением.');
            return;
        }
        if (mb_strlen($text) > 4000) {
            $this->api->send($maxId, 'Сократите ответ до 4000 символов.');
            return;
        }
        // Consume this selection before writing: a webhook retry cannot write it twice.
        $claimed = Yii::$app->db->createCommand()->update(self::LINKS, [
            'pending_conversation_id' => null,
            'last_selection_ms' => $timestamp,
        ], [
            'user_id' => (int)$manager->id, 'max_user_id' => $maxId,
            'pending_conversation_id' => $id, 'last_selection_ms' => $selectedAt,
        ])->execute() === 1;
        if (!$claimed) {
            return;
        }
        if (!$this->isOpenFor($manager, $id)) {
            $this->api->send($maxId, 'Диалог недоступен.');
            return;
        }
        try {
            $this->support->replyForPublicKeys($this->projectKeys($manager), $id, (int)$manager->id, $text);
        } catch (SupportLimitExceededException) {
            $this->api->send($maxId, 'Достигнут дневной лимит ответов.');
            return;
        } catch (SupportConversationNotFoundException) {
            $this->api->send($maxId, 'Диалог недоступен.');
            return;
        } catch (\Throwable $e) {
            Yii::error(['event' => 'reply_outcome_unknown', 'dialog_id' => $id, 'exception' => $e::class], 'max-manager-bot');
            $this->api->send($maxId, 'Не удалось подтвердить отправку. Проверьте диалог перед повтором.');
            return;
        }
        $this->api->send($maxId, "Ответ отправлен в диалог #$id.");
    }

    private function isOpenFor(Users $manager, int $id): bool
    {
        try {
            $dialog = $this->support->conversationForPublicKeys($this->projectKeys($manager), $id)->toArray()['conversation'];
            return $dialog['status'] === SupportConversation::STATUS_OPEN;
        } catch (SupportConversationNotFoundException) {
            return false;
        }
    }

    private function linkedManager(int $maxId): ?Users
    {
        $id = (int)(new Query())->select('user_id')->from(self::LINKS)->where(['max_user_id' => $maxId])->scalar();
        return $id > 0 ? $this->manager($id) : null;
    }

    private function manager(int $userId): ?Users
    {
        $pilotUserId = (int)($_ENV['MAX_MANAGER_PILOT_USER_ID'] ?? 0);
        if ($pilotUserId > 0 && $pilotUserId !== $userId) {
            return null;
        }
        $user = Users::findOne(['id' => $userId, 'status' => Users::STATUS_ACTIVE]);
        return $user !== null && Yii::$app->authManager->checkAccess($userId, 'manager') ? $user : null;
    }

    private function projectKeys(Users $manager): array
    {
        return $this->projectAccess->publicKeysForOperator((int)$manager->public_key, (int)$manager->id);
    }

    private function actorId(array $actor): int
    {
        return ($actor['is_bot'] ?? false) ? 0 : (int)($actor['user_id'] ?? 0);
    }

    private function isRecent(int $timestamp): bool
    {
        $now = $this->nowMs();
        return $timestamp >= $now - self::REPLY_WINDOW_MS && $timestamp <= $now + 30_000;
    }

    private function nowMs(): int
    {
        return (int)(microtime(true) * 1000);
    }
}
