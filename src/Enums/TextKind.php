<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Enums;

/**
 * The kinds of text the matches step can check for.
 */
enum TextKind: string
{
    case Digits       = 'digits';
    case Letters      = 'letters';
    case Alphanumeric = 'alphanumeric';
    case Email        = 'email';

    public function fits(string $text): bool
    {
        return match ($this) {
            self::Digits       => preg_match('/^\d+$/', $text) === 1,
            self::Letters      => preg_match('/^\p{L}[\p{L}\p{M}]*$/u', $text) === 1,
            self::Alphanumeric => preg_match('/^[\p{L}\p{N}][\p{L}\p{M}\p{N}]*$/u', $text) === 1,
            self::Email        => filter_var($text, FILTER_VALIDATE_EMAIL) !== false,
        };
    }

    /**
     * The translation key for a value that doesn't fit.
     */
    public function messageKey(): string
    {
        return "loom::errors.not_{$this->value}";
    }
}
