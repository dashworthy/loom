<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Support\Limits;

/**
 * Replaces the value with text when a yes or no is true or false, reading yes/no the way parse_boolean does. The yes
 * or no is the value itself, or another column's when source_key is set. Leave true or false unset to keep the value
 * on that side. Anything that isn't a yes or no leaves the value as it was, so it never fails.
 */
final readonly class IfBoolStep implements Step
{
    public function __construct(public ?string $true = null, public ?string $false = null, public ?string $sourceKey = null) {}

    public static function type(): string
    {
        return 'if_bool';
    }

    public static function rules(): array
    {
        $text = Limits::get('max_text_length');

        return [
            'true'       => ['nullable', 'string', "max:{$text}"],
            'false'      => ['nullable', 'string', "max:{$text}"],
            'source_key' => ['nullable', 'string', 'min:1', "max:{$text}"],
        ];
    }

    public static function fromSettings(array $settings): static
    {
        return new self(
            true: self::optional($settings, 'true'),
            false: self::optional($settings, 'false'),
            sourceKey: self::optional($settings, 'source_key'),
        );
    }

    public function settings(): array
    {
        return ['true' => $this->true, 'false' => $this->false, 'source_key' => $this->sourceKey];
    }

    public function apply(Value $value, Row $row): Value
    {
        $tested = $this->sourceKey === null ? $value : new Value($row->get($this->sourceKey));
        $text   = match (ParseBooleanStep::read($tested)) {
            true    => $this->true,
            false   => $this->false,
            null    => null,
        };

        return $text === null ? $value : new Value($text);
    }

    /**
     * @param array<array-key, mixed> $settings
     */
    private static function optional(array $settings, string $key): ?string
    {
        $value = $settings[$key] ?? null;

        return is_string($value) ? $value : null;
    }
}
