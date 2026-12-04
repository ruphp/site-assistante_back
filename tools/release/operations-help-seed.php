<?php
declare(strict_types=1);

// Feed to the provider PHP CLI only after READY and protected source/DB backups.
$helper=$argv[1]??'';
if(!is_string($helper)||!str_starts_with($helper,'/var/www/sitewidget/runtime/')||basename($helper)!=='operations-help-profile.php'||realpath($helper)!==$helper){fwrite(STDERR,"Expected canonical staged profile helper path.\n");exit(1);}
define('YII_DEBUG',false);define('YII_ENV','prod');
chdir('/var/www/sitewidget');require 'vendor/autoload.php';
Dotenv\Dotenv::createImmutable(getcwd())->load();require 'vendor/yiisoft/yii2/Yii.php';
$config=require 'config/console.php';$config['components']['db']['enableSchemaCache']=false;
new yii\console\Application($config);
require $helper; // Absolute staged operations-help-profile.php path; never browser input.
$action=$argv[2]??'check';
$directory=getcwd().'/runtime/help-operations-5c857a6';
$profileFile=$_ENV['SITEWIDGET_HELP_PROFILES_FILE']??'';
function opsSave(string $path,array $data):void
{
    if(file_put_contents($path,json_encode($data,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR)."\n",LOCK_EX)===false)throw new RuntimeException('Receipt write failed');chmod($path,0600);
}
function opsAtomicProfile(string $file,string $bytes,array $metadata):void
{
    $temp=tempnam(dirname($file),'.ops-profile-');
    try{if(file_put_contents($temp,$bytes)!==strlen($bytes))throw new RuntimeException('Profile write failed');chown($temp,$metadata['uid']);chgrp($temp,$metadata['gid']);chmod($temp,$metadata['mode']&0777);if(!rename($temp,$file))throw new RuntimeException('Profile publish failed');}
    finally{if(is_file($temp))unlink($temp);}
}
function opsProtectedState():array
{
    $db=Yii::$app->db;$owner=(new yii\db\Query)->select('owner_public_key')->from('support_projects')->where(['public_key'=>14])->scalar($db);$result=[];
    foreach(['params','support_settings','support_projects','users'] as $table){$schema=$db->schema->getTableSchema($table);$rows=(new yii\db\Query)->from($table)->where($table==='users'?['id'=>[14,(int)$owner]]:['public_key'=>14])->orderBy(array_fill_keys($schema->primaryKey,SORT_ASC))->all($db);$result[$table]=hash('sha256',json_encode($rows,JSON_THROW_ON_ERROR));}
    $result['projectCount']=(int)(new yii\db\Query)->from('support_projects')->where(['owner_public_key'=>$owner])->count('*',$db);return $result;
}
try{
    if(!is_string($profileFile)||$profileFile!==getcwd().'/runtime/private/shopsbox-owner-help.json'||realpath($profileFile)!==$profileFile)throw new RuntimeException('Unexpected private profile path');
    $before=file_get_contents($profileFile);$metadata=stat($profileFile);
    $loaded=app\Application\Help\HelpProfileFile::load($profileFile,getcwd());
    if(!isset($loaded[14]))throw new RuntimeException('Invalid existing profile');
    $profile=json_decode($before,true,32,JSON_THROW_ON_ERROR);
    $data=require 'migrations/data/shopsbox-owner-operations-help-20261204.php';
    if(array_keys($data['pages'])!==\SiteWidget\Ops\operationsHelpPaths())throw new RuntimeException('Unexpected operations paths');
    $seeder=new app\Application\Help\ShopsboxOwnerHelpSeeder(Yii::$app->db,$data);
    if($action==='check'){
        echo json_encode(['dryRun'=>$seeder->seed(14,false,14),'profileSha256'=>hash('sha256',$before)],JSON_THROW_ON_ERROR)."\n";exit;
    }
    if($action!=='apply-after-ready'||($argv[3]??'')!=='backup-verified')throw new RuntimeException('READY and verified backups required');
    if(is_dir($directory))throw new RuntimeException('Operations receipt already exists; review before retry');
    if(!mkdir($directory,0700))throw new RuntimeException('Cannot create private receipt directory');
    $lock=fopen(getcwd().'/runtime/private/shopsbox-operations-help.lock','c');
    if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))throw new RuntimeException('Concurrent operations rollout');
    chmod(getcwd().'/runtime/private/shopsbox-operations-help.lock',0600);
    if(file_get_contents($profileFile)!==$before)throw new RuntimeException('Profile concurrently changed');
    if(file_put_contents($directory.'/profile.before.json',$before,LOCK_EX)!==strlen($before))throw new RuntimeException('Profile backup failed');chmod($directory.'/profile.before.json',0600);
    $published=null;$protectedBefore=opsProtectedState();
    try{
        $receipt=Yii::$app->db->transaction(function()use($seeder,$profile,$profileFile,$before,$metadata,$directory,$protectedBefore,&$published){
            $db=Yii::$app->db;
            $tables=['sw_instruction_categories','sw_instruction_articles','sw_instruction_article_urls','sw_onboarding_hints','sw_onboarding_hint_urls','sw_onboardings','sw_onboarding_sections','sw_onboarding_steps'];
            $db->createCommand("SET LOCAL lock_timeout = '5s'")->execute();
            $db->createCommand('LOCK TABLE '.implode(',',$tables).' IN SHARE ROW EXCLUSIVE MODE')->execute();
            $prior=[];foreach($tables as $table)$prior[$table]=(new yii\db\Query)->select('id')->from($table)->column($db);
            $seed=$seeder->seed(14,true,14);
            $merged=\SiteWidget\Ops\operationsHelpProfilePlan($profile,$seed['items']);
            $catalogProfile=$merged;unset($catalogProfile['publicKey']);
            $catalog=new app\Application\Help\PublicHelpCatalog($db,[14=>$catalogProfile]);
            $plan=Yii::$container->get(app\Modules\Support\Application\Contract\SupportSettingsRepositoryInterface::class)->getForClient(14)->plan;
            $modules=Yii::$container->get(app\Application\Client\Contract\ClientModuleAccessRepositoryInterface::class)->getForClient(14)->filterAllowed(['instructions','hints','onboarding']);
            $modules[]='instructions';if(app\Modules\Onboarding\Domain\OnboardingPlanLimit::forPlan($plan)->enabled)$modules=array_merge($modules,['hints','onboarding']);
            foreach(\SiteWidget\Ops\operationsHelpPaths() as $path){$result=$catalog->build(14,$path,$plan,$modules);if(count($result['articles'])!==1||count($result['tours'])!==1)throw new RuntimeException('Unexpected seeded catalog');}
            $inserted=[];
            foreach($tables as $table){$ids=array_values(array_map('intval',array_diff((new yii\db\Query)->select('id')->from($table)->column($db),$prior[$table])));$rows=$ids===[]?[]:(new yii\db\Query)->from($table)->where(['id'=>$ids])->orderBy('id')->all($db);$inserted[$table]=['ids'=>$ids,'rowsSha256'=>hash('sha256',json_encode($rows,JSON_THROW_ON_ERROR))];}
            $after=json_encode($merged,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR)."\n";
            if(opsProtectedState()!==$protectedBefore)throw new RuntimeException('Protected settings changed');
            $record=['contentCommit'=>'5c857a6673569bfe28d5ec9ede9a0d948750b31c','seed'=>$seed,'insertedOnly'=>$inserted,'protectedState'=>$protectedBefore,'profileBeforeSha256'=>hash('sha256',$before),'profileAfterSha256'=>hash('sha256',$after)];
            opsSave($directory.'/receipt.pending.json',$record);
            if(file_get_contents($profileFile)!==$before)throw new RuntimeException('Profile CAS mismatch');
            opsAtomicProfile($profileFile,$after,$metadata);$published=$after;
            if(app\Application\Help\HelpProfileFile::load($profileFile,getcwd())===[])throw new RuntimeException('Merged profile rejected');
            return $record;
        });
    }catch(Throwable $error){
        if($published!==null&&file_get_contents($profileFile)===$published)opsAtomicProfile($profileFile,$before,$metadata);
        throw $error;
    }
    if(!rename($directory.'/receipt.pending.json',$directory.'/receipt.committed.json'))throw new RuntimeException('Committed receipt publish failed; review pending receipt');
    echo json_encode(['applied'=>true,'paths'=>\SiteWidget\Ops\operationsHelpPaths(),'items'=>$receipt['seed']['items'],'profileSha256'=>$receipt['profileAfterSha256']],JSON_THROW_ON_ERROR)."\n";
}catch(Throwable $error){fwrite(STDERR,'Operations seed failed: '.get_class($error)."\n");exit(1);}
