<?php
$root='/var/www/sitewidget';require $root.'/vendor/autoload.php';Dotenv\Dotenv::createImmutable($root)->load();
define('YII_ENV','prod');define('YII_DEBUG',false);require $root.'/vendor/yiisoft/yii2/Yii.php';Yii::setAlias('@app',$root);
$web=require $root.'/config/web.php';new yii\console\Application(['id'=>$web['id'],'basePath'=>$root,'components'=>['db'=>$web['components']['db'],'cache'=>$web['components']['cache']]]);
$key=(int)($_ENV['PK_WIDGET']??0);
if($key!==2||!filter_var($_ENV['ISADMINSCRIPT']??false,FILTER_VALIDATE_BOOLEAN))throw new RuntimeException('Admin SDK baseline changed');
$data=require $root.'/migrations/data/admin-entry-invocation-help-20261207.php';
if($data['selector']!=='#help-support-entry-invocation'||$data['url']!=='/manager/support/entry-points'||mb_strlen($data['content'])>500)throw new RuntimeException('Unexpected native hint definition');
$db=Yii::$app->db;
$db->transaction(function()use($db,$root,$key,$data){
    $db->createCommand("SET LOCAL lock_timeout='5s'")->execute();
    $settings=$db->createCommand('SELECT plan FROM support_settings WHERE public_key=:key FOR UPDATE',[':key'=>$key])->queryScalar();
    if(!app\Modules\Onboarding\Domain\OnboardingPlanLimit::forPlan((string)$settings)->urlBindingsEnabled)throw new RuntimeException('Existing admin plan does not allow URL bindings');
    $existing=$db->createCommand('SELECT * FROM sw_onboarding_hints WHERE public_key=:key ORDER BY id FOR UPDATE',[':key'=>$key])->queryAll();
    foreach($existing as $row)if($row['selector']===$data['selector'])throw new RuntimeException('Native help already exists');
    $dir=$root.'/runtime/private/admin-entry-native-help-20261207';if(!mkdir($dir,0700))throw new RuntimeException('Receipt directory exists');
    $write=static function(string $path,array $payload):void{$f=fopen($path,'x');if(!$f)throw new RuntimeException('Receipt exists');chmod($path,0600);$bytes=json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR);if(fwrite($f,$bytes)!==strlen($bytes)||!fflush($f)||!fsync($f))throw new RuntimeException('Receipt failed');fclose($f);};
    $write($dir.'/before.json',['publicKey'=>$key,'plan'=>$settings,'existingHints'=>$existing,'purpose'=>'Reuse standard SiteWidget admin help; insert only, no other project changes']);
    $hint=new app\Modules\Onboarding\Infrastructure\YiiActiveRecord\OnboardingHintRecord();
    $hint->setAttributes(['public_key'=>$key,'title'=>$data['title'],'content'=>$data['content'],'selector'=>$data['selector'],'position'=>2,'type'=>2,'view_type'=>'circle','icon_type'=>'question','icon_color'=>'#FBBF24','background_color'=>'#FFFFFF','theme'=>'light','trigger_type'=>'click','hide_after_view'=>false,'type_bind'=>false,'is_leftward'=>false,'standalone_enabled'=>true,'is_active'=>true,'autostart'=>0,'vision'=>0,'instruction_id'=>null,'left_offset'=>12,'top_offset'=>-6,'button_label'=>'','button_url'=>'','button_instruction_id'=>null],false);
    if(!$hint->save())throw new RuntimeException('Native hint validation failed');
    $url=new app\Modules\Onboarding\Infrastructure\YiiActiveRecord\OnboardingHintUrlRecord();$url->setAttributes(['hint_id'=>(int)$hint->id,'public_key'=>$key,'url'=>$data['url'],'include_children'=>false,'include_query'=>false],false);
    if(!$url->save(false))throw new RuntimeException('Native hint URL failed');
    foreach($existing as $row)if($db->createCommand('SELECT * FROM sw_onboarding_hints WHERE id=:id',[':id'=>$row['id']])->queryOne()!==$row)throw new RuntimeException('Existing hint changed');
    $write($dir.'/inserted.json',['hint'=>$hint->getAttributes(),'url'=>$url->getAttributes(),'rollbackPolicy'=>'Delete only these exact unchanged inserted rows, URL first; do not touch other hints']);
    echo json_encode(['insertedHintId'=>(int)$hint->id,'insertedUrlId'=>(int)$url->id,'publicKey'=>$key,'existingHintsChanged'=>0,'otherProjectsChanged'=>false],JSON_THROW_ON_ERROR),PHP_EOL;
});
