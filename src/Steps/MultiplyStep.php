<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Rules\FiniteNumber;
use Dashworthy\Loom\Support\NumberReader;
use Dashworthy\Loom\Support\Settings;

/**
 * Number × factor, for unit changes: cents to dollars (0.01), pounds to kilograms (0.45359237), a percent to a
 * fraction (0.01). Reads finite numbers and numeric text. The result is an int when the value (or its text) and the
 * factor are both ints, decimals isn't set and the product fits in an int; otherwise a float, rounded to decimals when
 * that is set. 12.0 × 3 gives 36.0.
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
            'factor'   => ['required', 'numeric', new FiniteNumber],
            'decimals' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:10'],
        ];
    }

    public static function fromSettings(array $settings): static
    {
        return new self(
            factor: Settings::number($settings, 'factor'),
            decimals: Settings::optionalInt($settings, 'decimals'),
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

        $number = NumberReader::read($value);

        if ($number === null) {
            throw new StepFailed(messageKey: 'loom::errors.not_a_number', parameters: ['input' => $value->asText()], input: $value->value);
        }

        $product = NumberReader::finite($number * $this->factor);
        $product = $product === null || $this->decimals === null ? $product : NumberReader::finite(round($product, $this->decimals));

        return $product === null
            ? throw new StepFailed(messageKey: 'loom::errors.not_a_number', parameters: ['input' => $value->asText()], input: $value->value)
            : new Value($product);
    }
}
