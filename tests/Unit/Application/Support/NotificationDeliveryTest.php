<?php
namespace tests\Unit\Application\Support;
use app\Modules\Support\Application\Service\NotificationDeliveryTracker;
use app\Modules\Support\Application\Service\NotificationJobQueue;
use app\Modules\Support\Domain\SupportConversation;
use app\Modules\Support\Domain\VisitorContactSummary;
use PHPUnit\Framework\TestCase;
use Yii;
use yii\db\Query;
final class NotificationDeliveryTest extends TestCase
{
    private $oldApp;
    private array $oldEnv;
    protected function setUp(): void
    {
        require_once dirname(__DIR__,3).'/interactive-bootstrap.php';
        $this->oldApp=Yii::$app;
        $this->oldEnv=$_ENV;
        new \yii\console\Application(['id'=>'delivery-test','basePath'=>dirname(__DIR__,4),'components'=>['db'=>['class'=>\yii\db\Connection::class,'dsn'=>'sqlite::memory:']]]);
        Yii::$app->errorHandler->unregister();
        require_once dirname(__DIR__,4).'/migrations/m261208_000002_push_delivery_receipts.php';
        ob_start();(new \m261208_000002_push_delivery_receipts(['db'=>Yii::$app->db]))->up();ob_end_clean();
        Yii::$app->db->createCommand()->createTable('support_push_devices',['id'=>'pk','user_id'=>'integer','token'=>'text','is_active'=>'integer'])->execute();
        Yii::$app->db->createCommand()->insert('support_push_devices',['id'=>1,'user_id'=>2,'token'=>'test-device','is_active'=>1])->execute();
    }
    protected function tearDown(): void { Yii::$app=$this->oldApp;$_ENV=$this->oldEnv;Yii::$container->clear(\app\Modules\SmsDelivery\Application\SmsDeliveryService::class);Yii::$container->clear(\app\Modules\Support\Infrastructure\TelegramBotApi::class); }
    public function testReceiptsAreScopedIdempotentAndIndependentOfProviderResult(): void
    {
        $tracker=new NotificationDeliveryTracker();$id=$tracker->startPush('test-device',['sms_task_id'=>'8','notification_event'=>'sms:8']);
        self::assertMatchesRegularExpression('/^[a-f0-9]{32}$/',$id);
        self::assertFalse($tracker->receipt(3,$id,'received'));
        self::assertTrue($tracker->receipt(2,$id,'posted'));
        self::assertTrue($tracker->receipt(2,$id,'received',null,'polling'));
        $tracker->providerResult($id,true,200);
        $row=(new Query())->from('support_notification_deliveries')->where(['id'=>$id])->one();
        self::assertSame('accepted',$row['provider_status']);self::assertSame('polling',$row['received_via']);self::assertNotNull($row['posted_at']);self::assertNull($row['opened_at']);
        Yii::$app->db->createCommand()->update('support_notification_deliveries',['received_at'=>'2020-01-01 00:00:00'],['id'=>$id])->execute();
        $tracker->receipt(2,$id,'received');self::assertSame('2020-01-01 00:00:00',(new Query())->select('received_at')->from('support_notification_deliveries')->where(['id'=>$id])->scalar());
        self::assertSame(['8'=>$id],$tracker->latestForEntities(2,'sms.delivery',[8]));self::assertSame([],$tracker->latestForEntities(3,'sms.delivery',[8]));
        self::assertTrue($tracker->pushAlreadyAccepted('test-device',['notification_event'=>'sms:8']));
        self::assertFalse($tracker->pushAlreadyAccepted('test-device',['notification_event'=>'sms:9']));
    }
    public function testQueueIsIdempotentAndRetriesOnlyFailingChannel(): void
    {
        $fake=new class {public array $calls=[];public function deliverQueued($id,$channel,$payload){$this->calls[]=$channel;return $channel!=='fcm';}};
        Yii::$container->set(\app\Modules\SmsDelivery\Application\SmsDeliveryService::class,fn()=>$fake);
        $queue=new NotificationJobQueue();$queue->enqueue('sms',8,['fcm','telegram','max']);$queue->enqueue('sms',8,['fcm','telegram','max']);
        self::assertSame(3,(int)(new Query())->from('support_notification_jobs')->count());self::assertSame(3,$queue->process());
        self::assertSame(['fcm','telegram','max'],$fake->calls);
        self::assertSame(2,(int)(new Query())->from('support_notification_jobs')->where(['status'=>'accepted'])->count());
        Yii::$app->db->createCommand()->update('support_notification_jobs',['available_at'=>'2000-01-01 00:00:00','attempts'=>2],['channel'=>'fcm'])->execute();
        self::assertSame(1,$queue->process());self::assertSame('failed',(new Query())->select('status')->from('support_notification_jobs')->where(['channel'=>'fcm'])->scalar());
        self::assertSame(['fcm','telegram','max','fcm'],$fake->calls);
    }
    public function testExpiredJobsNeverCallProvidersAndContactsAreOneCompleteBlock(): void
    {
        $fake=new class {public function deliverQueued(){throw new \LogicException('Must not send expired SMS');}};
        Yii::$container->set(\app\Modules\SmsDelivery\Application\SmsDeliveryService::class,fn()=>$fake);
        $queue=new NotificationJobQueue();$queue->enqueue('sms',8,['fcm'],[],'2000-01-01 00:00:00');$queue->process();
        self::assertSame('expired',(new Query())->select('status')->from('support_notification_jobs')->scalar());
        $summary=VisitorContactSummary::text(new SupportConversation(1,14,'site-user-42','Alice','alice@example.test','+79990000000'));
        foreach(['ID посетителя: site-user-42','Имя: Alice','Email: alice@example.test','Телефон: +79990000000'] as $line)self::assertStringContainsString($line,$summary);
        self::assertSame(4,count(explode("\n",$summary)));
    }

