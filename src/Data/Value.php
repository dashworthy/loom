<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Data;

use DateTimeImmutable;

final readonly class Value
{
    public function __construct(public string|int|float|bool|DateTimeImmutable|null $value) {}

    public function isBlank(): bool
    {
        return $this->value === null || $this->value === '';
    }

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
