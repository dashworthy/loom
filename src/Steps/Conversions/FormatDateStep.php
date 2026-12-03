<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps\Conversions;

use Dashworthy\Loom\Contracts\Conversion;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\DateFormat;
use Dashworthy\Loom\Exceptions\StepFailed;
use DateTimeImmutable;
use Illuminate\Support\Str;

/**
 * Date → text, for exports. Also reads the Y-m-d and Y-m-d H:i:s text a database gives.
 */
final readonly class FormatDateStep implements Conversion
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

    public function convert(Value $value, Row $row): Value
    {
        if ($value->isBlank()) {
            return $value;
        }

        $date = $value->cell instanceof DateTimeImmutable ? $value->cell : $this->fromDatabaseText($value->asText());

        if (!$date instanceof DateTimeImmutable) {
            throw new StepFailed(messageKey: 'loom::errors.not_a_date', parameters: ['input' => $value->asText()], input: $value->cell);
        }

        return new Value($this->format->format($date));
    }

    private function fromDatabaseText(string $text): ?DateTimeImmutable
    {
        $text = Str::trim($text);

        return DateFormat::strictly('!Y-m-d H:i:s', $text) ?? DateFormat::strictly('!Y-m-d', $text);
    }
}
