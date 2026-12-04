<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Data;

use DateTimeImmutable;

/**
 * The value moving through a field's pieces and steps.
 */
final readonly class Value
{
    public function __construct(public string|int|float|bool|DateTimeImmutable|null $cell) {}

    public function isBlank(): bool
    {
        return $this->cell === null || $this->cell === '';
    }

    /**
     * Floats lose trailing zeros, bools are "1" or "0" and dates are Y-m-d; format_date, format_time or format_datetime
     * write a date any other way.
     */
    public function asText(): string
    {
        return match (true) {
            $this->cell === null                     => '',
            $this->cell instanceof DateTimeImmutable => $this->cell->format('Y-m-d'),
            is_bool($this->cell)                     => $this->cell ? '1' : '0',
            default                                  => (string)$this->cell,
        };
    }
}
