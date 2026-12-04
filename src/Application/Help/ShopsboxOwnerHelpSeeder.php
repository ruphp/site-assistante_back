<?php

namespace app\Application\Help;

use yii\db\Connection;
use yii\db\Query;

final class ShopsboxOwnerHelpSeeder
{
    public function __construct(private readonly Connection $db, private readonly array $data) {}

    public function seed(int $key, bool $apply = false, ?int $existingOwnerProject = null): array
    {
        if ($key < 1 || $key===2 || ($key===14 && $existingOwnerProject!==14)) throw new \InvalidArgumentException('Explicit owner-help-existing-project=14 approval is required for the public ShopsBox project.');
        if (!(new Query())->from('support_projects')->where(['public_key'=>$key,'enabled'=>1])->exists($this->db)) throw new \InvalidArgumentException('Project does not exist.');
        $counts=['categories'=>count($this->data['categories']),'articles'=>count($this->data['pages']),'hints'=>count($this->data['pages']),'tours'=>array_sum(array_map(static fn(array $page):int=>count($page['tours']),$this->data['pages']))];
        if (!$apply) return ['apply'=>false,'publicKey'=>$key,'counts'=>$counts];
        $items=['articles'=>[],'hints'=>[],'tours'=>[]];
        $this->db->transaction(function()use($key,&$items):void{
            $categories=[];
            foreach($this->data['categories'] as $code=>$title) $categories[$code]=$this->ensure('sw_instruction_categories',['public_key'=>$key,'name'=>$title],['is_active'=>true,'sort_order'=>(count($categories)+1)*10]);
            foreach($this->data['pages'] as $path=>$page){
                if (!isset(PublicHelpCatalog::TARGETS[$path])) throw new \InvalidArgumentException('Unknown canonical path.');
                $article=$this->ensure('sw_instruction_articles',['public_key'=>$key,'title'=>$page['title']],['category_id'=>$categories[$page['category']],'html'=>$page['html'],'content_bytes'=>strlen($page['html']),'is_active'=>true,'admin_blocked'=>false,'sort_order'=>100]);
                $items['articles'][]=$article;
                $this->ensure('sw_instruction_article_urls',['article_id'=>$article,'url'=>$path],['public_key'=>$key,'include_children'=>false,'include_query'=>false]);
                [$target,$title,$text]=$page['hint'];
                $selector=$this->selector($target,$path);
                $hint=$this->ensure('sw_onboarding_hints',['public_key'=>$key,'title'=>$title],[
                    'selector'=>$selector,'content'=>$text,'type'=>2,'position'=>2,'is_active'=>true,
                    'standalone_enabled'=>true,'trigger_type'=>'click','theme'=>'light','hide_after_view'=>false,
                    'button_label'=>'Открыть инструкцию','button_instruction_id'=>$article,'button_url'=>'',
                ]);
                $this->ensure('sw_onboarding_hint_urls',['hint_id'=>$hint,'url'=>$path],['public_key'=>$key,'include_children'=>false,'include_query'=>false]);
                $items['hints'][]=$hint;
                foreach($page['tours'] as $tour){
                    $id=$this->ensure('sw_onboardings',['public_key'=>$key,'title'=>$tour['title']],['timeout'=>0,'type'=>0,'auto_start'=>false,'is_blur'=>false,'is_active'=>true,'sort_order'=>100]);
                    $items['tours'][]=$id;
                    $section=$this->ensure('sw_onboarding_sections',['onboarding_id'=>$id,'url'=>$path],['title'=>$tour['title'],'include_children'=>false,'include_query'=>false,'is_active'=>true,'sort_order'=>10]);
                    foreach($tour['steps'] as $index=>[$target,$text]) $this->ensure('sw_onboarding_steps',['section_id'=>$section,'sort_order'=>($index+1)*10],['selector'=>$this->selector($target,$path),'text'=>$text,'position'=>2,'is_active'=>true]);
                }
            }
        });
        return ['apply'=>true,'publicKey'=>$key,'counts'=>$counts,'items'=>$items];
    }

    private function selector(string $name,string $path):string
    {
        if (!in_array($name,PublicHelpCatalog::TARGETS[$path],true)) throw new \InvalidArgumentException('Unknown target.');
        return '[data-help="'.$name.'"]';
    }

    private function ensure(string $table,array $identity,array $values):int
    {
        $id=(new Query())->select('id')->from($table)->where($identity)->scalar($this->db);
        if ($id!==false) return (int)$id;
        $this->db->createCommand()->insert($table,$identity+$values)->execute();
        $id=(int)$this->db->getLastInsertID();
        return $id;
    }
}
