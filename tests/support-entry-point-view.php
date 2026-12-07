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
if(!str_contains($html,'Вызов кнопки из кода сайта')||str_contains($html,'Вызов с кнопки на сайте'))throw new RuntimeException('Unexpected function-call label');
$checkLayout=static function(string $markup,bool $canCreate,int $cards):void{
    $dom=new DOMDocument();@$dom->loadHTML('<?xml encoding="utf-8" ?>'.$markup);$xpath=new DOMXPath($dom);
    $help="contains(concat(' ',normalize-space(@class),' '),' sw-entry-point-action-help ')";
    $card="contains(concat(' ',normalize-space(@class),' '),' sw-entry-point-card ')";
    if($xpath->query('//div['.$card.']')->length!==$cards||$xpath->query('//div['.$card.']//div['.$help.']')->length!==0)throw new RuntimeException('Card explanations or card count changed');
    if($xpath->query('//div['.$help.']')->length!==($canCreate?1:0))throw new RuntimeException('Creation explanation count changed');
    if($canCreate){$ids=$xpath->query('//form//input[@name="SupportEntryPoint[id]"]');if(!$ids->length||$ids->item(0)->getAttribute('value')!=='')throw new RuntimeException('Creation form is not first');}
};
$checkLayout($html,true,1);
foreach([[],array_map(static fn($id)=>new app\Modules\Support\Domain\SupportEntryPoint(id:$id,publicKey:77,title:'Existing button',responseType:'visitor_question'),range(7,11))] as $points){
    $markup=$view->renderFile(dirname(__DIR__).'/src/Modules/Support/Presentation/Http/View/manager/entry-points.php',['entryPoints'=>$points,'managerQuestions'=>[],'limit'=>app\Modules\Support\Domain\SupportPlanLimit::forPlan('pro'),'plan'=>'pro','instructions'=>[],'activeProject'=>(object)['id'=>1]]);
    $checkLayout($markup,count($points)<5,count($points));
}
echo json_encode(['html'=>$html,'js'=>implode("\n",array_filter($view->js[yii\web\View::POS_READY]??[],fn($js)=>str_contains($js,'function toggleEntryPointInstruction')))],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),PHP_EOL;
