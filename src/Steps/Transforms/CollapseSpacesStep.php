<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps\Transforms;

use Dashworthy\Loom\Contracts\Transform;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;

/**
 * Turns every run of spaces, tabs and non-breaking spaces into one space. Pair it with trim to clean the ends too.
 */
final readonly class CollapseSpacesStep implements Transform
{
    private const string WHITESPACE = '/[\s\x{00A0}\x{2000}-\x{200A}\x{202F}\x{205F}\x{3000}]+/u';

    public static function type(): string
    {
        return 'collapse_spaces';
    }

    public static function rules(): array
    {
        return [];
    }

    public static function fromSettings(array $settings): static
    {
        return new self;
    }

    public function settings(): array
    {
        return [];
    }

    public function transform(Value $value, Row $row): Value
    {
        if (!is_string($value->cell)) {
            return $value;
        }

        return new Value(preg_replace(self::WHITESPACE, ' ', $value->cell) ?? $value->cell);
    }
}
