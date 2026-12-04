<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Support;

use Carbon\CarbonImmutable;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\DateFormat;
use DateTimeImmutable;
use Illuminate\Support\Str;

final class DateReader
{
    public const array FORMATS = ['Y-m-d', 'Y-m-d H:i', 'Y-m-d H:i:s', 'Y-m-d H:i:s.u', 'Y-m-d\TH:i:s', 'Y-m-d\TH:i:s.u'];

    public const array OFFSET_FORMATS = ['Y-m-d H:i:sP', 'Y-m-d H:i:s.uP', DATE_ATOM, 'Y-m-d\TH:i:s.uP'];

    public const array TIME_FORMATS = ['H:i', 'H:i:s'];

    /**
     * @param list<DateFormat> $formats
     *
     * @return ?array{date: DateTimeImmutable, format: ?string, offset: bool}
     */
    public static function read(Value $value, array $formats = [], bool $times = false): ?array
    {
        if ($value->value instanceof DateTimeImmutable) {
            return ['date' => $value->value, 'format' => null, 'offset' => false];
        }

        if (!is_string($value->value)) {
            return null;
        }

        $text   = Str::trim($value->value);
        $offset = preg_match('/:\d{2}(\.\d+)?(Z|[+-]\d{2}(:?\d{2})?)$/', $text) === 1;
        $fixed  = preg_match('/^\d{4}-\d/', $text) === 1 ? ($offset ? self::OFFSET_FORMATS : self::FORMATS) : [];

        foreach ([...$fixed, ...($times ? self::TIME_FORMATS : [])] as $format) {
            $date = DateFormat::strictly('!' . $format, $text, 'UTC');

            if ($date instanceof CarbonImmutable) {
                return ['date' => $date, 'format' => $format, 'offset' => $offset];
            }
        }

        foreach ($formats as $format) {
            $date = $format->parse($text, 'UTC');

            if ($date instanceof CarbonImmutable) {
                return ['date' => $date, 'format' => $format->value, 'offset' => false];
            }
        }

        return null;
    }
}
