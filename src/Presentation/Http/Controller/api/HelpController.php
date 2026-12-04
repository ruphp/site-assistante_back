<?php

namespace app\Presentation\Http\Controller\api;

use app\Application\Client\Contract\ClientModuleAccessRepositoryInterface;
use app\Application\Help\PublicHelpCatalog;
use app\Modules\Onboarding\Domain\OnboardingPlanLimit;
use app\Modules\Support\Application\Contract\SupportSettingsRepositoryInterface;
use app\Presentation\Http\Controller\BaseApiController;
use Yii;
use yii\web\BadRequestHttpException;
use yii\web\MethodNotAllowedHttpException;
use yii\web\Response;

final class HelpController extends BaseApiController
{
    public function actionCatalog(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;
        Yii::$app->response->headers->set('Cache-Control','no-store');
        Yii::$app->response->headers->set('X-Robots-Tag','noindex, nofollow');
        Yii::$app->response->headers->set('Referrer-Policy','no-referrer');
        Yii::$app->response->headers->set('X-Content-Type-Options','nosniff');
        $request = Yii::$app->request;
        if (!$request->isGet) throw new MethodNotAllowedHttpException();
        $query = $request->queryParams;
        if (count($query) !== 2 || array_diff(array_keys($query),['publicKey','pathname']) !== [] || !is_string($query['publicKey'] ?? null) || !preg_match('/^[1-9][0-9]{0,9}$/D',$query['publicKey']) || !is_string($query['pathname'] ?? null)) throw new BadRequestHttpException('Only publicKey and canonical pathname are accepted.');
        $key = (int)$query['publicKey'];
        $profiles = require Yii::getAlias('@app/config/help-profiles.php');
        if (($profiles[$key]['enabled'] ?? false) !== true) throw new \yii\web\NotFoundHttpException();
        // This endpoint deliberately bypasses configuration/open/progress loggers.
        return Yii::$app->db->transaction(function () use ($key,$query,$profiles): array {
            if (Yii::$app->db->driverName === 'pgsql') Yii::$app->db->createCommand('SET TRANSACTION READ ONLY')->execute();
            $plan = Yii::$container->get(SupportSettingsRepositoryInterface::class)->getForClient($key)->plan;
            $access = Yii::$container->get(ClientModuleAccessRepositoryInterface::class)->getForClient($key);
            // Match BuildAssistantConfigurationUseCase::withTariffModules, without its logger.
            $modules = $access->filterAllowed(['instructions','hints','onboarding']);
            $modules[] = 'instructions';
            if (OnboardingPlanLimit::forPlan($plan)->enabled) $modules = array_merge($modules,['hints','onboarding']);
            return (new PublicHelpCatalog(Yii::$app->db,$profiles))->build($key,$query['pathname'],$plan,array_values(array_unique($modules)));
        });
    }
}
