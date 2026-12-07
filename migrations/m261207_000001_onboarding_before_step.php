<?php
use yii\db\Migration;

final class m261207_000001_onboarding_before_step extends Migration
{
    public function safeUp(): void
    {
        $this->addColumn('{{%sw_onboardings}}', 'requires_before_step', $this->boolean()->notNull()->defaultValue(false));
    }

    public function safeDown(): void
    {
        $this->dropColumn('{{%sw_onboardings}}', 'requires_before_step');
    }
}
