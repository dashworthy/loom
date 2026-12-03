<?php

use Dashworthy\Loom\Enums\DateFormat;

it('offers the six date formats with their labels', function() {
    $labels = array_combine(
        array_map(fn(DateFormat $format) => $format->value, DateFormat::cases()),
        array_map(fn(DateFormat $format) => $format->label(), DateFormat::cases()),
    );

    expect($labels)->toBe([
        'm/d/y' => 'MM/DD/YY',
        'm/d/Y' => 'MM/DD/YYYY',
        'd/m/y' => 'DD/MM/YY',
        'd/m/Y' => 'DD/MM/YYYY',
        'Y-m-d' => 'YYYY-MM-DD',
        'n/j/Y' => 'M/D/YYYY',
    ]);
});

it('parses text in its format', function(DateFormat $format, string $text, string $expected) {
    expect($format->parse($text)?->format('Y-m-d H:i:s'))->toBe($expected);
})->with([
    'm/d/y' => [DateFormat::MonthDayShortYear, '03/05/24', '2024-03-05 00:00:00'],
    'd/m/Y' => [DateFormat::DayMonthYear, '05/03/2024', '2024-03-05 00:00:00'],
    'n/j/Y' => [DateFormat::UnpaddedMonthDayYear, '3/5/2024', '2024-03-05 00:00:00'],
    'Y-m-d' => [DateFormat::YearMonthDay, ' 2024-03-05 ', '2024-03-05 00:00:00'],
]);

it('rejects text that is not strictly in its format', function(DateFormat $format, string $text) {
    expect($format->parse($text))->toBeNull();
})->with([
    'two-digit year under a four-digit format' => [DateFormat::MonthDayYear, '03/05/24'],
    'impossible month and day'                 => [DateFormat::MonthDayYear, '13/45/2024'],
    'trailing data'                            => [DateFormat::MonthDayShortYear, '03/05/2024'],
    'not a date'                               => [DateFormat::YearMonthDay, 'soon'],
]);

it('formats a date in its format', function() {
    expect(DateFormat::MonthDayYear->format(new DateTimeImmutable('2024-03-05')))->toBe('03/05/2024');
});

it('suggests the date format a locale writes dates in', function(string $locale, ?DateFormat $format) {
    expect(DateFormat::suggestFor($locale))->toBe($format);
})->with([
    'US'      => ['en', DateFormat::MonthDayYear],
    'UK'      => ['en_GB', DateFormat::DayMonthYear],
    'France'  => ['fr', DateFormat::DayMonthYear],
    'Germany' => ['de', null],
]);
