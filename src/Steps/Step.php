<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping\Steps;

use Dashworthy\ColumnMapping\Row;
use Dashworthy\ColumnMapping\Value;

interface Step
{
    public function type(): StepType;

    /**
     * @throws StepFailed when the value can't be cleaned; the field stops here
     */
    public function apply(Value $value, Row $row): Value;
}
