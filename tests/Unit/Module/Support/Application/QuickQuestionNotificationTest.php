<?php
namespace tests\Unit\Module\Support\Application;

use app\Modules\Support\Application\Contract\SupportConversationRepositoryInterface;
use app\Modules\Support\Application\Contract\SupportEntryPointRepositoryInterface;
use app\Modules\Support\Application\Contract\SupportManagerNotifierInterface;
use app\Modules\Support\Application\Contract\SupportMessageRepositoryInterface;
use app\Modules\Support\Application\Contract\SupportRealtimePublisherInterface;
use app\Modules\Support\Application\Contract\SupportSettingsRepositoryInterface;
use app\Modules\Support\Application\Contract\SupportUsageRepositoryInterface;
use app\Modules\Support\Application\Dto\StartSupportConversationRequest;
use app\Modules\Support\Application\Dto\SupportVisitorContext;
use app\Modules\Support\Application\UseCase\StartSupportConversationUseCase;
use app\Modules\Support\Application\UseCase\SupportAccessGuard;
use app\Modules\Support\Domain\SupportConversation;
use app\Modules\Support\Domain\SupportEntryPoint;
use app\Modules\Support\Domain\SupportMessage;
use app\Modules\Support\Domain\SupportSettings;
use PHPUnit\Framework\TestCase;

final class QuickQuestionNotificationTest extends TestCase
{
    public function testQuestionNotifiesManagerAndKeepsClarifyingReply(): void
    {
        $this->assertNotification(SupportEntryPoint::RESPONSE_QUESTION, 1);
    }

    public function testAnswerKeepsAutoReplyWithoutInitialPush(): void
    {
        $this->assertNotification(SupportEntryPoint::RESPONSE_ANSWER, 0);
    }

    private function assertNotification(string $type, int $notifications): void
    {
        $point = new SupportEntryPoint(7, 77, 'Готовый вопрос', 'Уточните детали', $type);
        $conversation = new SupportConversation(123, 77, 'test-visitor', entryPointId: 7);
        $visitor = new SupportMessage(1, 123, 77, 'visitor', 'test-visitor', 'Готовый вопрос');
        $reply = new SupportMessage(2, 123, 77, 'operator', '0', 'Уточните детали');
        $conversations = $this->createMock(SupportConversationRepositoryInterface::class);
        $conversations->expects(self::once())->method('create')->willReturn($conversation);
        $points = $this->createStub(SupportEntryPointRepositoryInterface::class);
        $points->method('findForClient')->willReturn($point);
        $messages = $this->createMock(SupportMessageRepositoryInterface::class);
        $messages->expects(self::once())->method('addVisitorMessage')->with(77, 123, 'test-visitor', 'Готовый вопрос')->willReturn($visitor);
        $messages->expects(self::once())->method('addOperatorMessage')->with(77, 123, 0, 'Уточните детали')->willReturn($reply);
        $usage = $this->createStub(SupportUsageRepositoryInterface::class);
        $usage->method('monthlyConversationCount')->willReturn(0);
        $usage->method('monthlyMessageCount')->willReturn(0);
        $settings = $this->createStub(SupportSettingsRepositoryInterface::class);
        $settings->method('getForClient')->willReturn(new SupportSettings(77));
        $notifier = $this->createMock(SupportManagerNotifierInterface::class);
        $notifier->expects(self::exactly($notifications))->method('notifyVisitorMessage')->with($conversation, $visitor);
        $realtime = $this->createMock(SupportRealtimePublisherInterface::class);
        $realtime->expects(self::exactly(2))->method('publishMessage');
        $case = new StartSupportConversationUseCase($this->createStub(SupportAccessGuard::class), $conversations, $points, $messages, $usage, $settings, $notifier, $realtime);
        $case->start(new StartSupportConversationRequest(77, new SupportVisitorContext(visitorId: 'test-visitor'), 'Готовый вопрос', 7));
    }
}
