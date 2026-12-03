<?php

use Dashworthy\ColumnMapping\Row;
use Dashworthy\ColumnMapping\Steps\DateFormat;
use Dashworthy\ColumnMapping\Steps\ParseDateStep;
use Dashworthy\ColumnMapping\Steps\StepFailed;
use Dashworthy\ColumnMapping\Steps\StepType;
use Dashworthy\ColumnMapping\Value;

it('parses valid text into a date', function() {
    $value = (new ParseDateStep(DateFormat::DayMonthYear))->apply(new Value('05/03/2024'), new Row([]));

    expect($value->cell)->toEqual(new DateTimeImmutable('2024-03-05 00:00:00'));
});

it('fails a two-digit year under a four-digit format', function() {
    (new ParseDateStep(DateFormat::MonthDayYear))->apply(new Value('03/05/24'), new Row([]));
})->throws(StepFailed::class, '"03/05/24" isn\'t a MM/DD/YYYY date');

it('fails an impossible date', function() {
    (new ParseDateStep(DateFormat::MonthDayYear))->apply(new Value('13/45/2024'), new Row([]));
})->throws(StepFailed::class, '"13/45/2024" isn\'t a MM/DD/YYYY date');

it('fails an Excel time of day', function() {
    (new ParseDateStep(DateFormat::YearMonthDay))->apply(new Value(new DateTimeImmutable('1899-12-30 14:30:00')), new Row([]));
})->throws(StepFailed::class, '"14:30:00" isn\'t a YYYY-MM-DD date');

it('keeps the failed input on the failure', function() {
    try {
        (new ParseDateStep(DateFormat::MonthDayYear))->apply(new Value('13/45/2024'), new Row([]));
    } catch (StepFailed $failure) {
        expect($failure->input)->toBe('13/45/2024');

        return;
    }

    $this->fail('The step did not fail.');
});

it('passes a real date cell through unchanged', function() {
    $date = new DateTimeImmutable('2024-03-05');

    expect((new ParseDateStep(DateFormat::MonthDayYear))->apply(new Value($date), new Row([]))->cell)->toBe($date);
});

it('passes a blank value through', function() {
    expect((new ParseDateStep(DateFormat::MonthDayYear))->apply(new Value(null), new Row([]))->cell)->toBeNull();
});

it('is a parse date step', function() {
    expect((new ParseDateStep(DateFormat::MonthDayYear))->type())->toBe(StepType::ParseDate);
});
