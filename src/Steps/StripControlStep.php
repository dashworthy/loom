<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Illuminate\Support\Str;
use UConverter;

/**
 * Removes control and invisible characters from anywhere in the text: control characters (\p{Cc}), zero-width
 * characters, the byte order mark, soft hyphens and other format characters (\p{Cf}). A run of tabs and line breaks
 * becomes one space, so words don't run together, and then the edges are trimmed; nothing left gives blank.
 */
final readonly class StripControlStep implements Step
{
    public static function type(): string
    {
        return 'strip_control';
    }

    public static function rules(): array
    {
        return [];
    }

    public static function fromSettings(array $settings): static
    {
        return new self;
    }

    public function settings(): array
    {
        return [];
    }

    public function apply(Value $value, Row $row): Value
    {
        if (!is_string($value->value)) {
            return $value;
        }

        // Each byte that isn't valid UTF-8 becomes U+FFFD first, so the patterns below can read the text.
        $text = (string)UConverter::transcode($value->value, 'UTF-8', 'UTF-8');
        $text = preg_replace('/[\t\n\v\f\r]+/u', ' ', $text) ?? $text;
        $text = preg_replace('/[\p{Cc}\p{Cf}]+/u', '', $text) ?? $text;
        $text = Str::trim($text);

        return new Value($text === '' ? null : $text);
    }
}
