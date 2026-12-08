<?php
ob_start(); require __DIR__.'/admin-workspace-view.php'; ob_end_clean();
use app\Infrastructure\YiiActiveRecord\Params;
$columns=['id'=>'pk'];
foreach((new Params())->rules() as $rule)foreach((array)$rule[0] as $attribute)if($attribute!=='button_vertical_percent')$columns[$attribute]=in_array($attribute,['public_key','leftbutton'],true)?'integer':'text';
Yii::$app->db->createCommand()->createTable('params',$columns)->execute();
Yii::$app->db->createCommand()->insert('params',['public_key'=>77,'leftbutton'=>0,'domain'=>'example.test'])->execute();
require dirname(__DIR__).'/migrations/m261208_000001_widget_button_vertical_percent.php';
ob_start();$migration=new m261208_000001_widget_button_vertical_percent(['db'=>Yii::$app->db]);$migration->up();ob_end_clean();
Yii::$app->db->schema->refreshTableSchema('params');
$legacy=Params::find()->where(['public_key'=>77])->one();
if($legacy->domain!=='example.test'||$legacy->button_vertical_percent!==null)throw new RuntimeException('Migration changed existing settings');
foreach([null,'',0,10,50,100,'20'] as $value){$model=new Params(['public_key'=>77,'button_vertical_percent'=>$value]);if(!$model->validate(['button_vertical_percent']))throw new RuntimeException('Valid percentage rejected');}
foreach([-10,5,15,101,110,'bad',['10']] as $value){$model=new Params(['public_key'=>77,'button_vertical_percent'=>$value]);if($model->validate(['button_vertical_percent']))throw new RuntimeException('Invalid percentage accepted');}
$repository=new app\Infrastructure\Panel\YiiAssistantParamsRepository();
if(!$repository->saveFromPost($legacy,['Params'=>['public_key'=>999,'button_vertical_percent'=>'0']],77))throw new RuntimeException('Saving zero failed');
$saved=Params::find()->where(['public_key'=>77])->one();
if((int)$saved->button_vertical_percent!==0||$saved->domain!=='example.test'||Params::find()->where(['public_key'=>999])->exists())throw new RuntimeException('Project isolation or settings preservation failed');
if($repository->saveFromPost($saved,['Params'=>['button_vertical_percent'=>15]],77))throw new RuntimeException('Invalid step saved');
if((int)Params::find()->where(['public_key'=>77])->one()->button_vertical_percent!==0)throw new RuntimeException('Invalid save changed database');
Yii::$app->user->setIdentity(new WorkspaceIdentity(77));$view->params['projectMenuProjects']=[$activeProject];
$controller=new app\Presentation\Http\Controller\ManagerController('manager',Yii::$app);$controller->action=new yii\base\Action('designe',$controller);Yii::$app->controller=$controller;
Yii::$app->request->setPathInfo('manager/designe');Yii::$app->request->setUrl('/manager/designe?projectId=1');
$pages=[];
foreach([null,0,50,100] as $value){
 $view->clear();$view->params['activeProject']=$activeProject;$params=new Params(['public_key'=>77,'leftbutton'=>0,'button_vertical_percent'=>$value]);
 $content=$view->renderFile(dirname(__DIR__).'/src/Presentation/Http/View/manager/panel/designe.php',['params'=>$params,'branding'=>['canDisable'=>false,'enabled'=>true],'activeProject'=>$activeProject],$controller);
 $js=implode("\n",array_values($view->js[yii\web\View::POS_READY]??[]));
 $html=$view->renderFile(dirname(__DIR__).'/src/Presentation/Http/View/layouts/smartius.php',compact('content'),$controller);
 $pages[$value===null?'default':(string)$value]=compact('html','js');
}
echo json_encode(['pages'=>$pages,'migration'=>'PASS nullable/no-backfill','validation'=>'PASS min/max/step/empty'],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
