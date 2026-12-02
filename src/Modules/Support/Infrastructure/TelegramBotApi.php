<?php

namespace app\Modules\Support\Infrastructure;

use Yii;

final class TelegramBotApi
{
    public function isConfigured(): bool
    {
        return preg_match('/^[0-9]+:[A-Za-z0-9_-]+$/D', $this->token()) === 1;
    }

    public function call(string $method, array $payload = []): ?array
    {
        if (!$this->isConfigured() || !preg_match('/^[a-zA-Z]+$/D', $method)) {
            return null;
        }

        $body = json_encode((object)$payload, JSON_UNESCAPED_UNICODE);
        if ($body === false) {
            return null;
        }
        $handle = curl_init('https://api.telegram.org/bot' . $this->token() . '/' . $method);
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_CONNECTTIMEOUT_MS => 3500,
            CURLOPT_TIMEOUT_MS => $method === 'getUpdates'
                ? 1000 * (max(0, min(25, (int)($payload['timeout'] ?? 0))) + 7)
                : 7000,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ];
        $proxy = trim((string)($_ENV['TELEGRAM_BOT_PROXY'] ?? ''));
        if ($proxy !== '') {
            $options[CURLOPT_PROXY] = $proxy;
            $options[CURLOPT_NOPROXY] = '';
        }
        try {
            curl_setopt_array($handle, $options);
            $response = curl_exec($handle);
            $status = (int)curl_getinfo($handle, CURLINFO_HTTP_CODE);
            $result = is_string($response) ? json_decode($response, true) : null;
            if ($status === 200 && is_array($result) && ($result['ok'] ?? false) === true) {
                return $result;
            }
            // Telegram's request URL contains the bot token, so never log URLs, body or curl_error().
            Yii::warning(sprintf('Bot API %s failed: HTTP %d, cURL %d', $method, $status, curl_errno($handle)), __METHOD__);
            return null;
        } finally {
            curl_close($handle);
        }
    }

    private function token(): string
    {
        return trim((string)($_ENV['TELEGRAM_MANAGER_BOT_TOKEN'] ?? ''));
    }
}
