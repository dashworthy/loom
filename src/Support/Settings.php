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
    public static function string(array $settings, string $key): string
    {
        $value = $settings[$key] ?? null;

        if (!is_string($value)) {
            throw new InvalidArgumentException(sprintf('"%s" must be text', $key));
        }

        return $value;
    }
}
