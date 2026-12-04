<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\TimeFormat;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Support\DateReader;

final readonly class FormatTimeStep implements Step
{
    public function __construct(public TimeFormat $format) {}

    public static function type(): string
    {
        return 'format_time';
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

        $read = DateReader::read($value, times: true);

        if ($read === null) {
            throw new StepFailed(messageKey: 'loom::errors.not_a_time', parameters: ['input' => $value->asText()], input: $value->value);
        }

        return new Value($this->format->format($read['date']));
    }
}
