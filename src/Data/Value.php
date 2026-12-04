<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Data;

use DateTimeImmutable;

/**
 * The value moving through a field's pieces and steps.
 */
final readonly class Value
{
    public function __construct(public string|int|float|bool|DateTimeImmutable|null $value) {}

    public function isBlank(): bool
    {
        return $this->value === null || $this->value === '';
    }

    /**
     * Floats lose trailing zeros and bools are "1" or "0". Dates are ISO 8601 with their own offset
     * (2024-03-05T14:30:00+00:00), so a later date step can read them back; format_date, format_time or format_datetime
     * write a date any other way.
     */
    public function asText(): string
    {
        return match (true) {
            $this->value === null                          => '',
            $this->value instanceof DateTimeImmutable      => $this->value->format(DATE_ATOM),
            is_bool($this->value)                          => $this->value ? '1' : '0',
            is_float($this->value) && is_nan($this->value) => 'NAN',
            default                                        => (string)$this->value,
        };
    }
}
