<?php

namespace app\Modules\Support\Application\UseCase;

use app\Modules\Support\Application\Contract\SupportManagerRecipientRepositoryInterface;
use app\Modules\Support\Application\Contract\SupportSettingsEditorRepositoryInterface;
use app\Modules\Support\Application\Dto\SupportSettingsViewData;
use app\Modules\Support\Application\SupportSettingsSection;
use app\Modules\Support\Domain\SupportPlan;
use app\Modules\Support\Domain\SupportPlanLimit;
use app\Modules\Support\Domain\SupportSettings;

final class ManageSupportSettingsUseCase
{
    public function __construct(
        private readonly SupportSettingsEditorRepositoryInterface $settings,
        private readonly SupportManagerRecipientRepositoryInterface $managerRecipients,
    ) {
    }

    public function viewData(int $publicKey, string $defaultNotificationEmail = ''): SupportSettingsViewData
    {
        $settings = $this->settings->getForClient($publicKey);

        return new SupportSettingsViewData(
            $settings,
            SupportPlanLimit::forPlan($settings->plan),
            $this->managerRecipients->listForClient($publicKey),
            $defaultNotificationEmail,
        );
    }

    public function branding(int $publicKey): array
    {
        $settings = $this->settings->getForClient($publicKey);
        $canDisable = $settings->plan !== SupportPlan::FREE;

        return ['canDisable' => $canDisable, 'enabled' => !$canDisable || $settings->showBranding];
    }

    public function saveFromPost(int $publicKey, array $post, ?SupportSettingsSection $section = null): bool
    {
        $data = $post['SupportSettings'] ?? [];
        $scheduleData = $post['SupportSchedule'] ?? [];
        if (!is_array($data) || !is_array($scheduleData)) {
            return false;
        }

        $current = $this->settings->getForClient($publicKey);
        if ($section !== null) {
            $fields = $this->sectionFields($section, $data, $scheduleData, $current);
            $fields['publicKey'] = $publicKey;

            return $this->settings->saveSection(new SupportSettings(...$fields), $section);
        }

        // Forms opened before the sections were introduced still submit the whole page.
        $fields = [];
        foreach (SupportSettingsSection::cases() as $legacySection) {
            $fields += $this->sectionFields($legacySection, $data, $scheduleData, $current);
        }

        $fields += [
            'publicKey' => $publicKey,
            'plan' => $current->plan,
            'planExpiresAt' => $current->planExpiresAt,
            'trialStartedAt' => $current->trialStartedAt,
            'autoReply' => $this->text($data, 'autoReply', 'Спасибо, мы получили сообщение.'),
            'pollingIntervalSeconds' => $current->pollingIntervalSeconds,
            'notifyTelegram' => false,
            'telegramBotToken' => '',
            'telegramChatId' => '',
            'notifyMax' => false,
            'maxApiUrl' => '',
            'maxBotToken' => '',
            'maxChatId' => '',
        ];

        return $this->settings->save(new SupportSettings(...$fields));
    }

    private function sectionFields(
        SupportSettingsSection $section,
        array $data,
        array $schedule,
        SupportSettings $current,
    ): array {
        return match ($section) {
            SupportSettingsSection::Messages => [
                'title' => $this->text($data, 'title', 'Онлайн-поддержка'),
                'welcomeMessage' => $this->text($data, 'welcomeMessage', 'Здравствуйте! Напишите нам, мы поможем.'),
                'offlineMessage' => $this->text($data, 'offlineMessage', 'Сейчас операторы не в сети - но вы можете оставить сообщение, мы свяжемся с вами.'),
            ],
            SupportSettingsSection::Branding => [
                'showBranding' => $current->plan === SupportPlan::FREE || (bool)($data['showBranding'] ?? $current->showBranding),
            ],
            SupportSettingsSection::AutoOpen => [
                'keepWidgetOpenWhenOnline' => (bool)($data['keepWidgetOpenWhenOnline'] ?? false),
                'autoOpenOnExit' => (bool)($data['autoOpenOnExit'] ?? $current->autoOpenOnExit),
                'autoOpenSnoozeMinutes' => max(0, min(1440, (int)($data['autoOpenSnoozeMinutes'] ?? 0))),
            ],
            SupportSettingsSection::Schedule => $this->scheduleFields($data, $schedule, $current),
            SupportSettingsSection::Notifications => [
                'notifyEmail' => (bool)($data['notifyEmail'] ?? false),
                'notificationEmails' => $this->text($data, 'notificationEmails'),
            ],
        };
    }

