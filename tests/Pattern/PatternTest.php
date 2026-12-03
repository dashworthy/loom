<?php

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Contracts\Transform;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\DateFormat;
use Dashworthy\Loom\Enums\StepKind;
use Dashworthy\Loom\Enums\Unmatched;
use Dashworthy\Loom\Pattern\ColumnPattern;
use Dashworthy\Loom\Pattern\Pattern;
use Dashworthy\Loom\Pattern\SourcePiece;
use Dashworthy\Loom\Pattern\TextPiece;
use Dashworthy\Loom\Steps\Checks\RequireStep;
use Dashworthy\Loom\Steps\Conversions\FormatDateStep;
use Dashworthy\Loom\Steps\Conversions\MapStep;
use Dashworthy\Loom\Steps\Conversions\ParseDateStep;
use Dashworthy\Loom\Steps\Transforms\IfBlankSourceStep;
use Dashworthy\Loom\Steps\Transforms\IfBlankTextStep;
use Dashworthy\Loom\Steps\Transforms\LowerStep;
use Dashworthy\Loom\Steps\Transforms\TrimStep;
use Dashworthy\Loom\Steps\Transforms\UpperStep;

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
                ['type' => 'source', 'source_key' => 'First', 'transforms' => [['type' => 'trim'], ['type' => 'if_blank_source', 'source_key' => 'Given']], 'conversions' => [], 'checks' => []],
                ['type' => 'text', 'text' => ' '],
                ['type' => 'source', 'source_key' => 'Last', 'transforms' => [], 'conversions' => [], 'checks' => []],
            ],
            'transforms'              => [['type' => 'upper'], ['type' => 'lower'], ['type' => 'if_blank_text', 'text' => 'Unknown']],
            'conversions'             => [],
            'checks'                  => [['type' => 'require']],
            'drop_text_next_to_blank' => true,
        ],
        [
            'target_key'              => 'starts_on',
            'pieces'                  => [['type' => 'source', 'source_key' => 'Start', 'transforms' => [], 'conversions' => [], 'checks' => []]],
            'transforms'              => [],
            'conversions'             => [
                ['type' => 'parse_date', 'date_format' => 'm/d/Y'],
                ['type' => 'format_date', 'date_format' => 'Y-m-d'],
                ['type' => 'map', 'unmatched' => 'fail', 'pairs' => [['from' => 'Active', 'to' => 'A']]],
            ],
            'checks'                  => [],
            'drop_text_next_to_blank' => false,
        ],
    ]];
}

it('turns stored JSON into a pattern', function() {
    $pattern = Pattern::fromArray(everyStepJson());

    expect($pattern)->toEqual(new Pattern(fields: [
        new ColumnPattern(
            targetKey: 'name',
            pieces: [
                new SourcePiece(sourceKey: 'First', transforms: [new TrimStep, new IfBlankSourceStep(sourceKey: 'Given')]),
                new TextPiece(text: ' '),
                new SourcePiece(sourceKey: 'Last'),
            ],
            transforms: [new UpperStep, new LowerStep, new IfBlankTextStep(text: 'Unknown')],
            checks: [new RequireStep],
            dropTextNextToBlank: true,
            label: 'Full name',
        ),
        new ColumnPattern(
            targetKey: 'starts_on',
            pieces: [new SourcePiece(sourceKey: 'Start')],
            conversions: [
                new ParseDateStep(format: DateFormat::MonthDayYear),
                new FormatDateStep(format: DateFormat::YearMonthDay),
                new MapStep(pairs: ['Active' => 'A'], unmatched: Unmatched::Fail),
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
        'target_key'  => 'name',
        'pieces'      => [['type' => 'text', 'text' => 'x']],
        'conversions' => [['type' => 'shout']],
    ]]]);
})->throws(InvalidArgumentException::class, 'Unknown conversion type "shout"');

it('refuses an unknown date format with the same exception as other bad JSON', function() {
    Pattern::fromArray(json: ['fields' => [[
        'target_key'  => 'starts_on',
        'pieces'      => [['type' => 'source', 'source_key' => 'Start']],
        'conversions' => [['type' => 'parse_date', 'date_format' => 'Y/m']],
    ]]]);
})->throws(InvalidArgumentException::class, 'Unknown date format "Y/m"');

it('refuses an unknown unmatched behaviour with the same exception as other bad JSON', function() {
    Pattern::fromArray(json: ['fields' => [[
        'target_key'  => 'status',
        'pieces'      => [['type' => 'source', 'source_key' => 'Status']],
        'conversions' => [['type' => 'map', 'unmatched' => 'shrug', 'pairs' => []]],
    ]]]);
})->throws(InvalidArgumentException::class, 'Unknown unmatched behaviour "shrug"');

it('knows the steps listed in config', function() {
    config()->set('loom.transforms', [TrimStep::class]);
    config()->set('loom.conversions', [MapStep::class]);

    expect(Pattern::stepTypes(StepKind::Transform))->toBe(['trim'])
        ->and(Pattern::stepClass(StepKind::Conversion, 'map'))->toBe(MapStep::class);
});

it('accepts the same step listed twice', function() {
    config()->set('loom.transforms', [TrimStep::class, TrimStep::class]);

    expect(Pattern::stepTypes(StepKind::Transform))->toBe(['trim']);
});

it('refuses a step type that is not in config', function() {
    config()->set('loom.conversions', []);

    Pattern::stepClass(StepKind::Conversion, 'map');
})->throws(InvalidArgumentException::class, 'Unknown conversion type "map"');

it('refuses a config entry that is not a step', function() {
    config()->set('loom.transforms', [stdClass::class]);

    Pattern::stepTypes(StepKind::Transform);
})->throws(InvalidArgumentException::class, 'stdClass in config(\'loom.transforms\') is not a Dashworthy\Loom\Contracts\Transform');

it('refuses two steps in config that claim the same type', function() {
    $impostor = new class implements Transform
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

        public function transform(Value $value, Row $row): Value
        {
            return $value;
        }
    };

    config()->set('loom.transforms', [LowerStep::class, $impostor::class]);

    Pattern::stepTypes(StepKind::Transform);
})->throws(InvalidArgumentException::class, 'Step type "lower" is claimed by both');

it('refuses a step listed under a kind it is not', function() {
    $plain = new class implements Step
    {
        public static function type(): string
        {
            return 'plain';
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
    };

    config()->set('loom.checks', [$plain::class]);

    Pattern::stepTypes(StepKind::Check);
})->throws(InvalidArgumentException::class, 'in config(\'loom.checks\') is not a Dashworthy\Loom\Contracts\Check');
