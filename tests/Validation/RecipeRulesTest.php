<?php

use Dashworthy\ColumnMapping\Fields\FieldDefinition;
use Dashworthy\ColumnMapping\Fields\FieldType;
use Dashworthy\ColumnMapping\Steps\StepType;
use Dashworthy\ColumnMapping\Validation\RecipeRules;
use Illuminate\Support\Facades\Validator;

function rulesCatalogue(): array
{
    return [
        new FieldDefinition(key: 'name', label: 'Name', type: FieldType::Text, required: true),
        new FieldDefinition(key: 'notes', label: 'Notes', type: FieldType::Text, required: false),
    ];
}

function recipeErrors(array $fields, bool $strict = false, ?array $allowed = null): array
{
    $rules = app(RecipeRules::class)->rules(targets: rulesCatalogue(), requireAllRequired: $strict, allowedStepTypes: $allowed);

    return array_keys(Validator::make(['fields' => $fields], $rules)->errors()->messages());
}

function jsonField(string $key = 'name', ?array $pieces = null, array $steps = [], ?string $label = null): array
{
    return array_filter([
        'target_key'              => $key,
        'label'                   => $label,
        'pieces'                  => $pieces ?? [jsonSource('Name')],
        'steps'                   => $steps,
        'drop_text_next_to_blank' => false,
    ], fn(mixed $value) => $value !== null);
}

function jsonSource(string $key, array $steps = []): array
{
    return ['type' => 'source', 'source_key' => $key, 'steps' => $steps];
}

function jsonText(string $text): array
{
    return ['type' => 'text', 'text' => $text];
}

function jsonMap(array $pairs, string $unmatched = 'keep'): array
{
    return ['type' => 'map', 'unmatched' => $unmatched, 'pairs' => array_map(fn(array $pair) => ['from' => $pair[0], 'to' => $pair[1]], $pairs)];
}

it('accepts a valid recipe', function() {
    expect(recipeErrors([jsonField(steps: [['type' => 'trim'], ['type' => 'parse_date', 'date_format' => 'm/d/Y']])], strict: true))->toBe([]);
});

it('rejects an unknown target', function() {
    expect(recipeErrors([jsonField('nmae')]))->toBe(['fields.0.target_key']);
});

it('rejects a target used twice', function() {
    expect(recipeErrors([jsonField(), jsonField()]))->toEqualCanonicalizing(['fields.0.target_key', 'fields.1.target_key']);
});

it('rejects a field with no pieces', function() {
    expect(recipeErrors([jsonField(pieces: [])]))->toBe(['fields.0.pieces']);
});

it('does not require every required field unless asked', function() {
    expect(recipeErrors([jsonField('notes')], strict: false))->toBe([]);
});

it('names a missing required field when asked to require them', function() {
    $rules = app(RecipeRules::class)->rules(targets: rulesCatalogue(), requireAllRequired: true);

    expect(Validator::make(['fields' => [jsonField('notes')]], $rules)->errors()->get('fields'))->toBe(['"Name" is required']);
});

it('rejects too many pieces under the default limits', function() {
    expect(recipeErrors([jsonField(pieces: array_fill(0, 11, jsonText('x')))]))->toBe(['fields.0.pieces']);
});

it('rejects too many steps on a piece', function() {
    expect(recipeErrors([jsonField(pieces: [jsonSource('Name', array_fill(0, 5, ['type' => 'trim']))])]))->toBe(['fields.0.pieces.0.steps']);
});

it('honours configured limits', function(string $limit, int $value, array $fields, string $path) {
    config()->set("column-mapping.limits.{$limit}", $value);

    expect(recipeErrors($fields))->toBe([$path]);
})->with([
    'fields'      => ['max_fields', 1, [jsonField(), jsonField('notes')], 'fields'],
    'field steps' => ['max_field_steps', 2, [jsonField(steps: array_fill(0, 3, ['type' => 'trim']))], 'fields.0.steps'],
    'map pairs'   => ['max_map_pairs', 1, [jsonField(steps: [jsonMap([['a', '1'], ['b', '2']])])], 'fields.0.steps.0.pairs'],
    'text length' => ['max_text_length', 3, [jsonField(pieces: [jsonText('long')])], 'fields.0.pieces.0.text'],
]);

it('allows text that is only a space', function() {
    expect(recipeErrors([jsonField(pieces: [jsonSource('First'), jsonText(' '), jsonSource('Last')])]))->toBe([]);
});

it('rejects empty or overlong text, source keys and labels', function() {
    $long = str_repeat('x', 256);

    expect(recipeErrors([jsonField(pieces: [jsonText(''), jsonSource(''), jsonText($long)], label: $long)]))
        ->toEqualCanonicalizing(['fields.0.label', 'fields.0.pieces.0.text', 'fields.0.pieces.1.source_key', 'fields.0.pieces.2.text']);
});

it('rejects empty if-blank settings', function() {
    expect(recipeErrors([jsonField(steps: [['type' => 'if_blank_source', 'source_key' => ''], ['type' => 'if_blank_text', 'text' => '']])]))
        ->toEqualCanonicalizing(['fields.0.steps.0.source_key', 'fields.0.steps.1.text']);
});

it('rejects duplicate from-values within one map', function() {
    expect(recipeErrors([jsonField(steps: [jsonMap([['A', '1'], [' a ', '2']])])]))->toBe(['fields.0.steps.0.pairs']);
});

it('allows the same from-value in two different maps', function() {
    $field = jsonField(pieces: [jsonSource('Name', [jsonMap([['A', '1']])])], steps: [jsonMap([['A', '2']])]);

    expect(recipeErrors([$field]))->toBe([]);
});

it('allows a map with no pairs unless asked to require everything', function() {
    $fields = [jsonField(steps: [jsonMap([])])];

    expect(recipeErrors($fields, strict: false))->toBe([])
        ->and(recipeErrors($fields, strict: true))->toBe(['fields.0.steps.0.pairs']);
});

it('rejects a step type the caller does not allow', function() {
    $fields = [jsonField(pieces: [jsonSource('Start', [['type' => 'parse_date', 'date_format' => 'Y-m-d']])])];

    expect(recipeErrors($fields, allowed: [StepType::Trim, StepType::FormatDate]))->toBe(['fields.0.pieces.0.steps.0.type']);
});

it('rejects an unknown step type and an unknown date format', function() {
    expect(recipeErrors([jsonField(steps: [['type' => 'shout'], ['type' => 'format_date', 'date_format' => 'Y/m']])]))
        ->toEqualCanonicalizing(['fields.0.steps.0.type', 'fields.0.steps.1.date_format']);
});

it('rejects an unknown piece type', function() {
    expect(recipeErrors([jsonField(pieces: [['type' => 'formula', 'text' => '=1+1']])]))->toBe(['fields.0.pieces.0.type']);
});
