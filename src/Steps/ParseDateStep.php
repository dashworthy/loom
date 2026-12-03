<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\DateFormat;
use Dashworthy\Loom\Enums\FieldErrorCode;
use Dashworthy\Loom\Enums\StepType;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Support\CellText;
use DateTimeImmutable;

/**
 * Text → date, for imports.
 */
final readonly class ParseDateStep implements Step
{
    public function __construct(public DateFormat $format) {}

    public function type(): StepType
    {
        return StepType::ParseDate;
    }

    public function apply(Value $value, Row $row): Value
    {
        if ($value->isBlank()) {
            return $value;
        }

        if ($value->cell instanceof DateTimeImmutable && !CellText::isTimeOfDay($value->cell)) {
            return $value;
        }

        $text   = $value->asText();
        $parsed = $this->format->parse($text);

        if (!$parsed instanceof DateTimeImmutable) {
            throw new StepFailed(FieldErrorCode::NotADateInFormat, ['input' => $text, 'format' => $this->format->label()], $value->cell);
        }

        return new Value($parsed);
    }
}
