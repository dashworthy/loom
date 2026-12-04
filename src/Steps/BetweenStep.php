<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Rules\FiniteNumber;
use Dashworthy\Loom\Rules\NotBefore;
use Dashworthy\Loom\Support\NumberReader;
use Dashworthy\Loom\Support\Settings;
use InvalidArgumentException;

/**
 * Fails a number below min or above max, e.g. a quantity that must be 1 to 99. Reads numbers and numeric text, and
 * passes the value through unchanged. A blank value passes, so use require for that.
 */
final readonly class BetweenStep implements Step
{
    /**
     * @throws InvalidArgumentException when neither bound is set, or min is above max
     */
    public function __construct(public int|float|null $min = null, public int|float|null $max = null)
    {
        if ($min === null && $max === null) {
            throw new InvalidArgumentException('A between step needs a min, a max or both');
        }

        if ($min !== null && $max !== null && $min > $max) {
            throw new InvalidArgumentException('A between step\'s min must not be above its max');
        }
    }

    public static function type(): string
    {
        return 'between';
    }

    public static function rules(): array
    {
        return [
            'min' => ['nullable', 'numeric', new FiniteNumber, 'required_without:max'],
            'max' => ['nullable', 'numeric', new FiniteNumber, 'required_without:min', new NotBefore('min', fn(mixed $min, mixed $max): ?bool => is_numeric($min) && is_numeric($max) ? $min <= $max : null)],
        ];
    }

    public static function fromSettings(array $settings): static
    {
        return new self(min: Settings::optionalNumber($settings, 'min'), max: Settings::optionalNumber($settings, 'max'));
    }

    public function settings(): array
    {
        return ['min' => $this->min, 'max' => $this->max];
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

        if ($this->min !== null && $number < $this->min) {
            throw new StepFailed(messageKey: 'loom::errors.too_small', parameters: ['input' => $value->asText(), 'min' => (string)$this->min], input: $value->value);
        }

        if ($this->max !== null && $number > $this->max) {
            throw new StepFailed(messageKey: 'loom::errors.too_large', parameters: ['input' => $value->asText(), 'max' => (string)$this->max], input: $value->value);
        }

        return $value;
    }
}
