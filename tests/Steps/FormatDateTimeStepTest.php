<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\DateTimeFormat;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Steps\FormatDateTimeStep;

it('formats a date and time cell', function() {
    expect(new FormatDateTimeStep(DateTimeFormat::MonthDayYear12Hour)->apply(new Value(new DateTimeImmutable('2024-03-05 14:30:00')), new Row([]))->cell)
        ->toBe('03/05/2024 2:30 PM');
});

it('re-formats database date-time text', function() {
    expect(new FormatDateTimeStep(DateTimeFormat::Iso)->apply(new Value('2024-03-05 14:30:00'), new Row([]))->cell)
        ->toBe('2024-03-05T14:30:00');
});

it('fails text it cannot read as a date and time', function(mixed $cell, string $message) {
    expect(fn() => new FormatDateTimeStep(DateTimeFormat::Database)->apply(new Value($cell), new Row([])))->toThrow(StepFailed::class, $message);
})->with([
    'a word'          => ['soon', '"soon" isn\'t a date and time'],
    'a date only'     => ['2024-03-05', '"2024-03-05" isn\'t a date and time'],
    'a time of day'   => [new DateTimeImmutable('1899-12-30 14:30:00'), '"14:30:00" isn\'t a date and time'],
]);

it('passes a blank value through', function() {
    expect(new FormatDateTimeStep(DateTimeFormat::Database)->apply(new Value(null), new Row([]))->cell)->toBeNull();
});

it('round-trips its settings', function() {
    expect(FormatDateTimeStep::type())->toBe('format_datetime')
        ->and(FormatDateTimeStep::fromSettings(['datetime_format' => 'd/m/Y H:i'])->settings())->toBe(['datetime_format' => 'd/m/Y H:i']);
});
