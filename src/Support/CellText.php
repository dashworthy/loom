<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Support;

use Dashworthy\Loom\Enums\DateFormat;
use DateTimeImmutable;
use Illuminate\Support\Str;

/**
 * @internal
 */
final class CellText
{
    /**
     * The dates a spreadsheet reader puts a time of day on: 1899-12-30, or 1904-01-01 in a 1904-based workbook.
     */
    private const array EXCEL_BASE_DATES = ['1899-12-30', '1904-01-01'];

    public static function fromCell(string|int|float|bool|DateTimeImmutable|null $cell): string
    {
        return match (true) {
            $cell === null                     => '',
            $cell instanceof DateTimeImmutable => $cell->format(self::isTimeOfDay($cell) ? 'H:i:s' : 'Y-m-d'),
            is_bool($cell)                     => $cell ? '1' : '0',
            default                            => (string)$cell,
        };
    }

    /**
     * A date cell, or the Y-m-d or Y-m-d H:i:s text a database gives, as a date; null for anything else, including an
     * Excel time of day, which has no real date.
     */
    public static function toDate(string|int|float|bool|DateTimeImmutable|null $cell): ?DateTimeImmutable
    {
        if ($cell instanceof DateTimeImmutable) {
            return self::isTimeOfDay($cell) ? null : $cell;
        }

        if (!is_string($cell)) {
            return null;
        }

        $text = Str::trim($cell);

        return DateFormat::strictly('!Y-m-d H:i:s', $text) ?? DateFormat::strictly('!Y-m-d', $text);
    }

    public static function isTimeOfDay(DateTimeImmutable $date): bool
    {
        return in_array($date->format('Y-m-d'), self::EXCEL_BASE_DATES, true);
    }
}
