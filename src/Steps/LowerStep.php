<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Dashworthy\Loom\Row;
use Dashworthy\Loom\Value;

final readonly class LowerStep implements Step
{
    public function type(): StepType
    {
        return StepType::Lower;
    }

    public function apply(Value $value, Row $row): Value
    {
        return is_string($value->cell) ? new Value(mb_strtolower($value->cell)) : $value;
    }
}
