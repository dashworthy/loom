<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\DateTimeFormat;
use Dashworthy\Loom\Exceptions\StepFailed;
use DateTimeImmutable;

/**
 * Date and time → text, for exports. Takes a date only, so put parse_datetime first for text.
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

        $cell = $value->cell;

        if (!$cell instanceof DateTimeImmutable) {
            throw new StepFailed(messageKey: 'loom::errors.not_a_datetime', parameters: ['input' => $value->asText()], input: $cell);
        }

        return new Value($this->format->format($cell));
    }
}
