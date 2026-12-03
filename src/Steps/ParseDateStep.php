<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping\Steps;

use Dashworthy\ColumnMapping\Row;
use Dashworthy\ColumnMapping\Support\Text;
use Dashworthy\ColumnMapping\Value;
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

        if ($value->cell instanceof DateTimeImmutable && !Text::isTimeOfDay($value->cell)) {
            return $value;
        }

        $text   = $value->asText();
        $parsed = $this->format->parse($text);

        if (!$parsed instanceof DateTimeImmutable) {
            throw new StepFailed(sprintf('"%s" isn\'t a %s date', $text, $this->format->label()), $value->cell);
        }

        return new Value($parsed);
    }
}
