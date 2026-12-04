<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Support;

use Closure;
use Illuminate\Support\Str;

final class ValueList
{
    public static function normalise(string $value): string
    {
        return mb_strtolower(Str::trim($value));
    }

    /**
     * @param list<string> $values
     *
     * @return array<string, true>
     */
    public static function set(array $values): array
    {
        return array_fill_keys(array_map(self::normalise(...), $values), true);
    }

    /**
     * @param array<string, true> $set
     */
    public static function inSet(array $set, string $text): bool
    {
        return isset($set[self::normalise($text)]);
    }

    /**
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
