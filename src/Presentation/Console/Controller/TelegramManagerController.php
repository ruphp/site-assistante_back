<?php

namespace app\Presentation\Console\Controller;

use app\Modules\Support\Application\Bot\TelegramManagerBotService;
use app\Modules\Support\Infrastructure\TelegramBotApi;
use Yii;
use yii\console\Controller;
use yii\console\ExitCode;

final class TelegramManagerController extends Controller
{
    public function __construct(
        $id,
        $module,
        private readonly TelegramManagerBotService $bot,
        private readonly TelegramBotApi $api,
        $config = [],
    ) {
        parent::__construct($id, $module, $config);
    }

    public function actionListen(): int
    {
        if (!TelegramManagerBotService::enabled() || !TelegramManagerBotService::receivesByPolling() || !$this->api->isConfigured()) {
            return ExitCode::CONFIG;
        }

        $path = Yii::getAlias('@runtime/telegram-manager-offset');
        $lock = fopen($path . '.lock', 'c');
        if ($lock === false) {
            return ExitCode::IOERR;
        }
        try {
            if (!flock($lock, LOCK_EX | LOCK_NB)) {
                return ExitCode::TEMPFAIL;
            }
            $saved = is_file($path) ? file_get_contents($path) : '0';
            if ($saved === false || !ctype_digit(trim($saved))) {
                return ExitCode::DATAERR;
            }
            $offset = (int)$saved;
            $deadline = time() + 300;
            $this->stdout("Telegram polling active\n");
            while (time() < $deadline) {
                $response = $this->api->call('getUpdates', [
                    'offset' => $offset,
                    'timeout' => 20,
                    'limit' => 20,
                    'allowed_updates' => ['message', 'callback_query'],
                ]);
                $updates = $response['result'] ?? null;
                if (!is_array($updates)) {
                    $this->stderr("Telegram polling request failed; retrying\n");
                    sleep(3);
                    continue;
                }
                $callbacks = 0;
                $processed = 0;
                foreach ($updates as $update) {
                    $id = (int)($update['update_id'] ?? -1);
                    if ($id < $offset) {
                        continue;
                    }
                    $this->bot->handleUpdate($update);
                    $offset = $id + 1;
                    if (file_put_contents($path . '.next', (string)$offset) === false
                        || !rename($path . '.next', $path)) {
                        return ExitCode::IOERR;
                    }
                    $processed++;
                    $callbacks += (int)isset($update['callback_query']);
                }
                if ($processed > 0) {
                    $this->stdout("Telegram updates processed: $processed; callbacks: $callbacks\n");
                }
            }
            return ExitCode::OK;
        } finally {
            fclose($lock);
        }
    }
}
