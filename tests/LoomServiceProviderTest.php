<?php

use Dashworthy\Loom\Enums\StepKind;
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
        'max_piece_steps' => 4,
        'max_field_steps' => 6,
        'max_map_pairs'   => 200,
        'max_text_length' => 255,
    ]);
});

it('ships the built-in steps in its config, by kind', function() {
    expect(Pattern::stepTypes(StepKind::Transform))->toBe(['if_blank_source', 'if_blank_text', 'trim', 'collapse_spaces', 'upper', 'lower', 'title_case', 'replace', 'keep_digits', 'split_take', 'truncate', 'pad'])
        ->and(Pattern::stepTypes(StepKind::Conversion))->toBe(['map', 'parse_number', 'format_number', 'parse_boolean', 'format_boolean', 'parse_date', 'format_date', 'parse_datetime', 'parse_time'])
        ->and(Pattern::stepTypes(StepKind::Check))->toBe(['require', 'matches']);
});
