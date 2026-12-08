<?php
namespace tests\Unit\Module\Onboarding;

use PHPUnit\Framework\TestCase;
use Yii;

final class BeforeStepCapabilityTest extends TestCase
{
    private $previousApp;
    private $previousContainer;

    protected function setUp(): void
    {
        $this->previousApp=Yii::$app;$this->previousContainer=Yii::$container;
        Yii::$container=new \yii\di\Container();
        new \yii\console\Application(['id'=>'before-step-tests','basePath'=>sys_get_temp_dir(),'components'=>['db'=>['class'=>\yii\db\Connection::class,'dsn'=>'sqlite::memory:']]]);
        $request=new \yii\web\Request(['cookieValidationKey'=>'test','scriptFile'=>'/tmp/index.php','scriptUrl'=>'/index.php']);
        Yii::$app->set('request',$request);Yii::$app->set('response',new \yii\web\Response());
        $settings=$this->createStub(\app\Modules\Support\Application\Contract\SupportSettingsRepositoryInterface::class);
        $settings->method('getForClient')->willReturn(new \app\Modules\Support\Domain\SupportSettings(77,plan:'pro'));
        Yii::$container->set(\app\Modules\Support\Application\Contract\SupportSettingsRepositoryInterface::class,$settings);
        $db=Yii::$app->db;
        $tables=[
            'sw_onboardings'=>['id'=>'pk','public_key'=>'integer','is_active'=>'boolean','auto_start'=>'boolean','sort_order'=>'integer','interaction_mode'=>'string','requires_before_step'=>'boolean','title'=>'string','timeout'=>'integer','type'=>'integer','is_blur'=>'boolean'],
            'sw_onboarding_sections'=>['id'=>'pk','onboarding_id'=>'integer','title'=>'string','url'=>'string','include_children'=>'boolean','include_query'=>'boolean','sort_order'=>'integer','is_active'=>'boolean'],
            'sw_onboarding_steps'=>['id'=>'pk','section_id'=>'integer','hint_id'=>'integer','text'=>'string','selector'=>'string','position'=>'integer','sort_order'=>'integer','is_active'=>'boolean','completion_selector'=>'string','completion_attribute'=>'string','completion_value'=>'string','advance_on'=>"string DEFAULT 'next'"],
            'sw_onboarding_roles'=>['id'=>'pk','onboarding_id'=>'integer','role_id'=>'integer'],
            'sw_onboarding_progress'=>['id'=>'pk','public_key'=>'integer','onboarding_id'=>'integer','visitor_key'=>'string','count_viewed'=>'integer','count_unviewed'=>'integer','is_finished'=>'boolean','updated_at'=>'string'],
        ];
        foreach($tables as $name=>$columns)$db->createCommand()->createTable($name,$columns)->execute();
        foreach([901=>true,902=>false] as $id=>$required){
            $db->createCommand()->insert('sw_onboardings',['id'=>$id,'public_key'=>77,'is_active'=>true,'auto_start'=>true,'sort_order'=>$id,'interaction_mode'=>'informational','requires_before_step'=>$required,'title'=>'Generic guide','timeout'=>0,'type'=>0,'is_blur'=>true])->execute();
            $db->createCommand()->insert('sw_onboarding_sections',['id'=>$id,'onboarding_id'=>$id,'title'=>'Page','url'=>'/owner','include_children'=>false,'include_query'=>false,'sort_order'=>1,'is_active'=>true])->execute();
            $db->createCommand()->insert('sw_onboarding_steps',['id'=>$id,'section_id'=>$id,'text'=>'Text','selector'=>'#sales','position'=>2,'sort_order'=>1,'is_active'=>true])->execute();
            $db->createCommand()->insert('sw_onboarding_progress',['public_key'=>77,'onboarding_id'=>$id,'visitor_key'=>'user:1','count_viewed'=>0,'count_unviewed'=>1,'is_finished'=>false,'updated_at'=>'2026-12-07 00:00:00'])->execute();
        }
    }

    protected function tearDown(): void
    {
        Yii::$app->db->close();Yii::$app->errorHandler->unregister();Yii::$app=$this->previousApp;Yii::$container=$this->previousContainer;
    }

    private function controller(array $params=[])
    {
        Yii::$app->request->setQueryParams(array_replace(['pathname'=>'/owner','userId'=>1],$params));
        return new \app\Presentation\Http\Controller\api\OnboardingController('onboarding',Yii::$app);
    }

    public function testConfiguredLinkStepsRequireCompatibleSdkForListAndLaunch(): void
    {
        Yii::$app->db->createCommand()->update('sw_onboarding_steps', ['advance_on' => 'target_link'], ['id' => 902])->execute();
        self::assertSame([], $this->controller()->actionOnboardings(77));
        self::assertSame([], $this->controller()->actionAllonboardings(77));
        $rows = $this->controller(['onboarding_navigation' => 'target-link-v1'])->actionOnboardings(77);
        self::assertSame([902], array_column($rows, 'id'));
        self::assertSame('target_link', $rows[0]['data'][0]['content'][0]['advance_on']);
        self::assertSame([902], array_column($this->controller(['onboarding_navigation' => 'target-link-v1'])->actionAllonboardings(77), 'id'));
    }

