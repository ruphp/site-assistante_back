<?php

use yii\db\Migration;

class m261112_000002_support_proactive_question extends Migration
{
    public function safeUp(): void
    {
        $this->addColumn('support_entry_points', 'prompt_paths', "jsonb NOT NULL DEFAULT '[]'::jsonb");
        $this->execute("CREATE UNIQUE INDEX uq_support_entry_points_manager_question ON support_entry_points (public_key) WHERE response_type = 'manager_question'");
    }

    public function safeDown(): bool
    {
        return false;
    }
}
