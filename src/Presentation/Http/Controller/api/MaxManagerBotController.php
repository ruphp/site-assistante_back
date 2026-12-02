<?php

namespace app\Presentation\Http\Controller\api;

use app\Modules\Support\Application\Bot\MaxManagerBotService;
use Yii;
use yii\rest\Controller;

final class MaxManagerBotController extends Controller
{
    public $enableCsrfValidation = false;

    public function __construct($id, $module, private readonly MaxManagerBotService $bot, $config = [])
    {
        parent::__construct($id, $module, $config);
    }

    protected function verbs(): array
    {
        return ['webhook' => ['POST']];
    }

    public function actionWebhook(): array
    {
        $secret = (string)($_ENV['MAX_MANAGER_WEBHOOK_SECRET'] ?? '');
        $header = (string)Yii::$app->request->headers->get('X-Max-Bot-Api-Secret', '');
        if (!MaxManagerBotService::enabled() || !hash_equals($secret, $header)) {
            Yii::$app->response->statusCode = 403;
            return ['ok' => false];
        }

        $raw = Yii::$app->request->getRawBody();
        if (strlen($raw) > 262144) {
            Yii::$app->response->statusCode = 413;
            return ['ok' => false];
        }
        $payload = json_decode($raw, true, 32);
        if (!is_array($payload) || !is_string($payload['update_type'] ?? null)) {
            Yii::$app->response->statusCode = 400;
            return ['ok' => false];
        }
        try {
            $this->bot->handleUpdate($payload);
        } catch (\Throwable $e) {
            Yii::error(['event' => 'update_failed', 'exception' => $e::class], 'max-manager-bot');
            Yii::$app->response->statusCode = 503;
            return ['ok' => false];
        }
        return ['ok' => true];
    }
}
