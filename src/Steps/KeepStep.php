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
use UConverter;

final readonly class KeepStep implements Step
{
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

        $kept = match ($this->kind) {
            TextKind::Digits       => preg_replace('/[^0-9]+/', '', $value->asText()),
            TextKind::Letters      => preg_replace('/[^\p{L}\p{M}]+/u', '', (string)UConverter::transcode($value->asText(), 'UTF-8', 'UTF-8')),
            default                => preg_replace('/[^\p{L}\p{M}\p{N}]+/u', '', (string)UConverter::transcode($value->asText(), 'UTF-8', 'UTF-8')),
        };

        return new Value(in_array($kept, [null, ''], true) ? null : $kept);
    }
}
