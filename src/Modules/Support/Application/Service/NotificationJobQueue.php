<?php
namespace app\Modules\Support\Application\Service;

use Yii;
use yii\db\Query;

final class NotificationJobQueue
{
    public function enqueue(string $kind,int $entityId,array $channels,array $payload=[],?string $expiresAt=null,?string $eventKey=null): void
    {
        $now=date('Y-m-d H:i:s');
        foreach($channels as $channel){
            Yii::$app->db->createCommand()->upsert('support_notification_jobs',[
                'event_key'=>($eventKey??($kind.':'.$entityId)).':'.$channel,'kind'=>$kind,'entity_id'=>$entityId,'channel'=>$channel,
                'payload'=>json_encode($payload,JSON_THROW_ON_ERROR),'status'=>'pending','attempts'=>0,'available_at'=>$now,
                'expires_at'=>$expiresAt??date('Y-m-d H:i:s',time()+86400),'created_at'=>$now,'updated_at'=>$now,
            ],false)->execute();
        }
    }

    public function process(int $limit=4): int
    {
        $processed=0;$until=microtime(true)+25;
        while($processed<max(1,min(10,$limit))&&microtime(true)<$until){
            $job=$this->claim();if($job===null)break;
            $status='accepted';$error=null;
            try{
                if((int)$job['attempts']>3)$status='failed';
                elseif(strtotime($job['expires_at'])<=time())$status='expired';
                else{
                    $payload=json_decode($job['payload'],true,flags:JSON_THROW_ON_ERROR);
                    $result=match($job['kind']){
                        'sms','callback'=>Yii::$container->get(\app\Modules\SmsDelivery\Application\SmsDeliveryService::class)->deliverQueued((int)$job['entity_id'],$job['channel'],$payload),
                        'message'=>Yii::$container->get(\app\Modules\Support\Infrastructure\YiiSupportManagerNotifier::class)->deliverQueued((int)$job['entity_id'],$job['channel'],$payload),
                        'contacts'=>Yii::$container->get(\app\Modules\Support\Infrastructure\YiiSupportManagerNotifier::class)->deliverContacts((int)$job['entity_id'],$job['channel'],$payload),
                        default=>throw new \RuntimeException('Unknown notification job'),
                    };
                    $status=$result===null?'skipped':($result?'accepted':'pending');
                    if($result===false)$error='Provider did not accept notification';
                }
            }catch(\Throwable $e){$status='pending';$error=$e::class;}
            if($status==='pending'&&(int)$job['attempts']>=3)$status='failed';
            Yii::$app->db->createCommand()->update('support_notification_jobs',[
                'status'=>$status,'locked_until'=>null,'available_at'=>date('Y-m-d H:i:s',time()+min(60,10*(2**(int)$job['attempts']))),
                'last_error'=>$error,'updated_at'=>date('Y-m-d H:i:s'),
            ],['id'=>$job['id'],'status'=>'processing','attempts'=>$job['attempts']])->execute();
            $processed++;
        }
        return $processed;
    }

    private function claim(): ?array
    {
        $db=Yii::$app->db;$transaction=$db->beginTransaction();
        try{
            $now=date('Y-m-d H:i:s');
            $query=(new Query())->from('support_notification_jobs')->where(['or',
                ['and',['status'=>'pending'],['<=','available_at',$now]],
                ['and',['status'=>'processing'],['<','locked_until',$now]],
            ])->orderBy('id')->limit(1);
            $command=$query->createCommand();
            if($db->driverName==='pgsql')$command=$db->createCommand($command->getSql().' FOR UPDATE SKIP LOCKED',$command->params);
            $job=$command->queryOne();
            if(!$job){$transaction->commit();return null;}
            $job['attempts']=(int)$job['attempts']+1;
            $db->createCommand()->update('support_notification_jobs',['status'=>'processing','attempts'=>$job['attempts'],'locked_until'=>date('Y-m-d H:i:s',time()+90),'updated_at'=>$now],['id'=>$job['id']])->execute();
            $transaction->commit();return $job;
        }catch(\Throwable $e){$transaction->rollBack();throw $e;}
    }
}
