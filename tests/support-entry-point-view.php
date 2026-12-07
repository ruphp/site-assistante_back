<?php
define('YII_ENABLE_ERROR_HANDLER',false);
set_exception_handler(function(Throwable $e){fwrite(STDERR,(string)$e);exit(1);});
require __DIR__.'/interactive-bootstrap.php';
$runtime=sys_get_temp_dir().'/entry-point-docs-'.bin2hex(random_bytes(4));mkdir($runtime,0700);mkdir($runtime.'/assets',0700);
new yii\web\Application(['id'=>'entry-point-view-test','basePath'=>dirname(__DIR__),'runtimePath'=>$runtime,'components'=>[
 'request'=>['cookieValidationKey'=>'isolated-test','enableCsrfValidation'=>false,'scriptFile'=>__FILE__,'scriptUrl'=>'/index.php'],
 'assetManager'=>['basePath'=>$runtime.'/assets','baseUrl'=>'/assets','bundles'=>['yii\web\JqueryAsset'=>false,'yii\web\YiiAsset'=>false,'yii\widgets\ActiveFormAsset'=>false]],
]]);
Yii::setAlias('@webroot',$runtime);Yii::setAlias('@web','/');
$view=Yii::$app->view;
$point=new app\Modules\Support\Domain\SupportEntryPoint(id:7,publicKey:77,title:'Готовый вопрос',description:'Уточните вопрос',responseType:'question');
$html=$view->renderFile(dirname(__DIR__).'/src/Modules/Support/Presentation/Http/View/manager/entry-points.php',[
 'entryPoints'=>[$point],'managerQuestions'=>[],'limit'=>app\Modules\Support\Domain\SupportPlanLimit::forPlan('pro'),'plan'=>'pro','instructions'=>[],'activeProject'=>(object)['id'=>1],
]);
if(!str_contains($html,'ID обращения: 7')||!str_contains($html,'window.SiteWidget.api.openSupportEntryPoint(7);')||!str_contains($html,'data-support-entry-copy'))throw new RuntimeException('Missing human-readable usage controls');
echo json_encode(['html'=>$html,'js'=>implode("\n",array_filter($view->js[yii\web\View::POS_READY]??[],fn($js)=>str_contains($js,'function toggleEntryPointInstruction')))],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),PHP_EOL;
