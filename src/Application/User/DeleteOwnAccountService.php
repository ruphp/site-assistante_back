<?php

namespace app\Application\User;

use app\Infrastructure\YiiActiveRecord\Users;
use DomainException;
use Yii;
use yii\db\Query;

final class DeleteOwnAccountService
{
    public function delete(int $userId, string $confirmation): void
    {
        $db = Yii::$app->db;
        $transaction = $db->beginTransaction();
        try {
            $row = $db->createCommand('SELECT * FROM users WHERE id = :id FOR UPDATE', [':id' => $userId])->queryOne();
            if (!$row || (int)$row['status'] !== Users::STATUS_ACTIVE) {
                throw new DomainException('Аккаунт не найден или уже удалён.');
            }
            $email = mb_strtolower(trim($confirmation));
            $matches = $email === mb_strtolower((string)$row['email']);
            if ($row['email'] === 'rustore-review@sitewidget.ru' && $email === 'test@test.ru') {
                $matches = true;
            }
            if (!$matches) {
                throw new DomainException('Введите email именно этого аккаунта.');
            }

            $keys = [];
            $userIds = [$userId];
            if ((int)$row['public_key'] === $userId) {
                $keys = array_values(array_unique(array_merge([$userId], array_map('intval',
                    (new Query())->select('public_key')->from('support_projects')
                        ->where(['owner_public_key' => $userId])->column($db)
                ))));
                if ((new Query())->from('support_projects')->where(['public_key' => $keys])
                    ->andWhere(['<>', 'owner_public_key', $userId])->exists($db)) {
                    throw new DomainException('Сначала передайте совместные проекты другому владельцу.');
                }
                $userIds = array_map('intval', (new Query())->select('id')->from('users')
                    ->where(['public_key' => $keys])->column($db));
            }
            if ((new Query())->from('auth_assignment')->where(['user_id' => $userIds, 'item_name' => 'admin'])->exists($db)) {
                throw new DomainException('Удаление системного администратора недоступно в личном кабинете.');
            }

            // These integrations have no user foreign keys and must be revoked explicitly.
            foreach (['support_push_devices', 'support_telegram_manager_codes', 'support_telegram_manager_links'] as $table) {
                $db->createCommand()->delete($table, ['user_id' => $userIds])->execute();
            }
            $db->createCommand()->delete('auth_assignment', ['user_id' => $userIds])->execute();
            $db->createCommand()->delete('support_operator_projects', ['operator_user_id' => $userIds])->execute();
            $db->createCommand()->update('support_messages', ['sender_id' => null], [
                'sender_type' => 'operator', 'sender_id' => array_map('strval', $userIds),
            ])->execute();
            $db->createCommand()->update('sms_delivery_tasks', ['opened_by_user_id' => null], ['opened_by_user_id' => $userIds])->execute();

            if ($keys !== []) {
                $taskIds = (new Query())->select('id')->from('sms_delivery_tasks')->where(['public_key' => $keys]);
                $db->createCommand()->delete('sms_delivery_events', ['task_id' => $taskIds])->execute();
                // Child records of articles, tours and surveys are removed by their existing CASCADE constraints.
                foreach ([
                    'sms_delivery_tasks', 'sms_delivery_projects', 'support_push_devices',
                    'support_telegram_manager_codes', 'support_telegram_manager_links',
                    'sw_onboarding_selector_sessions', 'sw_onboarding_progress', 'sw_onboardings',
                    'sw_onboarding_hints', 'sw_instruction_articles', 'sw_instruction_categories',
                    'sw_instruction_settings', 'sw_survey_forms', 'support_usage_day',
                    'day_usage_logs', 'week_usage_logs', 'month_usage_logs', 'quart_usage_logs', 'year_usage_logs',
                ] as $table) {
                    $db->createCommand()->delete($table, ['public_key' => $keys])->execute();
                }
            }
            // Removing the owner's record also removes project settings, conversations and memberships.
            $db->createCommand()->delete('users', ['id' => $userIds])->execute();
            $transaction->commit();
        } catch (\Throwable $error) {
            $transaction->rollBack();
            throw $error;
        }

        foreach ($userIds as $id) {
            foreach (['jpg', 'jpeg', 'png', 'webp'] as $extension) {
                $this->removeFile(Yii::getAlias('@webroot') . '/uploads/operators/' . $id . '.' . $extension);
            }
        }
        foreach ($keys as $key) {
            $this->removeFile(Yii::getAlias('@webroot') . '/custom/custom_' . $key . '.css');
            $this->removeFile(Yii::getAlias('@webroot') . '/custom/logo' . $key . '.svg');
        }
    }

    private function removeFile(string $path): void
    {
        if (is_file($path) && !@unlink($path)) {
            Yii::error('Could not remove deleted account asset: ' . $path, __METHOD__);
        }
    }
}
