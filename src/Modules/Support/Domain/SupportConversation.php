<?php

namespace app\Modules\Support\Domain;

final class SupportConversation
{
    public const STATUS_OPEN = 'open';
    public const STATUS_CLOSED = 'closed';

    public function __construct(
        public readonly ?int $id,
        public readonly int $publicKey,
        public readonly string $visitorId,
        public readonly ?string $visitorName = null,
        public readonly ?string $visitorEmail = null,
        public readonly ?string $visitorPhone = null,
        public readonly ?string $pageUrl = null,
        public readonly ?string $projectName = null,
        public readonly ?string $projectDomain = null,
        public readonly string $status = self::STATUS_OPEN,
        public readonly ?string $createdAt = null,
        public readonly ?string $lastMessageAt = null,
        public readonly ?string $lastSenderType = null,
        public readonly ?string $operatorRepliedAt = null,
        public readonly ?string $operatorSeenAt = null,
        public readonly ?string $lastVisitorActivityAt = null,
        public readonly ?int $entryPointId = null,
        public readonly ?string $entryPointTitle = null,
        public readonly ?string $entryPointResponseType = null,
        public readonly int $priority = 0,
    ) {
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    public static function normalizeContact(string $field, string $value): string
    {
        $value = trim($value);
        if (!in_array($field, ['name', 'phone', 'email'], true) || $value === '' || mb_strlen($value) > 255 || preg_match('/[\x00-\x1f\x7f]/', $value)) {
            throw new \InvalidArgumentException('Invalid contact');
        }
        if ($field === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Invalid email');
        }
        if ($field === 'phone') {
            $normalized = SupportPhoneNumber::normalize($value);
            if (!preg_match('/^\+?[0-9 ().-]+$/D', $value) || $normalized === null) {
                throw new \InvalidArgumentException('Invalid phone');
            }
            return $normalized;
        }
        return $value;
    }

    public function waitsForOperator(): bool
    {
        return $this->isOpen() && $this->lastSenderType === SupportMessage::SENDER_VISITOR;
    }

    public function waitingSeconds(): int
    {
        if (!$this->waitsForOperator() || $this->lastMessageAt === null) {
            return 0;
        }

        return max(0, time() - strtotime($this->lastMessageAt));
    }

    public function waitingLevel(): string
    {
        $seconds = $this->waitingSeconds();

        if ($seconds >= 60) {
            return 'red';
        }

        if ($seconds >= 30) {
            return 'yellow';
        }

        return $this->waitsForOperator() ? 'green' : 'none';
    }
}
