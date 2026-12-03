<?php

use Dashworthy\ColumnMapping\Mapper;
use Dashworthy\ColumnMapping\Recipe\FieldRecipe;
use Dashworthy\ColumnMapping\Recipe\Recipe;
use Dashworthy\ColumnMapping\Recipe\SourcePiece;
use Dashworthy\ColumnMapping\Recipe\TextPiece;
use Dashworthy\ColumnMapping\RequiredKeys;
use Dashworthy\ColumnMapping\Row;
use Dashworthy\ColumnMapping\SourceProblem;
use Dashworthy\ColumnMapping\SourceProblemReason;
use Dashworthy\ColumnMapping\Steps\DateFormat;
use Dashworthy\ColumnMapping\Steps\MapPair;
use Dashworthy\ColumnMapping\Steps\MapStep;
use Dashworthy\ColumnMapping\Steps\ParseDateStep;
use Dashworthy\ColumnMapping\Steps\Unmatched;

it('runs the README example as written', function() {
    $recipe = new Recipe([
        new FieldRecipe('name', [new SourcePiece('First'), new TextPiece(' '), new SourcePiece('Last')]),
        new FieldRecipe('starts_on', [new SourcePiece('Start')], [new ParseDateStep(DateFormat::MonthDayYear)]),
        new FieldRecipe('status', [new SourcePiece('Status')], [new MapStep([new MapPair('Active', 'A')], Unmatched::Fail)]),
    ]);

    $mapper = new Mapper($recipe);
    $mapped = $mapper->map(new Row(['First' => 'Ada', 'Last' => 'Lovelace', 'Start' => '03/05/2024', 'Status' => 'Gone']));

    expect($mapped->values['name'])->toBe('Ada Lovelace')
        ->and($mapped->values['starts_on'])->toEqual(new DateTimeImmutable('2024-03-05 00:00:00'))
        ->and($mapped->errors['status']->message)->toBe('"Gone" isn\'t in the list');

    $problems = $mapper->checkSources(['First', 'Start'], new RequiredKeys(['name', 'country']));

    expect(array_map(fn(SourceProblem $problem) => [$problem->targetKey, $problem->sourceKey, $problem->reason], $problems))->toBe([
        ['name', 'Last', SourceProblemReason::Missing],
        ['status', 'Status', SourceProblemReason::Missing],
        ['country', null, SourceProblemReason::Unmapped],
    ]);
});