    public function testLinkModeIsConfigurableAndRequiresAnActualNextSectionWithSteps(): void
    {
        $step = \app\Modules\Onboarding\Infrastructure\YiiActiveRecord\OnboardingStepRecord::findOne(902);
        $step->advance_on = 'target_link';
        self::assertFalse($step->validate());
        self::assertArrayHasKey('advance_on', $step->errors);
        Yii::$app->db->createCommand()->insert('sw_onboarding_sections', ['id'=>903,'onboarding_id'=>902,'url'=>'/settings','sort_order'=>2,'is_active'=>true])->execute();
        self::assertFalse($step->validate());
        Yii::$app->db->createCommand()->insert('sw_onboarding_steps', ['id'=>903,'section_id'=>903,'selector'=>'#field','text'=>'Field','sort_order'=>1,'is_active'=>true])->execute();
        self::assertTrue($step->validate(), json_encode($step->errors));
    }

    public function testAllThreeEntryPointsGateOnlyRequiredGuides(): void
    {
        self::assertSame([902],array_column($this->controller()->actionOnboardings(77),'id'));
        self::assertSame([], $this->controller(['id'=>901])->actionTooltip(77));
        self::assertSame([902],array_column($this->controller()->actionAllonboardings(77),'id'));
        self::assertSame([], $this->controller(['id'=>901,'onboarding_lifecycle'=>'wrong'])->actionTooltip(77));
        self::assertSame([901,902],array_column($this->controller(['onboarding_lifecycle'=>'before-step-v1'])->actionOnboardings(77),'id'));
        self::assertSame([901,902],array_column($this->controller(['onboarding_lifecycle'=>'before-step-v1'])->actionAllonboardings(77),'id'));
        self::assertSame([902],array_column($this->controller(['id'=>902])->actionTooltip(77),'id'));
    }

    public function testExplicitReplayOfFinishedGuideDoesNotResetHistory(): void
    {
        Yii::$app->db->createCommand()->update('sw_onboarding_progress',['count_viewed'=>1,'count_unviewed'=>0,'is_finished'=>true],['onboarding_id'=>901])->execute();
        $before=Yii::$app->db->createCommand('SELECT * FROM sw_onboarding_progress ORDER BY id')->queryAll();
        $data=$this->controller(['id'=>901,'onboarding_lifecycle'=>'before-step-v1'])->actionTooltip(77);
        self::assertSame(0,$data[0]['data'][0]['start_step']);self::assertSame(1,$data[0]['count_viewed']);
        self::assertTrue($data[0]['requires_before_step']);
        self::assertSame($before,Yii::$app->db->createCommand('SELECT * FROM sw_onboarding_progress ORDER BY id')->queryAll());
    }

    public function testPageScopeStillAppliesWithCapability(): void
    {
        self::assertSame([], $this->controller(['id'=>901,'onboarding_lifecycle'=>'before-step-v1','pathname'=>'/owner/products'])->actionTooltip(77));
    }

    public function testInvitationGateAndPayloadDoNotAffectInteractiveGuides(): void
    {
        $db=Yii::$app->db;
        $db->createCommand()->addColumn('sw_onboardings','invitation_enabled','boolean DEFAULT 0')->execute();
        $db->createCommand()->addColumn('sw_onboardings','invitation_text','text DEFAULT ""')->execute();
        $db->schema->refreshTableSchema('sw_onboardings');
        $db->createCommand()->update('sw_onboardings',['invitation_enabled'=>true,'invitation_text'=>'Custom invitation'],['id'=>902])->execute();
        self::assertSame([], $this->controller(['id'=>902])->actionTooltip(77));
        $data=$this->controller(['id'=>902,'onboarding_invitation'=>'invitation-v1'])->actionTooltip(77);
        self::assertTrue($data[0]['invitation_enabled']);self::assertSame('Custom invitation',$data[0]['invitation_text']);
        self::assertSame([], $this->controller()->actionAllonboardings(77));
        $db->createCommand()->update('sw_onboardings',['interaction_mode'=>'interactive'],['id'=>902])->execute();
        $data=$this->controller(['id'=>902,'onboarding_capability'=>'interactive-v1'])->actionTooltip(77);
        self::assertFalse($data[0]['invitation_enabled']);
    }

    public function testMigrationAddsOnlyDefaultFalseFlag(): void
    {
        $db=Yii::$app->db;
        $db->createCommand('ALTER TABLE sw_onboardings DROP COLUMN requires_before_step')->execute();
        $before=$db->createCommand('SELECT * FROM sw_onboardings ORDER BY id')->queryAll();
        require_once dirname(__DIR__,4).'/migrations/m261207_000001_onboarding_before_step.php';
        $migration=new \m261207_000001_onboarding_before_step(['db'=>$db]);
        ob_start();try{$migration->safeUp();}finally{ob_end_clean();}
        $after=$db->createCommand('SELECT * FROM sw_onboardings ORDER BY id')->queryAll();
        foreach($after as $index=>$row){self::assertFalse((bool)$row['requires_before_step']);unset($row['requires_before_step']);self::assertSame($before[$index],$row);}
    }

    public function testInvitationMigrationPreservesExistingGuidesAndDefaultsOff(): void
    {
        $db=Yii::$app->db;
        $before=$db->createCommand('SELECT * FROM sw_onboardings ORDER BY id')->queryAll();
        require_once dirname(__DIR__,4).'/migrations/m261207_000002_onboarding_invitation.php';
        ob_start();try{(new \m261207_000002_onboarding_invitation(['db'=>$db]))->safeUp();}finally{ob_end_clean();}
        foreach($db->createCommand('SELECT * FROM sw_onboardings ORDER BY id')->queryAll() as $index=>$row){
            self::assertFalse((bool)$row['invitation_enabled']);self::assertSame('',$row['invitation_text']);
            unset($row['invitation_enabled'],$row['invitation_text']);self::assertSame($before[$index],$row);
        }
    }
}
