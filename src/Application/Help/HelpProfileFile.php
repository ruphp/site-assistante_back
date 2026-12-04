<?php

namespace app\Application\Help;

final class HelpProfileFile
{
    public static function load(string $file,string $appRoot):array
    {
        $path=realpath($file);$root=realpath($appRoot);
        if (!$path || !$root || !is_file($path) || filesize($path)>65536) return [];
        if (str_starts_with($path,$root.DIRECTORY_SEPARATOR) && !str_starts_with($path,$root.DIRECTORY_SEPARATOR.'runtime'.DIRECTORY_SEPARATOR.'private'.DIRECTORY_SEPARATOR)) return [];
        if (PHP_OS_FAMILY!=='Windows' && (fileperms($path)&0037)!==0) return [];
        try {$profile=json_decode(file_get_contents($path),true,16,JSON_THROW_ON_ERROR);}catch(\Throwable){return [];}
        $keys=['publicKey','enabled','accountHistory','paths','modules','items'];
        if (!is_array($profile) || count($profile)!==count($keys) || array_diff(array_keys($profile),$keys)!==[] || $profile['publicKey']!==14 || !is_bool($profile['enabled']) || !is_bool($profile['accountHistory'])) return [];
        foreach(['paths'=>array_keys(PublicHelpCatalog::TARGETS),'modules'=>['instructions','hints','onboarding']] as $key=>$allowed){
            if (!is_array($profile[$key]) || !array_is_list($profile[$key])) return [];
            foreach($profile[$key] as $value)if(!is_string($value) || !in_array($value,$allowed,true))return [];
            if (count(array_unique($profile[$key]))!==count($profile[$key])) return [];
        }
        $items=$profile['items'];
        if (!is_array($items) || count($items)!==3 || array_diff(array_keys($items),['articles','hints','tours'])!==[]) return [];
        foreach(['articles'=>60,'hints'=>200,'tours'=>20] as $kind=>$limit){
            if (!is_array($items[$kind]) || !array_is_list($items[$kind]) || count($items[$kind])>$limit) return [];
            foreach($items[$kind] as $id)if(!is_int($id) || $id<1)return [];
            if(count(array_unique($items[$kind]))!==count($items[$kind]))return [];
        }
        unset($profile['publicKey']);
        return [14=>$profile];
    }
}
