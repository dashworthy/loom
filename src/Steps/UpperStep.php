<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\StepType;

final readonly class UpperStep implements Step
{
    public function type(): StepType
    {
        return StepType::Upper;
    }

    public function apply(Value $value, Row $row): Value
    {
        return is_string($value->cell) ? new Value(mb_strtoupper($value->cell)) : $value;
    }
}
