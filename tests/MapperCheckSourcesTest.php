<?php

use Dashworthy\ColumnMapping\Mapper;
use Dashworthy\ColumnMapping\Recipe\FieldRecipe;
use Dashworthy\ColumnMapping\Recipe\Recipe;
use Dashworthy\ColumnMapping\Recipe\SourcePiece;
use Dashworthy\ColumnMapping\Recipe\TextPiece;
use Dashworthy\ColumnMapping\RequiredKeys;
use Dashworthy\ColumnMapping\SourceProblem;
use Dashworthy\ColumnMapping\SourceProblemReason;
use Dashworthy\ColumnMapping\Steps\IfBlankSourceStep;
use Dashworthy\ColumnMapping\Steps\IfBlankTextStep;

function problems(array $fields, array $available, array $required = []): array
{
    return array_map(
        fn(SourceProblem $problem) => [$problem->targetKey, $problem->sourceKey, $problem->reason],
        (new Mapper(new Recipe($fields)))->checkSources($available, new RequiredKeys($required)),
    );
}

it('reports a missing column on an optional field', function() {
    expect(problems([new FieldRecipe('notes', [new SourcePiece('Memo')])], ['Name']))
        ->toBe([['notes', 'Memo', SourceProblemReason::Missing]]);
});

it('lets an if-blank text step cover a missing column', function() {
    expect(problems([new FieldRecipe('notes', [new SourcePiece('Memo', [new IfBlankTextStep('-')])])], ['Name']))->toBe([]);
});

it('lets an available if-blank source cover a missing column', function() {
    expect(problems([new FieldRecipe('phone', [new SourcePiece('Mobile', [new IfBlankSourceStep('Phone')])])], ['Phone']))->toBe([]);
});

it('lets a field-level fallback cover every missing piece', function() {
    $field = new FieldRecipe('phone', [new SourcePiece('Mobile'), new SourcePiece('Cell')], [new IfBlankTextStep('none')]);

    expect(problems([$field], ['Name']))->toBe([]);
});

it('reports a missing if-blank source and the piece it falls back from', function() {
    expect(problems([new FieldRecipe('phone', [new SourcePiece('Mobile', [new IfBlankSourceStep('Phone')])])], ['Name']))
        ->toBe([['phone', 'Mobile', SourceProblemReason::Missing], ['phone', 'Phone', SourceProblemReason::Missing]]);
});

it('reports each missing source once per field', function() {
    expect(problems([new FieldRecipe('x', [new SourcePiece('A'), new TextPiece('-'), new SourcePiece('A')])], []))
        ->toBe([['x', 'A', SourceProblemReason::Missing]]);
});

it('reports a required key with no field as unmapped', function() {
    expect(problems([], ['Name'], ['name']))->toBe([['name', null, SourceProblemReason::Unmapped]]);
});

it('does not count a space beside a missing column as a value', function() {
    $field = new FieldRecipe('name', [new SourcePiece('First'), new TextPiece(' '), new SourcePiece('Last')]);

    expect(problems([$field], ['Other'], ['name']))->toContain(['name', null, SourceProblemReason::NoValue]);
});

it('does not count a label dropped beside a missing column as a value', function() {
    $field = new FieldRecipe('name', [new TextPiece('Name: '), new SourcePiece('First')], dropTextNextToBlank: true);

    expect(problems([$field], ['Other'], ['name']))->toContain(['name', null, SourceProblemReason::NoValue]);
});

it('counts fixed text alone as a value', function() {
    expect(problems([new FieldRecipe('country', [new TextPiece('US')])], [], ['country']))->toBe([]);
});

it('counts an available source as a value for a required field', function() {
    $field = new FieldRecipe('name', [new SourcePiece('First'), new TextPiece(' '), new SourcePiece('Last')]);

    expect(problems([$field], ['First'], ['name']))->toBe([['name', 'Last', SourceProblemReason::Missing]]);
});
