<?php
$root='/var/www/sitewidget';require $root.'/vendor/autoload.php';Dotenv\Dotenv::createImmutable($root)->load();
define('YII_ENV','prod');define('YII_DEBUG',false);require $root.'/vendor/yiisoft/yii2/Yii.php';Yii::setAlias('@app',$root);
$web=require $root.'/config/web.php';
new yii\console\Application(['id'=>$web['id'],'basePath'=>$root,'components'=>['db'=>$web['components']['db'],'cache'=>$web['components']['cache']]]);
$db=Yii::$app->db;$db->enableSchemaCache=false;
$version='m261207_000002_onboarding_invitation';
if($db->createCommand('SELECT COUNT(*) FROM migration WHERE version=:version',[':version'=>$version])->queryScalar()!=0)throw new RuntimeException('Migration already applied');
$before=$db->schema->getTableSchema('sw_onboardings',true)->columnNames;
if(array_intersect($before,['invitation_enabled','invitation_text']))throw new RuntimeException('Schema baseline changed');
$private=$root.'/runtime/private/common-features-20261207';
if(!is_dir($private)&&!mkdir($private,0700))throw new RuntimeException('Private directory failed');
$path=$private.'/migration.json';$f=fopen($path,'x');if(!$f)throw new RuntimeException('Receipt exists');chmod($path,0600);
fwrite($f,json_encode(['migration'=>$version,'beforeColumns'=>$before],JSON_THROW_ON_ERROR));fflush($f);fsync($f);fclose($f);
require $root.'/migrations/'.$version.'.php';
$db->transaction(function()use($db,$version,$before){
    $db->createCommand("SET LOCAL lock_timeout='5s'")->execute();
    (new $version(['db'=>$db]))->safeUp();
    $after=$db->schema->getTableSchema('sw_onboardings',true)->columnNames;
    if(array_values(array_diff($after,$before))!==['invitation_enabled','invitation_text']||array_diff($before,$after))throw new RuntimeException('Unexpected schema delta');
    if((int)$db->createCommand("SELECT COUNT(*) FROM sw_onboardings WHERE invitation_enabled=true OR invitation_text<>''")->queryScalar()!==0)throw new RuntimeException('Unexpected enabled invitation');
    $db->createCommand()->insert('migration',['version'=>$version,'apply_time'=>time()])->execute();
});
$db->enableSchemaCache=true;$db->schema->refreshTableSchema('sw_onboardings');
echo "PASS exact additive invitation migration; all invitation flags remain OFF\n";
