<?php
use yii\db\Migration;
final class m261208_000002_push_delivery_receipts extends Migration
{
    public function safeUp(): void
    {
        $this->createTable('support_notification_deliveries', [
            'sequence'=>$this->bigPrimaryKey(),
            'id'=>$this->string(32)->notNull(), 'user_id'=>$this->integer()->notNull(),
            'channel'=>$this->string(16)->notNull(), 'kind'=>$this->string(64)->notNull(),
            'entity_id'=>$this->string(64), 'device_id'=>$this->integer(),
            'provider_status'=>$this->string(24)->notNull()->defaultValue('pending'),
            'http_status'=>$this->integer(), 'created_at'=>$this->dateTime()->notNull(),
            'provider_updated_at'=>$this->dateTime(), 'received_at'=>$this->dateTime(),
            'posted_at'=>$this->dateTime(), 'opened_at'=>$this->dateTime(), 'client_error'=>$this->string(32),
            'received_via'=>$this->string(16),
            'event_key'=>$this->string(128),
        ]);
        $this->createIndex('uidx_support_notification_deliveries_id','support_notification_deliveries','id',true);
        $this->createIndex('idx_notification_deliveries_user_created','support_notification_deliveries',['user_id','created_at']);
        $this->createIndex('idx_notification_deliveries_entity','support_notification_deliveries',['kind','entity_id']);
        $this->createIndex('idx_notification_deliveries_event','support_notification_deliveries',['event_key','channel','user_id']);
        $this->createTable('support_notification_jobs',[
            'id'=>$this->bigPrimaryKey(),'event_key'=>$this->string(160)->notNull(),
            'kind'=>$this->string(24)->notNull(),'entity_id'=>$this->bigInteger()->notNull(),'channel'=>$this->string(16)->notNull(),
            'payload'=>$this->text()->notNull(),'status'=>$this->string(24)->notNull()->defaultValue('pending'),
            'attempts'=>$this->integer()->notNull()->defaultValue(0),'available_at'=>$this->dateTime()->notNull(),
            'locked_until'=>$this->dateTime(),'expires_at'=>$this->dateTime()->notNull(),'created_at'=>$this->dateTime()->notNull(),
            'updated_at'=>$this->dateTime()->notNull(),'last_error'=>$this->string(160),
        ]);
        $this->createIndex('uidx_notification_jobs_event','support_notification_jobs','event_key',true);
        $this->createIndex('idx_notification_jobs_pending','support_notification_jobs',['status','available_at']);
    }
    public function safeDown(): void { $this->dropTable('support_notification_jobs');$this->dropTable('support_notification_deliveries'); }
}
