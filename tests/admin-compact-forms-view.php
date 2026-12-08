<?php
ob_start();require __DIR__.'/admin-help-view.php';$pages=json_decode(ob_get_clean(),true,flags:JSON_THROW_ON_ERROR);
Yii::$app->db->createCommand()->createTable('users',['id'=>'pk','name'=>'text','email'=>'text','firm'=>'text'])->execute();
$pages['/manager/profile']=$renderHelp('/manager/profile','panel/profile.php',[
 'form'=>new app\Presentation\Http\Form\ManagerOwnerContactForm(),
 'accountUser'=>new app\Infrastructure\YiiActiveRecord\Users(['name'=>'Александр','email'=>'owner@example.test','firm'=>'Компания']),
 'avatarUrl'=>null,'telegramCode'=>'fixture','telegramLinked'=>false,'maxBot'=>['visible'=>false],
]);
$pages['/manager/project-create']=$renderHelp('/manager/project-create','panel/project-create.php',['canCreateProject'=>true,'projectLimit'=>app\Modules\Support\Domain\SupportPlanLimit::forPlan('pro')]);
$pages['/manager/operators']=$renderHelp('/manager/operators','panel/operators.php',[
 'operators'=>[],'form'=>new app\Presentation\Http\Form\ManagerOperatorForm(),'ownerForm'=>new app\Presentation\Http\Form\ManagerOwnerContactForm(),
 'operatorLimit'=>5,'telegramCodes'=>[],'canCreateOperators'=>true,'projects'=>$projects,
]);
$columns=['id'=>'pk'];foreach((new app\Infrastructure\YiiActiveRecord\Params())->rules() as $rule)foreach((array)$rule[0] as $attribute)$columns[$attribute]=in_array($attribute,['public_key','leftbutton','button_vertical_percent'],true)?'integer':'text';
Yii::$app->db->createCommand()->createTable('params',$columns)->execute();
$params=new app\Infrastructure\YiiActiveRecord\Params(['public_key'=>77,'leftbutton'=>0,'domain'=>'example.test','button_vertical_percent'=>50]);
$pages['/manager/params']=$renderHelp('/manager/params','panel/settings.php',[
 'params'=>$params,'activeProject'=>$activeProject,'moduleAccess'=>new app\Domain\Client\ClientModuleAccess([]),
 'code'=>yii\helpers\Html::encode(app\Infrastructure\YiiActiveRecord\Params::getCode(77,'https://widget.test','https://widget.test/static','https://widget.test/custom')),
]);
$pages['/manager/designe']=$renderHelp('/manager/designe','panel/designe.php',['params'=>$params,'branding'=>['canDisable'=>true,'enabled'=>true],'activeProject'=>$activeProject]);
Yii::$app->db->createCommand()->createTable('sw_survey_forms',['id'=>'pk','public_key'=>'integer','title'=>'text','question_count'=>'integer','sort_order'=>'integer','is_active'=>'boolean','is_important'=>'boolean','date_start'=>'text','date_finish'=>'text'])->execute();
$survey=new app\Modules\Surveys\Infrastructure\YiiActiveRecord\SurveyFormRecord(['public_key'=>77,'title'=>'','question_count'=>1,'sort_order'=>1,'is_active'=>true,'is_important'=>false]);
$pages['/manager/surveys/create']=$renderHelp('/manager/surveys/create','surveys/form.php',$common+['survey'=>$survey,'questions'=>[],'roles'=>[],'selectedRoleIds'=>[],'surveyUrls'=>[],'urlBindingsEnabled'=>true]);
foreach(app\Modules\Support\Application\SupportSettingsSection::cases() as $section){
 if(!in_array($section->value,['messages','schedule','auto-open','notifications'],true))continue;
 $view->clear();$view->params['activeProject']=$activeProject;
 $settings=new app\Modules\Support\Domain\SupportSettings(77);
 $content=$view->renderFile(dirname(__DIR__).'/src/Modules/Support/Presentation/Http/View/manager/settings.php',[
 'activeProject'=>$activeProject,'section'=>$section,'settings'=>$settings,'limit'=>app\Modules\Support\Domain\SupportPlanLimit::forPlan('pro'),
 'managerQuestions'=>[],'managerRecipients'=>[],'defaultNotificationEmail'=>'owner@example.test',
 ],$controller);
 $pages['/manager/support?section='.$section->value]=$view->renderFile(dirname(__DIR__).'/src/Presentation/Http/View/layouts/smartius.php',compact('content'),$controller);
}
echo json_encode($pages,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
