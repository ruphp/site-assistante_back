<?php
use yii\db\Migration;
final class m261209_000001_onboarding_link_transition extends Migration
{
    public function safeUp(): void
    {
        $this->addColumn('{{%sw_onboarding_steps}}', 'advance_on', $this->string(32)->notNull()->defaultValue('next'));
    }
    public function safeDown(): void
    {
        $this->dropColumn('{{%sw_onboarding_steps}}', 'advance_on');
    }
}
