<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Carbon\CarbonImmutable;
use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\DateFormat;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Support\DateReader;
use Dashworthy\Loom\Support\Limits;
use Dashworthy\Loom\Support\Settings;
use InvalidArgumentException;

/**
 * Moves a date by a number of days: a fixed days offset (negative goes back), or the whole number in another column
 * when source_key is set, e.g. a due date from an invoice date and a terms column. Reads a date, or text in
 * an unambiguous format (Y-m-d, Y-m-d H:i:s, ISO 8601) or in one of date_formats, tried in order. A date gives a date
 * back, and text gives text in the format it was read in. Keeps any time of day. A blank offset column leaves the
 * value as it was.
 */
final readonly class AddDaysStep implements Step
{
    /**
     * About a hundred years either way.
     */
    private const int MAX_DAYS = 36500;

    /**
     * @param list<DateFormat> $formats the formats text is read in, besides the unambiguous ones
     *
     * @throws InvalidArgumentException unless exactly one of days and sourceKey is set
     */
    public function __construct(public ?int $days = null, public ?string $sourceKey = null, public array $formats = [])
    {
        if (($days === null) === ($sourceKey === null)) {
            throw new InvalidArgumentException('An add days step needs either days or source_key, not both');
        }
    }

    public static function type(): string
    {
        return 'add_days';
    }

    public static function rules(): array
    {
        return [
            'days'       => ['nullable', 'integer', 'min:-' . self::MAX_DAYS, 'max:' . self::MAX_DAYS, 'required_without:source_key', 'prohibits:source_key'],
            'source_key' => ['nullable', 'string', 'max:' . Limits::get('max_text_length'), 'required_without:days'],
            ...DateFormat::listRules(required: false),
        ];
    }

    public static function fromSettings(array $settings): static
    {
        return new self(
            days: Settings::optionalInt($settings, 'days'),
            sourceKey: Settings::optionalString($settings, 'source_key'),
            formats: DateFormat::listFromSettings($settings),
        );
    }

    public function settings(): array
    {
        return ['days' => $this->days, 'source_key' => $this->sourceKey, 'date_formats' => DateFormat::listToSettings($this->formats)];
    }

    public function apply(Value $value, Row $row): Value
    {
        if ($value->isBlank()) {
            return $value;
        }

        $read = DateReader::read($value, $this->formats);

        if ($read === null) {
            throw new StepFailed(messageKey: 'loom::errors.not_a_date', parameters: ['input' => $value->asText()], input: $value->value);
        }

        $days = $this->days ?? $this->daysFrom($row, $value);

        if ($days === null) {
            return $value;
        }

        $moved = CarbonImmutable::instance($read['date'])->addDays($days);

        // A two-digit year is written with four, so a date moved past 2069 isn't read back as 1970.
        return new Value($read['format'] === null ? $moved : $moved->format(str_replace('y', 'Y', $read['format'])));
    }

    /**
     * The whole number of days in the source_key column, or null when it's blank. The column is read as the reader gave
     * it, so an int, a whole float such as 30.0, or whole number text all count, within the same range as days.
     *
     * @throws StepFailed when the column holds anything else, naming the column and keeping the date as the input
     */
    private function daysFrom(Row $row, Value $date): ?int
    {
        $offset = new Value($row->get((string)$this->sourceKey));

        if ($offset->isBlank()) {
            return null;
        }

        $days       = is_bool($offset->value) ? false : filter_var($offset->value, FILTER_VALIDATE_INT);
        $parameters = ['input' => $offset->asText(), 'source' => (string)$this->sourceKey];

        return match (true) {
            $days === false             => throw new StepFailed(messageKey: 'loom::errors.offset_not_whole', parameters: $parameters, input: $date->value),
            abs($days) > self::MAX_DAYS => throw new StepFailed(messageKey: 'loom::errors.offset_out_of_range', parameters: [...$parameters, 'max' => (string)self::MAX_DAYS], input: $date->value),
            default                     => $days,
        };
    }
}