    public function testMessengerSmsFallbackAndContactUpdatesAreScopedAndDeduplicated(): void
    {
        $db=Yii::$app->db;
        foreach([
            'support_projects'=>['id'=>'pk','public_key'=>'integer','owner_public_key'=>'integer','enabled'=>'integer','name'=>'text'],
            'support_operator_projects'=>['id'=>'pk','owner_public_key'=>'integer','operator_user_id'=>'integer','project_id'=>'integer'],
            'support_telegram_manager_links'=>['id'=>'pk','user_id'=>'integer','public_key'=>'integer','chat_id'=>'text','is_active'=>'integer'],
            'support_max_manager_links'=>['id'=>'pk','user_id'=>'integer','max_user_id'=>'integer'],
            'users'=>['id'=>'pk','public_key'=>'integer','status'=>'integer'],
        ] as $table=>$columns)$db->createCommand()->createTable($table,$columns)->execute();
        $db->createCommand()->insert('support_projects',['id'=>11,'public_key'=>14,'owner_public_key'=>2,'enabled'=>1,'name'=>'ShopsBox'])->execute();
        $db->createCommand()->batchInsert('support_telegram_manager_links',['id','user_id','public_key','chat_id','is_active'],[[1,2,2,'qa-manager',1],[2,99,2,'foreign-manager',1]])->execute();
        $db->createCommand()->batchInsert('support_max_manager_links',['id','user_id','max_user_id'],[[1,2,2002],[2,99,9999]])->execute();
        $db->createCommand()->batchInsert('users',['id','public_key','status'],[[2,2,1],[99,99,1]])->execute();
        Yii::$app->set('authManager',new class { public function checkAccess($id,$role){return (int)$id===2&&$role==='manager';} });
        $_ENV=array_merge($_ENV,['TELEGRAM_FEATURE_ENABLED'=>'true','MAX_MANAGER_ENABLED'=>'true','MAX_MANAGER_BOT_TOKEN'=>'qa-only','MAX_MANAGER_WEBHOOK_SECRET'=>str_repeat('a',32),'MAX_MANAGER_BOT_NAME'=>'qa_bot','MAX_MANAGER_PILOT_USER_ID'=>'2']);
        $telegramApi=new class {public array $sent=[];public function call($method,$payload){$this->sent[]=$payload;return ['ok'=>true];}};
        Yii::$container->set(\app\Modules\Support\Infrastructure\TelegramBotApi::class,fn()=>$telegramApi);
        $maxApi=new class extends \app\Modules\Support\Infrastructure\MaxBotApi {public array $sent=[];public function send(int $userId,string $text,?int $conversationId=null):bool{$this->sent[]=compact('userId','text','conversationId');return true;}};
        $access=new \app\Modules\Support\Application\Service\SupportOperatorProjectAccessService();
        $telegram=(new \ReflectionClass(\app\Modules\Support\Application\Bot\TelegramManagerBotService::class))->newInstanceWithoutConstructor();
        (new \ReflectionProperty($telegram,'projectAccess'))->setValue($telegram,$access);
        $max=(new \ReflectionClass(\app\Modules\Support\Application\Bot\MaxManagerBotService::class))->newInstanceWithoutConstructor();
        (new \ReflectionProperty($max,'projectAccess'))->setValue($max,$access);(new \ReflectionProperty($max,'api'))->setValue($max,$maxApi);
        self::assertTrue($telegram->notifySmsTask(14,8,'ShopsBox'));self::assertTrue($max->notifySmsTask(14,8,'ShopsBox'));
        self::assertTrue($telegram->notifySmsTask(14,8,'ShopsBox'));self::assertTrue($max->notifySmsTask(14,8,'ShopsBox'));
        self::assertCount(1,$telegramApi->sent);self::assertCount(1,$maxApi->sent);
        self::assertSame('qa-manager',$telegramApi->sent[0]['chat_id']);self::assertSame(2002,$maxApi->sent[0]['userId']);
        self::assertStringContainsString('Откройте приложение',$telegramApi->sent[0]['text']);self::assertStringNotContainsString('1234',$telegramApi->sent[0]['text']);
        $conversation=new SupportConversation(4,14,'site-user-42','Alice','alice@example.test','+79990000000',projectName:'ShopsBox');
        self::assertTrue($telegram->notifyContactUpdate($conversation,'contacts:4:one'));self::assertTrue($max->notifyContactUpdate($conversation,'contacts:4:one'));
        foreach([$telegramApi->sent[1]['text'],$maxApi->sent[1]['text']] as $text){
            foreach(['Пользователь обновил контактную информацию','Имя: Alice','Email: alice@example.test','Телефон: +79990000000','ID посетителя: site-user-42'] as $value)self::assertStringContainsString($value,$text);
        }
        self::assertTrue($max->notifyVisitorMessage($conversation,new \app\Modules\Support\Domain\SupportMessage(33,4,14,'visitor','site-user-42','Hello')));
        self::assertStringContainsString('Email: alice@example.test',$maxApi->sent[2]['text']);
        self::assertSame(5,(int)(new Query())->from('support_notification_deliveries')->count());
        self::assertSame(0,(int)(new Query())->from('support_notification_deliveries')->where(['not',['received_at'=>null]])->count());
    }

