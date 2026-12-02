<?php

use yii\db\Migration;

class m261108_000001_support_max_manager_bot extends Migration
{
    public function safeUp(): void
    {
        $this->createTable('support_max_manager_links', [
            'user_id' => $this->integer()->notNull(),
            'max_user_id' => $this->bigInteger(),
            'link_hash' => $this->char(64),
            'link_expires_at' => $this->timestamp(),
            'pending_conversation_id' => $this->integer(),
            'last_selection_ms' => $this->bigInteger(),
        ]);
        $this->addPrimaryKey('pk_support_max_manager_links', 'support_max_manager_links', 'user_id');
        $this->addForeignKey('fk_support_max_manager_user', 'support_max_manager_links', 'user_id', 'users', 'id', 'CASCADE');
        $this->createIndex('uq_support_max_manager_user', 'support_max_manager_links', 'max_user_id', true);
        $this->createIndex('uq_support_max_manager_code', 'support_max_manager_links', 'link_hash', true);
    }

    public function safeDown(): void
    {
        $this->dropTable('support_max_manager_links');
    }
}
