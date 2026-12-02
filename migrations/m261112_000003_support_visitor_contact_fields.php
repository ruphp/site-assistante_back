<?php

use yii\db\Migration;

class m261112_000003_support_visitor_contact_fields extends Migration
{
    public function safeUp(): void
    {
        $this->addColumn('support_settings', 'visitor_contact_fields', "jsonb NOT NULL DEFAULT '{}'::jsonb");
    }

    public function safeDown(): void
    {
        $this->dropColumn('support_settings', 'visitor_contact_fields');
    }
}
