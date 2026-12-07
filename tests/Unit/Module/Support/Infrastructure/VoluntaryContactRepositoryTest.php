<?php
namespace tests\Unit\Module\Support\Infrastructure;

use app\Modules\Support\Infrastructure\YiiSupportConversationRepository;
use PHPUnit\Framework\TestCase;
use Yii;

final class VoluntaryContactRepositoryTest extends TestCase
{
    private $previousApp;

    protected function setUp(): void
    {
        $this->previousApp = Yii::$app;
        new \yii\console\Application(['id'=>'contact-tests','basePath'=>sys_get_temp_dir(),'components'=>['db'=>['class'=>\yii\db\Connection::class,'dsn'=>'sqlite::memory:']]]);
        $db = Yii::$app->db;
        $db->createCommand()->createTable('support_conversations', [
            'id'=>'pk','public_key'=>'integer','visitor_id'=>'string','visitor_name'=>'string','visitor_email'=>'string','visitor_phone'=>'string','status'=>'string',
            'page_url'=>'string','created_at'=>'string','updated_at'=>'string','operator_replied_at'=>'string','operator_seen_at'=>'string','last_visitor_activity_at'=>'string','entry_point_id'=>'integer','priority'=>'integer',
        ])->execute();
        $db->createCommand()->createTable('support_messages', ['id'=>'pk','conversation_id'=>'integer','public_key'=>'integer','sender_type'=>'string','sender_id'=>'string','created_at'=>'string'])->execute();
        $db->createCommand()->createTable('support_entry_points', ['id'=>'pk','public_key'=>'integer','title'=>'string','response_type'=>'string'])->execute();
        $db->createCommand()->createTable('support_projects', ['id'=>'pk','public_key'=>'integer','owner_public_key'=>'integer','enabled'=>'integer','is_default'=>'integer','name'=>'string','domain'=>'string'])->execute();
        $db->open();$db->pdo->sqliteCreateFunction('NOW',static fn()=>'2026-12-07 12:00:00');
        foreach ([[1,77,'visitor-a','open'],[2,78,'visitor-a','open'],[3,77,'visitor-a','closed']] as [$id,$key,$visitor,$status]) {
            $db->createCommand()->insert('support_conversations',['id'=>$id,'public_key'=>$key,'visitor_id'=>$visitor,'status'=>$status,'priority'=>0])->execute();
        }
    }

    protected function tearDown(): void
    {
        unset($_SERVER['REQUEST_METHOD']);
        Yii::$app->db->close();
        Yii::$app->errorHandler->unregister();
        Yii::$app = $this->previousApp;
    }

    public function testUpdatesOnlyOneContactForCurrentVisitor(): void
    {
        $before = Yii::$app->db->createCommand('SELECT * FROM support_conversations WHERE id=1')->queryOne();
        $result = (new YiiSupportConversationRepository())->updateVisitorContact(77,1,'visitor-a','phone','8 (999) 123-45-67');
        self::assertSame('+79991234567',$result->visitorPhone);
        $after = Yii::$app->db->createCommand('SELECT * FROM support_conversations WHERE id=1')->queryOne();
        self::assertSame(array_replace($before,['visitor_phone'=>'+79991234567']),$after);
        self::assertSame('visitor-a',$result->visitorId);
        self::assertSame(0,(int)Yii::$app->db->createCommand('SELECT COUNT(*) FROM support_messages')->queryScalar());
    }

