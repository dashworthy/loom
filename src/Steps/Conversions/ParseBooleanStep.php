<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps\Conversions;

use Dashworthy\Loom\Contracts\Conversion;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Support\Settings;
use Illuminate\Support\Str;

/**
 * Text → true or false: reads yes/no, y/n, true/false, 1/0 and x, ignoring case and surrounding spaces.
 */
final readonly class ParseBooleanStep implements Conversion
{
    private const array TRUE = ['yes', 'y', 'true', '1', 'x'];

    private const array FALSE = ['no', 'n', 'false', '0'];

    public function __construct(public bool $blankIsFalse = false) {}

    public static function type(): string
    {
        return 'parse_boolean';
    }

    public static function rules(): array
    {
        return ['blank_is_false' => ['sometimes', 'boolean']];
    }

    public static function fromSettings(array $settings): static
    {
        return new self(blankIsFalse: Settings::bool($settings, 'blank_is_false', false));
    }

    public function settings(): array
    {
        return ['blank_is_false' => $this->blankIsFalse];
    }

    public function convert(Value $value, Row $row): Value
    {
        if ($value->isBlank()) {
            return $this->blankIsFalse ? new Value(false) : $value;
        }

        if (is_bool($value->cell)) {
            return $value;
        }

        $text = mb_strtolower(Str::trim($value->asText()));

        return match (true) {
            in_array($text, self::TRUE, true)  => new Value(true),
            in_array($text, self::FALSE, true) => new Value(false),
            default                            => throw new StepFailed(
                messageKey: 'loom::errors.not_a_boolean',
                parameters: ['input' => $value->asText()],
                input: $value->cell,
            ),
        };
    }
}