    private function scheduleFields(array $data, array $scheduleData, SupportSettings $current): array
    {
        $schedule = $this->schedule($scheduleData);
        $contactFields = $current->visitorContactFields;
        if (is_array($data['requestContact'] ?? null)) {
            foreach (['name', 'email', 'phone'] as $field) {
                $contactFields[$field] = ($data['requestContact'][$field] ?? null) === '1';
            }
        }

        return [
            'timezone' => $this->text($data, 'timezone', 'Asia/Yekaterinburg'),
            'workingHours' => $this->workingHoursLabel($schedule['work'], $schedule['holidays']),
            'workSchedule' => $schedule['work'],
            'holidaySchedule' => $schedule['holidays'],
            'askName' => (bool)($data['askName'] ?? true),
            'askEmail' => (bool)($data['askEmail'] ?? $current->askEmail),
            'askPhone' => (bool)($data['askPhone'] ?? true),
            'visitorContactFields' => $contactFields,
        ];
    }

    private function text(array $data, string $key, string $default = ''): string
    {
        $value = trim((string)($data[$key] ?? $default));

        return $value !== '' ? $value : $default;
    }

    private function schedule(array $data): array
    {
        $mode = in_array(($data['mode'] ?? 'weekdays'), ['everyday', 'weekdays', 'custom'], true)
            ? (string)$data['mode']
            : 'weekdays';
        $roundTheClock = (bool)($data['roundTheClock'] ?? false);
        $rawDays = $data['days'] ?? [];
        $days = [];

        foreach ($this->weekDays() as $key => $label) {
            $day = is_array($rawDays[$key] ?? null) ? $rawDays[$key] : [];
            $enabled = (bool)($day['enabled'] ?? false);

            if ($mode === 'everyday') {
                $enabled = true;
            }
            if ($mode === 'weekdays') {
                $enabled = !in_array($key, ['sat', 'sun'], true);
            }

            $days[$key] = [
                'enabled' => $enabled,
                'from' => $this->time($day['from'] ?? '09:00', '09:00'),
                'to' => $this->time($day['to'] ?? '18:00', '18:00'),
            ];
        }

        return [
            'work' => [
                'mode' => $mode,
                'round_the_clock' => $roundTheClock,
                'days' => $days,
            ],
            'holidays' => $this->holidays($data['holidays'] ?? []),
        ];
    }

    private function holidays(array $rawHolidays): array
    {
        $holidays = [];

        foreach ($rawHolidays as $holiday) {
            if (!is_array($holiday)) {
                continue;
            }

            $date = trim((string)($holiday['date'] ?? ''));
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                continue;
            }

            $closed = (bool)($holiday['closed'] ?? false);
            $holidays[] = [
                'date' => $date,
                'closed' => $closed,
                'from' => $closed ? '' : $this->time($holiday['from'] ?? '09:00', '09:00'),
                'to' => $closed ? '' : $this->time($holiday['to'] ?? '18:00', '18:00'),
            ];
        }

        return $holidays;
    }

    private function workingHoursLabel(array $schedule, array $holidays): string
    {
        if (($schedule['round_the_clock'] ?? false) === true) {
            return 'Круглосуточно';
        }

        $days = $schedule['days'] ?? [];
        $enabled = array_filter($days, static fn(array $day): bool => (bool)($day['enabled'] ?? false));
        if ($enabled === []) {
            return 'Операторы офлайн';
        }

        $first = reset($enabled);
        $sameTime = true;
        foreach ($enabled as $day) {
            if (($day['from'] ?? '') !== ($first['from'] ?? '') || ($day['to'] ?? '') !== ($first['to'] ?? '')) {
                $sameTime = false;
                break;
            }
        }

        $label = match ($schedule['mode'] ?? 'custom') {
            'everyday' => 'Ежедневно',
            'weekdays' => 'Пн-Пт',
            default => 'По расписанию',
        };

        if ($sameTime) {
            $label .= ' ' . ($first['from'] ?? '09:00') . '-' . ($first['to'] ?? '18:00');
        }

        if ($holidays !== []) {
            $label .= ', есть исключения';
        }

        return $label;
    }

    private function time(mixed $value, string $default): string
    {
        $value = trim((string)$value);

        return preg_match('/^\d{2}:\d{2}$/', $value) ? $value : $default;
    }

    private function weekDays(): array
    {
        return [
            'mon' => 'Понедельник',
            'tue' => 'Вторник',
            'wed' => 'Среда',
            'thu' => 'Четверг',
            'fri' => 'Пятница',
            'sat' => 'Суббота',
            'sun' => 'Воскресенье',
        ];
    }
}

