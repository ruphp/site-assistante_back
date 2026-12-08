<?php
$root='/var/www/sitewidget';require$root.'/vendor/autoload.php';Dotenv\Dotenv::createImmutable($root)->load();define('YII_ENV','prod');define('YII_DEBUG',false);require$root.'/vendor/yiisoft/yii2/Yii.php';Yii::setAlias('@app',$root);
$web=require$root.'/config/web.php';new yii\console\Application(['id'=>'project-tour-config','basePath'=>$root,'components'=>['db'=>$web['components']['db']]]);$db=Yii::$app->db;
$plan=json_decode(file_get_contents('/tmp/admin-project-tour-plan.json'),true,flags:JSON_THROW_ON_ERROR);$file='/tmp/admin-project-tour-config-before.json';
$snapshot=function()use($db){$out=[];foreach(['tours'=>'SELECT * FROM sw_onboardings WHERE public_key=2 AND id BETWEEN 19 AND 24 ORDER BY id','sections'=>'SELECT s.* FROM sw_onboarding_sections s WHERE s.onboarding_id BETWEEN 19 AND 24 ORDER BY s.id','steps'=>'SELECT p.* FROM sw_onboarding_steps p JOIN sw_onboarding_sections s ON s.id=p.section_id WHERE s.onboarding_id BETWEEN 19 AND 24 ORDER BY p.id']as$key=>$sql)$out[$key]=$db->createCommand($sql)->queryAll();return$out;};
$progress=fn()=>$db->createCommand("SELECT md5(COALESCE(string_agg(row_to_json(t)::text,'' ORDER BY id),'')) FROM sw_onboarding_progress t")->queryScalar();
$tx=$db->beginTransaction(yii\db\Transaction::REPEATABLE_READ);try{
 if(($argv[1]??'prepare')==='prepare'){
  $db->createCommand('SET TRANSACTION READ ONLY')->execute();$before=$snapshot();
  if(count($before['tours'])!==6||count($before['sections'])!==6||count($plan)!==6)throw new RuntimeException('Unexpected tour structure');
  if(file_exists($file))throw new RuntimeException('Backup exists');
  file_put_contents($file,json_encode($before,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));chmod($file,0600);$tx->rollBack();echo hash_file('sha256',$file);exit;
 }
 $db->createCommand('SELECT pg_advisory_xact_lock(209121002)')->execute();$before=json_decode(file_get_contents($file),true,flags:JSON_THROW_ON_ERROR);
 if($before!==$snapshot())throw new RuntimeException('Catalog CAS failed');$history=$progress();$firstIds=[];$newSections=[];
 foreach($plan as$i=>$item){
  $id=19+$i;$tour=array_values(array_filter($before['tours'],fn($row)=>(int)$row['id']===$id))[0]??null;
  $section=array_values(array_filter($before['sections'],fn($row)=>(int)$row['onboarding_id']===$id))[0]??null;
  if(!$tour||!$section||$tour['title']!==$item['title']||$section['url']!==$item['url'])throw new RuntimeException('Unexpected guide');
  $steps=array_values(array_filter($before['steps'],fn($row)=>(int)$row['section_id']===(int)$section['id']));usort($steps,fn($a,$b)=>[(int)$a['sort_order'],(int)$a['id']]<=>[(int)$b['sort_order'],(int)$b['id']]);
  if(count($steps)!==count($item['steps'])||!str_contains($steps[0]['selector'],'href="/manager"')||$steps[0]['advance_on']!=='next')throw new RuntimeException('Unexpected first step');
  $url='/manager?onboardingPath='.rawurlencode($item['url']);if($url!==$item['entry_url'])throw new RuntimeException('Bad configured URL');
  $sid=(int)$db->createCommand('INSERT INTO sw_onboarding_sections(onboarding_id,title,url,include_children,include_query,sort_order,is_active) VALUES(:id,:title,:url,FALSE,TRUE,:sort,TRUE) RETURNING id',[':id'=>$id,':title'=>'Выбор проекта',':url'=>$url,':sort'=>(int)$section['sort_order']-10])->queryScalar();
  $stepId=(int)$steps[0]['id'];$firstIds[]=$stepId;$newSections[]=$sid;
  if($db->createCommand()->update('sw_onboarding_steps',['section_id'=>$sid,'selector'=>$item['steps'][0][0],'text'=>$item['steps'][0][1],'advance_on'=>'target_link'],['id'=>$stepId,'section_id'=>$section['id']])->execute()!==1)throw new RuntimeException('Unexpected step update');
 }
 $after=$snapshot();if($after['tours']!==$before['tours']||count($after['sections'])!==12||count($after['steps'])!==count($before['steps'])||$progress()!==$history)throw new RuntimeException('Protected tour/history changed');
 foreach($before['sections']as$row)if(!in_array($row,$after['sections'],true))throw new RuntimeException('Old section changed');
 foreach($before['steps']as$row)if(!in_array((int)$row['id'],$firstIds,true)&&!in_array($row,$after['steps'],true))throw new RuntimeException('Other step changed');
 $tx->commit();echo json_encode(['status'=>'PASS','sameTourIds'=>range(19,24),'movedStepIds'=>$firstIds,'newSectionIds'=>$newSections,'stepCountPreserved'=>count($after['steps']),'progressUnchanged'=>true]);
}catch(Throwable$e){if($tx->isActive)$tx->rollBack();throw$e;}
