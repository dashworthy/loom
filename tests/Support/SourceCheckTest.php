<?php

use Dashworthy\Loom\Data\SourceProblem;
use Dashworthy\Loom\Enums\SourceProblemReason;
use Dashworthy\Loom\Pattern\ColumnPattern;
use Dashworthy\Loom\Pattern\Pattern;
use Dashworthy\Loom\Pattern\SourcePiece;
use Dashworthy\Loom\Steps\AddDaysStep;
use Dashworthy\Loom\Steps\IfBoolStep;
use Dashworthy\Loom\Steps\RequireIfStep;
use Dashworthy\Loom\Support\SourceCheck;

it('reports missing sources before required keys', function() {
    $pattern = new Pattern(fields: [new ColumnPattern(targetKey: 'notes', pieces: [new SourcePiece(sourceKey: 'Memo')])]);

    $problems = new SourceCheck($pattern, availableSourceKeys: ['Name'])->problems(requiredKeys: ['name']);

    expect(array_map(fn(SourceProblem $problem) => [$problem->targetKey, $problem->sourceKey, $problem->reason], $problems))->toBe([
        ['notes', 'Memo', SourceProblemReason::Missing],
        ['name', null, SourceProblemReason::Unmapped],
    ]);
});

it('reports nothing when every source is available and every required key is mapped', function() {
    $pattern = new Pattern(fields: [new ColumnPattern(targetKey: 'name', pieces: [new SourcePiece(sourceKey: 'Name')])]);

    expect(new SourceCheck($pattern, availableSourceKeys: ['Name'])->problems(requiredKeys: ['name']))->toBe([]);
});

it('reports the column an if_bool step tests when it is missing', function() {
    $pattern = new Pattern(fields: [new ColumnPattern(
        targetKey: 'status',
        pieces: [new SourcePiece(sourceKey: 'Name')],
        flow: [new IfBoolStep(true: 'Current', false: 'Former', sourceKey: 'Active')],
    )]);

    $problems = new SourceCheck($pattern, availableSourceKeys: ['Name'])->problems(requiredKeys: []);

    expect(array_map(fn(SourceProblem $problem) => [$problem->targetKey, $problem->sourceKey, $problem->reason], $problems))->toBe([
        ['status', 'Active', SourceProblemReason::Missing],
    ]);
});

it('reports the column an add_days or require_if step reads when it is missing', function() {
    $pattern = new Pattern(fields: [
        new ColumnPattern(targetKey: 'due_on', pieces: [new SourcePiece(sourceKey: 'Invoiced')], flow: [new AddDaysStep(sourceKey: 'Terms')]),
        new ColumnPattern(targetKey: 'company', pieces: [new SourcePiece(sourceKey: 'Company')], flow: [new RequireIfStep(sourceKey: 'Type')]),
        new ColumnPattern(targetKey: 'starts_on', pieces: [new SourcePiece(sourceKey: 'Invoiced')], flow: [new AddDaysStep(days: 1)]),
    ]);

    $problems = new SourceCheck($pattern, availableSourceKeys: ['Invoiced', 'Company'])->problems(requiredKeys: []);

    expect(array_map(fn(SourceProblem $problem) => [$problem->targetKey, $problem->sourceKey, $problem->reason], $problems))->toBe([
        ['due_on', 'Terms', SourceProblemReason::Missing],
        ['company', 'Type', SourceProblemReason::Missing],
    ]);
});
