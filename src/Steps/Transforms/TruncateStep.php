<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps\Transforms;

use Dashworthy\Loom\Contracts\Transform;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Support\Settings;

/**
 * Cuts text to at most this many characters.
 */
final readonly class TruncateStep implements Transform
{
    public function __construct(public int $length) {}

    public static function type(): string
    {
        return 'truncate';
    }

    public static function rules(): array
    {
        return ['length' => ['required', 'integer', 'min:1']];
    }

    public static function fromSettings(array $settings): static
    {
        return new self(length: Settings::int($settings, 'length'));
    }

    public function settings(): array
    {
        return ['length' => $this->length];
    }

    public function transform(Value $value, Row $row): Value
    {
        if ($value->isBlank()) {
            return $value;
        }

        return new Value(mb_substr($value->asText(), 0, $this->length));
    }
}
