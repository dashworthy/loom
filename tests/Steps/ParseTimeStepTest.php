<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\TimeFormat;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Steps\ParseTimeStep;
use Dashworthy\Loom\Support\CellText;
use Illuminate\Support\Facades\Validator;

function parseTime(mixed $cell, TimeFormat $format = TimeFormat::TwelveHour): mixed
{
    return new ParseTimeStep(format: $format)->apply(new Value($cell), new Row([]))->cell;
}

it('reads a time of day and keeps it a time of day', function() {
    $time = parseTime('2:30 PM');

    expect(CellText::fromCell($time))->toBe('14:30:00')
        ->and(CellText::isTimeOfDay($time))->toBeTrue();
});

it('reads 24-hour time', function() {
    expect(CellText::fromCell(parseTime('14:30:05', TimeFormat::TwentyFourHourSeconds)))->toBe('14:30:05');
});

it('passes an Excel time-of-day cell through', function() {
    $cell = new DateTimeImmutable('1899-12-30 08:15:00');

    expect(parseTime($cell))->toBe($cell);
});

it('takes the time from a full date and time', function() {
    expect(CellText::fromCell(parseTime(new DateTimeImmutable('2024-03-05 09:45:00'))))->toBe('09:45:00');
});

it('fails on text that is not a time in its format', function() {
    parseTime('25:99', TimeFormat::TwentyFourHour);
})->throws(StepFailed::class, '"25:99" isn\'t a HH:MM time');

it('round-trips its settings', function() {
    expect(ParseTimeStep::type())->toBe('parse_time')
        ->and(ParseTimeStep::fromSettings(['time_format' => 'H:i'])->settings())->toBe(['time_format' => 'H:i']);
});

it('passes blank through', function() {
    expect(new ParseTimeStep(TimeFormat::TwentyFourHour)->apply(new Value(null), new Row([]))->cell)->toBeNull();
});

it('rejects a missing or unknown format', function(array $settings) {
    expect(Validator::make($settings, ParseTimeStep::rules())->errors()->keys())->toBe(['time_format']);
})->with([
    'missing' => [[]],
    'unknown' => [['time_format' => 'nope']],
]);
