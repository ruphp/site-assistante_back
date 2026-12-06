<?php

use yii\db\Migration;

final class m261206_000001_interactive_onboarding extends Migration
{
    public function safeUp(): void
    {
        $this->addColumn('{{%sw_onboardings}}', 'interaction_mode', $this->string(20)->notNull()->defaultValue('informational'));
        $this->addColumn('{{%sw_onboarding_steps}}', 'completion_selector', $this->string(1000)->null());
        $this->addColumn('{{%sw_onboarding_steps}}', 'completion_attribute', $this->string(64)->null());
        $this->addColumn('{{%sw_onboarding_steps}}', 'completion_value', $this->string(64)->null());
    }

    public function safeDown(): void
    {
        foreach (['completion_value', 'completion_attribute', 'completion_selector'] as $column) {
            $this->dropColumn('{{%sw_onboarding_steps}}', $column);
        }
        $this->dropColumn('{{%sw_onboardings}}', 'interaction_mode');
    }
}
