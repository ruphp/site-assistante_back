<?php

namespace app\Application\Assistant\Dto;

final class AssistantConfigurationResponse
{
    public function __construct(
        public readonly array $error,
        public readonly string $position,
        public readonly mixed $run,
        public readonly mixed $theme,
        public readonly array $domain,
        public readonly int $typeTickets,
        public readonly string $textContacts,
        public readonly mixed $zeroLogDelay,
        public readonly mixed $urlSiteWidgetTp,
        public readonly array $modules,
        public readonly array $moduleAccess = [],
        public readonly array $plan = [],
        public readonly int $autoOpenSnoozeMinutes = 0,
        public readonly array $branding = [],
        public readonly ?int $buttonVerticalPercent = null,
    ) {
    }

    public function withRedisError(): self
    {
        $error = $this->error;
        $error['redis'] = 'no connect';

        return new self(
            $error,
            $this->position,
            $this->run,
            $this->theme,
            $this->domain,
            $this->typeTickets,
            $this->textContacts,
            $this->zeroLogDelay,
            $this->urlSiteWidgetTp,
            $this->modules,
            $this->moduleAccess,
            $this->plan,
            $this->autoOpenSnoozeMinutes,
            $this->branding,
            $this->buttonVerticalPercent,
        );
    }

    public function toArray(): array
    {
        return [
            'error' => $this->error,
            'position' => $this->position,
            'run' => $this->run,
            'theme' => $this->theme,
            'domain' => $this->domain,
            'type_tickets' => $this->typeTickets,
            'text_contacts' => $this->textContacts,
            'zero_log_delay' => $this->zeroLogDelay,
            'url_sitewidget_tp' => $this->urlSiteWidgetTp,
            'modules' => $this->modules,
            'module_access' => $this->moduleAccess,
            'plan' => $this->plan,
            'auto_open_snooze_minutes' => $this->autoOpenSnoozeMinutes,
            'branding' => $this->branding,
            'button_vertical_percent' => $this->buttonVerticalPercent,
        ];
    }
}
