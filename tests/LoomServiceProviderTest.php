<?php

use Dashworthy\Loom\Pattern\Pattern;
use Dashworthy\Loom\Validation\PatternRules;
use Illuminate\Support\Facades\Validator;

function piecesErrors(int $pieces): array
{
    $data = ['fields' => [['target_key' => 'name', 'pieces' => array_fill(0, $pieces, ['type' => 'text', 'text' => 'x'])]]];

    return array_keys(Validator::make($data, PatternRules::for($data)->toArray())->errors()->messages());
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
        'max_piece_steps' => 8,
        'max_field_steps' => 12,
        'max_map_pairs'   => 200,
        'max_text_length' => 255,
    ]);
});

it('ships the built-in steps in its config', function() {
    expect(Pattern::stepTypes())->toBe([
        'if_blank_source', 'if_blank_text', 'blank_if', 'trim', 'collapse_spaces', 'strip_control', 'upper', 'lower',
        'title_case', 'sentence_case', 'replace', 'keep', 'split_take', 'truncate', 'pad', 'map', 'parse_number', 'format_number',
        'multiply', 'round', 'format_currency', 'parse_boolean', 'if_bool', 'parse_date', 'format_date', 'add_days',
        'timezone', 'parse_datetime', 'format_datetime', 'parse_time', 'format_time', 'require', 'require_if', 'matches', 'between',
        'date_between', 'one_of', 'not_in',
    ]);
});
