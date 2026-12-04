<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Support;

use InvalidArgumentException;

/**
 * Reads values out of stored JSON, refusing the wrong shape with InvalidArgumentException.
 *
 * A setting that is missing, null, "" or only spaces is not set, as Laravel's validation treats it: rules other than
 * required skip such a value, so a step must build from whatever passed them. The exception is string(), where text
 * is a value as written (a space to pad with, or nothing to replace with), and only "" gives a default.
 */
final class Settings
{
    /**
     * @return array<array-key, mixed>
     */
    public static function object(mixed $value): array
    {
        if (!is_array($value)) {
            throw new InvalidArgumentException(sprintf('Expected an object, got %s', get_debug_type($value)));
        }

        return $value;
    }

    /**
     * Whether the setting is set: present, not null, and not text that is empty or only spaces.
     *
     * @param array<array-key, mixed> $settings
     */
    public static function has(array $settings, string $key): bool
    {
        $value = $settings[$key] ?? null;

        return $value !== null && (!is_string($value) || trim($value) !== '');
    }

    /**
     * @param array<array-key, mixed> $settings
     * @param ?list<mixed>            $default
     *
     * @return list<mixed>
     */
    public static function list(array $settings, string $key, ?array $default = null): array
    {
        $value = self::has($settings, $key) ? $settings[$key] : $default;

        if (!is_array($value)) {
            throw new InvalidArgumentException(sprintf('"%s" must be a list', $key));
        }

        return array_values($value);
    }

    /**
     * Text. With a default, "" is not set and gives the default; with none, "" is a value.
     *
     * @param array<array-key, mixed> $settings
     */
    public static function string(array $settings, string $key, ?string $default = null): string
    {
        $value = $settings[$key] ?? null;
        $value = $default !== null && in_array($value, [null, ''], true) ? $default : $value;

        if (!is_string($value)) {
            throw new InvalidArgumentException(sprintf('"%s" must be text', $key));
        }

        return $value;
    }

    /**
     * Text, or null when the setting isn't set.
     *
     * @param array<array-key, mixed> $settings
     */
    public static function optionalString(array $settings, string $key): ?string
    {
        return self::has($settings, $key) ? self::string($settings, $key) : null;
    }

    /**
     * A whole number, read the way Laravel's integer rule reads it (filter_var), so 30.0 and "30" are 30.
     *
     * @param array<array-key, mixed> $settings
     */
    public static function int(array $settings, string $key, ?int $default = null): int
    {
        if (!self::has($settings, $key)) {
            return $default ?? throw new InvalidArgumentException(sprintf('"%s" must be a whole number', $key));
        }

        $int = filter_var($settings[$key], FILTER_VALIDATE_INT);

        return $int === false ? throw new InvalidArgumentException(sprintf('"%s" must be a whole number', $key)) : $int;
    }

    /**
     * A whole number, or null when the setting isn't set.
     *
     * @param array<array-key, mixed> $settings
     */
    public static function optionalInt(array $settings, string $key): ?int
    {
        return self::has($settings, $key) ? self::int($settings, $key) : null;
    }

    /**
     * A whole or decimal number. Numeric text, as a form posts it, is read as the number it holds.
     *
     * @param array<array-key, mixed> $settings
     */
    public static function number(array $settings, string $key, int|float|null $default = null): int|float
    {
        $value = self::has($settings, $key) ? $settings[$key] : $default;

        $number = is_string($value) && is_numeric($value) ? 0 + $value : $value;

        if ((!is_int($number) && !is_float($number)) || !is_finite($number)) {
            throw new InvalidArgumentException(sprintf('"%s" must be a number', $key));
        }

        return $number;
    }

    /**
     * A number, or null when the setting isn't set.
     *
     * @param array<array-key, mixed> $settings
     */
    public static function optionalNumber(array $settings, string $key): int|float|null
    {
        return self::has($settings, $key) ? self::number($settings, $key) : null;
    }

    /**
     * True or false, read the way Laravel's boolean rule accepts it: true, false, 1, 0, "1" or "0".
     *
     * @param array<array-key, mixed> $settings
     */
    public static function bool(array $settings, string $key, bool $default): bool
    {
        $value = self::has($settings, $key) ? $settings[$key] : $default;

        return match (true) {
            in_array($value, [true, 1, '1'], true)  => true,
            in_array($value, [false, 0, '0'], true) => false,
            default                                 => throw new InvalidArgumentException(sprintf('"%s" must be true or false', $key)),
        };
    }
}
