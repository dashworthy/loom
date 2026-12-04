<?php

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;

/**
 * A step a package user writes: shouts the value with a configurable number of exclamation marks, and fails on a
 * question.
 */
final readonly class ShoutStep implements Step
{
    public function __construct(public int $times) {}

    public static function type(): string
    {
        return 'shout';
    }

    public static function rules(): array
    {
        return ['times' => ['required', 'integer', 'min:1', 'max:5']];
    }

    public static function fromSettings(array $settings): static
    {
        return new self(times: (int)$settings['times']);
    }

    public function settings(): array
    {
        return ['times' => $this->times];
    }

    public function apply(Value $value, Row $row): Value
    {
        if (str_contains($value->asText(), '?')) {
            throw new StepFailed(messageKey: 'shout::errors.question', parameters: ['input' => $value->asText()], input: $value->value);
        }

        return new Value(mb_strtoupper($value->asText()) . str_repeat('!', $this->times));
    }
}
