<?php

use Dashworthy\Loom\Data\SourceProblem;
use Dashworthy\Loom\Enums\SourceProblemReason;
use Dashworthy\Loom\Loom;
use Dashworthy\Loom\Pattern\ColumnPattern;
use Dashworthy\Loom\Pattern\Pattern;
use Dashworthy\Loom\Pattern\SourcePiece;
use Dashworthy\Loom\Pattern\TextPiece;
use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Steps\AddDaysStep;
use Dashworthy\Loom\Steps\IfBlankSourceStep;
use Dashworthy\Loom\Steps\IfBlankTextStep;
use Dashworthy\Loom\Steps\IfBoolStep;
use Dashworthy\Loom\Steps\RequireIfStep;

function problems(array $fields, array $available, array $required = []): array
{
    return array_map(
        fn(SourceProblem $problem) => [$problem->targetKey, $problem->sourceKey, $problem->reason],
        (new Loom(new Pattern($fields)))->checkSources(availableSourceKeys: $available, requiredKeys: $required),
    );
}

it('reports a missing column on an optional field', function() {
    expect(problems([new ColumnPattern('notes', [new SourcePiece('Memo')])], ['Name']))
        ->toBe([['notes', 'Memo', SourceProblemReason::Missing]]);
});

it('lets an if-blank text step cover a missing column', function() {
    expect(problems([new ColumnPattern('notes', [new SourcePiece('Memo', [new IfBlankTextStep('-')])])], ['Name']))->toBe([]);
});

it('lets an available if-blank source cover a missing column', function() {
    expect(problems([new ColumnPattern('phone', [new SourcePiece('Mobile', [new IfBlankSourceStep('Phone')])])], ['Phone']))->toBe([]);
});

it('lets a field-level fallback cover every missing piece', function() {
    $field = new ColumnPattern('phone', [new SourcePiece('Mobile'), new SourcePiece('Phone')], [new IfBlankTextStep('none')]);

    expect(problems([$field], ['Name']))->toBe([]);
});

it('reports a missing if-blank source and the piece it falls back from', function() {
    expect(problems([new ColumnPattern('phone', [new SourcePiece('Mobile', [new IfBlankSourceStep('Phone')])])], ['Name']))
        ->toBe([['phone', 'Mobile', SourceProblemReason::Missing], ['phone', 'Phone', SourceProblemReason::Missing]]);
});

it('reports each missing source once per field', function() {
    expect(problems([new ColumnPattern('x', [new SourcePiece('A'), new TextPiece('-'), new SourcePiece('A')])], []))
        ->toBe([['x', 'A', SourceProblemReason::Missing]]);
});

it('reports a required key with no field as unmapped', function() {
    expect(problems([], ['Name'], ['name']))->toBe([['name', null, SourceProblemReason::Unmapped]]);
});

it('does not count a space beside a missing column as a value', function() {
    $field = new ColumnPattern('name', [new SourcePiece('First'), new TextPiece(' '), new SourcePiece('Last')]);

    expect(problems([$field], ['Other'], ['name']))->toContain(['name', null, SourceProblemReason::NoValue]);
});

it('does not count a label dropped beside a missing column as a value', function() {
    $field = new ColumnPattern('name', [new TextPiece('Name: '), new SourcePiece('First')], dropTextNextToBlank: true);

    expect(problems([$field], ['Other'], ['name']))->toContain(['name', null, SourceProblemReason::NoValue]);
});

it('counts fixed text alone as a value', function() {
    expect(problems([new ColumnPattern('country', [new TextPiece('US')])], [], ['country']))->toBe([]);
});

it('counts an available source as a value for a required field', function() {
    $field = new ColumnPattern('name', [new SourcePiece('First'), new TextPiece(' '), new SourcePiece('Last')]);

    expect(problems([$field], ['First'], ['name']))->toBe([['name', 'Last', SourceProblemReason::Missing]]);
});

it('reports a column a step reads for its condition or offset even when a fallback covers the value', function(Step $step, string $column) {
    $field = new ColumnPattern('due_on', [new SourcePiece('Invoiced', [$step])], [new IfBlankTextStep('TBD')]);

    expect(problems([$field], ['Invoiced']))->toBe([['due_on', $column, SourceProblemReason::Missing]]);
})->with([
    'add_days'   => [new AddDaysStep(sourceKey: 'Terms'), 'Terms'],
    'require_if' => [new RequireIfStep(sourceKey: 'Type'), 'Type'],
    'if_bool'    => [new IfBoolStep(true: 'Y', sourceKey: 'Active'), 'Active'],
]);

it('does not count a column a step reads for its condition or offset as a value', function(Step $step, string $column) {
    $field = new ColumnPattern('company', [new SourcePiece('Company', [$step])]);

    expect(problems([$field], [$column], ['company']))->toBe([
        ['company', 'Company', SourceProblemReason::Missing],
        ['company', null, SourceProblemReason::NoValue],
    ]);
})->with([
    'add_days'   => [new AddDaysStep(sourceKey: 'Terms'), 'Terms'],
    'require_if' => [new RequireIfStep(sourceKey: 'Type'), 'Type'],
    'if_bool'    => [new IfBoolStep(true: 'Y', sourceKey: 'Active'), 'Active'],
]);
