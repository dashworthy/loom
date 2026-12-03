<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps\Conversions;

use Dashworthy\Loom\Contracts\Conversion;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\DateFormat;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Support\CellText;
use DateTimeImmutable;

/**
 * Text → date, for imports.
 */
final readonly class ParseDateStep implements Conversion
{
    public function __construct(public DateFormat $format) {}

    public static function type(): string
    {
        return 'parse_date';
    }

    public static function rules(): array
    {
        return DateFormat::settingRules();
    }

    public static function fromSettings(array $settings): static
    {
        return new self(format: DateFormat::fromSettings($settings));
    }

    public function settings(): array
    {
        return ['date_format' => $this->format->value];
    }

    public function convert(Value $value, Row $row): Value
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
            throw new StepFailed(
                messageKey: 'loom::errors.not_a_date_in_format',
                parameters: ['input' => $text, 'format' => $this->format->label()],
                input: $value->cell,
            );
        }

        return new Value($parsed);
    }
}
