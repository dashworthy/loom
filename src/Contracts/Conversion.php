<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Contracts;

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;

/**
 * Turns a value into another type or vocabulary, failing when it can't: parse_number, map and the like.
 */
interface Conversion extends Step
{
    /**
     * @throws StepFailed when the value can't be converted; the column stops here
     */
    public function convert(Value $value, Row $row): Value;
}
