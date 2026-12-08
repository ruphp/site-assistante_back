<?php

namespace app\Modules\Support\Infrastructure;

use app\Infrastructure\YiiActiveRecord\Users;
use app\Modules\Support\Application\Bot\MaxManagerBotService;
use app\Modules\Support\Application\Bot\TelegramManagerBotService;
use app\Modules\Support\Application\Contract\SupportManagerNotifierInterface;
use app\Modules\Support\Application\Contract\SupportPushDeviceRepositoryInterface;
use app\Modules\Support\Application\Contract\SupportPushNotificationSenderInterface;
use app\Modules\Support\Application\Contract\SupportSettingsRepositoryInterface;
use app\Modules\Support\Application\Service\SupportOperatorProjectAccessService;
use app\Modules\Support\Domain\SupportConversation;
use app\Modules\Support\Domain\SupportMessage;
use app\Modules\Support\Infrastructure\YiiActiveRecord\SupportProjectRecord;
use Yii;
use yii\base\Application;
use yii\web\Response;

final class YiiSupportManagerNotifier implements SupportManagerNotifierInterface
{
    public function __construct(
        private readonly SupportSettingsRepositoryInterface $settings,
        private readonly SupportPushDeviceRepositoryInterface $pushDevices,
        private readonly SupportPushNotificationSenderInterface $pushSender,
        private readonly TelegramManagerBotService $telegramManagerBot,
        private readonly SupportOperatorProjectAccessService $projectAccess,
        private readonly MaxManagerBotService $maxManagerBot,
    ) {
    }

    public function notifyVisitorMessage(SupportConversation $conversation, SupportMessage $message): void
    {
        if($message->id===null||$conversation->id===null)throw new \InvalidArgumentException('Cannot queue an unpersisted message');
        $first=!\app\Modules\Support\Infrastructure\YiiActiveRecord\SupportMessageRecord::find()->where(['conversation_id'=>$conversation->id,'public_key'=>$conversation->publicKey,'sender_type'=>'visitor'])->andWhere(['<','id',$message->id])->exists();
        (new \app\Modules\Support\Application\Service\NotificationJobQueue())->enqueue('message',$message->id,['fcm','telegram','max','email'],['publicKey'=>$conversation->publicKey,'conversationId'=>$conversation->id,'includeContacts'=>$first]);
    }

    public function deliverQueued(int $messageId,string $channel,array $payload): ?bool
    {
        $conversation=(new YiiSupportConversationRepository())->getForClient((int)$payload['publicKey'],(int)$payload['conversationId']);
        $message=(new YiiSupportMessageRepository())->getForClient((int)$payload['publicKey'],$messageId);
        if(!$conversation||!$message||$message->conversationId!==$conversation->id)return null;
        return match($channel){
            'fcm'=>$this->notifyPush($conversation,$message),
            'telegram'=>$this->telegramManagerBot->notifyVisitorMessage($conversation,$message,(bool)($payload['includeContacts']??true)),
            'max'=>$this->maxManagerBot->notifyVisitorMessage($conversation,$message,(bool)($payload['includeContacts']??true)),
            'email'=>$this->settings->getForClient($conversation->publicKey)->notifyEmail?$this->notifyEmail($conversation,$this->body($conversation,$message)):null,
            default=>throw new \InvalidArgumentException('Unknown notification channel'),
        };
    }

    public function deliverContacts(int $conversationId,string $channel,array $payload): ?bool
    {
        $conversation=(new YiiSupportConversationRepository())->getForClient((int)$payload['publicKey'],$conversationId);
        if(!$conversation)return null;
        return match($channel){
            'telegram'=>$this->telegramManagerBot->notifyContactUpdate($conversation,$payload['eventKey']),
            'max'=>$this->maxManagerBot->notifyContactUpdate($conversation,$payload['eventKey']),
            default=>null,
        };
    }

    private function notifyEmail(SupportConversation $conversation, string $text): ?bool
    {
        $settings = $this->settings->getForClient($conversation->publicKey);
        $emails = $this->parseEmails($settings->notificationEmails);
        if ($emails === []) {
            $emails = $this->managerEmails($conversation->publicKey);
        }

        if ($emails === []) {
            return null;
        }

        $previousTimeout = ini_get('default_socket_timeout');
        ini_set('default_socket_timeout', '5');

        try {
            return Yii::$app->mailer
                ->compose()
                ->setTo($emails)
                ->setFrom(Yii::$app->params['adminEmail'] ?? 'admin@sitewidget.ru')
                ->setSubject('Новое сообщение в онлайн-поддержке SiteWidget')
                ->setTextBody($text)
                ->send();
        } catch (\Throwable) {
            return false;
        } finally {
            if ($previousTimeout !== false) {
                ini_set('default_socket_timeout', (string)$previousTimeout);
            }
        }
    }

