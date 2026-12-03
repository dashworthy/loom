<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\DateFormat;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Steps\Conversions\FormatDateStep;

it('re-formats database date-time text', function() {
    expect((new FormatDateStep(DateFormat::MonthDayYear))->convert(new Value('2024-03-05 10:15:00'), new Row([]))->cell)
        ->toBe('03/05/2024');
});

it('re-formats database date text', function() {
    expect((new FormatDateStep(DateFormat::DayMonthShortYear))->convert(new Value('2024-03-05'), new Row([]))->cell)
        ->toBe('05/03/24');
});

it('formats a date cell', function() {
    expect((new FormatDateStep(DateFormat::YearMonthDay))->convert(new Value(new DateTimeImmutable('2024-03-05')), new Row([]))->cell)
        ->toBe('2024-03-05');
});

it('fails text it cannot read as a date', function() {
    (new FormatDateStep(DateFormat::MonthDayYear))->convert(new Value('soon'), new Row([]));
})->throws(StepFailed::class, '"soon" isn\'t a date');

it('passes a blank value through', function() {
    expect((new FormatDateStep(DateFormat::MonthDayYear))->convert(new Value(null), new Row([]))->cell)->toBeNull();
});

it('is a format date step', function() {
    expect(FormatDateStep::type())->toBe('format_date');
});
