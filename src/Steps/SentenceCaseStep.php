<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;

/**
 * Sentence case for notes and instructions: "PLEASE PLACE BEHIND GATE. CALL FIRST!" → "Please place behind gate. Call
 * first!". Lowercases the text, then capitalises the first letter and the first letter after a ., ! or ? and a space.
 */
final readonly class SentenceCaseStep implements Step
{
    public static function type(): string
    {
        return 'sentence_case';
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

        $text = mb_strtolower($value->value);
        $text = preg_replace_callback('/^(\P{L}*)(\p{L})|([.!?]\s+)(\p{L})/u', fn(array $m): string => isset($m[4]) ? $m[3] . mb_strtoupper($m[4]) : $m[1] . mb_strtoupper($m[2]), $text) ?? $text;

        return new Value($text);
    }
}
