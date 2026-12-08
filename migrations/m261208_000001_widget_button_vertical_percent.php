<?php
use yii\db\Migration;

final class m261208_000001_widget_button_vertical_percent extends Migration
{
    public function safeUp(): void
    {
        $this->addColumn('params', 'button_vertical_percent', $this->integer()->null());
    }

    public function safeDown(): void
    {
        $this->dropColumn('params', 'button_vertical_percent');
    }
}
