<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\DateTimeFormat;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Steps\Conversions\ParseDateTimeStep;

it('reads a date and time in its format', function(DateTimeFormat $format, string $text) {
    expect(new ParseDateTimeStep(format: $format)->convert(new Value($text), new Row([]))->cell->format('Y-m-d H:i:s'))->toBe('2024-03-05 14:30:00');
})->with([
    'ISO'      => [DateTimeFormat::Iso, '2024-03-05T14:30:00'],
    'database' => [DateTimeFormat::Database, '2024-03-05 14:30:00'],
    'US 24h'   => [DateTimeFormat::MonthDayYear24Hour, '03/05/2024 14:30'],
    'US 12h'   => [DateTimeFormat::MonthDayYear12Hour, '03/05/2024 2:30 PM'],
]);

it('fails on text that is not strictly in its format', function() {
    new ParseDateTimeStep(format: DateTimeFormat::MonthDayYear24Hour)->convert(new Value('13/45/2024 14:30'), new Row([]));
})->throws(StepFailed::class, '"13/45/2024 14:30" isn\'t a MM/DD/YYYY HH:MM date and time');

it('passes a real date cell through', function() {
    $date = new DateTimeImmutable('2024-03-05 14:30:00');

    expect(new ParseDateTimeStep(format: DateTimeFormat::Iso)->convert(new Value($date), new Row([]))->cell)->toBe($date);
});

it('round-trips its settings and refuses an unknown format', function() {
    expect(ParseDateTimeStep::type())->toBe('parse_datetime')
        ->and(ParseDateTimeStep::fromSettings(['datetime_format' => 'Y-m-d H:i:s'])->settings())->toBe(['datetime_format' => 'Y-m-d H:i:s'])
        ->and(fn() => ParseDateTimeStep::fromSettings(['datetime_format' => 'nope']))->toThrow(InvalidArgumentException::class, 'Unknown datetime format "nope"');
});
