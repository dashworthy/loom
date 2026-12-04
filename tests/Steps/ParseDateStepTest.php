<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\DateFormat;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Steps\ParseDateStep;
use Illuminate\Support\Facades\Validator;

it('parses valid text into a date', function() {
    $value = new ParseDateStep([DateFormat::DayMonthYear])->apply(new Value('05/03/2024'), new Row([]));

    expect($value->value)->toEqual(new DateTimeImmutable('2024-03-05 00:00:00'));
});

it('uses the first format that matches', function() {
    $step = new ParseDateStep([DateFormat::MonthDayYear, DateFormat::YearMonthDay]);

    expect($step->apply(new Value('03/05/2024'), new Row([]))->value)->toEqual(new DateTimeImmutable('2024-03-05'))
        ->and($step->apply(new Value('2024-03-05'), new Row([]))->value)->toEqual(new DateTimeImmutable('2024-03-05'));
});

it('lets the order decide text that fits more than one format', function() {
    expect(new ParseDateStep([DateFormat::DayMonthYear, DateFormat::MonthDayYear])->apply(new Value('03/05/2024'), new Row([]))->value)
        ->toEqual(new DateTimeImmutable('2024-05-03'))
        ->and(new ParseDateStep([DateFormat::MonthDayYear, DateFormat::DayMonthYear])->apply(new Value('03/05/2024'), new Row([]))->value)
        ->toEqual(new DateTimeImmutable('2024-03-05'));
});

it('names every format when none matches', function() {
    new ParseDateStep([DateFormat::MonthDayYear, DateFormat::YearMonthDay])->apply(new Value('soon'), new Row([]));
})->throws(StepFailed::class, '"soon" isn\'t a MM/DD/YYYY or YYYY-MM-DD date');

it('fails a two-digit year under a four-digit format', function() {
    new ParseDateStep([DateFormat::MonthDayYear])->apply(new Value('03/05/24'), new Row([]));
})->throws(StepFailed::class, '"03/05/24" isn\'t a MM/DD/YYYY date');

it('fails an impossible date', function() {
    new ParseDateStep([DateFormat::MonthDayYear])->apply(new Value('13/45/2024'), new Row([]));
})->throws(StepFailed::class, '"13/45/2024" isn\'t a MM/DD/YYYY date');

it('keeps the failed input on the failure', function() {
    try {
        new ParseDateStep([DateFormat::MonthDayYear])->apply(new Value('13/45/2024'), new Row([]));
    } catch (StepFailed $failure) {
        expect($failure->input)->toBe('13/45/2024');

        return;
    }

    $this->fail('The step did not fail.');
});

it('leaves serial day numbers to the reader', function(mixed $input) {
    expect(fn() => new ParseDateStep([DateFormat::MonthDayYear])->apply(new Value($input), new Row([])))->toThrow(StepFailed::class, 'isn\'t a MM/DD/YYYY date');
})->with([
    'an int'       => [45356],
    'numeric text' => ['45356'],
]);

it('passes a real date through unchanged', function() {
    $date = new DateTimeImmutable('2024-03-05');

    expect(new ParseDateStep([DateFormat::MonthDayYear])->apply(new Value($date), new Row([]))->value)->toBe($date);
});

it('passes a blank value through', function() {
    expect(new ParseDateStep([DateFormat::MonthDayYear])->apply(new Value(null), new Row([]))->value)->toBeNull();
});

it('round-trips its settings', function() {
    $settings = ['date_formats' => ['d/m/Y', 'Y-m-d']];

    expect(ParseDateStep::type())->toBe('parse_date')
        ->and(ParseDateStep::fromSettings($settings)->settings())->toBe($settings)
        ->and(ParseDateStep::fromSettings(['date_formats' => ['m/d/Y']])->settings())->toBe(['date_formats' => ['m/d/Y']]);
});

it('needs a list of distinct, known formats', function(array $settings, array $errors) {
    expect(array_keys(Validator::make($settings, ParseDateStep::rules())->errors()->messages()))->toBe($errors);
})->with([
    'none'           => [['date_formats' => []], ['date_formats']],
    'unknown'        => [['date_formats' => ['Y/m']], ['date_formats.0']],
    'duplicates'     => [['date_formats' => ['m/d/Y', 'm/d/Y']], ['date_formats.0', 'date_formats.1']],
    'valid'          => [['date_formats' => ['m/d/Y', 'd/m/Y']], []],
]);

it('refuses no formats, or an unknown one, when loading', function() {
    expect(fn() => ParseDateStep::fromSettings(['date_formats' => []]))->toThrow(InvalidArgumentException::class)
        ->and(fn() => ParseDateStep::fromSettings(['date_formats' => ['Y/m']]))->toThrow(InvalidArgumentException::class, 'Unknown date format "Y/m"');
});
