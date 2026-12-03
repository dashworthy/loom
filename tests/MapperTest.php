<?php

use Dashworthy\ColumnMapping\Mapper;
use Dashworthy\ColumnMapping\Recipe\FieldRecipe;
use Dashworthy\ColumnMapping\Recipe\Recipe;
use Dashworthy\ColumnMapping\Recipe\SourcePiece;
use Dashworthy\ColumnMapping\Row;
use Dashworthy\ColumnMapping\Steps\DateFormat;
use Dashworthy\ColumnMapping\Steps\MapPair;
use Dashworthy\ColumnMapping\Steps\MapStep;
use Dashworthy\ColumnMapping\Steps\ParseDateStep;
use Dashworthy\ColumnMapping\Steps\StepType;
use Dashworthy\ColumnMapping\Steps\Unmatched;
use Dashworthy\ColumnMapping\Steps\UpperStep;

it('stops a field at its first failing step and keeps the failed input', function() {
    $recipe = new Recipe([new FieldRecipe('start', [new SourcePiece('start')], [new ParseDateStep(DateFormat::MonthDayYear), new UpperStep])]);

    $mapped = (new Mapper($recipe))->map(new Row(['start' => '13/45/2024']));

    expect($mapped->errors['start']->stepType)->toBe(StepType::ParseDate)
        ->and($mapped->errors['start']->message)->toBe('"13/45/2024" isn\'t a MM/DD/YYYY date')
        ->and($mapped->errors['start']->failedInput)->toBe('13/45/2024')
        ->and($mapped->values['start'])->toBe('13/45/2024');
});

it('fails the field when a piece step fails', function() {
    $piece  = new SourcePiece('code', [new MapStep([new MapPair('AA', 'Alpha')], Unmatched::Fail)]);
    $mapped = (new Mapper(new Recipe([new FieldRecipe('code', [$piece])])))->map(new Row(['code' => 'ZZ']));

    expect($mapped->errors['code']->stepType)->toBe(StepType::Map)
        ->and($mapped->errors['code']->message)->toBe('"ZZ" isn\'t in the list');
});

it('reports every bad field on the row', function() {
    $recipe = new Recipe([
        new FieldRecipe('start', [new SourcePiece('start')], [new ParseDateStep(DateFormat::YearMonthDay)]),
        new FieldRecipe('type', [new SourcePiece('type')], [new MapStep([new MapPair('AA', 'Alpha')], Unmatched::Fail)]),
    ]);

    $mapped = (new Mapper($recipe))->map(new Row(['start' => 'nope', 'type' => 'ZZ']));

    expect(array_keys($mapped->errors))->toBe(['start', 'type'])
        ->and($mapped->failed())->toBeTrue();
});

it('keeps mapping other fields after one fails', function() {
    $recipe = new Recipe([
        new FieldRecipe('start', [new SourcePiece('start')], [new ParseDateStep(DateFormat::YearMonthDay)]),
        new FieldRecipe('name', [new SourcePiece('name')], [new UpperStep]),
    ]);

    $mapped = (new Mapper($recipe))->map(new Row(['start' => 'nope', 'name' => 'ada']));

    expect($mapped->values)->toBe(['start' => 'nope', 'name' => 'ADA'])
        ->and(array_keys($mapped->errors))->toBe(['start']);
});

it('leaves the field label out of error messages', function() {
    $recipe = new Recipe([new FieldRecipe('start_date', [new SourcePiece('start')], [new ParseDateStep(DateFormat::YearMonthDay)], label: 'Start date')]);

    $message = (new Mapper($recipe))->map(new Row(['start' => 'nope']))->errors['start_date']->message;

    expect($message)->toStartWith('"nope"')
        ->not->toContain('start_date')
        ->not->toContain('Start date');
});

it('reports no failure when every field maps', function() {
    $mapped = (new Mapper(new Recipe([new FieldRecipe('name', [new SourcePiece('name')])])))->map(new Row(['name' => 'Ada']));

    expect($mapped->failed())->toBeFalse()
        ->and($mapped->errors)->toBe([]);
});
