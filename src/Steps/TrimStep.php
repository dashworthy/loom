<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping\Steps;

use Dashworthy\ColumnMapping\Row;
use Dashworthy\ColumnMapping\Support\Text;
use Dashworthy\ColumnMapping\Value;

final readonly class TrimStep implements Step
{
    public function type(): StepType
    {
        return StepType::Trim;
    }

    public function apply(Value $value, Row $row): Value
    {
        if (!is_string($value->cell)) {
            return $value;
        }

        $trimmed = Text::trim($value->cell);

        return new Value($trimmed === '' ? null : $trimmed);
    }
}
