<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Support\Settings;
use Illuminate\Validation\Rule;

/**
 * Number → text with a fixed number of decimals, e.g. 1234.5 → "1,234.50", for exports.
 */
final readonly class FormatNumberStep implements Step
{
    public function __construct(public int $decimals, public string $decimal = '.', public bool $thousands = false) {}

    public static function type(): string
    {
        return 'format_number';
    }

    public static function rules(): array
    {
        return [
            'decimals'  => ['required', 'integer', 'min:0', 'max:10'],
            'decimal'   => ['sometimes', Rule::in(['.', ','])],
            'thousands' => ['sometimes', 'boolean'],
        ];
    }

    public static function fromSettings(array $settings): static
    {
        return new self(
            decimals: Settings::int($settings, 'decimals'),
            decimal: Settings::string($settings, 'decimal', '.') === ',' ? ',' : '.',
            thousands: Settings::bool($settings, 'thousands', false),
        );
    }

    public function settings(): array
    {
        return ['decimals' => $this->decimals, 'decimal' => $this->decimal, 'thousands' => $this->thousands];
    }

    public function apply(Value $value, Row $row): Value
    {
        if ($value->isBlank()) {
            return $value;
        }

        $input = $value->value;

        if (!is_int($input) && !is_float($input) && (!is_string($input) || !is_numeric($input))) {
            throw new StepFailed(messageKey: 'loom::errors.not_a_number', parameters: ['input' => $value->asText()], input: $input);
        }

        $separator = $this->thousands ? ($this->decimal === '.' ? ',' : '.') : '';

        return new Value(number_format((float)$input, $this->decimals, $this->decimal, $separator));
    }
}