    public function testSmsApiOnlyQueuesAndWorkerPreservesQueuedAndNotifiedCallbacks(): void
    {
        $db=Yii::$app->db;
        require_once dirname(__DIR__,4).'/migrations/m261008_000001_sms_delivery.php';
        ob_start();(new \m261008_000001_sms_delivery(['db'=>$db]))->up();ob_end_clean();
        $db->createCommand()->addColumn('sms_delivery_tasks','recipient_user_id','integer')->execute();
        $db->createCommand()->createTable('support_projects',['id'=>'pk','public_key'=>'integer','owner_public_key'=>'integer','enabled'=>'integer','name'=>'text'])->execute();
        $db->createCommand()->createTable('support_operator_projects',['id'=>'pk','owner_public_key'=>'integer','operator_user_id'=>'integer','project_id'=>'integer'])->execute();
        $db->createCommand()->createTable('support_settings',['id'=>'pk','public_key'=>'integer','plan'=>'text'])->execute();
        $db->createCommand()->insert('support_projects',['id'=>11,'public_key'=>14,'owner_public_key'=>2,'enabled'=>1,'name'=>'ShopsBox'])->execute();
        $db->createCommand()->insert('support_settings',['public_key'=>2,'plan'=>'pro'])->execute();
        $db->createCommand()->insert('sms_delivery_projects',['public_key'=>14,'api_token_hash'=>hash('sha256','qa-token'),'api_token_prefix'=>'qa','enabled'=>1,'callback_secret'=>'qa','created_at'=>date('Y-m-d H:i:s'),'updated_at'=>date('Y-m-d H:i:s')])->execute();
        $devices=new class implements \app\Modules\Support\Application\Contract\SupportPushDeviceRepositoryInterface {
            public function upsertForUser(\app\Infrastructure\User\UserIdentity $user,string $token,string $platform):void{}
            public function deactivateByToken(string $token):void{}
            public function activeTokensForClient(int $key):array{return ['qa'];}
            public function activeTokensForUser(int $id):array{return ['qa'];}
            public function activeTokensForUsers(array $ids):array{return ['qa'];}
        };
        $push=new class implements \app\Modules\Support\Application\Contract\SupportPushNotificationSenderInterface {
            public int $calls=0;public function isConfigured():bool{return true;}
            public function sendToToken(string $token,string $title,string $body,array $data=[]):bool{$this->calls++;return true;}
        };
        $service=new \app\Modules\SmsDelivery\Application\SmsDeliveryService($devices,$push,new \app\Modules\Support\Application\Service\SupportOperatorProjectAccessService());
        $payload=['requestId'=>'qa-login','phone'=>'+79990000000','text'=>'QA code only','expiresAt'=>(new \DateTimeImmutable('+5 minutes'))->format(DATE_ATOM)];
        $task=$service->createTask('qa-token',$payload,'203.0.113.1');$duplicate=$service->createTask('qa-token',$payload,'203.0.113.1');
        self::assertSame($task['id'],$duplicate['id']);self::assertSame('queued',$task['status']);self::assertSame(0,$push->calls);
        self::assertSame(4,(int)(new Query())->from('support_notification_jobs')->count());
        self::assertTrue($service->deliverQueued($task['id'],'fcm'));self::assertSame(1,$push->calls);
        $callbackPayloads=(new Query())->select('payload')->from('support_notification_jobs')->where(['channel'=>'callback'])->column();
        self::assertSame(['queued','notified'],array_map(static fn($json)=>json_decode($json,true)['status'],$callbackPayloads));
    }

