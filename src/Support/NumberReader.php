<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Support;

use Dashworthy\Loom\Data\Value;

final class NumberReader
{
    public static function read(Value $value): int|float|null
    {
        $number = match (true) {
            is_int($value->value), is_float($value->value)        => $value->value,
            is_string($value->value) && is_numeric($value->value) => 0 + $value->value,
            default                                               => null,
        };

        return $number === null || is_finite($number) ? $number : null;
    }

    public static function finite(int|float $number): int|float|null
    {
        return match (true) {
            !is_finite($number) => null,
            $number === 0.0     => 0.0,
            default             => $number,
        };
    }
}
