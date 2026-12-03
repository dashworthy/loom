<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping\Steps;

use Dashworthy\ColumnMapping\Row;
use Dashworthy\ColumnMapping\Support\Text;
use Dashworthy\ColumnMapping\Value;
use DateTimeImmutable;

/**
 * Date → text, for exports. Also reads the Y-m-d and Y-m-d H:i:s text a database gives.
 */
final readonly class FormatDateStep implements Step
{
    public function __construct(public DateFormat $format) {}

    public function type(): StepType
    {
        return StepType::FormatDate;
    }

    public function apply(Value $value, Row $row): Value
    {
        if ($value->isBlank()) {
            return $value;
        }

        $date = $value->cell instanceof DateTimeImmutable ? $value->cell : $this->fromDatabaseText($value->asText());

        if (!$date instanceof DateTimeImmutable) {
            throw new StepFailed(sprintf('"%s" isn\'t a date', $value->asText()), $value->cell);
        }

        return new Value($this->format->format($date));
    }

    private function fromDatabaseText(string $text): ?DateTimeImmutable
    {
        $text = Text::trim($text);

        return DateFormat::strictly('!Y-m-d H:i:s', $text) ?? DateFormat::strictly('!Y-m-d', $text);
    }
}
