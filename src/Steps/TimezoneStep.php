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
use Dashworthy\Loom\Support\Settings;
use DateTimeZone;
use InvalidArgumentException;

/**
 * Converts a date and time to the to timezone, e.g. a vendor's local times to UTC on import, or UTC to a customer's
 * zone on export. The time is taken to be in the offset ISO 8601 text gives, otherwise in from when that is set
 * (relabelling the clock time), otherwise in the zone the value already has: the app's timezone for text. Reads a date,
 * or text in an unambiguous format or in one of date_formats, tried in order. A date gives a date back, and text gives
 * text in the format it was read in. Text in a date-only format passes through, since converting midnight would
 * move the date; a date value is always converted.
 */
final readonly class TimezoneStep implements Step
{
    /**
     * @param list<DateFormat> $formats the formats text is read in, besides the unambiguous ones
     *
     * @throws InvalidArgumentException when to or from isn't a known timezone
     */
    public function __construct(public string $to, public ?string $from = null, public array $formats = [])
    {
        foreach ([$to, $from] as $zone) {
            if ($zone !== null && !in_array($zone, DateTimeZone::listIdentifiers(), true)) {
                throw new InvalidArgumentException(sprintf('"%s" isn\'t a known timezone', $zone));
            }
        }
    }

    public static function type(): string
    {
        return 'timezone';
    }

    public static function rules(): array
    {
        return [
            'to'   => ['required', 'string', 'timezone:all'],
            'from' => ['sometimes', 'nullable', 'string', 'timezone:all'],
            ...DateFormat::listRules(required: false),
        ];
    }

    public static function fromSettings(array $settings): static
    {
        return new self(
            to: Settings::string($settings, 'to'),
            from: Settings::optionalString($settings, 'from'),
            formats: DateFormat::listFromSettings($settings),
        );
    }

    public function settings(): array
    {
        return ['to' => $this->to, 'from' => $this->from, 'date_formats' => DateFormat::listToSettings($this->formats)];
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

        $date   = CarbonImmutable::instance($read['date']);
        $format = $read['format'];

        // Only text in a format with no time is a date with no time; a date value always has one.
        if ($format !== null && !str_contains($format, 'H')) {
            return $value;
        }

        // An offset the text writes says which zone its time is in. Otherwise from relabels the clock time; text with no
        // offset, which DateReader reads in UTC, is otherwise taken in the app's timezone.
        $date = match (true) {
            $read['offset']                     => $date,
            $this->from !== null                => $date->shiftTimezone($this->from),
            $format !== null                    => $date->shiftTimezone(config()->string('app.timezone', 'UTC')),
            default                             => $date,
        };

        $converted = $date->setTimezone($this->to);

        return new Value($format === null ? $converted : $converted->format($format));
    }
}
