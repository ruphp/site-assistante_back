<?php
namespace app\Modules\Support\Domain;
final class VisitorContactSummary
{
    public static function text(SupportConversation $conversation): string
    {
        $lines=[];
        foreach(['ID посетителя'=>$conversation->visitorId,'Имя'=>$conversation->visitorName,'Email'=>$conversation->visitorEmail,'Телефон'=>$conversation->visitorPhone] as $label=>$value){
            if(trim((string)$value)!=='')$lines[]=$label.': '.mb_substr(str_replace(["\r","\n"],' ',(string)$value),0,255);
        }
        return implode("\n",$lines);
    }
}
