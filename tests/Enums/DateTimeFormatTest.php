<?php

use Dashworthy\Loom\Enums\DateTimeFormat;

it('suggests the date-and-time format a locale writes in', function(string $locale, ?DateTimeFormat $format) {
    expect(DateTimeFormat::suggestFor($locale))->toBe($format);
})->with([
    'US'      => ['en', DateTimeFormat::MonthDayYear12Hour],
    'UK'      => ['en_GB', DateTimeFormat::DayMonthYear24Hour],
    'Germany' => ['de', null],
]);
