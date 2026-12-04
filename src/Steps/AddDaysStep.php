<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Carbon\CarbonImmutable;
use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Support\Limits;
use Dashworthy\Loom\Support\Settings;
use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Moves a date by a number of days: a fixed days offset (negative goes back), or the whole number in another column
 * when source_key is set, e.g. a due date from an invoice date and a terms column. Takes a date only, so put
 * parse_date or parse_datetime first for text. Keeps any time of day. A blank offset column leaves the date as it
 * was.
 */
final readonly class AddDaysStep implements Step
{
    /**
     * About a hundred years either way.
     */
    private const int MAX_DAYS = 36500;

    /**
     * @throws InvalidArgumentException unless exactly one of days and sourceKey is set
     */
    public function __construct(public ?int $days = null, public ?string $sourceKey = null)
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
        ];
    }

    public static function fromSettings(array $settings): static
    {
        return new self(
            days: ($settings['days'] ?? null) === null ? null : Settings::int($settings, 'days'),
            sourceKey: ($settings['source_key'] ?? null) === null ? null : Settings::string($settings, 'source_key'),
        );
    }

    public function settings(): array
    {
        return ['days' => $this->days, 'source_key' => $this->sourceKey];
    }

    public function apply(Value $value, Row $row): Value
    {
        if ($value->isBlank()) {
            return $value;
        }

        $cell = $value->cell;

        if (!$cell instanceof DateTimeImmutable) {
            throw new StepFailed(messageKey: 'loom::errors.not_a_date', parameters: ['input' => $value->asText()], input: $cell);
        }

        $days = $this->days ?? $this->daysFrom($row);

        return $days === null ? $value : new Value(CarbonImmutable::instance($cell)->addDays($days));
    }

    /**
     * The whole number of days in the source_key column, or null when it's blank. The column is read as the reader gave
     * it, so an int, a whole float such as 30.0, or whole number text all count.
     *
     * @throws StepFailed when the column holds anything but a whole number
     */
    private function daysFrom(Row $row): ?int
    {
        $offset = new Value($row->get((string)$this->sourceKey));

        if ($offset->isBlank()) {
            return null;
        }

        $days = is_bool($offset->cell) ? false : filter_var($offset->cell, FILTER_VALIDATE_INT);

        return $days === false
            ? throw new StepFailed(messageKey: 'loom::errors.not_a_number', parameters: ['input' => $offset->asText()], input: $offset->cell)
            : $days;
    }
}
