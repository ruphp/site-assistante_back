<?php

use yii\db\Migration;

final class m261204_000002_help_account_history extends Migration
{
    public function safeUp():void
    {
        $this->addColumn('sw_onboarding_progress','content_revision',$this->string(64)->null());
        $this->addColumn('sw_onboarding_progress','state_version',$this->integer()->notNull()->defaultValue(0));
        $this->addColumn('sw_onboarding_progress','last_step_id',$this->integer()->null());
        $this->createTable('sw_help_article_receipts',[
            'public_key'=>$this->integer()->notNull(),'profile'=>$this->string(64)->notNull(),
            'context_key'=>$this->string(64)->notNull(),'article_id'=>$this->integer()->notNull(),
            'last_viewed_at'=>$this->dateTime()->notNull(),
            'PRIMARY KEY ([[public_key]],[[profile]],[[context_key]],[[article_id]])',
            'CONSTRAINT [[fk_help_receipt_article]] FOREIGN KEY ([[article_id]]) REFERENCES {{%sw_instruction_articles}} ([[id]]) ON DELETE CASCADE',
        ]);
        $this->createTable('sw_help_event_receipts',[
            'public_key'=>$this->integer()->notNull(),'profile'=>$this->string(64)->notNull(),
            'context_key'=>$this->string(64)->notNull(),'event_id'=>$this->string(36)->notNull(),
            'request_hash'=>$this->string(64)->notNull(),'response_json'=>$this->text()->notNull(),
            'created_at'=>$this->dateTime()->notNull(),
            'PRIMARY KEY ([[public_key]],[[profile]],[[context_key]],[[event_id]])',
        ]);
        $this->createIndex('idx_help_event_cleanup','sw_help_event_receipts','created_at');
    }

    public function safeDown():bool {return false;}
}
