<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Support;

use InvalidArgumentException;

/**
 * Reads values out of stored JSON, refusing the wrong shape with InvalidArgumentException.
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
     * @param array<array-key, mixed> $settings
     * @param ?list<mixed>            $default
     *
     * @return list<mixed>
     */
    public static function list(array $settings, string $key, ?array $default = null): array
    {
        $value = $settings[$key] ?? $default;

        if (!is_array($value)) {
            throw new InvalidArgumentException(sprintf('"%s" must be a list', $key));
        }

        return array_values($value);
    }

    /**
     * @param array<array-key, mixed> $settings
     */
    public static function string(array $settings, string $key, ?string $default = null): string
    {
        $value = $settings[$key] ?? $default;

        if (!is_string($value)) {
            throw new InvalidArgumentException(sprintf('"%s" must be text', $key));
        }

        return $value;
    }

    /**
     * @param array<array-key, mixed> $settings
     */
    public static function int(array $settings, string $key, ?int $default = null): int
    {
        $value = $settings[$key] ?? $default;

        if (!is_int($value) && (!is_string($value) || preg_match('/^-?\d+$/', $value) !== 1)) {
            throw new InvalidArgumentException(sprintf('"%s" must be a whole number', $key));
        }

        return (int)$value;
    }

    /**
     * A whole or decimal number. Numeric text, as a form posts it, is read as the number it holds.
     *
     * @param array<array-key, mixed> $settings
     */
    public static function number(array $settings, string $key, int|float|null $default = null): int|float
    {
        $value = $settings[$key] ?? $default;

        if (is_string($value) && is_numeric($value)) {
            return 0 + $value;
        }

        if (!is_int($value) && !is_float($value)) {
            throw new InvalidArgumentException(sprintf('"%s" must be a number', $key));
        }

        return $value;
    }

    /**
     * A number, or null when the setting is missing or null.
     *
     * @param array<array-key, mixed> $settings
     */
    public static function optionalNumber(array $settings, string $key): int|float|null
    {
        return ($settings[$key] ?? null) === null ? null : self::number($settings, $key);
    }

    /**
     * @param array<array-key, mixed> $settings
     */
    public static function bool(array $settings, string $key, bool $default): bool
    {
        $value = $settings[$key] ?? $default;

        if (!is_bool($value)) {
            throw new InvalidArgumentException(sprintf('"%s" must be true or false', $key));
        }

        return $value;
    }
}
