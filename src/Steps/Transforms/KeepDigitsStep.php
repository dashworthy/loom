<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps\Transforms;

use Dashworthy\Loom\Contracts\Transform;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;

/**
 * Keeps only the digits, for phone numbers, postcodes and account numbers. The result is text, so leading zeros stay.
 */
final readonly class KeepDigitsStep implements Transform
{
    public static function type(): string
    {
        return 'keep_digits';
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

    public function transform(Value $value, Row $row): Value
    {
        if ($value->isBlank()) {
            return $value;
        }

        $digits = preg_replace('/\D+/', '', $value->asText()) ?? '';

        return new Value($digits === '' ? null : $digits);
    }
}
