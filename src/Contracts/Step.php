<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Contracts;

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\StepType;
use Dashworthy\Loom\Exceptions\StepFailed;

interface Step
{
    public function type(): StepType;

    /**
     * @throws StepFailed when the value can't be cleaned; the field stops here
     */
    public function apply(Value $value, Row $row): Value;
}
