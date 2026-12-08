<?php

namespace tests\Fixtures;

final class HelpSchema
{
    public static function create(\yii\db\Connection $db):void
    {
        foreach([
            'users'=>'id INTEGER PRIMARY KEY,status INTEGER',
            'params'=>'public_key INTEGER,run INTEGER',
            'support_projects'=>'id INTEGER PRIMARY KEY,public_key INTEGER,owner_public_key INTEGER,enabled INTEGER',
            'sw_instruction_categories'=>'id INTEGER PRIMARY KEY,public_key INTEGER,name TEXT,is_active INTEGER,sort_order INTEGER',
            'sw_instruction_articles'=>'id INTEGER PRIMARY KEY,public_key INTEGER,title TEXT,category_id INTEGER,html TEXT,content_bytes INTEGER,is_active INTEGER,admin_blocked INTEGER,sort_order INTEGER',
            'sw_instruction_article_roles'=>'article_id INTEGER,role_id INTEGER',
            'sw_instruction_article_urls'=>'id INTEGER PRIMARY KEY,article_id INTEGER,public_key INTEGER,url TEXT,include_children INTEGER,include_query INTEGER',
            'sw_onboarding_hints'=>'id INTEGER PRIMARY KEY,public_key INTEGER,title TEXT,selector TEXT,content TEXT,type INTEGER,position INTEGER,trigger_type TEXT,theme TEXT,hide_after_view INTEGER,button_label TEXT,is_active INTEGER,standalone_enabled INTEGER,button_instruction_id INTEGER,button_url TEXT',
            'sw_onboarding_hint_roles'=>'hint_id INTEGER,role_id INTEGER',
            'sw_onboarding_hint_urls'=>'id INTEGER PRIMARY KEY,hint_id INTEGER,public_key INTEGER,url TEXT,include_children INTEGER,include_query INTEGER',
            'sw_onboardings'=>'id INTEGER PRIMARY KEY,public_key INTEGER,title TEXT,timeout INTEGER,type INTEGER,auto_start INTEGER,is_blur INTEGER,is_active INTEGER,sort_order INTEGER',
            'sw_onboarding_roles'=>'onboarding_id INTEGER,role_id INTEGER',
            'sw_onboarding_sections'=>'id INTEGER PRIMARY KEY,onboarding_id INTEGER,title TEXT,url TEXT,is_active INTEGER,include_children INTEGER,include_query INTEGER,sort_order INTEGER',
            'sw_onboarding_steps'=>"id INTEGER PRIMARY KEY,section_id INTEGER,hint_id INTEGER,text TEXT,selector TEXT,position INTEGER,is_active INTEGER,sort_order INTEGER,advance_on TEXT DEFAULT 'next'",
            'sw_onboarding_progress'=>'id INTEGER PRIMARY KEY,public_key INTEGER,onboarding_id INTEGER,visitor_key TEXT,count_viewed INTEGER,count_unviewed INTEGER,is_finished INTEGER,updated_at TEXT, UNIQUE(public_key,onboarding_id,visitor_key)',
        ] as $name=>$columns)$db->createCommand('CREATE TABLE '.$name.' ('.$columns.')')->execute();
    }
}
