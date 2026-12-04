<?php

namespace app\Application\Help;

use yii\db\Connection;
use yii\db\Query;
use yii\web\BadRequestHttpException;
use yii\web\ConflictHttpException;
use yii\web\NotFoundHttpException;

final class AccountHelpHistory
{
    public function __construct(private readonly Connection $db,private readonly PublicHelpCatalog $catalog) {}

    public static function revision(array $tour):string
    {
        return hash('sha256',json_encode(array_map(static fn(array $step):array=>['id'=>$step['id'],'selector'=>$step['selector'],'position'=>$step['position']],$tour['steps']),JSON_THROW_ON_ERROR));
    }

    public function read(HelpActor $actor,string $path,string $plan,array $modules):array
    {
        return $this->snapshot($actor,$this->catalog->build($actor->publicKey,$path,$plan,$modules));
    }

    public function event(HelpActor $actor,string $path,string $plan,array $modules,array $event):array
    {
        $this->validate($event);
        return $this->db->transaction(function()use($actor,$path,$plan,$modules,$event):array{
            if ($this->db->driverName==='pgsql') $this->db->createCommand('SELECT pg_advisory_xact_lock(31414, hashtext(:context))',[':context'=>$actor->contextKey])->execute();
            $catalog=$this->catalog->build($actor->publicKey,$path,$plan,$modules);
            $object=$this->find($event['event']==='article_opened'?$catalog['articles']:$catalog['tours'],$event['objectId']);
            if (!$object) throw new NotFoundHttpException('Help object is not available.');
            if ($event['event']!=='article_opened') {
                if (!hash_equals(self::revision($object),$event['revision'])) throw new ConflictHttpException('Tour has changed.');
                if (!in_array($event['stepId'],array_column($object['steps'],'id'),true)) throw new NotFoundHttpException('Step is not available.');
            }
            $receiptKey=['public_key'=>$actor->publicKey,'profile'=>$actor->profile,'context_key'=>$actor->contextKey,'event_id'=>$event['eventId']];
            $canonical=[];foreach(['eventId','event','objectId','stepId','revision','expectedStateVersion'] as $field)$canonical[$field]=$event[$field];
            $requestHash=hash('sha256',json_encode([$path,$canonical],JSON_THROW_ON_ERROR));
            $receipt=(new Query())->from('sw_help_event_receipts')->where($receiptKey)->one($this->db);
            if ($receipt) {
                if (!hash_equals($receipt['request_hash'],$requestHash)) throw new ConflictHttpException('Event ID was already used.');
                return json_decode($receipt['response_json'],true,512,JSON_THROW_ON_ERROR);
            }
            $now=gmdate('Y-m-d H:i:s');
            if ($event['event']==='article_opened') {
                if (!$this->find($catalog['articles'],$event['objectId'])) throw new NotFoundHttpException('Article is not available.');
                $this->db->createCommand()->upsert('sw_help_article_receipts',[
                    'public_key'=>$actor->publicKey,'profile'=>$actor->profile,'context_key'=>$actor->contextKey,'article_id'=>$event['objectId'],'last_viewed_at'=>$now,
                ],['last_viewed_at'=>$now])->execute();
            } else {
                $tour=$this->find($catalog['tours'],$event['objectId']);
                if (!$tour) throw new NotFoundHttpException('Tour is not available.');
                $revision=self::revision($tour);
                if (!hash_equals($revision,$event['revision'])) throw new ConflictHttpException('Tour has changed.');
                $steps=array_column($tour['steps'],'id');$index=array_search($event['stepId'],$steps,true);
                if ($index===false) throw new NotFoundHttpException('Step is not available.');
                if (in_array($event['event'],['tour_started','tour_restarted'],true) && $event['stepId']!==$steps[0]) throw new BadRequestHttpException('Start must reference the first step.');
                $where=['public_key'=>$actor->publicKey,'onboarding_id'=>$tour['id'],'visitor_key'=>$actor->visitorKey];
                $row=(new Query())->from('sw_onboarding_progress')->where($where)->one($this->db);
                if ((int)($row['state_version'] ?? 0)!==$event['expectedStateVersion']) throw new ConflictHttpException('Progress changed. Refresh it before retrying.');
                $compatible=$row && $row['content_revision']===$revision;
                $count=$compatible?(int)$row['count_viewed']:0;
                $finished=$compatible && (bool)$row['is_finished'];
                $stepId=$compatible?$row['last_step_id']:null;
                if ($event['event']==='tour_restarted') {$count=0;$finished=false;$stepId=$steps[0];}
                elseif ($event['event']==='tour_step_viewed') {
                    if ($index>$count) throw new ConflictHttpException('Step sequence is not current.');
                    $count=max($count,$index+1);$stepId=$event['stepId'];
                } elseif ($event['event']==='tour_completed') {
                    if ($event['stepId']!==end($steps) || $count<count($steps)) throw new ConflictHttpException('The final step has not been viewed.');
                    $finished=true;$stepId=$event['stepId'];
                }
                $values=['count_viewed'=>$count,'count_unviewed'=>max(0,count($steps)-$count),'is_finished'=>$finished,'updated_at'=>$now,'content_revision'=>$revision,'state_version'=>$event['expectedStateVersion']+1,'last_step_id'=>$stepId];
                $this->db->createCommand()->upsert('sw_onboarding_progress',$where+$values,$values)->execute();
            }
            $response=['version'=>2,'eventId'=>$event['eventId'],'progress'=>$this->snapshot($actor,$catalog)];
            $this->db->createCommand()->insert('sw_help_event_receipts',$receiptKey+['request_hash'=>$requestHash,'response_json'=>json_encode($response,JSON_THROW_ON_ERROR),'created_at'=>$now])->execute();
            $expired=(new Query())->select(['public_key','profile','context_key','event_id'])->from('sw_help_event_receipts')->where(['public_key'=>$actor->publicKey,'profile'=>$actor->profile,'context_key'=>$actor->contextKey])->andWhere(['<','created_at',gmdate('Y-m-d H:i:s',time()-7*86400)])->orderBy('created_at')->limit(1000)->all($this->db);
            foreach(array_chunk($expired,100) as $chunk)$this->db->createCommand()->delete('sw_help_event_receipts',array_merge(['or'],$chunk))->execute();
            return $response;
        });
    }

