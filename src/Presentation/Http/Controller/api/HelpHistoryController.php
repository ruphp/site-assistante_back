<?php

namespace app\Presentation\Http\Controller\api;

use app\Application\Client\Contract\ClientModuleAccessRepositoryInterface;
use app\Application\Help\AccountHelpHistory;
use app\Application\Help\HelpActor;
use app\Application\Help\HelpGatewayCredential;
use app\Application\Help\PublicHelpCatalog;
use app\Modules\Onboarding\Domain\OnboardingPlanLimit;
use app\Modules\Support\Application\Contract\SupportSettingsRepositoryInterface;
use app\Presentation\Http\Controller\BaseApiController;
use Yii;
use yii\web\BadRequestHttpException;
use yii\web\MethodNotAllowedHttpException;
use yii\web\Response;

final class HelpHistoryController extends BaseApiController
{
    public function beforeAction($action)
    {
        $this->protectLogs();
        return parent::beforeAction($action);
    }

    private function protectLogs():void
    {
        // Cache headers for authentication, then remove credentials from default PHP/Yii log context.
        Yii::$app->request->headers;
        foreach(['HTTP_AUTHORIZATION','REDIRECT_HTTP_AUTHORIZATION'] as $name)if(isset($_SERVER[$name]))$_SERVER[$name]='[redacted]';
        ini_set('zend.exception_ignore_args','1');
        Yii::getLogger()->traceLevel=0;
        foreach(Yii::$app->log->targets as $target)$target->logVars=[];
    }

    public function actionProgressRead():array {return $this->handle(false);}
    public function actionEvent():array {return $this->handle(true);}

    private function handle(bool $write):array
    {
        $this->protectLogs();
        Yii::$app->response->format=Response::FORMAT_JSON;
        foreach(['Cache-Control'=>'no-store','X-Robots-Tag'=>'noindex, nofollow','Referrer-Policy'=>'no-referrer','X-Content-Type-Options'=>'nosniff'] as $name=>$value) Yii::$app->response->headers->set($name,$value);
        $request=Yii::$app->request;
        if (!$request->isPost) throw new MethodNotAllowedHttpException();
        if ($request->queryParams!==[] || stripos((string)$request->headers->get('Content-Type'),'application/json')!==0 || strlen($request->rawBody)>4096) throw new BadRequestHttpException('Invalid help request.');
        try {$body=json_decode($request->rawBody,true,32,JSON_THROW_ON_ERROR);}catch(\Throwable){throw new BadRequestHttpException('Invalid help JSON.');}
        $keys=['publicKey','profile','pathname','userId','storeId'];if($write)$keys[]='event';
        if (!is_array($body) || count($body)!==count($keys) || array_diff(array_keys($body),$keys)!==[] || !is_int($body['publicKey'] ?? null) || !is_string($body['profile'] ?? null) || !is_string($body['pathname'] ?? null) || !is_string($body['userId'] ?? null) || !is_string($body['storeId'] ?? null) || ($write && !is_array($body['event'] ?? null))) throw new BadRequestHttpException('Invalid help context.');
        (new HelpGatewayCredential($_ENV['SITEWIDGET_HELP_GATEWAY_CREDENTIALS_FILE'] ?? '',Yii::getAlias('@app')))->verify((string)$request->headers->get('Authorization'),$body['publicKey'],$body['profile'],$write?'write-help-event':'read-progress');
        $actor=new HelpActor($body['publicKey'],$body['profile'],$body['userId'],$body['storeId']);
        $profiles=require Yii::getAlias('@app/config/help-profiles.php');
        if (($profiles[$actor->publicKey]['accountHistory'] ?? false)!==true) throw new \yii\web\NotFoundHttpException();
        $schema=Yii::$app->db->schema;
        if ($schema->getTableSchema('sw_onboarding_progress')?->getColumn('state_version')===null || $schema->getTableSchema('sw_help_article_receipts')===null || $schema->getTableSchema('sw_help_event_receipts')===null) throw new \yii\web\HttpException(503,'Help history is not ready.');
        $plan=Yii::$container->get(SupportSettingsRepositoryInterface::class)->getForClient($actor->publicKey)->plan;
        $modules=Yii::$container->get(ClientModuleAccessRepositoryInterface::class)->getForClient($actor->publicKey)->filterAllowed(['instructions','hints','onboarding']);
        $modules[]='instructions';if(OnboardingPlanLimit::forPlan($plan)->enabled)$modules=array_merge($modules,['hints','onboarding']);
        $service=new AccountHelpHistory(Yii::$app->db,new PublicHelpCatalog(Yii::$app->db,$profiles));
        if ($write) return $service->event($actor,$body['pathname'],$plan,$modules,$body['event']);
        return Yii::$app->db->transaction(function()use($service,$actor,$body,$plan,$modules):array{
            if(Yii::$app->db->driverName==='pgsql')Yii::$app->db->createCommand('SET TRANSACTION READ ONLY')->execute();
            return $service->read($actor,$body['pathname'],$plan,$modules);
        });
    }
}
