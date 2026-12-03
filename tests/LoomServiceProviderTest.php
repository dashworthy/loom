<?php

use Dashworthy\Loom\Pattern\PatternJsonAdapter;
use Dashworthy\Loom\Validation\PatternRules;
use Illuminate\Support\Facades\Validator;

function piecesErrors(int $pieces): array
{
    $data = ['fields' => [['target_key' => 'name', 'pieces' => array_fill(0, $pieces, ['type' => 'text', 'text' => 'x']), 'steps' => []]]];

    return array_keys(Validator::make($data, app(PatternRules::class)->rules($data))->errors()->messages());
}

it('enforces the configured limits', function() {
    config()->set('loom.limits.max_pieces', 2);

    expect(piecesErrors(3))->toBe(['fields.0.pieces']);
});

it('falls back to the default limits when nothing is configured', function() {
    config()->set('loom', []);

    expect(piecesErrors(10))->toBe([]);
});

it('ships the default limits in its config file', function() {
    expect(config('loom.limits'))->toBe([
        'max_fields'      => 200,
        'max_pieces'      => 10,
        'max_piece_steps' => 4,
        'max_field_steps' => 6,
        'max_map_pairs'   => 200,
        'max_text_length' => 255,
    ]);
});

it('ships the built-in steps in its config', function() {
    expect(app(PatternJsonAdapter::class)->stepTypes())->toBe(['if_blank_source', 'if_blank_text', 'trim', 'upper', 'lower', 'parse_date', 'format_date', 'map']);
});
