<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Support;

use InvalidArgumentException;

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
     * @param array<array-key, mixed> $settings
     */
    public static function optionalString(array $settings, string $key): ?string
    {
        return self::has($settings, $key) ? self::string($settings, $key) : null;
    }

    /**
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
     * @param array<array-key, mixed> $settings
     */
    public static function optionalInt(array $settings, string $key): ?int
    {
        return self::has($settings, $key) ? self::int($settings, $key) : null;
    }

    /**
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
     * @param array<array-key, mixed> $settings
     */
    public static function optionalNumber(array $settings, string $key): int|float|null
    {
        return self::has($settings, $key) ? self::number($settings, $key) : null;
    }

    /**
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
