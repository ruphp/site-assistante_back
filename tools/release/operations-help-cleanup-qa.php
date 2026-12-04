<?php
define('YII_DEBUG',false);define('YII_ENV','prod');chdir('/var/www/sitewidget');
require 'vendor/autoload.php';Dotenv\Dotenv::createImmutable(getcwd())->load();require 'vendor/yiisoft/yii2/Yii.php';
$config=require 'config/console.php';$config['components']['db']['enableSchemaCache']=false;new yii\console\Application($config);
$actor=new app\Application\Help\HelpActor(14,'shopsbox-owner','ef000000-0000-4000-8000-000000000001','ef000000-0000-4000-8000-000000000002');
Yii::$app->db->transaction(function()use($actor){
    Yii::$app->db->createCommand()->delete('sw_onboarding_progress',['public_key'=>14,'visitor_key'=>$actor->visitorKey])->execute();
    foreach(['sw_help_article_receipts','sw_help_event_receipts'] as $table)Yii::$app->db->createCommand()->delete($table,['public_key'=>14,'profile'=>'shopsbox-owner','context_key'=>$actor->contextKey])->execute();
});
echo "Synthetic operations-help actor rows cleaned only.\n";
