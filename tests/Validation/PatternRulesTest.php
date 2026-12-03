<?php

use Dashworthy\Loom\Validation\PatternRules;
use Illuminate\Support\Facades\Validator;

function patternErrors(array $fields): array
{
    $data = ['fields' => $fields];

    return array_keys(Validator::make($data, PatternRules::for($data)->toArray())->errors()->messages());
}

function jsonField(string $key = 'name', ?array $pieces = null, array $transforms = [], array $conversions = [], array $checks = [], ?string $label = null): array
{
    return array_filter([
        'target_key'              => $key,
        'label'                   => $label,
        'pieces'                  => $pieces ?? [jsonSource('Name')],
        'transforms'              => $transforms,
        'conversions'             => $conversions,
        'checks'                  => $checks,
        'drop_text_next_to_blank' => false,
    ], fn(mixed $value) => $value !== null);
}

function jsonSource(string $key, array $transforms = [], array $conversions = []): array
{
    return ['type' => 'source', 'source_key' => $key, 'transforms' => $transforms, 'conversions' => $conversions];
}

function jsonText(string $text): array
{
    return ['type' => 'text', 'text' => $text];
}

function jsonMap(array $pairs, string $unmatched = 'keep'): array
{
    return ['type' => 'map', 'unmatched' => $unmatched, 'pairs' => array_map(fn(array $pair) => ['from' => $pair[0], 'to' => $pair[1]], $pairs)];
}

it('accepts a valid pattern', function() {
    expect(patternErrors([jsonField(transforms: [['type' => 'trim']], conversions: [['type' => 'parse_date', 'date_format' => 'm/d/Y']], checks: [['type' => 'require']])]))->toBe([]);
});

it('rejects a target key used twice', function() {
    expect(patternErrors([jsonField(), jsonField()]))->toEqualCanonicalizing(['fields.0.target_key', 'fields.1.target_key']);
});

it('leaves which target keys exist to the consumer', function() {
    expect(patternErrors([jsonField('anything_at_all')]))->toBe([]);
});

it('rejects a column with no pieces', function() {
    expect(patternErrors([jsonField(pieces: [])]))->toBe(['fields.0.pieces']);
});

it('rejects too many pieces under the default limits', function() {
    expect(patternErrors([jsonField(pieces: array_fill(0, 11, jsonText('x')))]))->toBe(['fields.0.pieces']);
});

it('rejects too many steps on a piece', function() {
    expect(patternErrors([jsonField(pieces: [jsonSource('Name', array_fill(0, 5, ['type' => 'trim']))])]))->toBe(['fields.0.pieces.0.transforms']);
});

it('honours configured limits', function(string $limit, int $value, array $fields, string $path) {
    config()->set("loom.limits.{$limit}", $value);

    expect(patternErrors($fields))->toBe([$path]);
})->with([
    'fields'      => ['max_fields', 1, [jsonField(), jsonField('notes')], 'fields'],
    'field steps' => ['max_field_steps', 2, [jsonField(transforms: array_fill(0, 3, ['type' => 'trim']))], 'fields.0.transforms'],
    'map pairs'   => ['max_map_pairs', 1, [jsonField(conversions: [jsonMap([['a', '1'], ['b', '2']])])], 'fields.0.conversions.0.pairs'],
    'text length' => ['max_text_length', 3, [jsonField(pieces: [jsonText('long')])], 'fields.0.pieces.0.text'],
]);

it('allows text that is only a space', function() {
    expect(patternErrors([jsonField(pieces: [jsonSource('First'), jsonText(' '), jsonSource('Last')])]))->toBe([]);
});

it('rejects empty or overlong text, source keys and labels', function() {
    $long = str_repeat('x', 256);

    expect(patternErrors([jsonField(pieces: [jsonText(''), jsonSource(''), jsonText($long)], label: $long)]))
        ->toEqualCanonicalizing(['fields.0.label', 'fields.0.pieces.0.text', 'fields.0.pieces.1.source_key', 'fields.0.pieces.2.text']);
});

it('checks each step against its own rules', function() {
    expect(patternErrors([jsonField(transforms: [['type' => 'if_blank_source', 'source_key' => ''], ['type' => 'if_blank_text', 'text' => '']])]))
        ->toEqualCanonicalizing(['fields.0.transforms.0.source_key', 'fields.0.transforms.1.text']);
});

