<?php

use yii\db\Migration;

final class m261106_000001_owner_registration_notices extends Migration
{
    public function safeUp(): void
    {
        $this->addColumn('sms_delivery_tasks', 'recipient_user_id', $this->integer());
        $this->addForeignKey('fk_sms_task_recipient', 'sms_delivery_tasks', 'recipient_user_id', 'users', 'id', 'CASCADE');
        $this->createIndex('idx_sms_task_recipient', 'sms_delivery_tasks', ['recipient_user_id', 'status', 'expires_at']);
        $this->createTable('sw_owner_registrations', [
            'user_id' => $this->integer()->notNull(),
            'registered_at' => $this->integer(),
            'notice_sent_at' => $this->integer(),
            'notice_retry_at' => $this->integer()->notNull()->defaultValue(0),
            'verified_phone' => $this->string(16),
            'phone_verified_at' => $this->integer(),
            'task_id' => $this->bigInteger(),
            'code_hash' => $this->string(255),
            'attempts' => $this->smallInteger()->notNull()->defaultValue(0),
        ]);
        $this->addPrimaryKey('pk_sw_owner_registrations', 'sw_owner_registrations', 'user_id');
        $this->addForeignKey('fk_sw_owner_registration_user', 'sw_owner_registrations', 'user_id', 'users', 'id', 'CASCADE');
        $this->addForeignKey('fk_sw_owner_registration_task', 'sw_owner_registrations', 'task_id', 'sms_delivery_tasks', 'id', 'SET NULL');
    }

    public function safeDown(): void
    {
        $this->dropTable('sw_owner_registrations');
        $this->delete('sms_delivery_events', ['task_id' => (new \yii\db\Query())->select('id')->from('sms_delivery_tasks')->where(['not', ['recipient_user_id' => null]])]);
        $this->delete('sms_delivery_tasks', ['not', ['recipient_user_id' => null]]);
        $this->dropColumn('sms_delivery_tasks', 'recipient_user_id');
    }
}
