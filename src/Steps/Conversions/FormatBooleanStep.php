<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps\Conversions;

use Dashworthy\Loom\Contracts\Conversion;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Support\Limits;
use Dashworthy\Loom\Support\Settings;

/**
 * True or false → the text the other system expects, e.g. "Y" and "N", for exports.
 */
final readonly class FormatBooleanStep implements Conversion
{
    public function __construct(public string $true, public string $false) {}

    public static function type(): string
    {
        return 'format_boolean';
    }

    public static function rules(): array
    {
        $text = Limits::get('max_text_length');

        return [
            'true'  => ['present', 'string', "max:{$text}"],
            'false' => ['present', 'string', "max:{$text}"],
        ];
    }

    public static function fromSettings(array $settings): static
    {
        return new self(true: Settings::string($settings, 'true'), false: Settings::string($settings, 'false'));
    }

    public function settings(): array
    {
        return ['true' => $this->true, 'false' => $this->false];
    }

    public function convert(Value $value, Row $row): Value
    {
        if ($value->isBlank()) {
            return $value;
        }

        return match ($value->cell) {
            true, 1, '1'  => new Value($this->true),
            false, 0, '0' => new Value($this->false),
            default       => throw new StepFailed(messageKey: 'loom::errors.not_a_boolean', parameters: ['input' => $value->asText()], input: $value->cell),
        };
    }
}
