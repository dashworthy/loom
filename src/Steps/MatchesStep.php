<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\TextKind;
use Dashworthy\Loom\Exceptions\StepFailed;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * Checks a value's kind (digits, letters, letters and digits, an email address) and length, failing when it doesn't
 * fit. A value that fits passes through unchanged; a blank one passes too, so use require for that.
 */
final readonly class MatchesStep implements Step
{
    public function __construct(public ?TextKind $kind = null, public ?int $min = null, public ?int $max = null) {}

    public static function type(): string
    {
        return 'matches';
    }

    public static function rules(): array
    {
        return [
            'kind' => ['nullable', Rule::enum(TextKind::class)],
            'min'  => ['nullable', 'integer', 'min:0'],
            'max'  => ['nullable', 'integer', 'min:1'],
        ];
    }

    public static function fromSettings(array $settings): static
    {
        $kind = $settings['kind'] ?? null;

        return new self(
            kind: $kind === null ? null : (is_string($kind) ? TextKind::tryFrom($kind) : null) ?? throw new InvalidArgumentException(sprintf('Unknown text kind "%s"', is_scalar($kind) ? (string)$kind : get_debug_type($kind))),
            min: self::optionalInt($settings, 'min'),
            max: self::optionalInt($settings, 'max'),
        );
    }

    public function settings(): array
    {
        return ['kind' => $this->kind?->value, 'min' => $this->min, 'max' => $this->max];
    }

    public function apply(Value $value, Row $row): Value
    {
        if ($value->isBlank()) {
            return $value;
        }

        $text   = $value->asText();
        $length = mb_strlen($text);

        if ($this->kind instanceof TextKind && !$this->kind->fits($text)) {
            throw new StepFailed(messageKey: $this->kind->messageKey(), parameters: ['input' => $text], input: $value->cell);
        }

        if ($this->min !== null && $length < $this->min) {
            throw new StepFailed(messageKey: 'loom::errors.too_short', parameters: ['input' => $text, 'min' => (string)$this->min], input: $value->cell);
        }

        if ($this->max !== null && $length > $this->max) {
            throw new StepFailed(messageKey: 'loom::errors.too_long', parameters: ['input' => $text, 'max' => (string)$this->max], input: $value->cell);
        }

        return $value;
    }

    /**
     * @param array<array-key, mixed> $settings
     */
    private static function optionalInt(array $settings, string $key): ?int
    {
        $value = $settings[$key] ?? null;

        if ($value !== null && !is_int($value)) {
            throw new InvalidArgumentException(sprintf('"%s" must be a whole number', $key));
        }

        return $value;
    }
}
