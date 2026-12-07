<?php
use yii\db\Migration;
final class m261207_000002_onboarding_invitation extends Migration
{
    public function safeUp(): void
    {
        $this->addColumn('{{%sw_onboardings}}', 'invitation_enabled', $this->boolean()->notNull()->defaultValue(false));
        $this->addColumn('{{%sw_onboardings}}', 'invitation_text', $this->text()->notNull()->defaultValue(''));
    }
    public function safeDown(): void
    {
        $this->dropColumn('{{%sw_onboardings}}', 'invitation_text');
        $this->dropColumn('{{%sw_onboardings}}', 'invitation_enabled');
    }
}
