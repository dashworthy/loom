<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\DateFormat;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Support\Settings;
use DateTimeImmutable;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * Text → date, for imports. Tries each format in the order listed and the first strict match wins, so the order
 * decides ambiguous text such as 03/05/2024 under both m/d/Y and d/m/Y. A date passes through unchanged; numbers
 * are not read as dates.
 */
final readonly class ParseDateStep implements Step
{
    /**
     * @param list<DateFormat> $formats
     *
     * @throws InvalidArgumentException when no format is given
     */
    public function __construct(public array $formats)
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
        );
    }

    public function settings(): array
    {
        return ['date_formats' => array_map(fn(DateFormat $format): string => $format->value, $this->formats)];
    }

    public function apply(Value $value, Row $row): Value
    {
        if ($value->isBlank()) {
            return $value;
        }

        if ($value->cell instanceof DateTimeImmutable) {
            return $value;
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
}
