<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping;

use Dashworthy\ColumnMapping\Support\Text;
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
     * Floats lose trailing zeros, bools are "1" or "0", dates are Y-m-d and an Excel time of day is H:i:s.
     */
    public function asText(): string
    {
        return Text::fromCell($this->cell);
    }
}
