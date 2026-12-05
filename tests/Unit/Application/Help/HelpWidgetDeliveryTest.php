<?php

namespace tests\Unit\Application\Help;

use app\Presentation\Http\Controller\api\HelpWidgetController;
use PHPUnit\Framework\TestCase;
use Yii;

final class HelpWidgetDeliveryTest extends TestCase
{
    private string $root;
    private string $hash;
    private string $javascript='window.providerWidgetFixture=true;';
    protected function setUp():void
    {
        $this->root=sys_get_temp_dir().'/widget-delivery-'.bin2hex(random_bytes(8));mkdir($this->root.'/config',0700,true);mkdir($this->root.'/web/static/sitewidget-widget',0700,true);
        $this->hash=hash('sha256',$this->javascript);
        file_put_contents($this->root.'/config/help-widget-builds.php','<?php return '.var_export(['current'=>$this->hash,'approved'=>[$this->hash]],true).';');
        file_put_contents($this->root.'/web/static/sitewidget-widget/'.$this->hash.'.js',$this->javascript);
        new \yii\web\Application(['id'=>'widget-delivery-test','basePath'=>$this->root,'components'=>['request'=>['cookieValidationKey'=>'test','scriptFile'=>__FILE__,'scriptUrl'=>'/index.php']]]);
    }
    protected function tearDown():void
    {
        Yii::$app->errorHandler->unregister();Yii::$app=null;unset($_SERVER['REQUEST_METHOD']);
        unlink($this->root.'/config/help-widget-builds.php');unlink($this->root.'/web/static/sitewidget-widget/'.$this->hash.'.js');
        foreach(['/web/static/sitewidget-widget','/web/static','/web','/config',''] as $path)rmdir($this->root.$path);
    }
    private function request(array $query=[],string $method='GET'):HelpWidgetController
    {
        $_SERVER['REQUEST_METHOD']=$method;Yii::$app->request->setQueryParams($query);return new HelpWidgetController('help-widget',Yii::$app);
    }
    public function testStableEntryIsRevalidatedJavascriptWithPublicCors():void
    {
        $response=$this->request()->actionScript();self::assertSame($this->javascript,$response->content);self::assertSame('raw',$response->format);
        self::assertSame('application/javascript; charset=utf-8',$response->headers->get('Content-Type'));self::assertSame('*',$response->headers->get('Access-Control-Allow-Origin'));
        self::assertSame('public, max-age=0, must-revalidate',$response->headers->get('Cache-Control'));
    }
    public function testPinnedEntryIsImmutableAndHeadHasNoBody():void
    {
        $response=$this->request(['v'=>$this->hash],'HEAD')->actionScript();self::assertSame('',$response->content);self::assertStringContainsString('immutable',$response->headers->get('Cache-Control'));
    }
    public function testMatchingEtagReturnsNotModified():void
    {
        $controller=$this->request();Yii::$app->request->headers->set('If-None-Match','"'.$this->hash.'"');$response=$controller->actionScript();self::assertSame(304,$response->statusCode);self::assertSame('',$response->content);
    }
    public function testIdentityOrOtherQueryIsRejected():void
    {
        $this->expectException(\yii\web\BadRequestHttpException::class);$this->request(['userId'=>'private'])->actionScript();
    }
    public function testPostIsRejected():void
    {
        $this->expectException(\yii\web\MethodNotAllowedHttpException::class);$this->request([],'POST')->actionScript();
    }
    public function testUnknownVersionCannotSelectAnArbitraryFile():void
    {
        $this->expectException(\yii\web\NotFoundHttpException::class);$this->request(['v'=>str_repeat('a',64)])->actionScript();
    }
    public function testTamperedAssetFailsClosed():void
    {
        file_put_contents($this->root.'/web/static/sitewidget-widget/'.$this->hash.'.js','tampered');
        $this->expectException(\yii\web\NotFoundHttpException::class);$this->request()->actionScript();
    }
}
