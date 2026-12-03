<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Enums\DateFormat;
use Dashworthy\Loom\Enums\TextKind;
use Dashworthy\Loom\Enums\Unmatched;
use Dashworthy\Loom\Loom;
use Dashworthy\Loom\Pattern\ColumnPattern;
use Dashworthy\Loom\Pattern\Pattern;
use Dashworthy\Loom\Pattern\SourcePiece;
use Dashworthy\Loom\Steps\Checks\MatchesStep;
use Dashworthy\Loom\Steps\Checks\RequireStep;
use Dashworthy\Loom\Steps\Conversions\MapStep;
use Dashworthy\Loom\Steps\Conversions\ParseDateStep;
use Dashworthy\Loom\Steps\Conversions\ParseNumberStep;
use Dashworthy\Loom\Steps\Transforms\TrimStep;
use Dashworthy\Loom\Steps\Transforms\UpperStep;

it('runs transforms, then conversions, then checks', function() {
    $column = new ColumnPattern(
        targetKey: 'amount',
        pieces: [new SourcePiece(sourceKey: 'amount')],
        transforms: [new TrimStep],
        conversions: [new ParseNumberStep],
        checks: [new RequireStep],
    );

    expect(new Loom(pattern: new Pattern(fields: [$column]))->map(row: new Row(cells: ['amount' => '  1,234.50  ']))->values['amount'])
        ->toBe(1234.5);
});

it('stops a column at a failing conversion and keeps the failed input, so its checks never run', function() {
    $column = new ColumnPattern(
        targetKey: 'start',
        pieces: [new SourcePiece(sourceKey: 'start')],
        conversions: [new ParseDateStep(format: DateFormat::MonthDayYear)],
        checks: [new MatchesStep(kind: TextKind::Digits)],
    );

    $mapped = new Loom(pattern: new Pattern(fields: [$column]))->map(row: new Row(cells: ['start' => '13/45/2024']));

    expect($mapped->errors['start']->stepType)->toBe('parse_date')
        ->and($mapped->errors['start']->message())->toBe('"13/45/2024" isn\'t a MM/DD/YYYY date')
        ->and($mapped->errors['start']->failedInput)->toBe('13/45/2024')
        ->and($mapped->values['start'])->toBe('13/45/2024');
});

it('fails the column with a check, keeping the value it checked', function() {
    $column = new ColumnPattern(targetKey: 'zip', pieces: [new SourcePiece(sourceKey: 'zip')], checks: [new MatchesStep(kind: TextKind::Digits, min: 5)]);

    $mapped = new Loom(pattern: new Pattern(fields: [$column]))->map(row: new Row(cells: ['zip' => '9021']));

    expect($mapped->errors['zip']->stepType)->toBe('matches')
        ->and($mapped->errors['zip']->message())->toBe('"9021" must be at least 5 characters')
        ->and($mapped->values['zip'])->toBe('9021');
});

it('fails the column when a piece conversion fails', function() {
    $piece  = new SourcePiece(sourceKey: 'code', conversions: [new MapStep(pairs: ['AA' => 'Alpha'], unmatched: Unmatched::Fail)]);
    $mapped = new Loom(pattern: new Pattern(fields: [new ColumnPattern(targetKey: 'code', pieces: [$piece])]))->map(row: new Row(cells: ['code' => 'ZZ']));

    expect($mapped->errors['code']->stepType)->toBe('map')
        ->and($mapped->errors['code']->message())->toBe('"ZZ" isn\'t in the list');
});

it('reports every bad column on the row', function() {
    $pattern = new Pattern(fields: [
        new ColumnPattern(targetKey: 'start', pieces: [new SourcePiece(sourceKey: 'start')], conversions: [new ParseDateStep(format: DateFormat::YearMonthDay)]),
        new ColumnPattern(targetKey: 'type', pieces: [new SourcePiece(sourceKey: 'type')], conversions: [new MapStep(pairs: ['AA' => 'Alpha'], unmatched: Unmatched::Fail)]),
    ]);

    $mapped = new Loom(pattern: $pattern)->map(row: new Row(cells: ['start' => 'nope', 'type' => 'ZZ']));

    expect(array_keys($mapped->errors))->toBe(['start', 'type'])
        ->and($mapped->failed())->toBeTrue();
});

it('keeps mapping other columns after one fails', function() {
    $pattern = new Pattern(fields: [
        new ColumnPattern(targetKey: 'start', pieces: [new SourcePiece(sourceKey: 'start')], conversions: [new ParseDateStep(format: DateFormat::YearMonthDay)]),
        new ColumnPattern(targetKey: 'name', pieces: [new SourcePiece(sourceKey: 'name')], transforms: [new UpperStep]),
    ]);

    $mapped = new Loom(pattern: $pattern)->map(row: new Row(cells: ['start' => 'nope', 'name' => 'ada']));

    expect($mapped->values)->toBe(['start' => 'nope', 'name' => 'ADA'])
        ->and(array_keys($mapped->errors))->toBe(['start']);
});

it('leaves the column label out of error messages', function() {
    $column = new ColumnPattern(
        targetKey: 'start_date',
        pieces: [new SourcePiece(sourceKey: 'start')],
        conversions: [new ParseDateStep(format: DateFormat::YearMonthDay)],
        label: 'Start date',
    );

    $message = new Loom(pattern: new Pattern(fields: [$column]))->map(row: new Row(cells: ['start' => 'nope']))->errors['start_date']->message();

    expect($message)->toStartWith('"nope"')
        ->not->toContain('start_date')
        ->not->toContain('Start date');
});

it('reports no failure when every column maps', function() {
    $mapped = new Loom(pattern: new Pattern(fields: [new ColumnPattern(targetKey: 'name', pieces: [new SourcePiece(sourceKey: 'name')])]))
        ->map(row: new Row(cells: ['name' => 'Ada']));

    expect($mapped->failed())->toBeFalse()
        ->and($mapped->errors)->toBe([]);
});
