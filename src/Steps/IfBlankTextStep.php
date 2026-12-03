<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\StepType;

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
