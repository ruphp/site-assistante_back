<?php

namespace tests\Unit\Application\Help;

use PHPUnit\Framework\TestCase;

final class OperationsHelpProfileTest extends TestCase
{
    private function profile():array {return ['publicKey'=>14,'enabled'=>true,'accountHistory'=>true,'paths'=>['/owner'],'modules'=>['instructions','hints','onboarding'],'items'=>['articles'=>[1,2],'hints'=>[3],'tours'=>[4,5]]];}
    private function items():array {return ['articles'=>[10,11,12,13],'hints'=>[14,15,16,17],'tours'=>[18,19,20,21]];}
    protected function setUp():void {require_once dirname(__DIR__,4).'/tools/release/operations-help-profile.php';}
    public function testMergePreservesFlagsOldIdsOrderAndIsIdempotent():void
    {
        $before=$this->profile();$items=$this->items();$after=\SiteWidget\Ops\operationsHelpProfilePlan($before,$items);
        self::assertSame([1,2,10,11,12,13],$after['items']['articles']);self::assertSame([4,5,18,19,20,21],$after['items']['tours']);
        self::assertSame(array_merge(['/owner'],\SiteWidget\Ops\operationsHelpPaths()),$after['paths']);
        foreach(['publicKey','enabled','accountHistory','modules'] as $field)self::assertSame($before[$field],$after[$field]);
        self::assertSame($after,\SiteWidget\Ops\operationsHelpProfilePlan($after,$items));
    }
    public function testStringIdsAreRejected():void
    {
        $items=$this->items();$items['articles'][0]='10';
        $this->expectException(\RuntimeException::class);\SiteWidget\Ops\operationsHelpProfilePlan($this->profile(),$items);
    }
    public function testWrongProjectIsRejected():void
    {
        $profile=$this->profile();$profile['publicKey']=2;
        $this->expectException(\RuntimeException::class);\SiteWidget\Ops\operationsHelpProfilePlan($profile,$this->items());
    }
    public function testUnknownExistingPathIsNeverDroppedOrSilentlyAccepted():void
    {
        $profile=$this->profile();$profile['paths'][]='/owner/unknown';
        $this->expectException(\RuntimeException::class);\SiteWidget\Ops\operationsHelpProfilePlan($profile,$this->items());
    }
}
