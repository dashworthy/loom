<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\TimeFormat;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Steps\FormatTimeStep;

it('formats a time of day cell', function() {
    expect(new FormatTimeStep(TimeFormat::TwelveHour)->apply(new Value(new DateTimeImmutable('1899-12-30 14:30:00')), new Row([]))->cell)
        ->toBe('2:30 PM');
});

it('formats the time of a date and time cell', function() {
    expect(new FormatTimeStep(TimeFormat::TwentyFourHour)->apply(new Value(new DateTimeImmutable('2024-03-05 09:45:10')), new Row([]))->cell)
        ->toBe('09:45');
});

it('re-formats database time text', function(string $text, string $formatted) {
    expect(new FormatTimeStep(TimeFormat::TwelveHourSeconds)->apply(new Value($text), new Row([]))->cell)->toBe($formatted);
})->with([
    'with seconds'    => ['14:30:05', '2:30:05 PM'],
    'without seconds' => ['08:15', '8:15:00 AM'],
]);

it('fails text it cannot read as a time', function() {
    new FormatTimeStep(TimeFormat::TwentyFourHour)->apply(new Value('25:99'), new Row([]));
})->throws(StepFailed::class, '"25:99" isn\'t a time');

it('passes a blank value through', function() {
    expect(new FormatTimeStep(TimeFormat::TwentyFourHour)->apply(new Value(null), new Row([]))->cell)->toBeNull();
});

it('round-trips its settings', function() {
    expect(FormatTimeStep::type())->toBe('format_time')
        ->and(FormatTimeStep::fromSettings(['time_format' => 'g:i A'])->settings())->toBe(['time_format' => 'g:i A'])
        ->and(fn() => FormatTimeStep::fromSettings(['time_format' => 'H']))->toThrow(InvalidArgumentException::class);
});
