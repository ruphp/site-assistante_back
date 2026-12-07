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
            'page_url'=>'string','created_at'=>'string','operator_replied_at'=>'string','operator_seen_at'=>'string','last_visitor_activity_at'=>'string','entry_point_id'=>'integer','priority'=>'integer',
        ])->execute();
        $db->createCommand()->createTable('support_messages', ['id'=>'pk','conversation_id'=>'integer','public_key'=>'integer','sender_type'=>'string','created_at'=>'string'])->execute();
        $db->createCommand()->createTable('support_projects', ['id'=>'pk','public_key'=>'integer','owner_public_key'=>'integer','enabled'=>'integer','is_default'=>'integer','name'=>'string','domain'=>'string'])->execute();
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