it('checks the steps on a source piece too', function() {
    expect(patternErrors([jsonField(pieces: [jsonSource('Start', conversions: [['type' => 'parse_date', 'date_format' => 'Y/m']])])]))
        ->toBe(['fields.0.pieces.0.conversions.0.date_format']);
});

it('rejects duplicate from-values within one map', function() {
    expect(patternErrors([jsonField(conversions: [jsonMap([['A', '1'], [' a ', '2']])])]))->toBe(['fields.0.conversions.0.pairs']);
});

it('allows the same from-value in two different maps', function() {
    $field = jsonField(pieces: [jsonSource('Name', conversions: [jsonMap([['A', '1']])])], conversions: [jsonMap([['A', '2']])]);

    expect(patternErrors([$field]))->toBe([]);
});

it('allows a map with no pairs', function() {
    expect(patternErrors([jsonField(conversions: [jsonMap([])])]))->toBe([]);
});

it('rejects a step type nobody registered, and an unknown date format', function() {
    expect(patternErrors([jsonField(conversions: [['type' => 'shout'], ['type' => 'format_date', 'date_format' => 'Y/m']])]))
        ->toEqualCanonicalizing(['fields.0.conversions.0.type', 'fields.0.conversions.1.date_format']);
});

it('rejects an unknown piece type', function() {
    expect(patternErrors([jsonField(pieces: [['type' => 'formula', 'text' => '=1+1']])]))->toBe(['fields.0.pieces.0.type']);
});

function requestErrors(array $request, Closure $build): array
{
    return Validator::make($request, $build(PatternRules::for($request['pattern'] ?? null))->toArray())->errors()->messages();
}

it('validates a pattern nested under a request key', function() {
    $request = ['pattern' => ['fields' => [jsonField(pieces: [jsonText('')])]]];

    expect(array_keys(requestErrors($request, fn(PatternRules $rules) => $rules->at('pattern'))))->toBe(['pattern.fields.0.pieces.0.text']);
});

it('requires the nested pattern to be there', function() {
    expect(array_keys(requestErrors([], fn(PatternRules $rules) => $rules->at('pattern'))))->toContain('pattern');
});

it('rejects a target key the app does not allow', function() {
    $request = ['pattern' => ['fields' => [jsonField('name'), jsonField('phone')]]];

    expect(requestErrors($request, fn(PatternRules $rules) => $rules->at('pattern')->targets(['name', 'email'])))
        ->toBe(['pattern.fields.1.target_key' => ['"phone" isn\'t a column you can map to']]);
});

it('names every required column that is not mapped', function() {
    $request = ['pattern' => ['fields' => [jsonField('notes')]]];

    expect(requestErrors($request, fn(PatternRules $rules) => $rules->at('pattern')->require(['name', 'email'])))
        ->toBe(['pattern.fields' => ['"name" must be mapped', '"email" must be mapped']]);
});

it('limits the step types for one form', function() {
    $request = ['pattern' => ['fields' => [jsonField(transforms: [['type' => 'trim']], conversions: [['type' => 'parse_date', 'date_format' => 'm/d/Y']])]]];

    expect(array_keys(requestErrors($request, fn(PatternRules $rules) => $rules->at('pattern')->steps(['trim', 'map']))))
        ->toBe(['pattern.fields.0.conversions.0.type']);
});

it('refuses to limit to a step type that is not in config', function() {
    PatternRules::for([])->steps(['shout']);
})->throws(InvalidArgumentException::class, 'Unknown step type "shout"');

it('accepts a valid nested pattern with every option set', function() {
    $request = ['pattern' => ['fields' => [jsonField('name', pieces: [jsonSource('First'), jsonText(' '), jsonSource('Last')]), jsonField('email')]]];

    expect(requestErrors($request, fn(PatternRules $rules) => $rules->at('pattern')->targets(['name', 'email'])->require(['name'])->steps(['trim'])))
        ->toBe([]);
});

it('rejects a step listed under the wrong kind', function() {
    expect(patternErrors([jsonField(transforms: [['type' => 'parse_number']], checks: [['type' => 'trim']])]))
        ->toEqualCanonicalizing(['fields.0.transforms.0.type', 'fields.0.checks.0.type']);
});
