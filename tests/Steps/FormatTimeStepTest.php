<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\TimeFormat;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Steps\FormatTimeStep;
use Dashworthy\Loom\Steps\ParseTimeStep;
use Illuminate\Support\Facades\Validator;

it('formats the time parse_time reads', function() {
    expect(new FormatTimeStep(TimeFormat::TwelveHour)->apply(new ParseTimeStep(TimeFormat::TwentyFourHour)->apply(new Value('14:30'), new Row([])), new Row([]))->value)
        ->toBe('2:30 PM');
});

it('formats the time of a date and time', function() {
    expect(new FormatTimeStep(TimeFormat::TwentyFourHour)->apply(new Value(new DateTimeImmutable('2024-03-05 09:45:10')), new Row([]))->value)
        ->toBe('09:45');
});

it('re-formats text it can read', function(string $text, string $formatted) {
    expect(new FormatTimeStep(TimeFormat::TwelveHourSeconds)->apply(new Value($text), new Row([]))->value)->toBe($formatted);
})->with([
    'with seconds'       => ['14:30:05', '2:30:05 PM'],
    'without seconds'    => ['08:15', '8:15:00 AM'],
    'database date-time' => ['2024-03-05 09:45:10', '9:45:10 AM'],
]);

it('fails anything it cannot read as a time', function(mixed $input, string $message) {
    expect(fn() => new FormatTimeStep(TimeFormat::TwentyFourHour)->apply(new Value($input), new Row([])))->toThrow(StepFailed::class, $message);
})->with([
    'an impossible time' => ['25:99', '"25:99" isn\'t a time'],
    'AM/PM'              => ['2:30 PM', '"2:30 PM" isn\'t a time'],
    'a number'           => [0.5, '"0.5" isn\'t a time'],
]);

it('passes a blank value through', function() {
    expect(new FormatTimeStep(TimeFormat::TwentyFourHour)->apply(new Value(null), new Row([]))->value)->toBeNull();
});

it('round-trips its settings', function() {
    expect(FormatTimeStep::type())->toBe('format_time')
        ->and(FormatTimeStep::fromSettings(['time_format' => 'g:i A'])->settings())->toBe(['time_format' => 'g:i A'])
        ->and(fn() => FormatTimeStep::fromSettings(['time_format' => 'H']))->toThrow(InvalidArgumentException::class);
});

it('rejects a missing or unknown format', function(array $settings) {
    expect(Validator::make($settings, FormatTimeStep::rules())->errors()->keys())->toBe(['time_format']);
})->with([
    'missing' => [[]],
    'unknown' => [['time_format' => 'H']],
]);

it('writes the clock time it read, even one daylight saving skips', function() {
    expect(inTimezone('America/New_York', fn() => new FormatTimeStep(TimeFormat::TwentyFourHour)->apply(new Value('2024-03-10 02:30:00'), new Row([]))->value))
        ->toBe('02:30');
});
