<?php

namespace app\Modules\Onboarding\Domain;

final class CompletionCondition
{
    public static function valid(string $selector, string $attribute, string $value): bool
    {
        return trim($selector) !== '' && strlen($selector) <= 1000 && !str_contains($selector, "\0")
            && preg_match('/^data-[a-z][a-z0-9-]{0,58}$/D', $attribute) === 1
            && preg_match('/^[a-zA-Z0-9_-]{1,64}$/D', $value) === 1;
    }

    public static function payload(?string $selector, ?string $attribute, ?string $value): ?array
    {
        if (!self::valid((string)$selector, (string)$attribute, (string)$value)) {
            return null;
        }
        return ['selector' => $selector, 'attribute' => $attribute, 'equals' => $value];
    }
}
