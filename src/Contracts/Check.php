<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Contracts;

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;

/**
 * Never changes a value: passes it, or fails the column. require and matches are checks.
 */
interface Check extends Step
{
    /**
     * @throws StepFailed when the value doesn't pass; the column stops here
     */
    public function check(Value $value, Row $row): void;
}
