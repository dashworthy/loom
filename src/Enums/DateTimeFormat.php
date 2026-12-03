<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Enums;

use Dashworthy\Loom\Support\StrictFormat;

enum DateTimeFormat: string
{
    use StrictFormat;

    case Iso                = 'Y-m-d\TH:i:s';
    case Database           = 'Y-m-d H:i:s';
    case MonthDayYear24Hour = 'm/d/Y H:i';
    case MonthDayYear12Hour = 'm/d/Y g:i A';
    case DayMonthYear24Hour = 'd/m/Y H:i';

    public static function settingKey(): string
    {
        return 'datetime_format';
    }

    public static function localeFormat(): string
    {
        return 'L LT';
    }

    public function label(): string
    {
        return match ($this) {
            self::Iso                => 'YYYY-MM-DDTHH:MM:SS',
            self::Database           => 'YYYY-MM-DD HH:MM:SS',
            self::MonthDayYear24Hour => 'MM/DD/YYYY HH:MM',
            self::MonthDayYear12Hour => 'MM/DD/YYYY H:MM AM',
            self::DayMonthYear24Hour => 'DD/MM/YYYY HH:MM',
        };
    }
}
