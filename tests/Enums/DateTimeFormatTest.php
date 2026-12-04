<?php

use Dashworthy\Loom\Enums\DateTimeFormat;

it('suggests the date-and-time format a locale writes in', function(string $locale, ?DateTimeFormat $format) {
    expect(DateTimeFormat::suggestFor($locale))->toBe($format);
})->with([
    'US'      => ['en', DateTimeFormat::MonthDayYear12Hour],
    'UK'      => ['en_GB', DateTimeFormat::DayMonthYear24Hour],
    'Germany' => ['de', null],
]);

it('labels each format the way people write it', function(DateTimeFormat $format, string $label) {
    expect($format->label())->toBe($label);
})->with([
    'ISO'            => [DateTimeFormat::Iso, 'YYYY-MM-DDTHH:MM:SS'],
    'database'       => [DateTimeFormat::Database, 'YYYY-MM-DD HH:MM:SS'],
    'US 24-hour'     => [DateTimeFormat::MonthDayYear24Hour, 'MM/DD/YYYY HH:MM'],
    'US 12-hour'     => [DateTimeFormat::MonthDayYear12Hour, 'MM/DD/YYYY H:MM AM'],
    'day first'      => [DateTimeFormat::DayMonthYear24Hour, 'DD/MM/YYYY HH:MM'],
]);
