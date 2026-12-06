<?php
if(PHP_SAPI!=='cli')exit(1);
$root='/var/www/sitewidget';
require $root.'/vendor/autoload.php';Dotenv\Dotenv::createImmutable($root)->load();
define('YII_ENV','prod');define('YII_DEBUG',false);require $root.'/vendor/yiisoft/yii2/Yii.php';Yii::setAlias('@app',$root);
$web=require $root.'/config/web.php';new yii\console\Application(['id'=>$web['id'],'basePath'=>$root,'components'=>['db'=>$web['components']['db']]]);
$db=Yii::$app->db;
$rows=function(bool $lock=false)use($db){
 $suffix=$lock?' FOR UPDATE':'';
 return ['tour'=>$db->createCommand('SELECT * FROM sw_onboardings WHERE id=6 AND public_key=14'.$suffix)->queryOne(),'section'=>$db->createCommand('SELECT * FROM sw_onboarding_sections WHERE id=8 AND onboarding_id=6'.$suffix)->queryOne(),'steps'=>$db->createCommand('SELECT * FROM sw_onboarding_steps WHERE section_id=8 ORDER BY id'.$suffix)->queryAll()];
};
$expected=json_decode(file_get_contents($root.'/runtime/private/interactive-cba6585/pilot-receipt.json'),true,32,JSON_THROW_ON_ERROR)['after'];
$operation=$argv[1]??'--snapshot';
if(!in_array($operation,['--snapshot','--apply','--rollback'],true))throw new RuntimeException('Unknown operation');
$dir=$root.'/runtime/private/interactive-cba6585';
if($operation==='--rollback'){
 $record=json_decode(file_get_contents($dir.'/overview-scope-receipt.json'),true,32,JSON_THROW_ON_ERROR);
 $db->transaction(function()use($db,$rows,$record){
  $actual=$rows(true);
  if($actual===$record['before']){echo "Already restored\n";return;}
  if($actual!==$record['after']||$actual['tour']['id']!==6||$actual['tour']['public_key']!==14||$actual['section']['id']!==8||array_column($actual['steps'],'id')!==[24,25,26,27])throw new RuntimeException('Post-change edit prevents rollback');
  $db->createCommand()->update('sw_onboarding_sections',['include_children'=>$record['before']['section']['include_children']],['id'=>8,'onboarding_id'=>6])->execute();
  foreach($record['before']['steps'] as $step)$db->createCommand()->update('sw_onboarding_steps',['selector'=>$step['selector']],['id'=>$step['id'],'section_id'=>8])->execute();
  if($rows()!==$record['before'])throw new RuntimeException('Rollback verification failed');
  echo "Overview scope restored\n";
 });exit;
}
$verify=function(array $current)use($expected){
 foreach(['tour','section','steps'] as $kind){
  $actual=$kind==='steps'?$current[$kind]:[$current[$kind]];$want=$kind==='steps'?$expected[$kind]:[$expected[$kind]];
  if(count($actual)!==count($want))throw new RuntimeException('Scope structure differs');
  foreach($want as $i=>$row)foreach($row as $field=>$value)if($actual[$i][$field]!==$value)throw new RuntimeException('Pilot baseline differs');
 }
 if($current['section']['url']!=='/owner'||!$current['tour']['auto_start']||$current['tour']['interaction_mode']!=='interactive')throw new RuntimeException('Unexpected tour scope');
};
if($operation==='--snapshot'){$result=$rows();$verify($result);echo json_encode($result,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR),PHP_EOL;exit;}
$baseline=json_decode(file_get_contents($dir.'/overview-scope-before.json'),true,32,JSON_THROW_ON_ERROR);
$db->transaction(function()use($db,$rows,$verify,$baseline,$dir){
 $before=$rows(true);$verify($before);if($before!==$baseline)throw new RuntimeException('Concurrent tour edit');
 $after=$before;$after['section']['include_children']=false;
 $targets=['overview.details','overview.products','overview.appearance','overview.publication'];
 foreach($after['steps'] as $i=>&$step)$step['selector']='[data-help="'.$targets[$i].'"]';unset($step);
 $record=['purpose'=>'overview-only targets; no completion/history reset','before'=>$before,'after'=>$after,'createdAt'=>gmdate('c')];
 $f=fopen($dir.'/overview-scope-receipt.json','x');if(!$f)throw new RuntimeException('Receipt exists');chmod($dir.'/overview-scope-receipt.json',0600);
 $bytes=json_encode($record,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
 if(fwrite($f,$bytes)!==strlen($bytes)||!fflush($f)||!fsync($f))throw new RuntimeException('Receipt write failed');fclose($f);
 $section=app\Modules\Onboarding\Infrastructure\YiiActiveRecord\OnboardingSectionRecord::findOne(8);$section->updateAttributes(['include_children'=>false]);
 foreach($after['steps'] as $step){$model=app\Modules\Onboarding\Infrastructure\YiiActiveRecord\OnboardingStepRecord::findOne($step['id']);$model->updateAttributes(['selector'=>$step['selector']]);}
 if($rows()!==$after)throw new RuntimeException('Unexpected post-update field difference');
 echo json_encode(['applied'=>true,'sectionId'=>8,'stepIds'=>[24,25,26,27],'fieldsChanged'=>5,'historyChanged'=>false],JSON_THROW_ON_ERROR),PHP_EOL;
});
