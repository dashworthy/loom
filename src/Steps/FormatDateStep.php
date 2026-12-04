<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\DateFormat;
use Dashworthy\Loom\Exceptions\StepFailed;
use DateTimeImmutable;

/**
 * Date → text, for exports. Takes a date only, so put parse_date or parse_datetime first for text.
 */
final readonly class FormatDateStep implements Step
{
    public function __construct(public DateFormat $format) {}

    public static function type(): string
    {
        return 'format_date';
    }

    public static function rules(): array
    {
        return DateFormat::settingRules();
    }

    public static function fromSettings(array $settings): static
    {
        return new self(format: DateFormat::fromSettings($settings));
    }

    public function settings(): array
    {
        return ['date_format' => $this->format->value];
    }

    public function apply(Value $value, Row $row): Value
    {
        if ($value->isBlank()) {
            return $value;
        }

        $date = $value->cell;

        if (!$date instanceof DateTimeImmutable) {
            throw new StepFailed(messageKey: 'loom::errors.not_a_date', parameters: ['input' => $value->asText()], input: $value->cell);
        }

        return new Value($this->format->format($date));
    }
}
