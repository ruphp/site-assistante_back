<?php
namespace tests\Support;

use app\Application\User\DeleteOwnAccountService;
use app\Infrastructure\YiiActiveRecord\Users;
use RuntimeException;
use Yii;
use yii\db\Query;

final class AccountDeletionScenario
{
    public static function run(): void
    {
        $db = Yii::$app->db;
        $transaction = $db->beginTransaction();
        try {
            $owner = self::user();
            $project = self::user();
            $other = self::user();
            $manager = self::user((int)$owner->id);
            $service = new DeleteOwnAccountService();
            $db->createCommand()->insert('support_projects', ['owner_public_key' => $owner->id, 'public_key' => $project->id, 'name' => 'Deletion fixture'])->execute();
            $db->createCommand()->insert('params', ['public_key' => $project->id])->execute();
            self::rejects(fn() => $service->delete((int)$owner->id, $other->email));
            self::check(Users::findOne($owner->id) !== null, 'Wrong email changed owner');
            $db->createCommand()->insert('support_conversations', [
                'public_key' => $project->id, 'visitor_id' => 'deletion-fixture', 'status' => 'open',
            ])->execute();
            $conversationId = (int)(new Query())->select('id')->from('support_conversations')->where(['public_key' => $project->id])->scalar();
            $db->createCommand()->insert('support_messages', [
                'conversation_id' => $conversationId, 'public_key' => $project->id,
                'sender_type' => 'operator', 'sender_id' => (string)$manager->id, 'body' => 'Fixture message',
            ])->execute();
            $db->createCommand()->insert('support_push_devices', [
                'public_key' => $owner->id, 'user_id' => $manager->id, 'token' => 'delete-fixture-' . $manager->id,
                'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
            ])->execute();
            $service->delete((int)$manager->id, '  ' . strtoupper($manager->email) . '  ');
            self::check(Users::findOne($manager->id) === null, 'Manager survived');
            self::check(Users::findOne($owner->id) !== null, 'Manager deleted owner');
            self::check((new Query())->from('support_conversations')->where(['id' => $conversationId])->exists(), 'Manager deleted conversation');
            self::check((new Query())->select('sender_id')->from('support_messages')->where(['conversation_id' => $conversationId])->scalar() === null, 'Manager attribution retained');
            self::check(!(new Query())->from('support_push_devices')->where(['user_id' => $manager->id])->exists(), 'Push token retained');

            $manager2 = self::user((int)$owner->id);
            $db->createCommand()->insert('sw_instruction_categories', ['public_key' => $project->id, 'name' => 'Fixture category'])->execute();
            $categoryId = (new Query())->select('id')->from('sw_instruction_categories')->where(['public_key' => $project->id])->scalar();
            $db->createCommand()->insert('sw_instruction_articles', [
                'public_key' => $project->id, 'category_id' => $categoryId, 'title' => 'Fixture article', 'html' => 'Fixture',
            ])->execute();
            $db->createCommand()->insert('sms_delivery_tasks', [
                'public_key' => $project->id, 'request_id' => 'fixture', 'phone' => '+70000000000',
                'sms_text' => 'Fixture', 'expires_at' => date('Y-m-d H:i:s', time() + 60),
                'status' => 'queued', 'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
            ])->execute();
            $taskId = (new Query())->select('id')->from('sms_delivery_tasks')->where(['public_key' => $project->id])->scalar();
            $db->createCommand()->insert('sms_delivery_events', ['task_id' => $taskId, 'status' => 'queued', 'created_at' => date('Y-m-d H:i:s')])->execute();
            $db->createCommand()->insert('auth_assignment', ['user_id' => $manager2->id, 'item_name' => 'manager'])->execute();
            $service->delete((int)$owner->id, $owner->email);
            foreach ([$owner, $project, $manager2] as $deleted) {
                self::check(Users::findOne($deleted->id) === null, 'Owned account survived');
            }
            foreach (['params', 'support_conversations', 'support_messages', 'sms_delivery_tasks', 'sw_instruction_articles', 'sw_instruction_categories'] as $table) {
                self::check(!(new Query())->from($table)->where(['public_key' => $project->id])->exists(), $table . ' survived');
            }
            self::check(!(new Query())->from('sms_delivery_events')->where(['task_id' => $taskId])->exists(), 'SMS event survived');
            self::check(!(new Query())->from('auth_assignment')->where(['user_id' => $manager2->id])->exists(), 'RBAC survived');
            self::check(Users::findOne($other->id) !== null, 'Unrelated owner deleted');
            self::rejects(fn() => $service->delete((int)$owner->id, $owner->email));
            $db->createCommand()->insert('auth_assignment', ['user_id' => $other->id, 'item_name' => 'admin'])->execute();
            self::rejects(fn() => $service->delete((int)$other->id, $other->email));
            self::check(Users::findOne($other->id) !== null, 'Admin deleted');
        } finally {
            $transaction->rollBack();
        }
    }

    private static function user(?int $owner = null): Users
    {
        $user = new Users();
        $user->name = 'Deletion fixture';
        $user->email = 'deletion-' . bin2hex(random_bytes(8)) . '@example.invalid';
        $user->firm = 'Deletion fixture';
        $user->passhash = 'not-a-login-password';
        $user->status = Users::STATUS_ACTIVE;
        $user->public_key = $owner;
        if (!$user->save(false)) {
            throw new RuntimeException('Fixture creation failed');
        }
        return $user;
    }

    private static function rejects(callable $action): void
    {
        try {
            $action();
        } catch (\DomainException $expected) {
            return;
        }
        throw new RuntimeException('Expected deletion rejection');
    }

    private static function check(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }
}
