<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\DateFormat;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Steps\FormatDateStep;
use Illuminate\Support\Facades\Validator;

it('formats a date cell', function() {
    expect((new FormatDateStep(DateFormat::YearMonthDay))->apply(new Value(new DateTimeImmutable('2024-03-05')), new Row([]))->cell)
        ->toBe('2024-03-05');
});

it('formats the date of a date and time cell', function() {
    expect((new FormatDateStep(DateFormat::DayMonthShortYear))->apply(new Value(new DateTimeImmutable('2024-03-05 10:15:00')), new Row([]))->cell)
        ->toBe('05/03/24');
});

it('re-formats text it can read', function(string $text, array $formats) {
    expect((new FormatDateStep(DateFormat::MonthDayYear, $formats))->apply(new Value($text), new Row([]))->cell)->toBe('03/05/2024');
})->with([
    'database date'      => ['2024-03-05', []],
    'database date-time' => ['2024-03-05 10:15:00', []],
    'a listed format'    => ['05/03/24', [DateFormat::DayMonthShortYear]],
]);

it('fails anything it cannot read as a date', function(mixed $cell, string $message) {
    expect(fn() => (new FormatDateStep(DateFormat::MonthDayYear))->apply(new Value($cell), new Row([])))->toThrow(StepFailed::class, $message);
})->with([
    'a word'            => ['soon', '"soon" isn\'t a date'],
    'an unlisted order' => ['05/03/2024', '"05/03/2024" isn\'t a date'],
    'a number'          => [45356, '"45356" isn\'t a date'],
]);

it('passes a blank value through', function() {
    expect((new FormatDateStep(DateFormat::MonthDayYear))->apply(new Value(null), new Row([]))->cell)->toBeNull();
});

it('round-trips its settings', function() {
    expect(FormatDateStep::type())->toBe('format_date')
        ->and(FormatDateStep::fromSettings(['date_format' => 'm/d/Y'])->settings())->toBe(['date_format' => 'm/d/Y', 'date_formats' => null])
        ->and(FormatDateStep::fromSettings(['date_format' => 'm/d/Y', 'date_formats' => ['d/m/Y']])->settings())->toBe(['date_format' => 'm/d/Y', 'date_formats' => ['d/m/Y']]);
});

it('needs a known format, and known formats to read', function() {
    expect(Validator::make(['date_format' => 'm/d/Y', 'date_formats' => null], FormatDateStep::rules())->errors()->keys())->toBe([])
        ->and(Validator::make(['date_formats' => []], FormatDateStep::rules())->errors()->keys())->toBe(['date_format', 'date_formats']);
});
