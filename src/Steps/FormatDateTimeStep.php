<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\DateFormat;
use Dashworthy\Loom\Enums\DateTimeFormat;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Support\DateReader;

/**
 * Date and time → text, for exports. Reads a date, or text in an unambiguous format (Y-m-d, Y-m-d H:i:s, ISO 8601) or
 * in one of date_formats, tried in order.
 */
final readonly class FormatDateTimeStep implements Step
{
    /**
     * @param list<DateFormat> $formats the formats text is read in, besides the unambiguous ones
     */
    public function __construct(public DateTimeFormat $format, public array $formats = []) {}

    public static function type(): string
    {
        return 'format_datetime';
    }

    public static function rules(): array
    {
        return [...DateTimeFormat::settingRules(), ...DateFormat::listRules(required: false)];
    }

    public static function fromSettings(array $settings): static
    {
        return new self(format: DateTimeFormat::fromSettings($settings), formats: DateFormat::listFromSettings($settings));
    }

    public function settings(): array
    {
        return [DateTimeFormat::settingKey() => $this->format->value, 'date_formats' => DateFormat::listToSettings($this->formats)];
    }

    public function apply(Value $value, Row $row): Value
    {
        if ($value->isBlank()) {
            return $value;
        }

        $read = DateReader::read($value, $this->formats);

        if ($read === null) {
            throw new StepFailed(messageKey: 'loom::errors.not_a_datetime', parameters: ['input' => $value->asText()], input: $value->value);
        }

        return new Value($this->format->format($read['date']));
    }
}
