<?php

namespace app\Modules\Support\Domain;

final class SupportEntryPoint
{
    public const RESPONSE_ANSWER = 'answer';
    public const RESPONSE_QUESTION = 'question';
    public const RESPONSE_VISITOR_QUESTION = 'visitor_question';
    public const RESPONSE_INSTRUCTION = 'instruction';
    public const RESPONSE_MANAGER_QUESTION = 'manager_question';

    public function __construct(
        public readonly ?int $id,
        public readonly int $publicKey,
        public readonly string $title,
        public readonly string $description = '',
        public readonly string $responseType = self::RESPONSE_ANSWER,
        public readonly int $priority = 1,
        public readonly bool $enabled = true,
        public readonly int $sortOrder = 100,
        public readonly ?int $instructionId = null,
        public readonly array $promptPaths = [],
    ) {
    }

    public function normalizedPriority(int $maxPriority = 5): int
    {
        return max(1, min($maxPriority, $this->priority));
    }

    public static function normalizeResponseType(string $responseType): string
    {
        return in_array($responseType, [self::RESPONSE_ANSWER, self::RESPONSE_QUESTION, self::RESPONSE_VISITOR_QUESTION, self::RESPONSE_INSTRUCTION, self::RESPONSE_MANAGER_QUESTION], true)
            ? $responseType
            : self::RESPONSE_ANSWER;
    }

    public function matchesPromptPath(string $pathname): bool
    {
        return $this->enabled && $this->responseType === self::RESPONSE_MANAGER_QUESTION
            && ($this->promptPaths === [] || in_array(rtrim($pathname, '/') ?: '/', $this->promptPaths, true));
    }
}
