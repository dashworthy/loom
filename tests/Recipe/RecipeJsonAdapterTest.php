<?php

use Dashworthy\ColumnMapping\Recipe\FieldRecipe;
use Dashworthy\ColumnMapping\Recipe\Recipe;
use Dashworthy\ColumnMapping\Recipe\RecipeJsonAdapter;
use Dashworthy\ColumnMapping\Recipe\SourcePiece;
use Dashworthy\ColumnMapping\Recipe\TextPiece;
use Dashworthy\ColumnMapping\Steps\DateFormat;
use Dashworthy\ColumnMapping\Steps\FormatDateStep;
use Dashworthy\ColumnMapping\Steps\IfBlankSourceStep;
use Dashworthy\ColumnMapping\Steps\IfBlankTextStep;
use Dashworthy\ColumnMapping\Steps\LowerStep;
use Dashworthy\ColumnMapping\Steps\MapPair;
use Dashworthy\ColumnMapping\Steps\MapStep;
use Dashworthy\ColumnMapping\Steps\ParseDateStep;
use Dashworthy\ColumnMapping\Steps\TrimStep;
use Dashworthy\ColumnMapping\Steps\Unmatched;
use Dashworthy\ColumnMapping\Steps\UpperStep;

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

it('turns stored JSON into a recipe', function() {
    $recipe = new RecipeJsonAdapter()->toRecipe(everyStepJson());

    expect($recipe)->toEqual(new Recipe(fields: [
        new FieldRecipe(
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
        new FieldRecipe(
            targetKey: 'starts_on',
            pieces: [new SourcePiece(sourceKey: 'Start')],
            steps: [
                new ParseDateStep(format: DateFormat::MonthDayYear),
                new FormatDateStep(format: DateFormat::YearMonthDay),
                new MapStep(pairs: [new MapPair(from: 'Active', to: 'A')], unmatched: Unmatched::Fail),
            ],
        ),
    ]));
});

it('turns a recipe back into the same JSON', function() {
    $adapter = new RecipeJsonAdapter;
    $json    = everyStepJson();
    unset($json['fields'][1]['label']);

    $expected                       = everyStepJson();
    $expected['fields'][1]['label'] = null;

    expect($adapter->toJson($adapter->toRecipe($json)))->toEqual($expected);
});

it('refuses an unknown step type', function() {
    new RecipeJsonAdapter()->toRecipe(['fields' => [[
        'target_key' => 'name',
        'pieces'     => [['type' => 'text', 'text' => 'x']],
        'steps'      => [['type' => 'shout']],
    ]]]);
})->throws(InvalidArgumentException::class, 'Unknown step type "shout"');
