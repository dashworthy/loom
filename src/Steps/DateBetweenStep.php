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
use InvalidArgumentException;

/**
 * Fails a date before not_before or after not_after, comparing dates only. Each bound is a Y-m-d date or "today" with
 * an optional offset in days ("today+30", "today-7"), resolved in the app's timezone when the step runs. Reads date
 * cells and Y-m-d or Y-m-d H:i:s text, and passes the value through unchanged. A blank value passes, so use require for
 * that.
 */
final readonly class DateBetweenStep implements Step
{
    /**
     * A bound as stored: a Y-m-d date, or today with an optional offset of up to five digits of days.
     */
    private const string BOUND = '/^(\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])|today([+-]\d{1,5})?)$/';

    /**
     * @throws InvalidArgumentException when neither bound is set, or a bound isn't a real date or today±N
     */
    public function __construct(public ?string $notBefore = null, public ?string $notAfter = null)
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
        ];
    }

    public static function fromSettings(array $settings): static
    {
        return new self(notBefore: self::optionalString($settings, 'not_before'), notAfter: self::optionalString($settings, 'not_after'));
    }

    public function settings(): array
    {
        return ['not_before' => $this->notBefore, 'not_after' => $this->notAfter];
    }

    public function apply(Value $value, Row $row): Value
    {
        if ($value->isBlank()) {
            return $value;
        }

        $date = CellText::toDate($value->cell);

        if (!$date instanceof DateTimeImmutable) {
            throw new StepFailed(messageKey: 'loom::errors.not_a_date', parameters: ['input' => $value->asText()], input: $value->cell);
        }

        $day = $date->format('Y-m-d');

        if ($this->notBefore !== null && $day < ($bound = $this->resolve($this->notBefore))) {
            throw new StepFailed(messageKey: 'loom::errors.too_early', parameters: ['input' => $value->asText(), 'date' => $bound], input: $value->cell);
        }

        if ($this->notAfter !== null && $day > ($bound = $this->resolve($this->notAfter))) {
            throw new StepFailed(messageKey: 'loom::errors.too_late', parameters: ['input' => $value->asText(), 'date' => $bound], input: $value->cell);
        }

        return $value;
    }

    /**
     * The bound as a Y-m-d date, with today taken in the app's timezone.
     */
    private function resolve(string $bound): string
    {
        if (!str_starts_with($bound, 'today')) {
            return $bound;
        }

        return CarbonImmutable::now(config()->string('app.timezone', 'UTC'))->addDays((int)substr($bound, 5))->format('Y-m-d');
    }

    /**
     * @param array<array-key, mixed> $settings
     */
    private static function optionalString(array $settings, string $key): ?string
    {
        return ($settings[$key] ?? null) === null ? null : Settings::string($settings, $key);
    }
}
