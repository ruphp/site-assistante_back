<?php
// Explicit owner-authorized update of the existing guide; never creates a tour.
$root='/var/www/sitewidget';require $root.'/vendor/autoload.php';Dotenv\Dotenv::createImmutable($root)->load();
define('YII_ENV','prod');define('YII_DEBUG',false);require $root.'/vendor/yiisoft/yii2/Yii.php';Yii::setAlias('@app',$root);
$web=require $root.'/config/web.php';
new yii\console\Application(['id'=>$web['id'],'basePath'=>$root,'components'=>['db'=>$web['components']['db'],'cache'=>$web['components']['cache']]]);
$db=Yii::$app->db;$checkOnly=getenv('SITEWIDGET_REVIEW_CHECK_ONLY')==='1';
$db->transaction(function()use($db,$root,$checkOnly){
    $db->createCommand("SET LOCAL lock_timeout='5s'")->execute();
    $tour=$db->createCommand('SELECT * FROM sw_onboardings WHERE id=5 AND public_key=14 FOR UPDATE')->queryOne();
    if(!$tour||$tour['title']!=='Обзор кабинета'||$tour['interaction_mode']!=='informational'||$tour['auto_start']||!$tour['is_active']||($tour['requires_before_step']??false)||$tour['is_blur'])throw new RuntimeException('Existing guide baseline changed');
    if(!$checkOnly&&!array_key_exists('requires_before_step',$tour))throw new RuntimeException('Compatibility migration is not ready');
    $steps=$db->createCommand('SELECT s.* FROM sw_onboarding_steps s JOIN sw_onboarding_sections p ON p.id=s.section_id WHERE p.id=7 AND p.onboarding_id=5 AND s.is_active=true ORDER BY s.id FOR UPDATE OF s')->queryAll();
    if(array_map('intval',array_column($steps,'id'))!==[17,18,19,20,21,22,23])throw new RuntimeException('Existing steps changed');
    $targets=[18=>'[data-help="owner.nav.sales"]',19=>'[data-help="owner.nav.storefront"]',20=>'[data-help="owner.nav.settings"]',22=>'[data-help="overview.launch"] > .launch-guide-heading'];
    $oldTargets=[18=>'[data-help="overview.navigation"]',19=>'[data-help="overview.navigation"]',20=>'[data-help="overview.navigation"]',22=>'[data-help="overview.launch"]'];
    foreach($steps as $step)if(isset($targets[(int)$step['id']])&&$step['selector']!==$oldTargets[(int)$step['id']])throw new RuntimeException('Navigation target baseline changed');
    $oldReference='«Первые шаги владельца магазина»';$newReference='«Первые 4 шага»';
    $copy=array_values(array_filter($steps,fn($step)=>(int)$step['id']===22))[0];
    if(substr_count($copy['text'],$oldReference)!==1||$db->createCommand('SELECT title FROM sw_onboardings WHERE id=6 AND public_key=14')->queryScalar()!=='Первые 4 шага')throw new RuntimeException('Referenced guide title baseline changed');
    $progress=$db->createCommand('SELECT * FROM sw_onboarding_progress WHERE public_key=14 AND onboarding_id=5 ORDER BY id FOR UPDATE')->queryAll();
    if($checkOnly){echo json_encode(['tourId'=>5,'stepIds'=>array_map('intval',array_column($steps,'id')),'progressRowsToReset'=>count($progress),'writes'=>false],JSON_THROW_ON_ERROR),PHP_EOL;return;}
    $path=$root.'/runtime/private/onboarding-lifecycle-20261207/existing5-before.json';
    $f=fopen($path,'x');if(!$f)throw new RuntimeException('Review receipt exists');chmod($path,0600);
    $bytes=json_encode(['tour'=>$tour,'steps'=>$steps,'progress'=>$progress,'purpose'=>'Owner requested three precise navigation groups and clearing all views of existing guide5'],JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);
    if(fwrite($f,$bytes)!==strlen($bytes)||!fflush($f)||!fsync($f))throw new RuntimeException('Backup receipt failed');fclose($f);
    $db->createCommand()->update('sw_onboardings',['requires_before_step'=>true,'is_blur'=>true],['id'=>5,'public_key'=>14])->execute();
    foreach($targets as $id=>$selector)$db->createCommand()->update('sw_onboarding_steps',['selector'=>$selector],['id'=>$id,'section_id'=>7,'selector'=>$oldTargets[$id]])->execute();
    $db->createCommand()->update('sw_onboarding_steps',['text'=>str_replace($oldReference,$newReference,$copy['text'])],['id'=>22,'section_id'=>7,'text'=>$copy['text']])->execute();
    $db->createCommand()->update('sw_onboarding_progress',['count_viewed'=>0,'count_unviewed'=>7,'is_finished'=>false,'updated_at'=>date('Y-m-d H:i:s')],['public_key'=>14,'onboarding_id'=>5])->execute();
    $afterTour=$db->createCommand('SELECT * FROM sw_onboardings WHERE id=5 AND public_key=14')->queryOne();
    foreach($tour as $key=>$value)if(!in_array($key,['requires_before_step','is_blur'],true)&&$afterTour[$key]!==$value)throw new RuntimeException('Unrelated guide field changed');
    if(!$afterTour['requires_before_step']||!$afterTour['is_blur'])throw new RuntimeException('Guide settings failed');
    $afterSteps=$db->createCommand('SELECT * FROM sw_onboarding_steps WHERE section_id=7 AND is_active=true ORDER BY id')->queryAll();
    foreach($steps as $index=>$step){$expected=$step;if(isset($targets[(int)$step['id']]))$expected['selector']=$targets[(int)$step['id']];if((int)$step['id']===22)$expected['text']=str_replace($oldReference,$newReference,$step['text']);if($afterSteps[$index]!==$expected)throw new RuntimeException('Unexpected step change');}
    $afterProgress=$db->createCommand('SELECT * FROM sw_onboarding_progress WHERE public_key=14 AND onboarding_id=5 ORDER BY id')->queryAll();
    if(count($afterProgress)!==count($progress))throw new RuntimeException('Progress rows changed concurrently');
    foreach($progress as $index=>$row){$after=$afterProgress[$index];foreach($row as $key=>$value)if(!in_array($key,['count_viewed','count_unviewed','is_finished','updated_at'],true)&&$after[$key]!==$value)throw new RuntimeException('Unexpected progress field change');if((int)$after['count_viewed']!==0||(int)$after['count_unviewed']!==7||$after['is_finished'])throw new RuntimeException('Progress reset failed');}
    $afterPath=$root.'/runtime/private/onboarding-lifecycle-20261207/existing5-after.json';$f=fopen($afterPath,'x');if(!$f)throw new RuntimeException('After receipt exists');chmod($afterPath,0600);$bytes=json_encode(['tour'=>$afterTour,'steps'=>$afterSteps,'progress'=>$afterProgress],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);if(fwrite($f,$bytes)!==strlen($bytes)||!fflush($f)||!fsync($f))throw new RuntimeException('After receipt failed');fclose($f);
    echo json_encode(['updatedExistingTour'=>5,'changedSelectorStepIds'=>array_keys($targets),'correctedTitleReferenceStepId'=>22,'resetProgressRows'=>count($progress),'createdTours'=>0,'autoStart'=>false,'otherToursChanged'=>false,'chatChanged'=>false],JSON_THROW_ON_ERROR),PHP_EOL;
});
