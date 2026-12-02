<?php

namespace app\Modules\Support\Application\UseCase;

use app\Modules\Support\Application\Contract\SupportEntryPointRepositoryInterface;
use app\Modules\Support\Application\Contract\SupportSettingsRepositoryInterface;
use app\Modules\Support\Application\Contract\SupportUsageRepositoryInterface;
use app\Modules\Support\Application\Dto\GetSupportWidgetStateRequest;
use app\Modules\Support\Application\Dto\SupportWidgetStateResponse;
use app\Modules\Support\Domain\SupportPlanLimit;
use app\Modules\Support\Domain\SupportEntryPoint;

final class GetSupportWidgetStateUseCase implements GetSupportWidgetStateUseCaseInterface
{
    public function __construct(
        private readonly SupportAccessGuard $accessGuard,
        private readonly SupportSettingsRepositoryInterface $settings,
        private readonly SupportEntryPointRepositoryInterface $entryPoints,
        private readonly SupportUsageRepositoryInterface $usage,
    ) {
    }

    public function get(GetSupportWidgetStateRequest $request): SupportWidgetStateResponse
    {
        $this->accessGuard->assertAvailable($request->publicKey, $request->context);
        $settings = $this->settings->getForClient($request->publicKey);
        $limit = SupportPlanLimit::forPlan($settings->plan);
        $today = new \DateTimeImmutable('today');
        $month = new \DateTimeImmutable('first day of this month 00:00:00');
        $points = [];
        $question = null;
        $questions = [];
        foreach ($this->entryPoints->listForClient($request->publicKey, true) as $point) {
            if ($point->responseType === SupportEntryPoint::RESPONSE_MANAGER_QUESTION) {
                $questions[] = $point;
                if ($point->matchesPromptPath($request->context->pathname)) {
                    $question ??= $point;
                }
            } else {
                $points[] = $point;
            }
        }

        return new SupportWidgetStateResponse(
            $settings,
            $limit,
            $this->usage->monthlyConversationCount($request->publicKey, $month),
            $this->usage->monthlyMessageCount($request->publicKey, $month),
            $this->usage->dailyOperatorReplyCount($request->publicKey, $today),
            array_slice($points, 0, $limit->maxEntryPoints),
            $question,
            $questions,
        );
    }
}