    private function parseEmails(string $rawEmails): array
    {
        $emails = preg_split('/[,;\s]+/', $rawEmails) ?: [];

        return array_values(array_unique(array_filter(
            array_map(static fn(string $email): string => strtolower(trim($email)), $emails),
            static fn(string $email): bool => filter_var($email, FILTER_VALIDATE_EMAIL) !== false,
        )));
    }

    private function managerEmails(int $publicKey): array
    {
        $ownerPublicKey = (int)(SupportProjectRecord::find()
            ->select('owner_public_key')
            ->where(['public_key' => $publicKey, 'enabled' => 1])
            ->scalar() ?: $publicKey);

        $rows = Users::find()
            ->select('users.email')
            ->innerJoin('auth_assignment', 'auth_assignment.user_id = users.id')
            ->where([
                'users.id' => $this->projectAccess->operatorIdsForProject($publicKey),
                'users.public_key' => $ownerPublicKey,
                'users.status' => 1,
                'auth_assignment.item_name' => 'manager',
            ])
            ->asArray()
            ->all();

        $emails = [];
        foreach ($rows as $row) {
            $email = trim((string)($row['email'] ?? ''));
            if ($email !== '') {
                $emails[] = $email;
            }
        }

        return array_values(array_unique($emails));
    }

    private function body(SupportConversation $conversation, SupportMessage $message): string
    {
        $lines = [
            'Новое сообщение от посетителя.',
            '',
            'Клиент: ' . $conversation->publicKey,
            'Диалог: ' . $conversation->id,
        ];

        if ($conversation->visitorEmail !== null && trim($conversation->visitorEmail) !== '') {
            $lines[] = 'Email посетителя: ' . $conversation->visitorEmail;
        }

        if ($conversation->visitorName !== null && trim($conversation->visitorName) !== '') {
            $lines[] = 'Имя посетителя: ' . $conversation->visitorName;
        }

        if ($conversation->pageUrl !== null && trim($conversation->pageUrl) !== '') {
            $lines[] = 'Страница: ' . $conversation->pageUrl;
        }

        $lines[] = '';
        $lines[] = 'Сообщение:';
        $lines[] = $message->body;

        return implode("\n", $lines);
    }

    private function notifyPush(SupportConversation $conversation, SupportMessage $message): ?bool
    {
        $tokens = $this->pushDevices->activeTokensForUsers(
            $this->projectAccess->operatorIdsForProject($conversation->publicKey),
        );
        if ($tokens === []) {
            return null;
        }

        $title = 'SiteWidget';
        $visitor = $this->pushConversationLabel($conversation);
        $snippet = trim((string)$message->body);
        if (function_exists('mb_substr')) {
            $snippet = mb_substr($snippet, 0, 120);
        } elseif (strlen($snippet) > 120) {
            $snippet = substr($snippet, 0, 120);
        }

        $body = $visitor !== '' ? $visitor . ': ' . $snippet : $snippet;

        $accepted=true;
        foreach ($tokens as $token) {
            try{$ok=$this->pushSender->sendToToken($token, $title, $body, [
                'notification_event'=>'message:'.$message->id,
                'conversation_id' => (string)$conversation->id,
                'public_key' => (string)$conversation->publicKey,
                'visitor_id' => (string)$conversation->visitorId,
                'visitor_name' => (string)($conversation->visitorName ?? ''),
                'visitor_email' => (string)($conversation->visitorEmail ?? ''),
                'last_message_at' => (string)($conversation->lastMessageAt ?? $message->createdAt),
                'sender_type' => (string)$message->senderType,
            ]);}catch(\Throwable){$ok=false;}
            $accepted=$accepted&&$ok;
        }
        return $accepted;
    }

    private function pushConversationLabel(SupportConversation $conversation): string
    {
        $label = trim((string)($conversation->visitorName ?? ''));
        if ($label !== '') {
            return $label;
        }

        $label = trim((string)($conversation->visitorEmail ?? ''));
        if ($label !== '') {
            return $label;
        }

        return 'Диалог #' . $conversation->id;
    }
}
