<?php

use Carbon\CarbonImmutable;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\TimeFormat;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Steps\ParseTimeStep;
use Illuminate\Support\Facades\Validator;

function parseTime(mixed $input, TimeFormat $format = TimeFormat::TwelveHour): mixed
{
    return new ParseTimeStep(format: $format)->apply(new Value($input), new Row([]))->value;
}

beforeEach(fn() => CarbonImmutable::setTestNow('2024-03-05 23:30:00'));

afterEach(fn() => CarbonImmutable::setTestNow());

it('reads a time on its own as that time today', function(string $text, TimeFormat $format, string $read) {
    expect(parseTime($text, $format))->toEqual(new DateTimeImmutable($read));
})->with([
    'AM/PM'           => ['2:30 PM', TimeFormat::TwelveHour, '2024-03-05 14:30:00'],
    '24-hour seconds' => ['14:30:05', TimeFormat::TwentyFourHourSeconds, '2024-03-05 14:30:05'],
]);

it('joins as ISO 8601 unless format_time follows', function() {
    expect(new Value(parseTime('2:30 PM'))->asText())->toBe('2024-03-05T14:30:00+00:00');
});

it('passes a date and time through unchanged', function() {
    $input = new DateTimeImmutable('2024-03-05 09:45:00');

    expect(parseTime($input))->toBe($input);
});

it('fails on text that is not a time in its format', function() {
    parseTime('25:99', TimeFormat::TwentyFourHour);
})->throws(StepFailed::class, '"25:99" isn\'t a HH:MM time');

it('round-trips its settings', function() {
    expect(ParseTimeStep::type())->toBe('parse_time')
        ->and(ParseTimeStep::fromSettings(['time_format' => 'H:i'])->settings())->toBe(['time_format' => 'H:i']);
});

it('passes blank through', function() {
    expect(new ParseTimeStep(TimeFormat::TwentyFourHour)->apply(new Value(null), new Row([]))->value)->toBeNull();
});

it('rejects a missing or unknown format', function(array $settings) {
    expect(Validator::make($settings, ParseTimeStep::rules())->errors()->keys())->toBe(['time_format']);
})->with([
    'missing' => [[]],
    'unknown' => [['time_format' => 'nope']],
]);
