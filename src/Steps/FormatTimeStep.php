<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\TimeFormat;
use Dashworthy\Loom\Exceptions\StepFailed;
use DateTimeImmutable;
use Illuminate\Support\Str;

/**
 * Time of day → text, for exports. Writes the time of any date cell, and also reads the H:i:s and H:i text a database
 * gives.
 */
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

        $time = $value->cell instanceof DateTimeImmutable ? $value->cell : $this->fromDatabaseText($value->asText());

        if (!$time instanceof DateTimeImmutable) {
            throw new StepFailed(messageKey: 'loom::errors.not_a_time', parameters: ['input' => $value->asText()], input: $value->cell);
        }

        return new Value($this->format->format($time));
    }

    private function fromDatabaseText(string $text): ?DateTimeImmutable
    {
        $text = Str::trim($text);

        return TimeFormat::strictly('!H:i:s', $text) ?? TimeFormat::strictly('!H:i', $text);
    }
}
