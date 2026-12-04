<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\DateFormat;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Steps\FormatDateStep;

it('formats a date cell', function() {
    expect((new FormatDateStep(DateFormat::YearMonthDay))->apply(new Value(new DateTimeImmutable('2024-03-05')), new Row([]))->cell)
        ->toBe('2024-03-05');
});

it('formats the date of a date and time cell', function() {
    expect((new FormatDateStep(DateFormat::DayMonthShortYear))->apply(new Value(new DateTimeImmutable('2024-03-05 10:15:00')), new Row([]))->cell)
        ->toBe('05/03/24');
});

it('fails anything but a date, database text included', function(mixed $cell, string $message) {
    expect(fn() => (new FormatDateStep(DateFormat::MonthDayYear))->apply(new Value($cell), new Row([])))->toThrow(StepFailed::class, $message);
})->with([
    'a word'             => ['soon', '"soon" isn\'t a date'],
    'database date'      => ['2024-03-05', '"2024-03-05" isn\'t a date'],
    'database date-time' => ['2024-03-05 10:15:00', '"2024-03-05 10:15:00" isn\'t a date'],
    'a number'           => [45356, '"45356" isn\'t a date'],
]);

it('passes a blank value through', function() {
    expect((new FormatDateStep(DateFormat::MonthDayYear))->apply(new Value(null), new Row([]))->cell)->toBeNull();
});

it('is a format date step', function() {
    expect(FormatDateStep::type())->toBe('format_date');
});
