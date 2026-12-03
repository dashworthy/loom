<?php

declare(strict_types=1);

namespace Dashworthy\ColumnMapping\Support;

use DateTimeImmutable;
use Illuminate\Support\Str;

/**
 * @internal
 */
final class Text
{
    /**
     * The dates a spreadsheet reader puts a time of day on: 1899-12-30, or 1904-01-01 in a 1904-based workbook.
     */
    private const array EXCEL_BASE_DATES = ['1899-12-30', '1904-01-01'];

    /**
     * Whitespace and invisible characters, exactly as PR #1625 trimmed them.
     */
    public static function trim(string $text): string
    {
        return Str::trim($text);
    }

    public static function fromCell(string|int|float|bool|DateTimeImmutable|null $cell): string
    {
        return match (true) {
            $cell === null                     => '',
            $cell instanceof DateTimeImmutable => $cell->format(self::isTimeOfDay($cell) ? 'H:i:s' : 'Y-m-d'),
            is_bool($cell)                     => $cell ? '1' : '0',
            default                            => (string)$cell,
        };
    }

    public static function isTimeOfDay(DateTimeImmutable $date): bool
    {
        return in_array($date->format('Y-m-d'), self::EXCEL_BASE_DATES, true);
    }
}
