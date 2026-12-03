<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps\Conversions;

use Dashworthy\Loom\Contracts\Conversion;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\DateTimeFormat;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Support\CellText;
use DateTimeImmutable;

/**
 * Text → date and time, for imports.
 */
final readonly class ParseDateTimeStep implements Conversion
{
    public function __construct(public DateTimeFormat $format) {}

    public static function type(): string
    {
        return 'parse_datetime';
    }

    public static function rules(): array
    {
        return DateTimeFormat::settingRules();
    }

    public static function fromSettings(array $settings): static
    {
        return new self(format: DateTimeFormat::fromSettings($settings));
    }

    public function settings(): array
    {
        return [DateTimeFormat::settingKey() => $this->format->value];
    }

    public function convert(Value $value, Row $row): Value
    {
        if ($value->isBlank()) {
            return $value;
        }

        if ($value->cell instanceof DateTimeImmutable && !CellText::isTimeOfDay($value->cell)) {
            return $value;
        }

        $parsed = $this->format->parse($value->asText());

        if (!$parsed instanceof DateTimeImmutable) {
            throw new StepFailed(
                messageKey: 'loom::errors.not_a_datetime_in_format',
                parameters: ['input' => $value->asText(), 'format' => $this->format->label()],
                input: $value->cell,
            );
        }

        return new Value($parsed);
    }
}
