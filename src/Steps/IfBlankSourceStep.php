<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\StepType;

final readonly class IfBlankSourceStep implements Step
{
    public function __construct(public string $sourceKey) {}

    public function type(): StepType
    {
        return StepType::IfBlankSource;
    }

    public function apply(Value $value, Row $row): Value
    {
        return $value->isBlank() ? new Value($row->get($this->sourceKey)) : $value;
    }
}
