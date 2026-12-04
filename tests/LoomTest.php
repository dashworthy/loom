<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Enums\DateFormat;
use Dashworthy\Loom\Enums\TextKind;
use Dashworthy\Loom\Loom;
use Dashworthy\Loom\Pattern\ColumnPattern;
use Dashworthy\Loom\Pattern\Pattern;
use Dashworthy\Loom\Pattern\SourcePiece;
use Dashworthy\Loom\Steps\MapStep;
use Dashworthy\Loom\Steps\MatchesStep;
use Dashworthy\Loom\Steps\OneOfStep;
use Dashworthy\Loom\Steps\ParseDateStep;
use Dashworthy\Loom\Steps\ParseNumberStep;
use Dashworthy\Loom\Steps\RequireStep;
use Dashworthy\Loom\Steps\TrimStep;
use Dashworthy\Loom\Steps\UpperStep;

it('runs a flow in the order written', function() {
    $column = new ColumnPattern(
        targetKey: 'amount',
        pieces: [new SourcePiece(sourceKey: 'amount')],
        flow: [new TrimStep, new RequireStep, new ParseNumberStep],
    );

    expect(new Loom(pattern: new Pattern(fields: [$column]))->map(row: new Row(values: ['amount' => '  1,234.50  ']))->values['amount'])
        ->toBe(1234.5);
});

it('lets a step change a value after a map, which a fixed order could not', function() {
    $column = new ColumnPattern(
        targetKey: 'status',
        pieces: [new SourcePiece(sourceKey: 'status')],
        flow: [new MapStep(pairs: ['Active' => 'a']), new OneOfStep(values: ['a', 'i']), new UpperStep],
    );

    expect(new Loom(pattern: new Pattern(fields: [$column]))->map(row: new Row(values: ['status' => ' active ']))->values['status'])
        ->toBe('A');
});

it('stops a column at the first failing step and keeps the failed input, so later steps never run', function() {
    $column = new ColumnPattern(
        targetKey: 'start',
        pieces: [new SourcePiece(sourceKey: 'start')],
        flow: [new ParseDateStep(formats: [DateFormat::MonthDayYear]), new MatchesStep(kind: TextKind::Digits)],
    );

    $mapped = new Loom(pattern: new Pattern(fields: [$column]))->map(row: new Row(values: ['start' => '13/45/2024']));

    expect($mapped->errors['start']->stepType)->toBe('parse_date')
        ->and($mapped->errors['start']->message())->toBe('"13/45/2024" isn\'t a MM/DD/YYYY date')
        ->and($mapped->errors['start']->failedInput)->toBe('13/45/2024')
        ->and($mapped->values['start'])->toBe('13/45/2024');
});

it('fails the column with a check, keeping the value it checked', function() {
    $column = new ColumnPattern(targetKey: 'zip', pieces: [new SourcePiece(sourceKey: 'zip')], flow: [new MatchesStep(kind: TextKind::Digits, min: 5)]);

    $mapped = new Loom(pattern: new Pattern(fields: [$column]))->map(row: new Row(values: ['zip' => '9021']));

    expect($mapped->errors['zip']->stepType)->toBe('matches')
        ->and($mapped->errors['zip']->message())->toBe('"9021" must be at least 5 characters')
        ->and($mapped->values['zip'])->toBe('9021');
});

it('fails the column when a step on a piece fails', function() {
    $piece  = new SourcePiece(sourceKey: 'code', flow: [new MapStep(pairs: ['AA' => 'Alpha']), new OneOfStep(values: ['Alpha'])]);
    $mapped = new Loom(pattern: new Pattern(fields: [new ColumnPattern(targetKey: 'code', pieces: [$piece])]))->map(row: new Row(values: ['code' => 'ZZ']));

    expect($mapped->errors['code']->stepType)->toBe('one_of')
        ->and($mapped->errors['code']->message())->toBe('"ZZ" isn\'t in the list');
});

it('reports every bad column on the row', function() {
    $pattern = new Pattern(fields: [
        new ColumnPattern(targetKey: 'start', pieces: [new SourcePiece(sourceKey: 'start')], flow: [new ParseDateStep(formats: [DateFormat::YearMonthDay])]),
        new ColumnPattern(targetKey: 'type', pieces: [new SourcePiece(sourceKey: 'type')], flow: [new OneOfStep(values: ['AA'])]),
    ]);

    $mapped = new Loom(pattern: $pattern)->map(row: new Row(values: ['start' => 'nope', 'type' => 'ZZ']));

    expect(array_keys($mapped->errors))->toBe(['start', 'type'])
        ->and($mapped->failed())->toBeTrue();
});

it('keeps mapping other columns after one fails', function() {
    $pattern = new Pattern(fields: [
        new ColumnPattern(targetKey: 'start', pieces: [new SourcePiece(sourceKey: 'start')], flow: [new ParseDateStep(formats: [DateFormat::YearMonthDay])]),
        new ColumnPattern(targetKey: 'name', pieces: [new SourcePiece(sourceKey: 'name')], flow: [new UpperStep]),
    ]);

    $mapped = new Loom(pattern: $pattern)->map(row: new Row(values: ['start' => 'nope', 'name' => 'ada']));

    expect($mapped->values)->toBe(['start' => 'nope', 'name' => 'ADA'])
        ->and(array_keys($mapped->errors))->toBe(['start']);
});

it('leaves the column label out of error messages', function() {
    $column = new ColumnPattern(
        targetKey: 'start_date',
        pieces: [new SourcePiece(sourceKey: 'start')],
        flow: [new ParseDateStep(formats: [DateFormat::YearMonthDay])],
        label: 'Start date',
    );

    $message = new Loom(pattern: new Pattern(fields: [$column]))->map(row: new Row(values: ['start' => 'nope']))->errors['start_date']->message();

    expect($message)->toStartWith('"nope"')
        ->not->toContain('start_date')
        ->not->toContain('Start date');
});

it('reports no failure when every column maps', function() {
    $mapped = new Loom(pattern: new Pattern(fields: [new ColumnPattern(targetKey: 'name', pieces: [new SourcePiece(sourceKey: 'name')])]))
        ->map(row: new Row(values: ['name' => 'Ada']));

    expect($mapped->failed())->toBeFalse()
        ->and($mapped->errors)->toBe([]);
});
