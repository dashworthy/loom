<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Support;

use Carbon\CarbonImmutable;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\DateFormat;
use DateTimeImmutable;
use Illuminate\Support\Str;

/**
 * Reads the value a date step is given: a date as it is, or text strictly in one of a fixed list of unambiguous
 * formats, then in each of the step's own date formats in the order listed. It never guesses, so 03/05/2024 is only
 * read when the step names m/d/Y or d/m/Y.
 *
 * @internal
 */
final class DateReader
{
    /**
     * Formats with a four-digit year first, which no other order can be mistaken for.
     */
    public const array FORMATS = ['Y-m-d', 'Y-m-d H:i', 'Y-m-d H:i:s', 'Y-m-d\TH:i:s', DATE_ATOM];

    /**
     * Times of day on their own, which only format_time reads.
     */
    public const array TIME_FORMATS = ['H:i', 'H:i:s'];

    /**
     * The date, and the PHP format the text matched: null when the value was already a date. Null for anything it
     * can't read.
     *
     * @param list<DateFormat> $formats the step's own formats, tried after the fixed ones
     * @param bool             $times   whether a time of day on its own is read too
     *
     * @return ?array{date: DateTimeImmutable, format: ?string}
     */
    public static function read(Value $value, array $formats = [], bool $times = false): ?array
    {
        if ($value->value instanceof DateTimeImmutable) {
            return ['date' => $value->value, 'format' => null];
        }

        if (!is_string($value->value)) {
            return null;
        }

        $text  = Str::trim($value->value);
        $fixed = [...(preg_match('/^\d{4}-\d/', $text) === 1 ? self::FORMATS : []), ...($times ? self::TIME_FORMATS : [])];

        foreach ($fixed as $format) {
            $date = DateFormat::strictly('!' . $format, $text);

            if ($date instanceof CarbonImmutable) {
                return ['date' => $date, 'format' => $format];
            }
        }

        foreach ($formats as $format) {
            $date = $format->parse($text);

            if ($date instanceof CarbonImmutable) {
                return ['date' => $date, 'format' => $format->value];
            }
        }

        return null;
    }
}
