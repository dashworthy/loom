<?php

use Dashworthy\ColumnMapping\Fields\FieldDefinition;
use Dashworthy\ColumnMapping\Fields\FieldType;
use Dashworthy\ColumnMapping\Recipe\FieldRecipe;
use Dashworthy\ColumnMapping\Recipe\Recipe;
use Dashworthy\ColumnMapping\Recipe\TextPiece;
use Dashworthy\ColumnMapping\Validation\RecipeValidator;
use Dashworthy\ColumnMapping\Validation\RecipeViolation;
use Dashworthy\ColumnMapping\Validation\RecipeViolationCode;

function piecesViolations(int $pieces): array
{
    $recipe = new Recipe([new FieldRecipe('name', array_fill(0, $pieces, new TextPiece('x')))]);
    $fields = [new FieldDefinition('name', 'Name', FieldType::Text, required: true)];

    return array_map(
        fn(RecipeViolation $violation) => [$violation->path, $violation->code],
        app(RecipeValidator::class)->validate($recipe, $fields, true),
    );
}

it('enforces the configured limits', function() {
    config()->set('column-mapping.limits.max_pieces', 2);

    expect(piecesViolations(3))->toBe([['fields.0.pieces', RecipeViolationCode::TooMany]]);
});

it('falls back to the default limits when nothing is configured', function() {
    config()->set('column-mapping', []);

    expect(piecesViolations(10))->toBe([]);
});

it('ships the default limits in its config file', function() {
    expect(config('column-mapping.limits'))->toBe([
        'max_fields'      => 200,
        'max_pieces'      => 10,
        'max_piece_steps' => 4,
        'max_field_steps' => 6,
        'max_map_pairs'   => 200,
        'max_text_length' => 255,
    ]);
});
