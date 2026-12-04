<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\DateTimeFormat;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Steps\FormatDateTimeStep;
use Illuminate\Support\Facades\Validator;

it('formats a date and time cell', function() {
    expect(new FormatDateTimeStep(DateTimeFormat::MonthDayYear12Hour)->apply(new Value(new DateTimeImmutable('2024-03-05 14:30:00')), new Row([]))->cell)
        ->toBe('03/05/2024 2:30 PM');
});

it('fails anything but a date and time, text included', function(mixed $cell, string $message) {
    expect(fn() => new FormatDateTimeStep(DateTimeFormat::Database)->apply(new Value($cell), new Row([])))->toThrow(StepFailed::class, $message);
})->with([
    'a word'          => ['soon', '"soon" isn\'t a date and time'],
    'database text'   => ['2024-03-05 14:30:00', '"2024-03-05 14:30:00" isn\'t a date and time'],
    'a number'        => [45356.5, '"45356.5" isn\'t a date and time'],
]);

it('passes a blank value through', function() {
    expect(new FormatDateTimeStep(DateTimeFormat::Database)->apply(new Value(null), new Row([]))->cell)->toBeNull();
});

it('round-trips its settings', function() {
    expect(FormatDateTimeStep::type())->toBe('format_datetime')
        ->and(FormatDateTimeStep::fromSettings(['datetime_format' => 'd/m/Y H:i'])->settings())->toBe(['datetime_format' => 'd/m/Y H:i']);
});

it('rejects a missing or unknown format', function(array $settings) {
    expect(Validator::make($settings, FormatDateTimeStep::rules())->errors()->keys())->toBe(['datetime_format']);
})->with([
    'missing' => [[]],
    'unknown' => [['datetime_format' => 'nope']],
]);
