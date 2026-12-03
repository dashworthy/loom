<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Dashworthy\Loom\Row;
use Dashworthy\Loom\Value;

interface Step
{
    public function type(): StepType;

    /**
     * @throws StepFailed when the value can't be cleaned; the field stops here
     */
    public function apply(Value $value, Row $row): Value;
}
