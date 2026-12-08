<?php
ob_start(); require __DIR__.'/admin-workspace-view.php'; $workspace=json_decode(ob_get_clean(),true,flags:JSON_THROW_ON_ERROR);
$catalog=json_decode(file_get_contents('/qa/admin-sidebar-account-20261208/catalog-before.json'),true,flags:JSON_THROW_ON_ERROR);
Yii::$app->user->setIdentity(new WorkspaceIdentity(77));
$view->params['projectMenuProjects']=$projects;
foreach(['sw_onboarding_hints'=>'hints','sw_onboarding_sections'=>'sections','sw_onboarding_steps'=>'steps'] as $table=>$key){
    $columns=[];foreach(array_keys($catalog[$key][0]) as $column)$columns[$column]=$column==='id'?'pk':'text';
    if ($table === 'sw_onboarding_steps') $columns['advance_on'] = "text DEFAULT 'next'";
    Yii::$app->db->createCommand()->createTable($table,$columns)->execute();
}
$hintData=$catalog['hints'][3];$hintData['id']=null;$hintData['title']='';$hintData['content']='';$hintData['selector']='';
$hint=new app\Modules\Onboarding\Infrastructure\YiiActiveRecord\OnboardingHintRecord($hintData);
$section=new app\Modules\Onboarding\Infrastructure\YiiActiveRecord\OnboardingSectionRecord($catalog['sections'][0]);
$editSection=new app\Modules\Onboarding\Infrastructure\YiiActiveRecord\OnboardingSectionRecord(['onboarding_id'=>1001,'is_active'=>true,'sort_order'=>1]);
$editStep=new app\Modules\Onboarding\Infrastructure\YiiActiveRecord\OnboardingStepRecord(['section_id'=>1,'is_active'=>true,'position'=>2,'sort_order'=>1]);
$onboarding=$onboardings[0];$onboarding->interaction_mode='informational';
$article=(object)['isNewRecord'=>true,'title'=>'','category_id'=>null,'html'=>'','is_active'=>true,'sort_order'=>1];
$pages=['/manager/onboarding'=>$workspace['list'],'/manager/onboarding/create'=>$workspace['form'],'/manager/onboarding/update'=>$workspace['form'],'/manager/instructions'=>$workspace['instructions']];
$renderHelp=static function(string $route,string $file,array $params)use($view,$controller,$activeProject):string{
    $view->clear();$controller->action=new yii\base\Action(substr($route,strlen('/manager/')),$controller);
    Yii::$app->request->setPathInfo(ltrim($route,'/'));Yii::$app->request->setUrl($route.'?projectId=1');
    $view->params['activeProject']=$activeProject;
    $content=$view->renderFile(dirname(__DIR__).'/src/Presentation/Http/View/manager/'.$file,$params,$controller);
    return $view->renderFile(dirname(__DIR__).'/src/Presentation/Http/View/layouts/smartius.php',compact('content'),$controller);
};
$common=['activeProject'=>$activeProject,'projects'=>$projects];
$pages['/manager/onboarding/hints']=$renderHelp('/manager/onboarding/hints','onboarding/hints.php',$common+['hints'=>[]]);
$hintParams=$common+['hint'=>$hint,'roles'=>[(object)['id'=>1,'name'=>'Посетитель']],'selectedRoleIds'=>[],'hintUrls'=>[],'urlBindingsEnabled'=>true,'instructions'=>[]];
$pages['/manager/onboarding/hint-create']=$renderHelp('/manager/onboarding/hint-create','onboarding/hint-form.php',$hintParams);
$hint->setOldAttributes($hint->attributes);
$pages['/manager/onboarding/hint-update']=$renderHelp('/manager/onboarding/hint-update','onboarding/hint-form.php',$hintParams);
$pages['/manager/onboarding/sections']=$renderHelp('/manager/onboarding/sections','onboarding/sections.php',$common+['onboarding'=>$onboarding,'sections'=>[],'editSection'=>$editSection,'sectionSteps'=>[],'urlBindingsEnabled'=>true]);
$pages['/manager/onboarding/steps']=$renderHelp('/manager/onboarding/steps','onboarding/steps.php',$common+['onboarding'=>$onboarding,'section'=>$section,'steps'=>[],'editStep'=>$editStep,'hints'=>[]]);
$articleParams=$common+['article'=>$article,'categories'=>[],'roles'=>[],'selectedRoleIds'=>[],'articleUrls'=>[],'urlBindingsEnabled'=>true,'rolesEnabled'=>true];
$pages['/manager/instructions/create']=$renderHelp('/manager/instructions/create','instructions/form.php',$articleParams);
$article->isNewRecord=false;
$pages['/manager/instructions/update']=$renderHelp('/manager/instructions/update','instructions/form.php',$articleParams);
$entry=json_decode(file_get_contents('/qa/entry-points-layout-qa.json'),true,flags:JSON_THROW_ON_ERROR);
$view->clear();Yii::$app->request->setPathInfo('manager/support/entry-points');Yii::$app->request->setUrl('/manager/support/entry-points?projectId=1');$view->params['activeProject']=$activeProject;
$pages['/manager/support/entry-points']=$view->renderFile(dirname(__DIR__).'/src/Presentation/Http/View/layouts/smartius.php',['content'=>$entry['html']],$controller);
echo json_encode($pages,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
