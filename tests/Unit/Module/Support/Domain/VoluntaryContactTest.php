<?php
namespace tests\Unit\Module\Support\Domain;

use app\Modules\Support\Domain\SupportConversation;
use app\Modules\Support\Domain\SupportSettings;
use app\Modules\Support\Application\Dto\SupportWidgetStateResponse;
use app\Modules\Support\Domain\SupportPlanLimit;
use app\Modules\Support\Domain\SupportPlan;
use PHPUnit\Framework\TestCase;

final class VoluntaryContactTest extends TestCase
{
    public function testNormalizesOnlyExplicitContactFields(): void
    {
        self::assertSame('Анна', SupportConversation::normalizeContact('name', ' Анна '));
        self::assertSame('anna@example.test', SupportConversation::normalizeContact('email', 'anna@example.test'));
        self::assertSame('+79991234567', SupportConversation::normalizeContact('phone', '8 (999) 123-45-67'));
        self::assertSame('+442012345678', SupportConversation::normalizeContact('phone', '+44 20 1234 5678'));
    }

    public function testRejectsInvalidAndUnrelatedFields(): void
    {
        foreach ([['role', 'admin'], ['name', ''], ['name', "Name\nHeader"], ['phone', '123'], ['phone', '+7<script>9991234567'], ['email', 'not-an-email'], ['name', str_repeat('a', 256)]] as [$field, $value]) {
            try {SupportConversation::normalizeContact($field, $value); self::fail('Invalid contact accepted');}
            catch (\InvalidArgumentException $e) {self::assertSame(\InvalidArgumentException::class, get_class($e));}
        }
    }

    public function testLegacyRequiredFlagsNeverBlockNewMessages(): void
    {
        $response = new SupportWidgetStateResponse(new SupportSettings(77), SupportPlanLimit::forPlan(SupportPlan::FREE), 0, 0);
        $data = $response->toArray();
        self::assertSame(['show_name'=>false,'show_email'=>false,'show_phone'=>false,'ask_name'=>false,'ask_email'=>false,'ask_phone'=>false], $data['visitor_form']);
        self::assertFalse($data['contact_prompt']['email_enabled']);
    }

    public function testEmailPromptRequiresExplicitSetting(): void
    {
        $settings = new SupportSettings(77, visitorContactFields: ['email'=>true]);
        $data = (new SupportWidgetStateResponse($settings, SupportPlanLimit::forPlan(SupportPlan::FREE), 0, 0))->toArray();
        self::assertTrue($data['contact_prompt']['email_enabled']);
        self::assertFalse($data['visitor_form']['ask_email']);
    }
}