    public function testAContactChangeQueuesBothMessengersOnceAndRejectsAnotherVisitor(): void
    {
        $db=Yii::$app->db;$columns=['id'=>'pk'];
        foreach((new \app\Modules\Support\Infrastructure\YiiActiveRecord\SupportConversationRecord())->rules() as $rule)foreach((array)$rule[0] as $field)$columns[$field]=in_array($field,['public_key','entry_point_id','priority'],true)?'integer':'text';
        $db->createCommand()->createTable('support_conversations',$columns)->execute();
        $db->createCommand()->createTable('support_messages',['id'=>'pk','public_key'=>'integer','conversation_id'=>'integer','sender_type'=>'text','sender_id'=>'text','body'=>'text','created_at'=>'text'])->execute();
        $db->createCommand()->createTable('support_projects',['id'=>'pk','public_key'=>'integer','owner_public_key'=>'integer','enabled'=>'integer','is_default'=>'integer','name'=>'text','domain'=>'text'])->execute();
        $db->createCommand()->insert('support_projects',['id'=>11,'public_key'=>14,'owner_public_key'=>2,'enabled'=>1,'name'=>'ShopsBox','domain'=>'shopsbox.ru'])->execute();
        $db->createCommand()->insert('support_conversations',['id'=>4,'public_key'=>14,'visitor_id'=>'site-user-42','status'=>'open','priority'=>0])->execute();
        $repo=new \app\Modules\Support\Infrastructure\YiiSupportConversationRepository();
        self::assertNull($repo->updateVisitorContact(14,4,'foreign-visitor','name','Alice'));
        self::assertSame(0,(int)(new Query())->from('support_notification_jobs')->count());
        self::assertSame('Alice',$repo->updateVisitorContact(14,4,'site-user-42','name','Alice')->visitorName);
        self::assertSame(['telegram','max'],(new Query())->select('channel')->from('support_notification_jobs')->orderBy('id')->column());
        $repo->updateVisitorContact(14,4,'site-user-42','name','Alice');
        self::assertSame(2,(int)(new Query())->from('support_notification_jobs')->count());
        self::assertNull($repo->updateVisitorContact(15,4,'site-user-42','email','foreign@example.test'));
        self::assertSame(2,(int)(new Query())->from('support_notification_jobs')->count());
    }
}
