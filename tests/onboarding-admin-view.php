<?php
define('YII_ENABLE_ERROR_HANDLER',false);
set_exception_handler(static function(Throwable $e){fwrite(STDERR,(string)$e);exit(1);});
require __DIR__.'/interactive-bootstrap.php';
$runtime=sys_get_temp_dir().'/onboarding-admin-'.bin2hex(random_bytes(5));mkdir($runtime,0700);mkdir($runtime.'/assets',0700);
new yii\web\Application(['id'=>'onboarding-view-test','basePath'=>dirname(__DIR__),'runtimePath'=>$runtime,'components'=>[
 'db'=>['class'=>yii\db\Connection::class,'dsn'=>'sqlite::memory:'],
 'request'=>['cookieValidationKey'=>'isolated-render','enableCsrfValidation'=>false,'scriptFile'=>__FILE__,'scriptUrl'=>'/index.php'],
 'assetManager'=>['basePath'=>$runtime.'/assets','baseUrl'=>'/assets','bundles'=>['yii\web\JqueryAsset'=>false,'yii\web\YiiAsset'=>false]],
]]);
Yii::setAlias('@webroot',$runtime);Yii::setAlias('@web','/');
Yii::$app->db->createCommand()->createTable('sw_onboardings',[
 'id'=>'pk','public_key'=>'integer','title'=>'string','timeout'=>'integer','sort_order'=>'integer','is_active'=>'boolean','is_blur'=>'boolean','auto_start'=>'boolean','interaction_mode'=>'string','invitation_enabled'=>'boolean','invitation_text'=>'text','requires_before_step'=>'boolean',
])->execute();
$record=new app\Modules\Onboarding\Infrastructure\YiiActiveRecord\OnboardingRecord(['public_key'=>77,'title'=>'','timeout'=>0,'sort_order'=>100,'is_active'=>true,'is_blur'=>false,'auto_start'=>true,'interaction_mode'=>'informational','invitation_enabled'=>false,'invitation_text'=>'','requires_before_step'=>false]);
$activeProject=new app\Application\Panel\Dto\ClientProjectView(1,77,77,'Demo project','demo.test');
Yii::$app->request->setPathInfo('manager/onboarding/create');
Yii::$app->request->setUrl('/manager/onboarding/create?projectId=1');
$view=Yii::$app->view;
$html=$view->renderFile(dirname(__DIR__).'/src/Presentation/Http/View/manager/onboarding/form.php',['onboarding'=>$record,'structure'=>[],'roles'=>[],'selectedRoleIds'=>[],'projects'=>[$activeProject],'activeProject'=>$activeProject]);
$dom=new DOMDocument();@$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);$xpath=new DOMXPath($dom);
if($xpath->query('//nav[contains(@class,"sw-onboarding-nav")]//a')->length!==2)throw new RuntimeException('Navigation must contain two tabs only');
if($xpath->query('//*[contains(@class,"sw-form-footer")]//input[@name="Onboarding[is_active]"]')->length!==1)throw new RuntimeException('Enabled control must be in footer');
if($xpath->query('//input[@name="Onboarding[title]"]')->length!==1||$xpath->query('//select[@name="Onboarding[interaction_mode]"]')->length!==1)throw new RuntimeException('Existing form fields missing');
if($xpath->query('//*[@name="Onboarding[requires_before_step]"]')->length!==2)throw new RuntimeException('Developer option contract changed');
Yii::$app->request->setPathInfo('manager/onboarding/hints');
$hintsNav=$view->renderFile(dirname(__DIR__).'/src/Presentation/Http/View/manager/onboarding/_nav.php',compact('activeProject'));
if(!str_contains($hintsNav,'aria-current="page"')||!preg_match('/aria-current="page"[^>]*>Подсказки/u',$hintsNav))throw new RuntimeException('Hints tab not selected');
Yii::$app->request->setPathInfo('manager/onboarding');
$listHtml=$view->renderFile(dirname(__DIR__).'/src/Presentation/Http/View/manager/onboarding/index.php',['onboardings'=>[],'hintsCount'=>0,'activeProject'=>$activeProject,'projects'=>[$activeProject]]);
echo json_encode(['html'=>$html,'listHtml'=>$listHtml,'js'=>implode("\n",array_merge(...array_values($view->js?:[[]]))),'css'=>implode("\n",$view->css)],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
