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
use InvalidArgumentException;

/**
 * Fails a date before not_before or after not_after, comparing dates only. Each bound is a Y-m-d date or "today" with
 * an optional offset in days ("today+30", "today-7"), resolved in the app's timezone when the step runs. Reads a date,
 * or text in an unambiguous format (Y-m-d, Y-m-d H:i:s, ISO 8601) or in one of date_formats, tried in order. Passes
 * the value through unchanged. A blank value passes, so use require for that.
 */
final readonly class DateBetweenStep implements Step
{
    /**
     * A bound as stored: a Y-m-d date, or today with an optional offset of up to five digits of days.
     */
    private const string BOUND = '/^(\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])|today([+-]\d{1,5})?)$/';

    /**
     * @param list<DateFormat> $formats the formats text is read in, besides the unambiguous ones
     *
     * @throws InvalidArgumentException when neither bound is set, or a bound isn't a real date or today±N
     */
    public function __construct(public ?string $notBefore = null, public ?string $notAfter = null, public array $formats = [])
    {
        if ($notBefore === null && $notAfter === null) {
            throw new InvalidArgumentException('A date between step needs not_before, not_after or both');
        }

        foreach ([$notBefore, $notAfter] as $bound) {
            if ($bound !== null && (preg_match(self::BOUND, $bound) !== 1 || (!str_starts_with($bound, 'today') && !DateFormat::strictly('!Y-m-d', $bound) instanceof CarbonImmutable))) {
                throw new InvalidArgumentException(sprintf('"%s" isn\'t a Y-m-d date or today, today+N or today-N', $bound));
            }
        }
    }

    public static function type(): string
    {
        return 'date_between';
    }

    public static function rules(): array
    {
        return [
            'not_before' => ['nullable', 'string', 'regex:' . self::BOUND, 'required_without:not_after'],
            'not_after'  => ['nullable', 'string', 'regex:' . self::BOUND, 'required_without:not_before'],
            ...DateFormat::listRules(required: false),
        ];
    }

    public static function fromSettings(array $settings): static
    {
        return new self(
            notBefore: self::optionalString($settings, 'not_before'),
            notAfter: self::optionalString($settings, 'not_after'),
            formats: DateFormat::listFromSettings($settings),
        );
    }

    public function settings(): array
    {
        return ['not_before' => $this->notBefore, 'not_after' => $this->notAfter, 'date_formats' => DateFormat::listToSettings($this->formats)];
    }

    public function apply(Value $value, Row $row): Value
    {
        if ($value->isBlank()) {
            return $value;
        }

        $input = $value->value;
        $read  = DateReader::read($value, $this->formats);

        if ($read === null) {
            throw new StepFailed(messageKey: 'loom::errors.not_a_date', parameters: ['input' => $value->asText()], input: $input);
        }

        // The value's calendar day, moved into the app timezone without changing it, so only dates are compared.
        $day = CarbonImmutable::instance($read['date'])->shiftTimezone($this->timezone())->startOfDay();

        if ($this->notBefore !== null && $day->lt($bound = $this->resolve($this->notBefore))) {
            throw new StepFailed(messageKey: 'loom::errors.too_early', parameters: ['input' => $value->asText(), 'date' => $bound->toDateString()], input: $input);
        }

        if ($this->notAfter !== null && $day->gt($bound = $this->resolve($this->notAfter))) {
            throw new StepFailed(messageKey: 'loom::errors.too_late', parameters: ['input' => $value->asText(), 'date' => $bound->toDateString()], input: $input);
        }

        return $value;
    }

    /**
     * The bound as the start of its day in the app's timezone. Carbon reads both forms: a Y-m-d date, and today±N once
     * it is written the way PHP's relative formats spell it ("today +30 days").
     */
    private function resolve(string $bound): CarbonImmutable
    {
        return CarbonImmutable::parse(preg_replace('/^today([+-]\d+)$/', 'today $1 days', $bound) ?? $bound, $this->timezone());
    }

    private function timezone(): string
    {
        return config()->string('app.timezone', 'UTC');
    }

    /**
     * @param array<array-key, mixed> $settings
     */
    private static function optionalString(array $settings, string $key): ?string
    {
        return ($settings[$key] ?? null) === null ? null : Settings::string($settings, $key);
    }
}
