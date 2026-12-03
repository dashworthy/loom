<?php

use Dashworthy\ColumnMapping\Fields\FieldDefinition;
use Dashworthy\ColumnMapping\Fields\FieldType;
use Dashworthy\ColumnMapping\Validation\RecipeRules;
use Illuminate\Support\Facades\Validator;

function piecesErrors(int $pieces): array
{
    $fields = [['target_key' => 'name', 'pieces' => array_fill(0, $pieces, ['type' => 'text', 'text' => 'x']), 'steps' => []]];
    $rules  = app(RecipeRules::class)->rules(
        targets: [new FieldDefinition(key: 'name', label: 'Name', type: FieldType::Text, required: true)],
        requireAllRequired: true,
    );

    return array_keys(Validator::make(['fields' => $fields], $rules)->errors()->messages());
}

it('enforces the configured limits', function() {
    config()->set('column-mapping.limits.max_pieces', 2);

    expect(piecesErrors(3))->toBe(['fields.0.pieces']);
});

it('falls back to the default limits when nothing is configured', function() {
    config()->set('column-mapping', []);

    expect(piecesErrors(10))->toBe([]);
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
