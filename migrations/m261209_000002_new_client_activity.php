<?php
use yii\db\Migration;

final class m261209_000002_new_client_activity extends Migration
{
    public function safeUp(): void
    {
        $this->createTable('sw_client_activity', [
            'id' => $this->bigPrimaryKey(),
            'user_id' => $this->integer()->notNull(),
            'project_id' => $this->integer(),
            'route' => $this->string(100)->notNull(),
            'kind' => $this->string(20)->notNull(),
            'outcome' => $this->string(20)->notNull(),
            'created_at' => $this->integer()->notNull(),
        ]);
        $this->addForeignKey('fk_client_activity_user', 'sw_client_activity', 'user_id', 'users', 'id', 'CASCADE');
        $this->createIndex('idx_client_activity_user_time', 'sw_client_activity', ['user_id', 'created_at', 'id']);
        $this->createIndex('idx_client_activity_time', 'sw_client_activity', 'created_at');
    }

    public function safeDown(): void
    {
        $this->dropTable('sw_client_activity');
    }
}