    public function testAutomaticAcknowledgementDoesNotAnswerAQuestion(): void
    {
        $db=Yii::$app->db;
        $db->createCommand()->insert('support_entry_points',['id'=>7,'public_key'=>77,'title'=>'Question','response_type'=>'visitor_question'])->execute();
        $db->createCommand()->update('support_conversations',['entry_point_id'=>7],['id'=>1])->execute();
        foreach ([[1,'visitor','visitor-a'],[2,'operator','0']] as [$id,$type,$sender]) {
            $db->createCommand()->insert('support_messages',['id'=>$id,'conversation_id'=>1,'public_key'=>77,'sender_type'=>$type,'sender_id'=>$sender,'created_at'=>'2026-12-07 08:56:12'])->execute();
        }
        $repo=new YiiSupportConversationRepository();
        self::assertTrue($repo->getForClient(77,1)->waitsForOperator());
        $repo->updateVisitorContact(77,1,'visitor-a','name','Name');
        self::assertTrue($repo->getForClient(77,1)->waitsForOperator());
        $db->createCommand()->insert('support_messages',['id'=>3,'conversation_id'=>1,'public_key'=>77,'sender_type'=>'operator','sender_id'=>'5','created_at'=>'2026-12-07 09:00:00'])->execute();
        self::assertFalse($repo->getForClient(77,1)->waitsForOperator());
        $db->createCommand()->update('support_messages',['sender_id'=>'0'],['id'=>3])->execute();
        $db->createCommand()->update('support_entry_points',['response_type'=>'question'],['id'=>7])->execute();
        self::assertTrue($repo->getForClient(77,1)->waitsForOperator());
        foreach (['answer','instruction'] as $type) {
            $db->createCommand()->update('support_entry_points',['response_type'=>$type],['id'=>7])->execute();
            self::assertFalse($repo->getForClient(77,1)->waitsForOperator());
        }
    }

    public function testRejectsForeignVisitorProjectAndClosedConversation(): void
    {
        $repo = new YiiSupportConversationRepository();
        $before = Yii::$app->db->createCommand('SELECT * FROM support_conversations ORDER BY id')->queryAll();
        self::assertNull($repo->updateVisitorContact(77,1,'visitor-b','name','Other'));
        self::assertNull($repo->updateVisitorContact(77,2,'visitor-a','name','Other'));
        self::assertNull($repo->updateVisitorContact(77,3,'visitor-a','name','Other'));
        self::assertNull($repo->updateVisitorContact(77,999,'visitor-a','name','Other'));
        self::assertSame($before,Yii::$app->db->createCommand('SELECT * FROM support_conversations ORDER BY id')->queryAll());
    }

