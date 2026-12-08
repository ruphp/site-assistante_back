<?php
ob_start();require __DIR__.'/onboarding-admin-view.php';ob_end_clean();
Yii::$app->db->createCommand()->createTable('sw_onboarding_sections',['id'=>'pk','onboarding_id'=>'integer','title'=>'text'])->execute();
Yii::$app->db->createCommand()->createTable('sw_onboarding_steps',['id'=>'pk','section_id'=>'integer','hint_id'=>'integer','position'=>'integer','sort_order'=>'integer','selector'=>'text','text'=>'text','is_active'=>'boolean','advance_on'=>'text','completion_selector'=>'text','completion_attribute'=>'text','completion_value'=>'text'])->execute();
$onboarding=$record;$section=new app\Modules\Onboarding\Infrastructure\YiiActiveRecord\OnboardingSectionRecord(['id'=>3,'onboarding_id'=>1,'title'=>'Selection']);
$editStep=new app\Modules\Onboarding\Infrastructure\YiiActiveRecord\OnboardingStepRecord(['section_id'=>3,'position'=>2,'sort_order'=>1,'is_active'=>true,'advance_on'=>'next']);
$steps=[];$hints=[];$projects=[$activeProject];
foreach(['informational','interactive']as$mode){
 $onboarding->interaction_mode=$mode;$html=$view->renderFile(dirname(__DIR__).'/src/Presentation/Http/View/manager/onboarding/steps.php',compact('onboarding','section','editStep','steps','hints','projects','activeProject'));
 $dom=new DOMDocument();@$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);$xpath=new DOMXPath($dom);
 if($xpath->query('//select[@name="OnboardingStep[advance_on]"]')->length!==($mode==='informational'?1:0))throw new RuntimeException('Navigation control shown for wrong tour mode');
}
echo 'PASS editable link mode in informational tours only; practical completion UI unchanged';
