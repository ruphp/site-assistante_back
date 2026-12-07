<?php
$root='/var/www/sitewidget';require $root.'/vendor/autoload.php';Dotenv\Dotenv::createImmutable($root)->load();
define('YII_ENV','prod');define('YII_DEBUG',false);require $root.'/vendor/yiisoft/yii2/Yii.php';Yii::setAlias('@app',$root);
$web=require $root.'/config/web.php';new yii\console\Application(['id'=>$web['id'],'basePath'=>$root,'components'=>['db'=>$web['components']['db'],'cache'=>$web['components']['cache']]]);
$db=Yii::$app->db;$phase=getenv('SW_UUID_PHASE')?:'check';$dir=$root.'/runtime/private/standard-user-uuid-20261208';
$write=static function(string $path,array $data):void{$f=fopen($path,'x');if(!$f)throw new RuntimeException('Receipt exists');chmod($path,0600);$bytes=json_encode($data,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);if(fwrite($f,$bytes)!==strlen($bytes)||!fflush($f)||!fsync($f))throw new RuntimeException('Receipt failed');fclose($f);};
if($phase==='prepare'){
 $row=$db->createCommand('SELECT * FROM params WHERE public_key=14')->queryOne();
 if(!$row||(int)$row['is_uuid']!==0)throw new RuntimeException('Unexpected project mode');
 if((int)$db->createCommand("SELECT COUNT(*) FROM sw_onboarding_progress WHERE public_key=14 AND visitor_key LIKE 'user:%'")->queryScalar()!==0)throw new RuntimeException('Existing user progress requires review');
 if(!mkdir($dir,0700))throw new RuntimeException('Private backup exists');$write($dir.'/before.json',['project'=>14,'params'=>$row,'purpose'=>'Existing UUID-users checkbox only; no history conversion']);
 echo json_encode(['prepared'=>true,'backupSha256'=>hash_file('sha256',$dir.'/before.json')]),PHP_EOL;exit;
}
if($phase==='apply'){
 $before=json_decode(file_get_contents($dir.'/before.json'),true,512,JSON_THROW_ON_ERROR)['params'];
 $db->transaction(function()use($db,$before,$write,$dir){
  $db->createCommand("SET LOCAL lock_timeout='5s'")->execute();
  $current=$db->createCommand('SELECT * FROM params WHERE public_key=14 FOR UPDATE')->queryOne();
  if($current!==$before||(int)$current['is_uuid']!==0)throw new RuntimeException('Project baseline changed');
  $history=$db->createCommand('SELECT * FROM sw_onboarding_progress WHERE public_key=14 ORDER BY id')->queryAll();
  if($db->createCommand()->update('params',['is_uuid'=>1],['public_key'=>14,'is_uuid'=>0])->execute()!==1)throw new RuntimeException('CAS failed');
  $after=$db->createCommand('SELECT * FROM params WHERE public_key=14')->queryOne();$expected=$before;$expected['is_uuid']=$after['is_uuid'];
  if((int)$after['is_uuid']!==1||$after!==$expected||$history!==$db->createCommand('SELECT * FROM sw_onboarding_progress WHERE public_key=14 ORDER BY id')->queryAll())throw new RuntimeException('Unexpected delta');
  $write($dir.'/after.json',['params'=>$after,'historyWrites'=>0,'existingProgressRows'=>count($history)]);
 });
 // Invalidate only the two ordinary project-14 query caches, not all clients.
 $queries=[app\Infrastructure\YiiActiveRecord\Params::find()->select('is_uuid')->where(['public_key'=>14]),app\Infrastructure\YiiActiveRecord\Params::find()->select('params.*,users.status')->innerJoin('users','users.id = params.public_key')->where(['users.public_key'=>14])];
 $keyMethod=new ReflectionMethod(yii\db\Command::class,'getCacheKey');$keyMethod->setAccessible(true);
 foreach($queries as $query){$cmd=$query->createCommand();Yii::$app->cache->delete($keyMethod->invoke($cmd,'fetch',null,''));}
}
$mode=(int)app\Infrastructure\YiiActiveRecord\Params::find()->select('is_uuid')->where(['public_key'=>14])->cache(3600)->one()->is_uuid;
$config=app\Infrastructure\YiiActiveRecord\Params::getWidgetParam(14);
if($phase==='apply'&&($mode!==1||(int)$config['is_uuid']!==1))throw new RuntimeException('Cached UUID mode did not refresh');
echo json_encode(['project'=>14,'is_uuid'=>$mode,'widgetMode'=>(int)$config['is_uuid'],'historyWrites'=>0]),PHP_EOL;
