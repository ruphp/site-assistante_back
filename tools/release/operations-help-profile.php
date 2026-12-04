<?php

namespace SiteWidget\Ops;

function operationsHelpPaths():array
{
    return ['/owner/inventory','/owner/buyers','/owner/notifications','/owner/exchange'];
}

function operationsHelpProfilePlan(array $profile,array $items):array
{
    if(($profile['publicKey']??null)!==14 || ($profile['enabled']??null)!==true || ($profile['accountHistory']??null)!==true)throw new \RuntimeException('Unexpected active help profile');
    if(!isset($profile['paths'],$profile['items']) || !is_array($profile['paths']) || !array_is_list($profile['paths']))throw new \RuntimeException('Invalid profile paths');
    foreach($profile['paths'] as $path)if(!is_string($path)||!isset(\app\Application\Help\PublicHelpCatalog::TARGETS[$path]))throw new \RuntimeException('Unknown existing path');
    if(count($items)!==3||array_diff(array_keys($items),['articles','hints','tours'])!==[])throw new \RuntimeException('Unexpected seed item groups');
    $result=$profile;
    foreach(['articles'=>60,'hints'=>200,'tours'=>20] as $kind=>$limit){
        $old=$profile['items'][$kind]??null;$new=$items[$kind]??null;
        if(!is_array($old)||!array_is_list($old)||!is_array($new)||!array_is_list($new)||count($new)!==4)throw new \RuntimeException('Unexpected item count');
        foreach(array_merge($old,$new) as $id)if(!is_int($id)||$id<1)throw new \RuntimeException('Invalid item ID');
        if(count(array_unique($old))!==count($old)||count(array_unique($new))!==count($new))throw new \RuntimeException('Duplicate item ID');
        $result['items'][$kind]=array_values(array_unique(array_merge($old,$new)));
        if(count($result['items'][$kind])>$limit)throw new \RuntimeException('Profile limit exceeded');
    }
    $result['paths']=array_values(array_unique(array_merge($profile['paths'],operationsHelpPaths())));
    return $result;
}
