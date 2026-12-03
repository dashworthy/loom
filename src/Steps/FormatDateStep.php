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
use DateTimeImmutable;
use Illuminate\Support\Str;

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
            throw new StepFailed(FieldErrorCode::NotADate, ['input' => $value->asText()], $value->cell);
        }

        return new Value($this->format->format($date));
    }

    private function fromDatabaseText(string $text): ?DateTimeImmutable
    {
        $text = Str::trim($text);

        return DateFormat::strictly('!Y-m-d H:i:s', $text) ?? DateFormat::strictly('!Y-m-d', $text);
    }
}
