<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps\Transforms;

use Dashworthy\Loom\Contracts\Transform;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Illuminate\Support\Str;

final readonly class TrimStep implements Transform
{
    public static function type(): string
    {
        return 'trim';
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
        if (!is_string($value->cell)) {
            return $value;
        }

        $trimmed = Str::trim($value->cell);

        return new Value($trimmed === '' ? null : $trimmed);
    }
}
