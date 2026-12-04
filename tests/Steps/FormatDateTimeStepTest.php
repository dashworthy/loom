<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\DateFormat;
use Dashworthy\Loom\Enums\DateTimeFormat;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Steps\FormatDateTimeStep;
use Illuminate\Support\Facades\Validator;

it('formats a date and time', function() {
    expect(new FormatDateTimeStep(DateTimeFormat::MonthDayYear12Hour)->apply(new Value(new DateTimeImmutable('2024-03-05 14:30:00')), new Row([]))->value)
        ->toBe('03/05/2024 2:30 PM');
});

it('re-formats text it can read', function(string $text, array $formats, string $formatted) {
    expect(new FormatDateTimeStep(DateTimeFormat::MonthDayYear12Hour, $formats)->apply(new Value($text), new Row([]))->value)->toBe($formatted);
})->with([
    'database text'   => ['2024-03-05 14:30:00', [], '03/05/2024 2:30 PM'],
    'ISO'             => ['2024-03-05T14:30:00', [], '03/05/2024 2:30 PM'],
    'a date only'     => ['2024-03-05', [], '03/05/2024 12:00 AM'],
    'a listed format' => ['05/03/2024', [DateFormat::DayMonthYear], '03/05/2024 12:00 AM'],
]);

it('fails anything it cannot read as a date and time', function(mixed $input, string $message) {
    expect(fn() => new FormatDateTimeStep(DateTimeFormat::Database)->apply(new Value($input), new Row([])))->toThrow(StepFailed::class, $message);
})->with([
    'a word'            => ['soon', '"soon" isn\'t a date and time'],
    'an unlisted order' => ['03/05/2024 14:30', '"03/05/2024 14:30" isn\'t a date and time'],
    'a number'          => [45356.5, '"45356.5" isn\'t a date and time'],
]);

it('passes a blank value through', function() {
    expect(new FormatDateTimeStep(DateTimeFormat::Database)->apply(new Value(null), new Row([]))->value)->toBeNull();
});

it('round-trips its settings', function() {
    expect(FormatDateTimeStep::type())->toBe('format_datetime')
        ->and(FormatDateTimeStep::fromSettings(['datetime_format' => 'd/m/Y H:i'])->settings())->toBe(['datetime_format' => 'd/m/Y H:i', 'date_formats' => null])
        ->and(FormatDateTimeStep::fromSettings(['datetime_format' => 'd/m/Y H:i', 'date_formats' => ['m/d/Y']])->settings())->toBe(['datetime_format' => 'd/m/Y H:i', 'date_formats' => ['m/d/Y']]);
});

it('rejects a missing or unknown format', function(array $settings) {
    expect(Validator::make($settings, FormatDateTimeStep::rules())->errors()->keys())->toBe(['datetime_format']);
})->with([
    'missing' => [[]],
    'unknown' => [['datetime_format' => 'nope']],
]);

it('writes the clock time it read, even one daylight saving skips', function() {
    expect(inTimezone('America/New_York', fn() => new FormatDateTimeStep(DateTimeFormat::Database)->apply(new Value('2024-03-10 02:30'), new Row([]))->value))
        ->toBe('2024-03-10 02:30:00');
});
