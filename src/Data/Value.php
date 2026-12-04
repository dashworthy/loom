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
     * Floats lose trailing zeros and bools are "1" or "0". Dates are ISO 8601: Y-m-d at midnight, otherwise the date,
     * time and the value's own offset (2024-03-05T14:30:00+00:00), so a later date step can read them back. format_date,
     * format_time or format_datetime write a date any other way.
     */
    public function asText(): string
    {
        return match (true) {
            $this->value === null                     => '',
            $this->value instanceof DateTimeImmutable => $this->value->format($this->value->format('H:i:s.u') === '00:00:00.000000' ? 'Y-m-d' : DATE_ATOM),
            is_bool($this->value)                     => $this->value ? '1' : '0',
            default                                   => (string)$this->value,
        };
    }
}
