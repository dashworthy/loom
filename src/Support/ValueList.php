<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Support;

use Closure;
use Illuminate\Support\Str;

/**
 * A step's list of values, as one_of, blank_if, not_in and require_if store them: the validation rules for the list,
 * and matching that ignores case and surrounding whitespace, the way map compares.
 *
 * @internal
 */
final class ValueList
{
    public static function normalise(string $value): string
    {
        return mb_strtolower(Str::trim($value));
    }

    /**
     * The values normalised, as a set to look text up in. A step builds it once, not for every row.
     *
     * @param list<string> $values
     *
     * @return array<string, true>
     */
    public static function set(array $values): array
    {
        return array_fill_keys(array_map(self::normalise(...), $values), true);
    }

    /**
     * Whether the text is in the set, ignoring case and surrounding whitespace.
     *
     * @param array<string, true> $set
     */
    public static function inSet(array $set, string $text): bool
    {
        return isset($set[self::normalise($text)]);
    }

    /**
     * Rules for a list of at least one value under $key, each text within max_text_length and at most max_map_pairs of
     * them.
     *
     * @param bool $nullable whether the list may be left out or null
     * @param bool $distinct whether two values may not match each other once normalised
     *
     * @return array<string, mixed>
     */
    public static function rules(string $key = 'values', bool $nullable = false, bool $distinct = true): array
    {
        $list = [...($nullable ? ['sometimes', 'nullable'] : ['required']), 'array', 'min:1', 'max:' . Limits::get('max_map_pairs')];

        return [
            $key        => $distinct ? [...$list, self::distinct()] : $list,
            "{$key}.*"  => ['required', 'string', 'max:' . Limits::get('max_text_length')],
        ];
    }

    /**
     * The stored list as text values.
     *
     * @param array<array-key, mixed> $settings
     *
     * @return list<string>
     */
    public static function fromSettings(array $settings, string $key = 'values'): array
    {
        return array_map(fn(mixed $value): string => is_scalar($value) ? (string)$value : '', Settings::list($settings, $key));
    }

    private static function distinct(): Closure
    {
        return function(string $attribute, mixed $values, Closure $fail): void {
            $normalised = collect(is_array($values) ? $values : [])
                ->filter(fn(mixed $value): bool => is_string($value))
                ->map(fn(string $value): string => self::normalise($value));

            if ($normalised->duplicates()->isNotEmpty()) {
                $fail('The list holds the same value more than once.');
            }
        };
    }
}
