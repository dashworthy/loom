<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Support\Settings;

/**
 * Number × factor, for unit changes: cents to dollars (0.01), pounds to kilograms (0.45359237), a percent to a
 * fraction (0.01). Reads numbers and numeric text. The result is an int when the value and the factor are both whole
 * and decimals isn't set, otherwise a float, rounded to decimals when that is set.
 */
final readonly class MultiplyStep implements Step
{
    public function __construct(public int|float $factor, public ?int $decimals = null) {}

    public static function type(): string
    {
        return 'multiply';
    }

    public static function rules(): array
    {
        return [
            'factor'   => ['required', 'numeric'],
            'decimals' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:10'],
        ];
    }

    public static function fromSettings(array $settings): static
    {
        $decimals = $settings['decimals'] ?? null;

        return new self(
            factor: Settings::number($settings, 'factor'),
            decimals: $decimals === null ? null : Settings::int($settings, 'decimals'),
        );
    }

    public function settings(): array
    {
        return ['factor' => $this->factor, 'decimals' => $this->decimals];
    }

    public function apply(Value $value, Row $row): Value
    {
        if ($value->isBlank()) {
            return $value;
        }

        $cell = $value->cell;

        if (!is_int($cell) && !is_float($cell) && (!is_string($cell) || !is_numeric($cell))) {
            throw new StepFailed(messageKey: 'loom::errors.not_a_number', parameters: ['input' => $value->asText()], input: $cell);
        }

        $product = (is_string($cell) ? 0 + $cell : $cell) * $this->factor;

        return new Value($this->decimals === null ? $product : round($product, $this->decimals));
    }
}
