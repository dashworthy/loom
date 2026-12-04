<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\DateTimeFormat;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Support\CellText;
use DateTimeImmutable;
use Illuminate\Support\Str;

/**
 * Date and time → text, for exports. Also reads the Y-m-d H:i:s text a database gives. An Excel time of day has no
 * real date, so it fails rather than being written as 1899-12-30.
 */
final readonly class FormatDateTimeStep implements Step
{
    public function __construct(public DateTimeFormat $format) {}

    public static function type(): string
    {
        return 'format_datetime';
    }

    public static function rules(): array
    {
        return DateTimeFormat::settingRules();
    }

    public static function fromSettings(array $settings): static
    {
        return new self(format: DateTimeFormat::fromSettings($settings));
    }

    public function settings(): array
    {
        return [DateTimeFormat::settingKey() => $this->format->value];
    }

    public function apply(Value $value, Row $row): Value
    {
        if ($value->isBlank()) {
            return $value;
        }

        $cell     = $value->cell;
        $datetime = $cell instanceof DateTimeImmutable ? $cell : DateTimeFormat::strictly('!Y-m-d H:i:s', Str::trim($value->asText()));

        if (!$datetime instanceof DateTimeImmutable || CellText::isTimeOfDay($datetime)) {
            throw new StepFailed(messageKey: 'loom::errors.not_a_datetime', parameters: ['input' => $value->asText()], input: $cell);
        }

        return new Value($this->format->format($datetime));
    }
}
