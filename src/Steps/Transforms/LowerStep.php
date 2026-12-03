<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps\Transforms;

use Dashworthy\Loom\Contracts\Transform;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;

final readonly class LowerStep implements Transform
{
    public static function type(): string
    {
        return 'lower';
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
        return is_string($value->cell) ? new Value(mb_strtolower($value->cell)) : $value;
    }
}
