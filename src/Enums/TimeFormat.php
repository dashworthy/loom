<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Enums;

use Dashworthy\Loom\Support\StrictFormat;

enum TimeFormat: string
{
    use StrictFormat;

    case TwentyFourHour        = 'H:i';
    case TwentyFourHourSeconds = 'H:i:s';
    case TwelveHour            = 'g:i A';
    case TwelveHourSeconds     = 'g:i:s A';

    public static function settingKey(): string
    {
        return 'time_format';
    }

    public static function localeFormat(): string
    {
        return 'LT';
    }

    public function label(): string
    {
        return match ($this) {
            self::TwentyFourHour        => 'HH:MM',
            self::TwentyFourHourSeconds => 'HH:MM:SS',
            self::TwelveHour            => 'H:MM AM',
            self::TwelveHourSeconds     => 'H:MM:SS AM',
        };
    }
}