    private function controller(array $body, string $visitor = 'visitor-a', bool $deny = false)
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $request = new \yii\web\Request(['cookieValidationKey'=>'test','scriptFile'=>'/tmp/index.php','scriptUrl'=>'/index.php']);
        $request->setRawBody(json_encode($body));
        $request->setQueryParams(['visitorId'=>$visitor]);
        Yii::$app->set('request',$request);
        Yii::$app->set('response',new \yii\web\Response());
        $guard = $this->createMock(\app\Modules\Support\Application\UseCase\SupportAccessGuard::class);
        if ($deny) $guard->method('assertAvailable')->willThrowException(new \app\Modules\Support\Application\Exception\SupportAccessDeniedException('Denied'));
        return new \app\Presentation\Http\Controller\api\SupportController('support', Yii::$app,
            $this->createStub(\app\Modules\Support\Application\UseCase\GetSupportWidgetStateUseCaseInterface::class),
            $this->createStub(\app\Modules\Support\Application\UseCase\StartSupportConversationUseCaseInterface::class),
            $this->createStub(\app\Modules\Support\Application\UseCase\SendSupportMessageUseCaseInterface::class),
            $this->createStub(\app\Modules\Support\Application\UseCase\ListSupportMessagesUseCaseInterface::class),
            $this->createStub(\app\Modules\Support\Application\UseCase\CloseSupportConversationUseCaseInterface::class),
            $guard, new YiiSupportConversationRepository());
    }

    public function testHttpContactUpdatesExistingConversationOnly(): void
    {
        $data=$this->controller(['conversation_id'=>1,'field'=>'name','value'=>'Анна'])->actionContact(77);
        self::assertSame('Анна',$data['conversation']['visitor_name']);
        self::assertSame('visitor-a',$data['conversation']['visitor_id']);
        self::assertSame(3,(int)Yii::$app->db->createCommand('SELECT COUNT(*) FROM support_conversations')->queryScalar());
    }

    public function testHttpRejectsInvalidPayloadAndForeignActor(): void
    {
        foreach ([['conversation_id'=>1,'field'=>'role','value'=>'admin'], ['conversation_id'=>1,'field'=>'name','value'=>'Name','other'=>'unexpected'], ['conversation_id'=>'1','field'=>'name','value'=>'Name']] as $body) {
            $this->controller($body)->actionContact(77);
            self::assertSame(400,Yii::$app->response->statusCode);
        }
        $body=['conversation_id'=>1,'field'=>'name','value'=>'Name'];
        $this->controller($body,'other-visitor')->actionContact(77);
        self::assertSame(404,Yii::$app->response->statusCode);
        $this->controller($body,'visitor-a',true)->actionContact(77);
        self::assertSame(403,Yii::$app->response->statusCode);
        self::assertNull(Yii::$app->db->createCommand('SELECT visitor_name FROM support_conversations WHERE id=1')->queryScalar());
    }

    public function testHttpDoesNotAcceptGet(): void
    {
        $controller=$this->controller(['conversation_id'=>1,'field'=>'name','value'=>'Name']);
        $_SERVER['REQUEST_METHOD']='GET';
        $this->expectException(\yii\web\MethodNotAllowedHttpException::class);
        $controller->actionContact(77);
    }

    public function testActivityIsScopedAndDoesNotInventOperatorAnswers(): void
    {
        $db=Yii::$app->db;
        $response=$this->controller(['conversation_id'=>1,'event'=>'visitor_activity'])->actionActivity(77);
        self::assertTrue($response['success']);
        self::assertSame('2026-12-07 12:00:00',$db->createCommand('SELECT last_visitor_activity_at FROM support_conversations WHERE id=1')->queryScalar());
        self::assertSame(['success'=>false],$this->controller(['conversation_id'=>1,'event'=>'operator_seen'])->actionActivity(77));
        self::assertNull($db->createCommand('SELECT operator_seen_at FROM support_conversations WHERE id=1')->queryScalar());
        foreach ([[1,'foreign'],[2,'visitor-a'],[3,'visitor-a']] as [$id,$visitor]) {
            $this->controller(['conversation_id'=>$id,'event'=>'visitor_activity'],$visitor)->actionActivity(77);
            self::assertSame(404,Yii::$app->response->statusCode);
        }
        $this->controller(['conversation_id'=>1,'event'=>'visitor_activity'],'visitor-a',true)->actionActivity(77);self::assertSame(403,Yii::$app->response->statusCode);
        $this->controller(['conversation_id'=>1,'event'=>'unknown'])->actionActivity(77);self::assertSame(400,Yii::$app->response->statusCode);
        $db->createCommand()->insert('support_messages',['id'=>1,'conversation_id'=>1,'public_key'=>77,'sender_type'=>'operator','sender_id'=>'5','created_at'=>'2026-12-07 11:00:00'])->execute();
        self::assertSame(['success'=>true],$this->controller(['conversation_id'=>1,'event'=>'operator_seen'])->actionActivity(77));
        self::assertSame('2026-12-07 12:00:00',$db->createCommand('SELECT operator_seen_at FROM support_conversations WHERE id=1')->queryScalar());
        self::assertSame(1,(int)$db->createCommand('SELECT COUNT(*) FROM support_messages')->queryScalar());
        self::assertNull($db->createCommand('SELECT operator_replied_at FROM support_conversations WHERE id=1')->queryScalar());
    }

    public function testSettingsExposeOnlyOptionalEmailSwitch(): void
    {
        $view = $this->getMockBuilder(\yii\web\View::class)->onlyMethods(['registerJs'])->getMock();
        $html = $view->renderFile(dirname(__DIR__,5).'/src/Modules/Support/Presentation/Http/View/manager/_settings-schedule.php', [
            'settings'=>new \app\Modules\Support\Domain\SupportSettings(77),
        ]);
        self::assertStringContainsString('Запрашивать email при сборе контактов',$html);
        self::assertStringNotContainsString('SupportSettings[askName]',$html);
        self::assertStringNotContainsString('SupportSettings[askPhone]',$html);
        self::assertStringNotContainsString('Обязательно',$html);
        self::assertStringContainsString('SupportSettings[requestContact][email]',$html);
    }
}
