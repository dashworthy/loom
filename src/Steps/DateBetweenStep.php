<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Carbon\CarbonImmutable;
use Closure;
use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\DateFormat;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Rules\NotBefore;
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
    private const string BOUND = '/^(\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])|today([+-]\d{1,5})?)$/D';

    /**
     * @param list<DateFormat> $formats the formats text is read in, besides the unambiguous ones
     *
     * @throws InvalidArgumentException when neither bound is set, a bound isn't a real date or today±N, or not_before is
     *                                  after not_after
     */
    public function __construct(public ?string $notBefore = null, public ?string $notAfter = null, public array $formats = [])
    {
        if ($notBefore === null && $notAfter === null) {
            throw new InvalidArgumentException('A date between step needs not_before, not_after or both');
        }

        foreach ([$notBefore, $notAfter] as $bound) {
            if ($bound !== null && !self::isBound($bound)) {
                throw new InvalidArgumentException(sprintf('"%s" isn\'t a Y-m-d date or today, today+N or today-N', $bound));
            }
        }

        if (self::inOrder($notBefore, $notAfter) === false) {
            throw new InvalidArgumentException('A date between step\'s not_before must not be after its not_after');
        }
    }

    public static function type(): string
    {
        return 'date_between';
    }

    public static function rules(): array
    {
        return [
            'not_before' => ['nullable', 'string', 'regex:' . self::BOUND, self::realDate(...), 'required_without:not_after'],
            'not_after'  => ['nullable', 'string', 'regex:' . self::BOUND, self::realDate(...), 'required_without:not_before', new NotBefore('not_before', self::inOrder(...))],
            ...DateFormat::listRules(required: false),
        ];
    }

    public static function fromSettings(array $settings): static
    {
        return new self(
            notBefore: Settings::optionalString($settings, 'not_before'),
            notAfter: Settings::optionalString($settings, 'not_after'),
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

    /**
     * Whether the bound is a real Y-m-d date, or today±N.
     */
    private static function isBound(string $bound): bool
    {
        return preg_match(self::BOUND, $bound) === 1
            && (str_starts_with($bound, 'today') || DateFormat::strictly('!Y-m-d', $bound) instanceof CarbonImmutable);
    }

    /**
     * Fails a bound the regex lets through that isn't a real date, such as 2025-02-29.
     *
     * @param Closure(string): mixed $fail
     */
    private static function realDate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && preg_match(self::BOUND, $value) === 1 && !self::isBound($value)) {
            $fail('This isn\'t a real date.');
        }
    }

    /**
     * Whether not_before is on or before not_after: compared when both are dates or both are today±N, otherwise null,
     * since a date and today±N change order as the days pass.
     */
    private static function inOrder(mixed $notBefore, mixed $notAfter): ?bool
    {
        if (!is_string($notBefore) || !is_string($notAfter) || !self::isBound($notBefore) || !self::isBound($notAfter)) {
            return null;
        }

        return match (true) {
            !str_starts_with($notBefore, 'today') && !str_starts_with($notAfter, 'today') => $notBefore <= $notAfter,
            str_starts_with($notBefore, 'today') && str_starts_with($notAfter, 'today')   => (int)substr($notBefore, 5) <= (int)substr($notAfter, 5),
            default                                                                       => null,
        };
    }

    private function timezone(): string
    {
        return config()->string('app.timezone', 'UTC');
    }
}
