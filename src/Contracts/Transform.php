<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Contracts;

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;

/**
 * Changes a value and never fails: trim, replace, split_take and the like. A transform must not throw
 * StepFailed; an arch rule holds every built-in one to that.
 */
interface Transform extends Step
{
    public function transform(Value $value, Row $row): Value;
}
