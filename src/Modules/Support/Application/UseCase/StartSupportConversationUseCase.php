<?php

namespace app\Modules\Support\Application\UseCase;

use app\Modules\Support\Application\Contract\SupportConversationRepositoryInterface;
use app\Modules\Support\Application\Contract\SupportEntryPointRepositoryInterface;
use app\Modules\Support\Application\Contract\SupportManagerNotifierInterface;
use app\Modules\Support\Application\Contract\SupportMessageRepositoryInterface;
use app\Modules\Support\Application\Contract\SupportRealtimePublisherInterface;
use app\Modules\Support\Application\Contract\SupportSettingsRepositoryInterface;
use app\Modules\Support\Application\Contract\SupportUsageRepositoryInterface;
use app\Modules\Support\Application\Dto\StartSupportConversationRequest;
use app\Modules\Support\Application\Dto\SupportConversationResponse;
use app\Modules\Support\Application\Exception\SupportLimitExceededException;
use app\Modules\Support\Domain\SupportPlanLimit;
use app\Modules\Support\Domain\SupportEntryPoint;

final class StartSupportConversationUseCase implements StartSupportConversationUseCaseInterface
{
    public function __construct(
        private readonly SupportAccessGuard $accessGuard,
        private readonly SupportConversationRepositoryInterface $conversations,
        private readonly SupportEntryPointRepositoryInterface $entryPoints,
        private readonly SupportMessageRepositoryInterface $messages,
        private readonly SupportUsageRepositoryInterface $usage,
        private readonly SupportSettingsRepositoryInterface $settings,
        private readonly SupportManagerNotifierInterface $managerNotifier,
        private readonly SupportRealtimePublisherInterface $realtimePublisher,
    ) {
    }

    public function start(StartSupportConversationRequest $request): SupportConversationResponse
    {
        $this->accessGuard->assertAvailable($request->publicKey, $request->context);
        $month = new \DateTimeImmutable('first day of this month 00:00:00');
        $limit = SupportPlanLimit::forPlan($this->settings->getForClient($request->publicKey)->plan);

        if (!$limit->canStartConversation($this->usage->monthlyConversationCount($request->publicKey, $month))) {
            throw new SupportLimitExceededException('Conversation monthly limit exceeded');
        }

        $entryPoint = null;
        if ($request->entryPointId !== null) {
            $entryPoint = $this->entryPoints->findForClient($request->publicKey, $request->entryPointId);
            if ($entryPoint === null || !$entryPoint->enabled) {
                throw new \InvalidArgumentException('Entry point not found');
            }
        }

        $firstMessage = trim((string)$request->firstMessage);
        $isManagerQuestion = $entryPoint?->responseType === SupportEntryPoint::RESPONSE_MANAGER_QUESTION;
        if (($isManagerQuestion || $request->proactiveReply)
            && (!$request->proactiveReply || $firstMessage === '' || !$entryPoint?->matchesPromptPath($request->context->pathname))) {
            throw new \InvalidArgumentException('Proactive question not available');
        }

        if ($firstMessage !== '' && !$limit->canSendMessage($this->usage->monthlyMessageCount($request->publicKey, $month))) {
            throw new SupportLimitExceededException('Message monthly limit exceeded');
        }

        $conversation = $this->conversations->create(
            $request->publicKey,
            $request->context,
            $entryPoint,
        );
        $this->usage->incrementConversations($request->publicKey, $month);

        if ($firstMessage !== '') {
            if ($isManagerQuestion) {
                $this->messages->addOperatorMessage($request->publicKey, (int)$conversation->id, 0, trim($entryPoint->description));
            }
            $message = $this->messages->addVisitorMessage(
                $request->publicKey,
                (int)$conversation->id,
                $request->context->resolvedVisitorId(),
                $firstMessage,
            );
            $this->usage->incrementMessages($request->publicKey, $month);
            $this->realtimePublisher->publishMessage($conversation, $message);
            if ($request->entryPointId === null || $request->proactiveReply || in_array($entryPoint?->responseType, [SupportEntryPoint::RESPONSE_QUESTION, SupportEntryPoint::RESPONSE_VISITOR_QUESTION], true)) {
                $this->managerNotifier->notifyVisitorMessage($conversation, $message);
            }
            if ($request->entryPointId !== null && !$request->proactiveReply && $entryPoint !== null && $entryPoint->responseType !== SupportEntryPoint::RESPONSE_VISITOR_QUESTION && trim($entryPoint->description) !== '') {
                $reply = $this->messages->addOperatorMessage(
                    $request->publicKey,
                    (int)$conversation->id,
                    0,
                    trim($entryPoint->description),
                );
                $this->realtimePublisher->publishMessage($conversation, $reply);
            }
        }

        return new SupportConversationResponse($conversation);
    }
}
