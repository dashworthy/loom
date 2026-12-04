<?php

use Carbon\CarbonImmutable;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\TimeFormat;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Steps\FormatTimeStep;
use Dashworthy\Loom\Steps\ParseTimeStep;
use Illuminate\Support\Facades\Validator;

function parseTime(mixed $input, TimeFormat $format = TimeFormat::TwelveHour): mixed
{
    return new ParseTimeStep(format: $format)->apply(new Value($input), new Row([]))->value;
}

beforeEach(fn() => CarbonImmutable::setTestNow('2024-03-05 23:30:00'));

afterEach(fn() => CarbonImmutable::setTestNow());

it('reads a time on its own', function(string $text, TimeFormat $format, string $read) {
    expect(parseTime($text, $format))->toEqual(new DateTimeImmutable($read, new DateTimeZone('UTC')));
})->with([
    'AM/PM'           => ['2:30 PM', TimeFormat::TwelveHour, '1970-01-01 14:30:00'],
    '24-hour seconds' => ['14:30:05', TimeFormat::TwentyFourHourSeconds, '1970-01-01 14:30:05'],
]);

it('joins as ISO 8601 on 1970-01-01 unless format_time follows', function() {
    expect(new Value(parseTime('2:30 PM'))->asText())->toBe('1970-01-01T14:30:00+00:00');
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

it('anchors a time on 1970-01-01 in UTC, so it never depends on the run date or daylight saving', function(string $timezone, string $now) {
    CarbonImmutable::setTestNow($now);

    $time = inTimezone($timezone, fn() => parseTime('2:30 AM'));

    expect($time)->toEqual(new DateTimeImmutable('1970-01-01 02:30:00', new DateTimeZone('UTC')))
        ->and(new FormatTimeStep(TimeFormat::TwentyFourHour)->apply(new Value($time), new Row([]))->value)->toBe('02:30');
})->with([
    'a New York spring-forward day' => ['America/New_York', '2024-03-10 12:00:00'],
    'the day after'                 => ['America/New_York', '2024-03-11 12:00:00'],
    'a London spring-forward day'   => ['Europe/London', '2024-03-31 12:00:00'],
]);
