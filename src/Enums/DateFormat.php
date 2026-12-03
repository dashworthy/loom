<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Enums;

use Dashworthy\Loom\Support\StrictFormat;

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
