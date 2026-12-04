<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\TimeFormat;
use Dashworthy\Loom\Exceptions\StepFailed;
use DateTimeImmutable;

/**
 * Text → time of day, for imports. A time on its own is put on a fixed date, 1970-01-01 in UTC, which has no daylight
 * saving, so the result never depends on the run date and format_time writes the same time back out; a date and time
 * passes through, since format_time reads only its time.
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

        $parsed = $this->format->parse($value->asText(), 'UTC');

        if (!$parsed instanceof DateTimeImmutable) {
            throw new StepFailed(
                messageKey: 'loom::errors.not_a_time_in_format',
                parameters: ['input' => $value->asText(), 'format' => $this->format->label()],
                input: $value->value,
            );
        }

        return new Value($parsed);
    }
}
