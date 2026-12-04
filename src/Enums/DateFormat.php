<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Enums;

use Dashworthy\Loom\Support\Settings;
use Dashworthy\Loom\Support\StrictFormat;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

enum DateFormat: string
{
    use StrictFormat;

    case MonthDayShortYear    = 'm/d/y';
    case MonthDayYear         = 'm/d/Y';
    case DayMonthShortYear    = 'd/m/y';
    case DayMonthYear         = 'd/m/Y';
    case YearMonthDay         = 'Y-m-d';
    case UnpaddedMonthDayYear = 'n/j/Y';

    public static function settingKey(): string
    {
        return 'date_format';
    }

    public static function localeFormat(): string
    {
        return 'L';
    }

    /**
     * Rules for a list of formats under date_formats, tried in order: one to six of them, no repeats.
     *
     * @param bool $required whether the list must be given, or may be left out or null
     *
     * @return array<string, mixed>
     */
    public static function listRules(bool $required = true): array
    {
        return [
            'date_formats'   => [...($required ? ['required'] : ['sometimes', 'nullable']), 'array', 'list', 'min:1', 'max:' . count(self::cases())],
            'date_formats.*' => ['required', 'distinct', Rule::enum(self::class)],
        ];
    }

    /**
     * The stored date_formats list; empty when it's left out or null.
     *
     * @param array<array-key, mixed> $settings
     *
     * @throws InvalidArgumentException when a format is unknown
     *
     * @return list<self>
     */
    public static function listFromSettings(array $settings): array
    {
        if (($settings['date_formats'] ?? null) === null) {
            return [];
        }

        return array_map(
            fn(mixed $format): self => (is_string($format) ? self::tryFrom($format) : null)
                ?? throw new InvalidArgumentException(sprintf('Unknown date format "%s"', is_scalar($format) ? (string)$format : get_debug_type($format))),
            Settings::list($settings, 'date_formats'),
        );
    }

    /**
     * The formats as stored, or null when there are none.
     *
     * @param list<self> $formats
     *
     * @return ?list<string>
     */
    public static function listToSettings(array $formats): ?array
    {
        return $formats === [] ? null : array_map(fn(self $format): string => $format->value, $formats);
    }

    public function label(): string
    {
        return match ($this) {
            self::MonthDayShortYear    => 'MM/DD/YY',
            self::MonthDayYear         => 'MM/DD/YYYY',
            self::DayMonthShortYear    => 'DD/MM/YY',
            self::DayMonthYear         => 'DD/MM/YYYY',
            self::YearMonthDay         => 'YYYY-MM-DD',
            self::UnpaddedMonthDayYear => 'M/D/YYYY',
        };
    }
}
