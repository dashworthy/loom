<?php

use Dashworthy\Loom\Enums\DateFormat;
use Dashworthy\Loom\Enums\Unmatched;
use Dashworthy\Loom\Pattern\ColumnPattern;
use Dashworthy\Loom\Pattern\Pattern;
use Dashworthy\Loom\Pattern\PatternJsonAdapter;
use Dashworthy\Loom\Pattern\SourcePiece;
use Dashworthy\Loom\Pattern\TextPiece;
use Dashworthy\Loom\Steps\FormatDateStep;
use Dashworthy\Loom\Steps\IfBlankSourceStep;
use Dashworthy\Loom\Steps\IfBlankTextStep;
use Dashworthy\Loom\Steps\LowerStep;
use Dashworthy\Loom\Steps\MapStep;
use Dashworthy\Loom\Steps\ParseDateStep;
use Dashworthy\Loom\Steps\TrimStep;
use Dashworthy\Loom\Steps\UpperStep;

function everyStepJson(): array
{
    return ['fields' => [
        [
            'target_key'              => 'name',
            'label'                   => 'Full name',
            'pieces'                  => [
                ['type' => 'source', 'source_key' => 'First', 'steps' => [['type' => 'trim'], ['type' => 'if_blank_source', 'source_key' => 'Given']]],
                ['type' => 'text', 'text' => ' '],
                ['type' => 'source', 'source_key' => 'Last', 'steps' => []],
            ],
            'steps'                   => [['type' => 'upper'], ['type' => 'lower'], ['type' => 'if_blank_text', 'text' => 'Unknown']],
            'drop_text_next_to_blank' => true,
        ],
        [
            'target_key'              => 'starts_on',
            'pieces'                  => [['type' => 'source', 'source_key' => 'Start', 'steps' => []]],
            'steps'                   => [
                ['type' => 'parse_date', 'date_format' => 'm/d/Y'],
                ['type' => 'format_date', 'date_format' => 'Y-m-d'],
                ['type' => 'map', 'unmatched' => 'fail', 'pairs' => [['from' => 'Active', 'to' => 'A']]],
            ],
            'drop_text_next_to_blank' => false,
        ],
    ]];
}

it('turns stored JSON into a pattern', function() {
    $pattern = app(PatternJsonAdapter::class)->toPattern(everyStepJson());

    expect($pattern)->toEqual(new Pattern(fields: [
        new ColumnPattern(
            targetKey: 'name',
            pieces: [
                new SourcePiece(sourceKey: 'First', steps: [new TrimStep, new IfBlankSourceStep(sourceKey: 'Given')]),
                new TextPiece(text: ' '),
                new SourcePiece(sourceKey: 'Last'),
            ],
            steps: [new UpperStep, new LowerStep, new IfBlankTextStep(text: 'Unknown')],
            dropTextNextToBlank: true,
            label: 'Full name',
        ),
        new ColumnPattern(
            targetKey: 'starts_on',
            pieces: [new SourcePiece(sourceKey: 'Start')],
            steps: [
                new ParseDateStep(format: DateFormat::MonthDayYear),
                new FormatDateStep(format: DateFormat::YearMonthDay),
                new MapStep(pairs: ['Active' => 'A'], unmatched: Unmatched::Fail),
            ],
        ),
    ]));
});

it('turns a pattern back into the same JSON', function() {
    $adapter = app(PatternJsonAdapter::class);
    $json    = everyStepJson();
    unset($json['fields'][1]['label']);

    $expected                       = everyStepJson();
    $expected['fields'][1]['label'] = null;

    expect($adapter->toJson($adapter->toPattern($json)))->toEqual($expected);
});

it('refuses an unknown step type', function() {
    app(PatternJsonAdapter::class)->toPattern(['fields' => [[
        'target_key' => 'name',
        'pieces'     => [['type' => 'text', 'text' => 'x']],
        'steps'      => [['type' => 'shout']],
    ]]]);
})->throws(InvalidArgumentException::class, 'Unknown step type "shout"');

it('refuses an unknown date format with the same exception as other bad JSON', function() {
    app(PatternJsonAdapter::class)->toPattern(json: ['fields' => [[
        'target_key' => 'starts_on',
        'pieces'     => [['type' => 'source', 'source_key' => 'Start', 'steps' => []]],
        'steps'      => [['type' => 'parse_date', 'date_format' => 'Y/m']],
    ]]]);
})->throws(InvalidArgumentException::class, 'Unknown date format "Y/m"');

it('refuses an unknown unmatched behaviour with the same exception as other bad JSON', function() {
    app(PatternJsonAdapter::class)->toPattern(json: ['fields' => [[
        'target_key' => 'status',
        'pieces'     => [['type' => 'source', 'source_key' => 'Status', 'steps' => []]],
        'steps'      => [['type' => 'map', 'unmatched' => 'shrug', 'pairs' => []]],
    ]]]);
})->throws(InvalidArgumentException::class, 'Unknown unmatched behaviour "shrug"');