    private function snapshot(HelpActor $actor,array $catalog):array
    {
        $result=['version'=>2,'pathname'=>$catalog['pathname'],'contextKey'=>$actor->contextKey,'tours'=>[],'articles'=>[]];
        foreach($catalog['tours'] as $tour){
            $row=(new Query())->from('sw_onboarding_progress')->where(['public_key'=>$actor->publicKey,'onboarding_id'=>$tour['id'],'visitor_key'=>$actor->visitorKey])->one($this->db);
            $revision=self::revision($tour);$compatible=$row && $row['content_revision']===$revision;
            $stepId=$compatible && $row['last_step_id']!==null?(int)$row['last_step_id']:null;
            if ($stepId!==null && !in_array($stepId,array_column($tour['steps'],'id'),true)) $stepId=null;
            $result['tours'][]=['id'=>$tour['id'],'revision'=>$revision,'stepId'=>$stepId,'completed'=>$compatible && (bool)$row['is_finished'],'stateVersion'=>(int)($row['state_version'] ?? 0),'updatedAt'=>$row?$this->iso($row['updated_at']):null];
        }
        foreach($catalog['articles'] as $article){
            $date=(new Query())->select('last_viewed_at')->from('sw_help_article_receipts')->where(['public_key'=>$actor->publicKey,'profile'=>$actor->profile,'context_key'=>$actor->contextKey,'article_id'=>$article['id']])->scalar($this->db);
            $result['articles'][]=['id'=>$article['id'],'lastViewedAt'=>$date===false?null:$this->iso($date)];
        }
        return $result;
    }

    private function validate(array $event):void
    {
        $keys=['eventId','event','objectId','stepId','revision','expectedStateVersion'];
        if(count($event)!==count($keys) || array_diff(array_keys($event),$keys)!==[] || !is_string($event['eventId'] ?? null) || !preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/D',$event['eventId']) || !is_int($event['objectId'] ?? null) || $event['objectId']<1 || !in_array($event['event'] ?? null,['tour_started','tour_step_viewed','tour_completed','tour_restarted','article_opened'],true)) throw new BadRequestHttpException('Invalid help event.');
        if ($event['event']==='article_opened') {
            if($event['stepId']!==null || $event['revision']!==null || $event['expectedStateVersion']!==null) throw new BadRequestHttpException('Invalid article event.');
        } elseif(!is_int($event['stepId']) || $event['stepId']<1 || !is_string($event['revision']) || !preg_match('/^[0-9a-f]{64}$/D',$event['revision']) || !is_int($event['expectedStateVersion']) || $event['expectedStateVersion']<0) throw new BadRequestHttpException('Invalid tour event.');
    }

    private function find(array $items,int $id):?array {foreach($items as $item)if($item['id']===$id)return $item;return null;}
    private function iso(string $date):string {return (new \DateTimeImmutable($date,new \DateTimeZone('UTC')))->format('Y-m-d\TH:i:s\Z');}
}
