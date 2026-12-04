<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\TextKind;
use Dashworthy\Loom\Support\Settings;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * Keeps only the characters of one kind (digits, letters, or letters and digits), the way matches defines them, for
 * phone numbers, postcodes and account numbers. The result is text, so leading zeros stay; nothing left gives blank.
 */
final readonly class KeepStep implements Step
{
    /**
     * @throws InvalidArgumentException for the email kind, which isn't a set of characters
     */
    public function __construct(public TextKind $kind)
    {
        if ($kind === TextKind::Email) {
            throw new InvalidArgumentException('keep can\'t keep an email address; use digits, letters or alphanumeric');
        }
    }

    public static function type(): string
    {
        return 'keep';
    }

    public static function rules(): array
    {
        return ['kind' => ['required', Rule::enum(TextKind::class)->only([TextKind::Digits, TextKind::Letters, TextKind::Alphanumeric])]];
    }

    public static function fromSettings(array $settings): static
    {
        $kind = Settings::string($settings, 'kind');

        return new self(kind: TextKind::tryFrom($kind) ?? throw new InvalidArgumentException(sprintf('Unknown text kind "%s"', $kind)));
    }

    public function settings(): array
    {
        return ['kind' => $this->kind->value];
    }

    public function apply(Value $value, Row $row): Value
    {
        if ($value->isBlank()) {
            return $value;
        }

        $others = match ($this->kind) {
            TextKind::Digits       => '/\D+/u',
            TextKind::Letters      => '/\P{L}+/u',
            default                => '/[^\p{L}\p{N}]+/u',
        };

        $kept = preg_replace($others, '', $value->asText()) ?? '';

        return new Value($kept === '' ? null : $kept);
    }
}
