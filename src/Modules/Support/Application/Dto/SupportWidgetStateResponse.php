<?php

namespace app\Modules\Support\Application\Dto;

use app\Modules\Support\Domain\SupportPlanLimit;
use app\Modules\Support\Domain\SupportSettings;
use app\Modules\Support\Domain\SupportEntryPoint;

final class SupportWidgetStateResponse
{
    public function __construct(
        public readonly SupportSettings $settings,
        public readonly SupportPlanLimit $limit,
        public readonly int $usedConversations,
        public readonly int $usedMessages,
        public readonly int $usedOperatorRepliesToday = 0,
        public readonly array $entryPoints = [],
        public readonly ?SupportEntryPoint $managerQuestion = null,
        public readonly array $managerQuestions = [],
    ) {
    }

    public function toArray(): array
    {
        $operatorRepliesRemaining = max(
            0,
            $this->limit->maxOperatorRepliesPerDay - $this->usedOperatorRepliesToday
        );

        return [
            'enabled' => $this->settings->enabled,
            'plan' => $this->settings->plan,
            'title' => $this->settings->title,
            'welcome_message' => $this->settings->welcomeMessage,
            'offline_message' => $this->settings->offlineMessage,
            'timezone' => $this->settings->timezone,
            'working_hours' => $this->settings->workingHours,
            'work_schedule' => $this->settings->normalizedWorkSchedule(),
            'holiday_schedule' => $this->settings->holidaySchedule,
            'keep_widget_open_when_online' => $this->settings->keepWidgetOpenWhenOnline,
            'auto_open_enabled' => $this->settings->keepWidgetOpenWhenOnline,
            'auto_open_on_exit' => $this->settings->autoOpenOnExit,
            'auto_open_snooze_minutes' => $this->settings->autoOpenSnoozeMinutes,
            'visitor_form' => [
                'show_name' => $this->settings->requestsVisitorContact('name'),
                'show_email' => $this->settings->requestsVisitorContact('email'),
                'show_phone' => $this->settings->requestsVisitorContact('phone'),
                'ask_name' => $this->settings->requestsVisitorContact('name') && $this->settings->askName,
                'ask_email' => $this->settings->requestsVisitorContact('email') && $this->settings->askEmail,
                'ask_phone' => $this->settings->requestsVisitorContact('phone') && $this->settings->askPhone
                    && $this->limit->canOperatorReply($this->usedOperatorRepliesToday),
            ],
            'auto_reply' => $this->settings->autoReply,
            'polling_interval_seconds' => $this->settings->pollingIntervalSeconds,
            'limits' => [
                'operators' => $this->limit->maxOperators,
                'conversations_per_month' => $this->limit->maxConversationsPerMonth,
                'messages_per_month' => $this->limit->maxMessagesPerMonth,
                'history_days' => $this->limit->historyDays,
                'attachments_enabled' => $this->limit->attachmentsEnabled,
                'entry_points' => $this->limit->maxEntryPoints,
                'entry_point_priority' => $this->limit->entryPointRankLimit(),
                'operator_replies_per_day' => $this->limit->maxOperatorRepliesPerDay,
                'used_conversations' => $this->usedConversations,
                'used_messages' => $this->usedMessages,
                'used_operator_replies_today' => $this->usedOperatorRepliesToday,
                'operator_replies_remaining_today' => $operatorRepliesRemaining,
                'operator_reply_limit_exhausted' => $operatorRepliesRemaining <= 0,
            ],
            'entry_points' => array_map(
                static fn($entryPoint): array => (new SupportEntryPointResponse($entryPoint))->toArray(),
                $this->entryPoints,
            ),
            'manager_question' => $this->managerQuestion === null ? null : [
                'id' => $this->managerQuestion->id,
                'text' => $this->managerQuestion->description,
                'paths' => $this->managerQuestion->promptPaths,
            ],
            'manager_questions' => array_map(static fn(SupportEntryPoint $point): array => [
                'id' => $point->id, 'text' => $point->description, 'paths' => $point->promptPaths,
            ], $this->managerQuestions),
        ];
    }
}
