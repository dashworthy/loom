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
 * Text that writes no offset is read in UTC, which has no daylight saving, so its clock time is kept exactly, even one
 * the app's timezone skips (02:30 on a spring-forward day): a step that writes text back writes the same clock time.
 *
 * @internal
 */
final class DateReader
{
    /**
     * Formats with a four-digit year first, which no other order can be mistaken for, and no offset.
     */
    public const array FORMATS = ['Y-m-d', 'Y-m-d H:i', 'Y-m-d H:i:s', 'Y-m-d H:i:s.u', 'Y-m-d\TH:i:s', 'Y-m-d\TH:i:s.u'];

    /**
     * The same, ending in an offset: Z, ±HH, ±HHMM or ±HH:MM. An offset is written back as ±HH:MM.
     */
    public const array OFFSET_FORMATS = ['Y-m-d H:i:sP', 'Y-m-d H:i:s.uP', DATE_ATOM, 'Y-m-d\TH:i:s.uP'];

    /**
     * Times of day on their own, which only format_time reads.
     */
    public const array TIME_FORMATS = ['H:i', 'H:i:s'];

    /**
     * The date; the PHP format the text matched, or null when the value was already a date; and whether the text
     * wrote its own offset. Null for anything it can't read.
     *
     * @param list<DateFormat> $formats the step's own formats, tried after the fixed ones
     * @param bool             $times   whether a time of day on its own is read too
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
