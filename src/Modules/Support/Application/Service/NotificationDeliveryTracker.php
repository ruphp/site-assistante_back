<?php
namespace app\Modules\Support\Application\Service;

use Yii;
use yii\db\Query;

final class NotificationDeliveryTracker
{
    private const TABLE='support_notification_deliveries';

    public function start(string $channel, int $userId, string $kind, ?string $entityId=null, ?int $deviceId=null, ?string $eventKey=null): string
    {
        if(!in_array($channel,['fcm','telegram','max'],true)||$userId<1)throw new \InvalidArgumentException('Invalid delivery recipient');
        $id=bin2hex(random_bytes(16));
        Yii::$app->db->createCommand()->insert(self::TABLE,[
            'id'=>$id,'user_id'=>$userId,'channel'=>$channel,'kind'=>mb_substr($kind,0,64),
            'entity_id'=>$entityId===null?null:mb_substr($entityId,0,64),'device_id'=>$deviceId,
            'event_key'=>$eventKey,
            'provider_status'=>'pending','created_at'=>date('Y-m-d H:i:s'),
        ])->execute();
        return $id;
    }

    public function startPush(string $token, array $data): ?string
    {
        $device=(new Query())->select(['id','user_id'])->from('support_push_devices')->where(['token'=>$token,'is_active'=>1])->one();
        if(!$device)return null;
        $kind=isset($data['sms_task_id'])?'sms.delivery':(isset($data['conversation_id'])?'support.message':(string)($data['type']??'notification'));
        return $this->start('fcm',(int)$device['user_id'],$kind,isset($data['sms_task_id'])?(string)$data['sms_task_id']:(isset($data['conversation_id'])?(string)$data['conversation_id']:null),(int)$device['id'],$data['notification_event']??null);
    }

    public function pushAlreadyAccepted(string $token,array $data): bool
    {
        if(empty($data['notification_event']))return false;
        $device=(new Query())->select(['id','user_id'])->from('support_push_devices')->where(['token'=>$token,'is_active'=>1])->one();
        return $device&&$this->acceptedForEvent('fcm',(int)$device['user_id'],(string)$data['notification_event'],(int)$device['id']);
    }

    public function acceptedForEvent(string $channel, int $userId, string $eventKey, ?int $deviceId=null): bool
    {
        return (new Query())->from(self::TABLE)->where(['channel'=>$channel,'user_id'=>$userId,'event_key'=>$eventKey,'provider_status'=>'accepted','device_id'=>$deviceId])->exists();
    }

    public function providerResult(string $id, bool $accepted, ?int $httpStatus=null): void
    {
        Yii::$app->db->createCommand()->update(self::TABLE,[
            'provider_status'=>$accepted?'accepted':'rejected','http_status'=>$httpStatus,'provider_updated_at'=>date('Y-m-d H:i:s'),
        ],['id'=>$id])->execute();
    }

    public function receipt(int $userId, string $id, string $stage, ?string $error=null, string $source='push'): bool
    {
        $columns=['received'=>'received_at','posted'=>'posted_at','opened'=>'opened_at'];
        if(!preg_match('/^[a-f0-9]{32}$/D',$id)||(!isset($columns[$stage])&&!in_array($stage,['blocked','failed'],true)))throw new \InvalidArgumentException('Invalid notification receipt');
        $condition=['id'=>$id,'user_id'=>$userId,'channel'=>'fcm'];
        if(!(new Query())->from(self::TABLE)->where($condition)->exists())return false;
        if(isset($columns[$stage])){
            $column=$columns[$stage];
            $values=[$column=>date('Y-m-d H:i:s')];
            if($stage==='received')$values['received_via']=$source==='polling'?'polling':'push';
            Yii::$app->db->createCommand()->update(self::TABLE,$values,$condition+[$column=>null])->execute();
        }else{
            $error=in_array($error,['notifications_disabled','channel_blocked','notification_error'],true)?$error:'notification_error';
            Yii::$app->db->createCommand()->update(self::TABLE,['client_error'=>$error],$condition)->execute();
        }
        return true;
    }

    public function latestForEntities(int $userId, string $kind, array $entityIds): array
    {
        if($entityIds===[])return [];
        $rows=(new Query())->select(['id','entity_id'])->from(self::TABLE)->where(['user_id'=>$userId,'kind'=>$kind,'entity_id'=>array_map('strval',$entityIds),'channel'=>'fcm'])->orderBy(['sequence'=>SORT_DESC])->all();
        $result=[];foreach($rows as $row)if(!isset($result[$row['entity_id']]))$result[$row['entity_id']]=$row['id'];
        return $result;
    }
}
