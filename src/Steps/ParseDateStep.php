<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Carbon\CarbonImmutable;
use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\DateFormat;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Support\CellText;
use Dashworthy\Loom\Support\Settings;
use DateTimeImmutable;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * Text → date, for imports. Tries each format in the order listed and the first strict match wins, so the order
 * decides ambiguous text such as 03/05/2024 under both m/d/Y and d/m/Y. With serial on, a number from 1 to 2958465 is
 * read as an Excel serial day counted from 1899-12-30, ignoring any time fraction.
 */
final readonly class ParseDateStep implements Step
{
    /**
     * The highest serial Excel shows as a date: 9999-12-31.
     */
    private const int MAX_SERIAL = 2958465;

    /**
     * @param list<DateFormat> $formats
     *
     * @throws InvalidArgumentException when no format is given
     */
    public function __construct(public array $formats, public bool $serial = false)
    {
        if ($formats === []) {
            throw new InvalidArgumentException('A parse date step needs at least one date format');
        }
    }

    public static function type(): string
    {
        return 'parse_date';
    }

    public static function rules(): array
    {
        return [
            'date_formats'   => ['required', 'array', 'list', 'min:1', 'max:' . count(DateFormat::cases())],
            'date_formats.*' => ['required', 'distinct', Rule::enum(DateFormat::class)],
            'serial'         => ['sometimes', 'boolean'],
        ];
    }

    public static function fromSettings(array $settings): static
    {
        return new self(
            formats: array_map(
                fn(mixed $format): DateFormat => (is_string($format) ? DateFormat::tryFrom($format) : null)
                    ?? throw new InvalidArgumentException(sprintf('Unknown date format "%s"', is_scalar($format) ? (string)$format : get_debug_type($format))),
                Settings::list($settings, 'date_formats'),
            ),
            serial: Settings::bool($settings, 'serial', false),
        );
    }

    public function settings(): array
    {
        return ['date_formats' => array_map(fn(DateFormat $format): string => $format->value, $this->formats), 'serial' => $this->serial];
    }

    public function apply(Value $value, Row $row): Value
    {
        if ($value->isBlank()) {
            return $value;
        }

        if ($value->cell instanceof DateTimeImmutable && !CellText::isTimeOfDay($value->cell)) {
            return $value;
        }

        $serial = $this->serial ? $this->fromSerial($value->cell) : null;

        if ($serial instanceof DateTimeImmutable) {
            return new Value($serial);
        }

        $text = $value->asText();

        foreach ($this->formats as $format) {
            $parsed = $format->parse($text);

            if ($parsed instanceof DateTimeImmutable) {
                return new Value($parsed);
            }
        }

        throw new StepFailed(
            messageKey: 'loom::errors.not_a_date_in_format',
            parameters: ['input' => $text, 'format' => implode(' or ', array_map(fn(DateFormat $format): string => $format->label(), $this->formats))],
            input: $value->cell,
        );
    }

    /**
     * An Excel serial day as a date at midnight, or null when the cell isn't a number in range.
     */
    private function fromSerial(string|int|float|bool|DateTimeImmutable|null $cell): ?CarbonImmutable
    {
        if (!is_int($cell) && !is_float($cell) && (!is_string($cell) || !is_numeric($cell))) {
            return null;
        }

        $number = is_string($cell) ? 0 + $cell : $cell;

        if ($number < 1 || $number > self::MAX_SERIAL) {
            return null;
        }

        return CarbonImmutable::create(1899, 12, 30)?->addDays((int)floor($number));
    }
}
