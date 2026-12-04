<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Carbon\CarbonImmutable;
use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\TimeFormat;
use Dashworthy\Loom\Exceptions\StepFailed;
use DateTimeImmutable;

/**
 * Text → time of day, for imports. A time on its own is taken as that time today, the way PHP reads "14:30", so
 * format_time writes it back out; a date and time passes through, since format_time reads only its time.
 */
final readonly class ParseTimeStep implements Step
{
    public function __construct(public TimeFormat $format) {}

    public static function type(): string
    {
        return 'parse_time';
    }

    public static function rules(): array
    {
        return TimeFormat::settingRules();
    }

    public static function fromSettings(array $settings): static
    {
        return new self(format: TimeFormat::fromSettings($settings));
    }

    public function settings(): array
    {
        return [TimeFormat::settingKey() => $this->format->value];
    }

    public function apply(Value $value, Row $row): Value
    {
        if ($value->isBlank()) {
            return $value;
        }

        if ($value->value instanceof DateTimeImmutable) {
            return $value;
        }

        $parsed = $this->format->parse($value->asText());

        if (!$parsed instanceof DateTimeImmutable) {
            throw new StepFailed(
                messageKey: 'loom::errors.not_a_time_in_format',
                parameters: ['input' => $value->asText(), 'format' => $this->format->label()],
                input: $value->value,
            );
        }

        return new Value(CarbonImmutable::today()->setTimeFrom($parsed));
    }
}
