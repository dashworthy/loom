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
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * Rounds a number to a multiple of increment: to the nearest (halves away from zero), up (towards positive infinity)
 * or down (towards negative infinity), e.g. 2.1 → 2.25 rounding up to quarters. Reads numbers and numeric text. The
 * result is an int when the increment and the result are whole, otherwise a float with the increment's decimals.
 */
final readonly class RoundStep implements Step
{
    public const array MODES = ['nearest', 'up', 'down'];

    /**
     * The smallest increment: below it, the increment's decimals can't be counted exactly.
     */
    public const float MIN_INCREMENT = 0.0000000001;

    /**
     * @throws InvalidArgumentException when the increment is below MIN_INCREMENT or the mode is unknown
     */
    public function __construct(public int|float $increment = 1, public string $mode = 'nearest')
    {
        if ($increment < self::MIN_INCREMENT) {
            throw new InvalidArgumentException('A round step needs an increment of at least 0.0000000001');
        }

        if (!in_array($mode, self::MODES, true)) {
            throw new InvalidArgumentException(sprintf('Unknown rounding mode "%s"', $mode));
        }
    }

    public static function type(): string
    {
        return 'round';
    }

    public static function rules(): array
    {
        return [
            'increment' => ['sometimes', 'numeric', new FiniteNumber, 'min:0.0000000001'],
            'mode'      => ['sometimes', 'string', Rule::in(self::MODES)],
        ];
    }

    public static function fromSettings(array $settings): static
    {
        return new self(increment: Settings::number($settings, 'increment', 1), mode: Settings::string($settings, 'mode', 'nearest'));
    }

    public function settings(): array
    {
        return ['increment' => $this->increment, 'mode' => $this->mode];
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

        $steps = round($number / $this->increment, 9);
        $steps = match ($this->mode) {
            'up'    => ceil($steps),
            'down'  => floor($steps),
            default => round($steps),
        };

        $decimals = $this->decimals();
        $result   = NumberReader::finite(round($steps * $this->increment, $decimals));

        return match (true) {
            $result === null                                                                                   => throw new StepFailed(messageKey: 'loom::errors.not_a_number', parameters: ['input' => $value->asText()], input: $value->value),
            // A whole result is an int only inside the int range, where the cast can't wrap.
            $decimals === 0 && floor($result) === $result && abs($result) < (float)PHP_INT_MAX                 => new Value((int)$result),
            default                                                                                            => new Value($result),
        };
    }

    /**
     * How many decimal places the increment has: 0 for 5, 2 for 0.25.
     */
    private function decimals(): int
    {
        return Str::length(Str::after(rtrim(sprintf('%.10F', $this->increment), '0'), '.'));
    }
}
