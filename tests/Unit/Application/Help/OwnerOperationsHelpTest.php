<?php

namespace tests\Unit\Application\Help;

use app\Application\Help\PublicHelpCatalog;
use app\Application\Help\ShopsboxOwnerHelpSeeder;
use PHPUnit\Framework\TestCase;
use Yii;
use yii\db\Query;

final class OwnerOperationsHelpTest extends TestCase
{
    private array $base;
    private array $data;
    protected function setUp():void
    {
        $root=dirname(__DIR__,4);
        new \yii\console\Application(['id'=>'operations-help-test','basePath'=>$root,'components'=>['db'=>['class'=>\yii\db\Connection::class,'dsn'=>'sqlite::memory:']]]);
        require_once $root.'/tests/Fixtures/HelpSchema.php';
        \tests\Fixtures\HelpSchema::create(Yii::$app->db);
        foreach([['users',['id'=>14,'status'=>1]],['params',['public_key'=>14,'run'=>1]],['support_projects',['id'=>14,'public_key'=>14,'owner_public_key'=>14,'enabled'=>1]]] as [$table,$row])Yii::$app->db->createCommand()->insert($table,$row)->execute();
        $this->base=(new ShopsboxOwnerHelpSeeder(Yii::$app->db,require $root.'/migrations/data/shopsbox-owner-help-20261204.php'))->seed(14,true,14)['items'];
        $this->data=require $root.'/migrations/data/shopsbox-owner-operations-help-20261204.php';
    }
    protected function tearDown():void {Yii::$app->errorHandler->unregister();Yii::$app=null;}
    private function snapshot():array
    {
        $state=[];
        foreach(Yii::$app->db->schema->getTableNames() as $table)$state[$table]=(new Query)->from($table)->all(Yii::$app->db);
        return $state;
    }
    private function seed():array {return (new ShopsboxOwnerHelpSeeder(Yii::$app->db,$this->data))->seed(14,true,14);}
    private function catalog(array $items,string $path):array
    {
        $merged=[];foreach($items as $kind=>$ids)$merged[$kind]=array_merge($this->base[$kind],$ids);
        return (new PublicHelpCatalog(Yii::$app->db,[14=>['enabled'=>true,'paths'=>array_keys(PublicHelpCatalog::TARGETS),'modules'=>['instructions','hints','onboarding'],'items'=>$merged]]))->build(14,$path,'pro',['instructions','hints','onboarding']);
    }
    public function testScopedAdditiveSeedKeepsExistingRowsAndIsIdempotent():void
    {
        $before=$this->snapshot();
        self::assertFalse((new ShopsboxOwnerHelpSeeder(Yii::$app->db,$this->data))->seed(14,false,14)['apply']);
        self::assertSame($before,$this->snapshot());
        $seed=$this->seed();self::assertSame(['categories'=>4,'articles'=>4,'hints'=>4,'tours'=>4],$seed['counts']);
        foreach($before as $table=>$rows){
            foreach($rows as $row)self::assertContains($row,(new Query)->from($table)->all(Yii::$app->db),'Existing row changed in '.$table);
        }
        $after=$this->snapshot();self::assertSame($seed,$this->seed());self::assertSame($after,$this->snapshot());
        foreach($this->base as $kind=>$ids)self::assertSame([],array_intersect($ids,$seed['items'][$kind]));
        self::assertSame(0,(int)(new Query)->from('sw_onboardings')->where(['auto_start'=>true])->count('*',Yii::$app->db));
    }
    public function testFourRootCatalogsMatchExactContractWithoutConditionalTargets():void
    {
        $seed=$this->seed();$steps=0;
        foreach($this->data['pages'] as $path=>$page){
            $before=$this->snapshot();$catalog=$this->catalog($seed['items'],$path);self::assertSame($before,$this->snapshot());
            self::assertCount(1,$catalog['articles']);self::assertCount(1,$catalog['hints']);self::assertCount(1,$catalog['tours']);
            self::assertNull($catalog['tours'][0]['screen']);
            self::assertSame($catalog['articles'][0]['id'],$catalog['hints'][0]['articleId']);
            self::assertSame(array_map(static fn(string $name):string=>'[data-help="'.$name.'"]',PublicHelpCatalog::TARGETS[$path]),array_column($catalog['tours'][0]['steps'],'selector'));
            self::assertLessThanOrEqual(32768,strlen($catalog['articles'][0]['html']));
            self::assertDoesNotMatchRegularExpression('/<(?:script|img|a|iframe)|\son[a-z]+=|https?:\/\//i',$catalog['articles'][0]['html']);
            $steps+=count($catalog['tours'][0]['steps']);
            $directory=getenv('OPERATIONS_HELP_FIXTURE_DIR');
            if(is_string($directory)&&$directory!==''){
                if(!is_dir($directory))mkdir($directory,0700,true);
                file_put_contents($directory.'/'.basename($path).'.json',json_encode($catalog,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
            }
        }
        self::assertSame(21,$steps);
        self::assertNotContains('notifications.events',PublicHelpCatalog::TARGETS['/owner/notifications']);
        self::assertNotContains('jobs.report',PublicHelpCatalog::TARGETS['/owner/exchange']);
        foreach(PublicHelpCatalog::TARGETS['/owner/inventory'] as $target)self::assertStringStartsWith('inventory.',$target);
    }
    public function testNewContentDoesNotAddLandingModulesOrChangeOriginalCatalog():void
    {
        $old=$this->catalog(['articles'=>[],'hints'=>[],'tours'=>[]],'/owner');
        $seed=$this->seed();self::assertSame($old,$this->catalog($seed['items'],'/owner'));
        $class=new \ReflectionClass(\app\Application\Assistant\UseCase\BuildAssistantConfigurationUseCase::class);
        $configuration=$class->newInstanceWithoutConstructor();
        $request=new \app\Application\Assistant\Dto\BuildAssistantConfigurationRequest(14,new \app\Application\Assistant\Dto\AssistantRequestContext(pathname:'/'));
        foreach(['hasInstructionsForPage','hasOnboardingsForPage','hasHintsForPage'] as $method)self::assertFalse($class->getMethod($method)->invoke($configuration,$request,true));
    }
    public function testCopyKeepsEmailOnlyAndImportSafetyBoundaries():void
    {
        $notifications=$this->data['pages']['/owner/notifications'];
        self::assertStringContainsString('только по email',$notifications['html']);
        self::assertStringContainsString('один профиль',$notifications['html']);
        self::assertDoesNotMatchRegularExpression('/https?:\/\/|bot[_-]?token|t\.me|оплач.*бот/iu',$notifications['html']);
        $exchange=$this->data['pages']['/owner/exchange']['html'];
        foreach(['существующие товары','CommerceML 2.x','не создаются','по 50 строк','не откатывает','только необработанные','100 ошибок'] as $text)self::assertStringContainsString($text,$exchange);
        self::assertStringContainsString('email, а не SMS',$this->data['pages']['/owner/buyers']['html']);
    }
}
