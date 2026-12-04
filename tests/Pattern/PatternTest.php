<?php

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\DateFormat;
use Dashworthy\Loom\Pattern\ColumnPattern;
use Dashworthy\Loom\Pattern\Pattern;
use Dashworthy\Loom\Pattern\SourcePiece;
use Dashworthy\Loom\Pattern\TextPiece;
use Dashworthy\Loom\Steps\FormatDateStep;
use Dashworthy\Loom\Steps\IfBlankSourceStep;
use Dashworthy\Loom\Steps\IfBlankTextStep;
use Dashworthy\Loom\Steps\LowerStep;
use Dashworthy\Loom\Steps\MapStep;
use Dashworthy\Loom\Steps\OneOfStep;
use Dashworthy\Loom\Steps\ParseDateStep;
use Dashworthy\Loom\Steps\RequireStep;
use Dashworthy\Loom\Steps\TrimStep;
use Dashworthy\Loom\Steps\UpperStep;

it('keeps its columns in output order', function() {
    $name    = new ColumnPattern(targetKey: 'name', pieces: [new TextPiece(text: 'Ada')]);
    $country = new ColumnPattern(targetKey: 'country', pieces: [new TextPiece(text: 'US')]);

    expect(new Pattern(fields: [$name, $country])->fields)->toBe([$name, $country]);
});

function everyStepJson(): array
{
    return ['fields' => [
        [
            'target_key'              => 'name',
            'label'                   => 'Full name',
            'pieces'                  => [
                ['type' => 'source', 'source_key' => 'First', 'flow' => [['step' => 'trim'], ['step' => 'if_blank_source', 'source_key' => 'Given']]],
                ['type' => 'text', 'text' => ' '],
                ['type' => 'source', 'source_key' => 'Last', 'flow' => []],
            ],
            'flow'                    => [['step' => 'upper'], ['step' => 'require'], ['step' => 'lower'], ['step' => 'if_blank_text', 'text' => 'Unknown']],
            'drop_text_next_to_blank' => true,
        ],
        [
            'target_key'              => 'starts_on',
            'pieces'                  => [['type' => 'source', 'source_key' => 'Start', 'flow' => []]],
            'flow'                    => [
                ['step' => 'map', 'pairs' => [['from' => 'today', 'to' => '01/02/2024']]],
                ['step' => 'parse_date', 'date_formats' => ['m/d/Y']],
                ['step' => 'format_date', 'date_format' => 'Y-m-d', 'date_formats' => null],
                ['step' => 'one_of', 'values' => ['2024-01-02'], 'ignore_case' => false],
            ],
            'drop_text_next_to_blank' => false,
        ],
    ]];
}

it('turns stored JSON into a pattern, keeping each flow in the order written', function() {
    $pattern = Pattern::fromArray(everyStepJson());

    expect($pattern)->toEqual(new Pattern(fields: [
        new ColumnPattern(
            targetKey: 'name',
            pieces: [
                new SourcePiece(sourceKey: 'First', flow: [new TrimStep, new IfBlankSourceStep(sourceKey: 'Given')]),
                new TextPiece(text: ' '),
                new SourcePiece(sourceKey: 'Last'),
            ],
            flow: [new UpperStep, new RequireStep, new LowerStep, new IfBlankTextStep(text: 'Unknown')],
            dropTextNextToBlank: true,
            label: 'Full name',
        ),
        new ColumnPattern(
            targetKey: 'starts_on',
            pieces: [new SourcePiece(sourceKey: 'Start')],
            flow: [
                new MapStep(pairs: ['today' => '01/02/2024']),
                new ParseDateStep(formats: [DateFormat::MonthDayYear]),
                new FormatDateStep(format: DateFormat::YearMonthDay),
                new OneOfStep(values: ['2024-01-02']),
            ],
        ),
    ]));
});

it('turns a pattern back into the same JSON', function() {
    $json    = everyStepJson();
    unset($json['fields'][1]['label']);

    $expected                       = everyStepJson();
    $expected['fields'][1]['label'] = null;

    expect(Pattern::fromArray($json)->toArray())->toEqual($expected);
});

it('refuses an unknown step type', function() {
    Pattern::fromArray(['fields' => [[
        'target_key' => 'name',
        'pieces'     => [['type' => 'text', 'text' => 'x']],
        'flow'       => [['step' => 'shout']],
    ]]]);
})->throws(InvalidArgumentException::class, 'Unknown step type "shout"');

it('refuses a flow entry that names no step', function() {
    Pattern::fromArray(['fields' => [[
        'target_key' => 'name',
        'pieces'     => [['type' => 'text', 'text' => 'x']],
        'flow'       => [['type' => 'trim']],
    ]]]);
})->throws(InvalidArgumentException::class, 'Unknown step type "null"');

it('refuses an unknown date format with the same exception as other bad JSON', function() {
    Pattern::fromArray(json: ['fields' => [[
        'target_key' => 'starts_on',
        'pieces'     => [['type' => 'source', 'source_key' => 'Start']],
        'flow'       => [['step' => 'parse_date', 'date_formats' => ['Y/m']]],
    ]]]);
})->throws(InvalidArgumentException::class, 'Unknown date format "Y/m"');

it('knows the steps listed in config', function() {
    config()->set('loom.steps', [TrimStep::class, MapStep::class]);

    expect(Pattern::stepTypes())->toBe(['trim', 'map'])
        ->and(Pattern::stepClass('map'))->toBe(MapStep::class);
});

it('accepts the same step listed twice', function() {
    config()->set('loom.steps', [TrimStep::class, TrimStep::class]);

    expect(Pattern::stepTypes())->toBe(['trim']);
});

it('refuses a step type that is not in config', function() {
    config()->set('loom.steps', []);

    Pattern::stepClass('map');
})->throws(InvalidArgumentException::class, 'Unknown step type "map"');

it('refuses a config entry that is not a step', function() {
    config()->set('loom.steps', [stdClass::class]);

    Pattern::stepTypes();
})->throws(InvalidArgumentException::class, 'stdClass in config(\'loom.steps\') is not a Dashworthy\Loom\Contracts\Step');

it('refuses two steps in config that claim the same type', function() {
    $impostor = new class implements Step
    {
        public static function type(): string
        {
            return 'lower';
        }

        public static function rules(): array
        {
            return [];
        }

        public static function fromSettings(array $settings): static
        {
            return new self;
        }

        public function settings(): array
        {
            return [];
        }

        public function apply(Value $value, Row $row): Value
        {
            return $value;
        }
    };

    config()->set('loom.steps', [LowerStep::class, $impostor::class]);

    Pattern::stepTypes();
})->throws(InvalidArgumentException::class, 'Step type "lower" is claimed by both');
