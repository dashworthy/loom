<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps\Transforms;

use Dashworthy\Loom\Contracts\Transform;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;

/**
 * Title case for names and addresses: "ronald mcdonald" → "Ronald McDonald", "o'neal" → "O'Neal",
 * "po box" → "PO Box".
 */
final readonly class TitleCaseStep implements Transform
{
    public static function type(): string
    {
        return 'title_case';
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

        $text = mb_convert_case(mb_strtolower($value->cell), MB_CASE_TITLE);
        $text = preg_replace_callback('/\bMc(\p{Ll})/u', fn(array $m): string => 'Mc' . mb_strtoupper($m[1]), $text) ?? $text;
        $text = preg_replace_callback("/\\b(\\p{Lu})'(\\p{Ll})/u", fn(array $m): string => "{$m[1]}'" . mb_strtoupper($m[2]), $text) ?? $text;
        $text = preg_replace('/\bP\.?\s?O\.?\s+Box\b/iu', 'PO Box', $text) ?? $text;

        return new Value($text);
    }
}
