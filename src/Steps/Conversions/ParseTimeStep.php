<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps\Conversions;

use Dashworthy\Loom\Contracts\Conversion;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\TimeFormat;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Support\CellText;
use DateTimeImmutable;

/**
 * Text → time of day, for imports. A time of day is a date on 1899-12-30, the way spreadsheets store it, so it joins
 * as H:i:s.
 */
final readonly class ParseTimeStep implements Conversion
{
    public function __construct(public TimeFormat $format) {}

    public static function type(): string
    {
        return 'parse_time';
    }

    public static function rules(): array
    {
        return TimeFormat::settingRules();
    }

    public static function fromSettings(array $settings): static
    {
        return new self(format: TimeFormat::fromSettings($settings));
    }

    public function settings(): array
    {
        return [TimeFormat::settingKey() => $this->format->value];
    }

    public function convert(Value $value, Row $row): Value
    {
        if ($value->isBlank()) {
            return $value;
        }

        if ($value->cell instanceof DateTimeImmutable) {
            return CellText::isTimeOfDay($value->cell) ? $value : new Value($value->cell->setDate(1899, 12, 30));
        }

        $parsed = $this->format->parse($value->asText());

        if (!$parsed instanceof DateTimeImmutable) {
            throw new StepFailed(
                messageKey: 'loom::errors.not_a_time_in_format',
                parameters: ['input' => $value->asText(), 'format' => $this->format->label()],
                input: $value->cell,
            );
        }

        return new Value($parsed->setDate(1899, 12, 30));
    }
}
