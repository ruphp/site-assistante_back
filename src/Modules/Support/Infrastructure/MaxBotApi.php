<?php

namespace app\Modules\Support\Infrastructure;

use Yii;

class MaxBotApi
{
    public function send(int $userId, string $text, ?int $conversationId = null): bool
    {
        $body = ['text' => $text];
        if ($conversationId !== null) {
            $body['attachments'] = [[
                'type' => 'inline_keyboard',
                'payload' => ['buttons' => [[
                    ['type' => 'callback', 'text' => 'Ответить', 'payload' => 'reply:' . $conversationId],
                ]]],
            ]];
        }

        return $this->post('messages', ['user_id' => $userId, 'disable_link_preview' => 'true'], $body);
    }

    public function answer(string $id, string $text): bool
    {
        return $this->post('answers', ['callback_id' => $id], ['notification' => $text]);
    }

    private function post(string $method, array $query, array $body): bool
    {
        try {
            $curl = curl_init('https://platform-api2.max.ru/' . $method . '?' . http_build_query($query));
            $options = [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 2,
                CURLOPT_TIMEOUT => 4,
                CURLOPT_HTTPHEADER => [
                    'Authorization: ' . trim((string)($_ENV['MAX_MANAGER_BOT_TOKEN'] ?? '')),
                    'Content-Type: application/json',
                ],
                CURLOPT_POSTFIELDS => json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            ];
            $caBundle = trim((string)($_ENV['MAX_MANAGER_CA_BUNDLE'] ?? ''));
            if ($caBundle !== '') {
                $options[CURLOPT_CAINFO] = $caBundle;
            }
            curl_setopt_array($curl, $options);
            $raw = curl_exec($curl);
            $status = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
            $data = is_string($raw) ? json_decode($raw, true) : null;
            $ok = $status >= 200 && $status < 300 && ($method === 'messages'
                ? isset($data['message']['body']['mid'])
                : ($data['success'] ?? false) === true);
            if (!$ok) {
                Yii::warning(['operation' => $method, 'http_status' => $status, 'transport_error' => curl_errno($curl)], 'max-manager-bot');
            }
            return $ok;
        } catch (\Throwable $e) {
            Yii::warning(['operation' => $method, 'exception' => $e::class], 'max-manager-bot');
            return false;
        }
    }
}
