<?php

use Dashworthy\Loom\Loom;
use Dashworthy\Loom\Pattern\ColumnPattern;
use Dashworthy\Loom\Pattern\Pattern;
use Dashworthy\Loom\Pattern\SourcePiece;
use Dashworthy\Loom\Row;
use Dashworthy\Loom\Steps\DateFormat;
use Dashworthy\Loom\Steps\MapPair;
use Dashworthy\Loom\Steps\MapStep;
use Dashworthy\Loom\Steps\ParseDateStep;
use Dashworthy\Loom\Steps\StepType;
use Dashworthy\Loom\Steps\Unmatched;
use Dashworthy\Loom\Steps\UpperStep;

it('stops a field at its first failing step and keeps the failed input', function() {
    $pattern = new Pattern([new ColumnPattern('start', [new SourcePiece('start')], [new ParseDateStep(DateFormat::MonthDayYear), new UpperStep])]);

    $mapped = (new Loom($pattern))->map(new Row(['start' => '13/45/2024']));

    expect($mapped->errors['start']->stepType)->toBe(StepType::ParseDate)
        ->and($mapped->errors['start']->message)->toBe('"13/45/2024" isn\'t a MM/DD/YYYY date')
        ->and($mapped->errors['start']->failedInput)->toBe('13/45/2024')
        ->and($mapped->values['start'])->toBe('13/45/2024');
});

it('fails the field when a piece step fails', function() {
    $piece  = new SourcePiece('code', [new MapStep([new MapPair('AA', 'Alpha')], Unmatched::Fail)]);
    $mapped = (new Loom(new Pattern([new ColumnPattern('code', [$piece])])))->map(new Row(['code' => 'ZZ']));

    expect($mapped->errors['code']->stepType)->toBe(StepType::Map)
        ->and($mapped->errors['code']->message)->toBe('"ZZ" isn\'t in the list');
});

it('reports every bad field on the row', function() {
    $pattern = new Pattern([
        new ColumnPattern('start', [new SourcePiece('start')], [new ParseDateStep(DateFormat::YearMonthDay)]),
        new ColumnPattern('type', [new SourcePiece('type')], [new MapStep([new MapPair('AA', 'Alpha')], Unmatched::Fail)]),
    ]);

    $mapped = (new Loom($pattern))->map(new Row(['start' => 'nope', 'type' => 'ZZ']));

    expect(array_keys($mapped->errors))->toBe(['start', 'type'])
        ->and($mapped->failed())->toBeTrue();
});

it('keeps mapping other fields after one fails', function() {
    $pattern = new Pattern([
        new ColumnPattern('start', [new SourcePiece('start')], [new ParseDateStep(DateFormat::YearMonthDay)]),
        new ColumnPattern('name', [new SourcePiece('name')], [new UpperStep]),
    ]);

    $mapped = (new Loom($pattern))->map(new Row(['start' => 'nope', 'name' => 'ada']));

    expect($mapped->values)->toBe(['start' => 'nope', 'name' => 'ADA'])
        ->and(array_keys($mapped->errors))->toBe(['start']);
});

it('leaves the field label out of error messages', function() {
    $pattern = new Pattern([new ColumnPattern('start_date', [new SourcePiece('start')], [new ParseDateStep(DateFormat::YearMonthDay)], label: 'Start date')]);

    $message = (new Loom($pattern))->map(new Row(['start' => 'nope']))->errors['start_date']->message;

    expect($message)->toStartWith('"nope"')
        ->not->toContain('start_date')
        ->not->toContain('Start date');
});

it('reports no failure when every field maps', function() {
    $mapped = (new Loom(new Pattern([new ColumnPattern('name', [new SourcePiece('name')])])))->map(new Row(['name' => 'Ada']));

    expect($mapped->failed())->toBeFalse()
        ->and($mapped->errors)->toBe([]);
});
