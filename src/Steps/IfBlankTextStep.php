<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping\Steps;

use Dashworthy\ColumnMapping\Row;
use Dashworthy\ColumnMapping\Value;

final readonly class IfBlankTextStep implements Step
{
    public function __construct(public string $text) {}

    public function type(): StepType
    {
        return StepType::IfBlankText;
    }

    public function apply(Value $value, Row $row): Value
    {
        return $value->isBlank() ? new Value($this->text) : $value;
    }
}
