<?php

use Dashworthy\ColumnMapping\Fields\FieldDefinition;
use Dashworthy\ColumnMapping\Fields\FieldType;
use Dashworthy\ColumnMapping\Recipe\FieldRecipe;
use Dashworthy\ColumnMapping\Recipe\Recipe;
use Dashworthy\ColumnMapping\Recipe\SourcePiece;
use Dashworthy\ColumnMapping\Recipe\TextPiece;
use Dashworthy\ColumnMapping\Steps\DateFormat;
use Dashworthy\ColumnMapping\Steps\IfBlankSourceStep;
use Dashworthy\ColumnMapping\Steps\IfBlankTextStep;
use Dashworthy\ColumnMapping\Steps\MapPair;
use Dashworthy\ColumnMapping\Steps\MapStep;
use Dashworthy\ColumnMapping\Steps\ParseDateStep;
use Dashworthy\ColumnMapping\Steps\StepType;
use Dashworthy\ColumnMapping\Steps\TrimStep;
use Dashworthy\ColumnMapping\Steps\Unmatched;
use Dashworthy\ColumnMapping\Validation\Limits;
use Dashworthy\ColumnMapping\Validation\RecipeValidator;
use Dashworthy\ColumnMapping\Validation\RecipeViolation;
use Dashworthy\ColumnMapping\Validation\RecipeViolationCode;

function catalogue(): array
{
    return [
        new FieldDefinition('name', 'Name', FieldType::Text, required: true),
        new FieldDefinition('notes', 'Notes', FieldType::Text, required: false),
    ];
}

function violations(array $fields, bool $strict = false, ?Limits $limits = null, ?array $allowed = null): array
{
    return array_map(
        fn(RecipeViolation $violation) => [$violation->path, $violation->code],
        (new RecipeValidator($limits ?? new Limits))->validate(new Recipe($fields), catalogue(), $strict, $allowed),
    );
}

function field(string $key = 'name', array $pieces = [], array $steps = [], ?string $label = null): FieldRecipe
{
    return new FieldRecipe($key, $pieces === [] ? [new SourcePiece('Name')] : $pieces, $steps, label: $label);
}

it('accepts a valid recipe', function() {
    expect(violations([field()], strict: true))->toBe([]);
});

it('reports an unknown target', function() {
    expect(violations([field('nmae')]))->toBe([['fields.0.target_key', RecipeViolationCode::UnknownTarget]]);
});

it('reports a target used twice', function() {
    expect(violations([field(), field()]))->toBe([['fields.1.target_key', RecipeViolationCode::DuplicateTarget]]);
});

it('reports a field with no pieces', function() {
    expect(violations([new FieldRecipe('name', [])]))->toBe([['fields.0.pieces', RecipeViolationCode::NoPieces]]);
});

it('does not require every required field unless asked', function() {
    expect(violations([field('notes')], strict: false))->toBe([]);
});

it('reports a missing required field when asked', function() {
    expect(violations([field('notes')], strict: true))->toBe([['fields', RecipeViolationCode::MissingRequired]]);
});

it('reports too many pieces under the default limits', function() {
    $pieces = array_fill(0, 11, new TextPiece('x'));

    expect(violations([field(pieces: $pieces)]))->toBe([['fields.0.pieces', RecipeViolationCode::TooMany]]);
});

it('honours a custom limit', function() {
    $limits = new Limits(maxFieldSteps: 2);

    expect(violations([field(steps: [new TrimStep, new TrimStep, new TrimStep])], limits: $limits))
        ->toBe([['fields.0.steps', RecipeViolationCode::TooMany]]);
});

it('reports too many steps on a piece', function() {
    $piece = new SourcePiece('Name', array_fill(0, 5, new TrimStep));

    expect(violations([field(pieces: [$piece])]))->toBe([['fields.0.pieces.0.steps', RecipeViolationCode::TooMany]]);
});

it('reports too many fields', function() {
    expect(violations([field(), field('notes')], limits: new Limits(maxFields: 1)))
        ->toBe([['fields', RecipeViolationCode::TooMany]]);
});

it('reports too many map pairs', function() {
    $map = new MapStep([new MapPair('a', '1'), new MapPair('b', '2')], Unmatched::Keep);

    expect(violations([field(steps: [$map])], limits: new Limits(maxMapPairs: 1)))
        ->toBe([['fields.0.steps.0.pairs', RecipeViolationCode::TooMany]]);
});

it('allows text that is only a space', function() {
    expect(violations([field(pieces: [new SourcePiece('First'), new TextPiece(' '), new SourcePiece('Last')])]))->toBe([]);
});

it('reports empty or overlong text, source keys and labels', function() {
    $long = str_repeat('x', 256);

    expect(violations([field(pieces: [new TextPiece(''), new SourcePiece(''), new TextPiece($long)], label: $long)]))->toBe([
        ['fields.0.label', RecipeViolationCode::InvalidText],
        ['fields.0.pieces.0.text', RecipeViolationCode::InvalidText],
        ['fields.0.pieces.1.source_key', RecipeViolationCode::InvalidText],
        ['fields.0.pieces.2.text', RecipeViolationCode::InvalidText],
    ]);
});

it('reports empty if-blank settings', function() {
    expect(violations([field(steps: [new IfBlankSourceStep(''), new IfBlankTextStep('')])]))->toBe([
        ['fields.0.steps.0.source_key', RecipeViolationCode::InvalidText],
        ['fields.0.steps.1.text', RecipeViolationCode::InvalidText],
    ]);
});

it('reports duplicate from-values in a map', function() {
    $map = new MapStep([new MapPair('A', '1'), new MapPair(' a ', '2')], Unmatched::Keep);

    expect(violations([field(steps: [$map])]))->toBe([['fields.0.steps.0', RecipeViolationCode::InvalidStep]]);
});

it('allows a map with no pairs unless asked to require everything', function() {
    $map = new MapStep([], Unmatched::Keep);

    expect(violations([field(steps: [$map])], strict: false))->toBe([])
        ->and(violations([field(steps: [$map])], strict: true))->toBe([['fields.0.steps.0', RecipeViolationCode::InvalidStep]]);
});

it('reports a step type the caller does not allow', function() {
    $piece = new SourcePiece('Start', [new ParseDateStep(DateFormat::YearMonthDay)]);

    expect(violations([field(pieces: [$piece])], allowed: [StepType::Trim, StepType::FormatDate]))
        ->toBe([['fields.0.pieces.0.steps.0', RecipeViolationCode::InvalidStep]]);
});

it('gives each violation a message', function() {
    $violations = (new RecipeValidator)->validate(new Recipe([field('nmae')]), catalogue(), false);

    expect($violations[0]->message)->toBe('"nmae" isn\'t a field you can map to');
});
