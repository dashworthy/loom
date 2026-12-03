<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping\Steps;

use Dashworthy\ColumnMapping\Row;
use Dashworthy\ColumnMapping\Value;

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
