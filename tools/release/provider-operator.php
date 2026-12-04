<?php
declare(strict_types=1);
chdir('/var/www/sitewidget');
define('YII_DEBUG',false);define('YII_ENV','prod');
require 'vendor/autoload.php';
Dotenv\Dotenv::createImmutable(getcwd())->load();
require 'vendor/yiisoft/yii2/Yii.php';
$config=require 'config/console.php';
$config['components']['db']['enableSchemaCache']=false;
new yii\console\Application($config);
$db=Yii::$app->db;
$directory=getcwd().'/runtime/help-release-8b31f64';
if(!is_dir($directory))mkdir($directory,0700);
function savePrivate(string $file,array $data):void {if(file_put_contents($file,json_encode($data,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR)."\n",LOCK_EX)===false)throw new RuntimeException('Receipt write failed');chmod($file,0600);}
function protectedState():array {
    global $db;
    $owner=(new yii\db\Query)->select('owner_public_key')->from('support_projects')->where(['public_key'=>14])->scalar($db);
    $result=[];
    foreach(['params','support_settings','support_projects','users'] as $table){
        $schema=$db->schema->getTableSchema($table);
        $rows=(new yii\db\Query)->from($table)->where($table==='users'?['id'=>[14,(int)$owner]]:['public_key'=>14])->orderBy(array_fill_keys($schema->primaryKey,SORT_ASC))->all($db);
        $result[$table]=hash('sha256',json_encode($rows,JSON_THROW_ON_ERROR));
    }
    $result['projectCount']=(int)(new yii\db\Query)->from('support_projects')->where(['owner_public_key'=>$owner])->count('*',$db);
    return $result;
}
try{
    $action=$argv[1]??'';
    if($action==='snapshot'){
        if(is_file($directory.'/protected-before.json'))throw new RuntimeException('Snapshot already exists');
        savePrivate($directory.'/protected-before.json',protectedState());echo "Protected settings baseline saved.\n";
    }elseif($action==='compare'){
        if(json_decode(file_get_contents($directory.'/protected-before.json'),true)!==protectedState())throw new RuntimeException('Protected settings changed');
        echo "PASS protected params/settings/users/project count unchanged.\n";
    }elseif($action==='migrate'){
        $migration='m261204_000002_help_account_history';
        if((new yii\db\Query)->from('migration')->where(['version'=>$migration])->exists($db))throw new RuntimeException('Migration already registered');
        require 'migrations/'.$migration.'.php';
        $db->transaction(function()use($db,$migration){
            ob_start();try{(new $migration(['db'=>$db,'compact'=>true]))->safeUp();}finally{ob_end_clean();}
            $db->createCommand()->insert('migration',['version'=>$migration,'apply_time'=>time()])->execute();
        });
        echo "One explicit history migration applied.\n";
    }elseif($action==='seed'){
        if(is_file($directory.'/seed-receipt.json'))throw new RuntimeException('Seed receipt already exists');
        $tables=['sw_instruction_categories','sw_instruction_articles','sw_instruction_article_urls','sw_onboarding_hints','sw_onboarding_hint_urls','sw_onboardings','sw_onboarding_sections','sw_onboarding_steps'];
        $receipt=$db->transaction(function()use($db,$tables,$directory){
            $before=[];
            foreach($tables as $table)$before[$table]=(new yii\db\Query)->select('id')->from($table)->column($db);
            $seed=(new app\Application\Help\ShopsboxOwnerHelpSeeder($db,require 'migrations/data/shopsbox-owner-help-20261204.php'))->seed(14,true,14);
            $inserted=[];
            foreach($tables as $table){
                $ids=array_values(array_diff((new yii\db\Query)->select('id')->from($table)->column($db),$before[$table]));
                $rows=$ids===[]?[]:(new yii\db\Query)->from($table)->where(['id'=>$ids])->orderBy('id')->all($db);
                $inserted[$table]=['ids'=>array_map('intval',$ids),'rowsSha256'=>hash('sha256',json_encode($rows,JSON_THROW_ON_ERROR))];
            }
            $intro=(int)(new yii\db\Query)->select('id')->from('sw_onboardings')->where(['public_key'=>14,'title'=>'Обзор кабинета'])->scalar($db);
            if($intro<1||!in_array($intro,$seed['items']['tours'],true))throw new RuntimeException('Intro missing');
            $receipt=['seed'=>$seed,'insertedOnly'=>$inserted,'introId'=>$intro];
            savePrivate($directory.'/seed-receipt.json',$receipt);
            return $receipt;
        });
        $profile=['publicKey'=>14,'enabled'=>false,'accountHistory'=>true,'paths'=>array_keys(app\Application\Help\PublicHelpCatalog::TARGETS),'modules'=>['instructions','hints','onboarding'],'items'=>$receipt['seed']['items']];
        $file=getcwd().'/runtime/private/shopsbox-owner-help.json';
        $handle=fopen($file,'x');if(!$handle)throw new RuntimeException('Profile already exists');
        fwrite($handle,json_encode($profile,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR)."\n");fclose($handle);chown($file,0);chgrp($file,33);chmod($file,0640);
        if(app\Application\Help\HelpProfileFile::load($file,getcwd())===[])throw new RuntimeException('Invalid profile');
        echo json_encode(['seeded'=>$receipt['seed']['counts'],'introId'=>$receipt['introId'],'profileEnabled'=>false],JSON_THROW_ON_ERROR)."\n";
    }elseif($action==='catalog-check'){
        $profiles=app\Application\Help\HelpProfileFile::load(getcwd().'/runtime/private/shopsbox-owner-help.json',getcwd());
        if(!isset($profiles[14]))throw new RuntimeException('Profile missing');
        $profiles[14]['enabled']=true;
        $service=new app\Application\Help\PublicHelpCatalog($db,$profiles);
        $catalogs=[];
        $db->transaction(function()use($service,&$catalogs){
            global $db;$db->createCommand('SET TRANSACTION READ ONLY')->execute();
            foreach(array_keys(app\Application\Help\PublicHelpCatalog::TARGETS) as $path){$catalog=$service->build(14,$path,'pro',['instructions','hints','onboarding']);if(!$catalog['articles']||!$catalog['tours'])throw new RuntimeException('Empty catalog');$catalogs[$path]=['articles'=>count($catalog['articles']),'tours'=>count($catalog['tours'])];}
        });
        echo json_encode(['catalogs'=>$catalogs],JSON_THROW_ON_ERROR)."\n";
    }elseif($action==='enable'){
        if(json_decode(file_get_contents($directory.'/protected-before.json'),true)!==protectedState())throw new RuntimeException('Protected settings changed');
        $file=getcwd().'/runtime/private/shopsbox-owner-help.json';
        $profile=json_decode(file_get_contents($file),true,32,JSON_THROW_ON_ERROR);
        if($profile['publicKey']!==14||$profile['enabled']!==false)throw new RuntimeException('Unexpected profile state');
        $profile['enabled']=true;
        $temporary=tempnam(dirname($file),'.profile-');
        file_put_contents($temporary,json_encode($profile,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR)."\n");chown($temporary,0);chgrp($temporary,33);chmod($temporary,0640);rename($temporary,$file);
        echo "Provider profile enabled for API QA; ShopsBox flags remain separate.\n";
    }elseif($action==='cleanup-qa'){
        $actor=new app\Application\Help\HelpActor(14,'shopsbox-owner','f0000000-0000-4000-8000-000000000001','f0000000-0000-4000-8000-000000000002');
        $db->transaction(function()use($db,$actor){
            $db->createCommand()->delete('sw_onboarding_progress',['public_key'=>14,'visitor_key'=>$actor->visitorKey])->execute();
            foreach(['sw_help_article_receipts','sw_help_event_receipts'] as $table)$db->createCommand()->delete($table,['public_key'=>14,'profile'=>'shopsbox-owner','context_key'=>$actor->contextKey])->execute();
        });echo "Synthetic actor QA rows removed only.\n";
    }else throw new RuntimeException('Unknown operator action');
}catch(Throwable $error){fwrite(STDERR,'Operator failure: '.get_class($error)."\n");exit(1);}
