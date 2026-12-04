<?php

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Pattern\Pattern;
use Dashworthy\Loom\Validation\PatternRules;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

function patternErrors(array $fields): array
{
    $data = ['fields' => $fields];

    return array_keys(Validator::make($data, PatternRules::for($data)->toArray())->errors()->messages());
}

function jsonField(string $key = 'name', ?array $pieces = null, array $flow = [], ?string $label = null): array
{
    return array_filter([
        'target_key'              => $key,
        'label'                   => $label,
        'pieces'                  => $pieces ?? [jsonSource('Name')],
        'flow'                    => $flow,
        'drop_text_next_to_blank' => false,
    ], fn(mixed $value) => $value !== null);
}

function jsonSource(string $key, array $flow = []): array
{
    return ['type' => 'source', 'source_key' => $key, 'flow' => $flow];
}

function jsonText(string $text): array
{
    return ['type' => 'text', 'text' => $text];
}

function jsonMap(array $pairs): array
{
    return ['step' => 'map', 'pairs' => array_map(fn(array $pair) => ['from' => $pair[0], 'to' => $pair[1]], $pairs)];
}

it('accepts a valid pattern', function() {
    expect(patternErrors([jsonField(flow: [['step' => 'trim'], ['step' => 'parse_date', 'date_formats' => ['m/d/Y']], ['step' => 'require']])]))->toBe([]);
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
    expect(patternErrors([jsonField(pieces: [jsonSource('Name', array_fill(0, 9, ['step' => 'trim']))])]))->toBe(['fields.0.pieces.0.flow']);
});

it('honours configured limits', function(string $limit, int $value, array $fields, string $path) {
    config()->set("loom.limits.{$limit}", $value);

    expect(patternErrors($fields))->toBe([$path]);
})->with([
    'fields'      => ['max_fields', 1, [jsonField(), jsonField('notes')], 'fields'],
    'field steps' => ['max_field_steps', 2, [jsonField(flow: array_fill(0, 3, ['step' => 'trim']))], 'fields.0.flow'],
    'map pairs'   => ['max_map_pairs', 1, [jsonField(flow: [jsonMap([['a', '1'], ['b', '2']])])], 'fields.0.flow.0.pairs'],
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
    expect(patternErrors([jsonField(flow: [['step' => 'if_blank_source', 'source_key' => ''], ['step' => 'if_blank_text', 'text' => '']])]))
        ->toEqualCanonicalizing(['fields.0.flow.0.source_key', 'fields.0.flow.1.text']);
});

it('checks the steps on a source piece too', function() {
    expect(patternErrors([jsonField(pieces: [jsonSource('Start', flow: [['step' => 'parse_date', 'date_formats' => ['Y/m']]])])]))
        ->toBe(['fields.0.pieces.0.flow.0.date_formats.0']);
});

it('rejects duplicate from-values within one map', function() {
    expect(patternErrors([jsonField(flow: [jsonMap([['A', '1'], [' a ', '2']])])]))->toBe(['fields.0.flow.0.pairs']);
});

it('allows the same from-value in two different maps', function() {
    $field = jsonField(pieces: [jsonSource('Name', flow: [jsonMap([['A', '1']])])], flow: [jsonMap([['A', '2']])]);

    expect(patternErrors([$field]))->toBe([]);
});

it('allows a map with no pairs', function() {
    expect(patternErrors([jsonField(flow: [jsonMap([])])]))->toBe([]);
});

it('rejects a step type nobody registered, and an unknown date format', function() {
    expect(patternErrors([jsonField(flow: [['step' => 'shout'], ['step' => 'format_date', 'date_format' => 'Y/m']])]))
        ->toEqualCanonicalizing(['fields.0.flow.0.step', 'fields.0.flow.1.date_format']);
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
    $request = ['pattern' => ['fields' => [jsonField(flow: [['step' => 'trim'], ['step' => 'parse_date', 'date_formats' => ['m/d/Y']]])]]];

    expect(array_keys(requestErrors($request, fn(PatternRules $rules) => $rules->at('pattern')->steps(['trim', 'map']))))
        ->toBe(['pattern.fields.0.flow.1.step']);
});

it('refuses to limit to a step type that is not in config', function() {
    PatternRules::for([])->steps(['shout']);
})->throws(InvalidArgumentException::class, 'Unknown step type "shout"');

it('accepts a valid nested pattern with every option set', function() {
    $request = ['pattern' => ['fields' => [jsonField('name', pieces: [jsonSource('First'), jsonText(' '), jsonSource('Last')]), jsonField('email')]]];

    expect(requestErrors($request, fn(PatternRules $rules) => $rules->at('pattern')->targets(['name', 'email'])->require(['name'])->steps(['trim'])))
        ->toBe([]);
});

it('accepts steps in any order', function() {
    expect(patternErrors([jsonField(flow: [['step' => 'require'], jsonMap([['y', 'Yes']]), ['step' => 'trim'], ['step' => 'one_of', 'values' => ['Yes']]])]))->toBe([]);
});

it('rejects a flow entry that names no step', function() {
    expect(patternErrors([jsonField(flow: [['type' => 'trim']])]))->toBe(['fields.0.flow.0.step']);
});

it('points the rules a step writes about its other settings at the same step', function() {
    expect(patternErrors([jsonField(flow: [['step' => 'between', 'min' => 1], ['step' => 'between']])]))
        ->toEqualCanonicalizing(['fields.0.flow.1.min', 'fields.0.flow.1.max'])
        ->and(patternErrors([jsonField(flow: [['step' => 'add_days', 'days' => 1, 'source_key' => 'Terms']])]))
        ->toBe(['fields.0.flow.0.days']);
});

it('passes rules a step writes as one string through as they are', function() {
    $step = new readonly class implements Step
    {
        public static function type(): string
        {
            return 'piped';
        }

        public static function rules(): array
        {
            return ['times' => 'required|integer|min:1'];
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

    config()->push('loom.steps', $step::class);

    expect(patternErrors([jsonField(flow: [['step' => 'piped', 'times' => 0]])]))->toBe(['fields.0.flow.0.times'])
        ->and(patternErrors([jsonField(flow: [['step' => 'piped', 'times' => 2]])]))->toBe([]);
});

/**
 * Registers a step called "custom" whose settings have these rules.
 *
 * @param array<string, mixed> $rules
 */
function customStepWithRules(array $rules): void
{
    $step = new class implements Step
    {
        /**
         * @var array<string, mixed>
         */
        public static array $rules = [];

        public static function type(): string
        {
            return 'custom';
        }

        public static function rules(): array
        {
            return self::$rules;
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

    $step::$rules = $rules;
    config()->push('loom.steps', $step::class);
}

it('points sibling rules at the same step however the step writes them', function(array $rules, array $settings, array $errors) {
    customStepWithRules($rules);

    expect(patternErrors([jsonField(flow: [['step' => 'custom', ...$settings]])]))->toBe($errors);
})->with([
    'one pipe-delimited string' => [['min' => 'nullable|numeric|required_without:max', 'max' => 'nullable|numeric|required_without:min'], ['max' => 5], []],
    'a pipe string, failing'    => [['min' => 'nullable|numeric|required_without:max', 'max' => 'nullable|numeric|required_without:min'], [], ['fields.0.flow.0.min', 'fields.0.flow.0.max']],
    'a Rule object'             => [['days' => ['nullable', Rule::prohibits('source_key')], 'source_key' => ['nullable']], ['days' => 1, 'source_key' => 'Terms'], ['fields.0.flow.0.days']],
    'a Rule object, passing'    => [['days' => ['nullable', Rule::prohibits('source_key')], 'source_key' => ['nullable']], ['days' => 1], []],
    'a studly name'             => [['min' => ['nullable', 'RequiredWithout:max'], 'max' => ['nullable']], [], ['fields.0.flow.0.min']],
    'a studly name, passing'    => [['min' => ['nullable', 'RequiredWithout:max'], 'max' => ['nullable']], ['max' => 1], []],
    'one rule object alone'     => [['kind' => Rule::in(['a'])], ['kind' => 'b'], ['fields.0.flow.0.kind']],
]);

it('builds every step it accepts', function(array $step) {
    $fields = [jsonField(flow: [$step])];

    expect(patternErrors($fields))->toBe([])
        ->and(Pattern::fromArray(['fields' => $fields]))->toBeInstanceOf(Pattern::class);
})->with([
    'a whole float'                   => [['step' => 'add_days', 'days' => 30.0]],
    'a whole float for decimals'      => [['step' => 'multiply', 'factor' => 2, 'decimals' => 2.0]],
    'an empty source_key beside days' => [['step' => 'add_days', 'days' => 5, 'source_key' => '']],
    'an empty min'                    => [['step' => 'between', 'min' => '', 'max' => 5]],
    'empty date_formats'              => [['step' => 'format_date', 'date_format' => 'm/d/Y', 'date_formats' => '']],
    'empty require_if values'         => [['step' => 'require_if', 'source_key' => 'Type', 'values' => '']],
    'an empty increment'              => [['step' => 'round', 'increment' => '']],
    'an empty mode'                   => [['step' => 'round', 'mode' => '']],
    'empty decimals'                  => [['step' => 'multiply', 'factor' => 2, 'decimals' => '']],
    'an empty precision'              => [['step' => 'format_currency', 'currency' => 'USD', 'precision' => '']],
    'an empty locale'                 => [['step' => 'format_currency', 'currency' => 'USD', 'locale' => '']],
    'an empty kind and min'           => [['step' => 'matches', 'kind' => '', 'min' => '', 'max' => 5]],
    'an empty pad character'          => [['step' => 'pad', 'length' => 5, 'with' => '']],
    'an empty bound'                  => [['step' => 'date_between', 'not_before' => '', 'not_after' => 'today']],
    'a blank bound'                   => [['step' => 'date_between', 'not_before' => ' ', 'not_after' => '2030-01-01']],
    'a blank min'                     => [['step' => 'between', 'min' => '  ', 'max' => 5]],
    'a blank source_key beside days'  => [['step' => 'add_days', 'days' => 5, 'source_key' => ' ']],
    'a space to pad with'             => [['step' => 'pad', 'length' => 5, 'with' => ' ']],
    'one_of values as an object'      => [['step' => 'one_of', 'values' => ['a' => 'A', 'b' => 'B']]],
    'a 0 or 1 boolean'                => [['step' => 'one_of', 'values' => ['A'], 'ignore_case' => 1]],
    'a "0" boolean'                   => [['step' => 'parse_number', 'strip_currency' => '0']],
    'a "1" boolean'                   => [['step' => 'format_number', 'decimals' => 2, 'thousands' => '1']],
]);

it('rejects step settings it could not build', function(array $step, string $error) {
    expect(patternErrors([jsonField(flow: [$step])]))->toBe([$error]);
})->with([
    'a day February 2025 lacks'        => [['step' => 'date_between', 'not_after' => '2025-02-29'], 'fields.0.flow.0.not_after'],
    'February 30'                      => [['step' => 'date_between', 'not_after' => '2024-02-30'], 'fields.0.flow.0.not_after'],
    'April 31'                         => [['step' => 'date_between', 'not_before' => '2025-04-31'], 'fields.0.flow.0.not_before'],
    'a trailing line break'            => [['step' => 'date_between', 'not_after' => "2024-03-05\n"], 'fields.0.flow.0.not_after'],
    'today with a trailing line break' => [['step' => 'date_between', 'not_after' => "today\n"], 'fields.0.flow.0.not_after'],
    'not_before after not_after'       => [['step' => 'date_between', 'not_before' => '2024-12-31', 'not_after' => '2024-01-01'], 'fields.0.flow.0.not_after'],
    'today+5 after today'              => [['step' => 'date_between', 'not_before' => 'today+5', 'not_after' => 'today'], 'fields.0.flow.0.not_after'],
    'min above max'                    => [['step' => 'between', 'min' => 5, 'max' => 1], 'fields.0.flow.0.max'],
    'an increment that underflows'     => [['step' => 'round', 'increment' => '1e-400'], 'fields.0.flow.0.increment'],
    'an increment below 1e-10'         => [['step' => 'round', 'increment' => 0.00000000001], 'fields.0.flow.0.increment'],
    'a pad longer than any text'       => [['step' => 'pad', 'length' => 1000000000], 'fields.0.flow.0.length'],
]);

it('refuses fields, pieces and flows keyed as objects, so no key can reach a rule\'s name or parameters', function(array $pattern, string $error) {
    expect(array_keys(Validator::make($pattern, PatternRules::for($pattern)->toArray())->errors()->messages()))->toContain($error);
})->with([
    'a comma in a field key'      => [['fields' => [0 => jsonField(key: 'a'), 'q,fields.0' => jsonField(key: 'b', flow: [['step' => 'between', 'min' => 1]])]], 'fields'],
    'a comma in a flow key'       => [['x' => ['min' => 1, 'max' => 9], 'fields' => [jsonField(flow: ['q' => ['step' => 'trim'], 'q,x' => ['step' => 'between']])]], 'fields.0.flow'],
    'a dot in a flow key'         => [['fields' => [jsonField(flow: ['a.b' => ['step' => 'round', 'increment' => -5]])]], 'fields.0.flow'],
    'a star field key'            => [['fields' => ['*' => jsonField()]], 'fields'],
    'a key in a piece flow'       => [['fields' => [jsonField(pieces: [jsonSource('Name', ['a.b' => ['step' => 'pad', 'length' => 1000000000]])])]], 'fields.0.pieces.0.flow'],
    'a string key in the pieces'  => [['fields' => [jsonField(pieces: ['p' => jsonSource('Name')])]], 'fields.0.pieces'],
]);

it('checks the settings of steps it reaches only through list keys', function() {
    $pattern = ['fields' => [jsonField(flow: ['a.b' => ['step' => 'between']])]];

    expect(array_keys(PatternRules::for($pattern)->toArray()))->not->toContain('fields.0.flow.a.b.min');
});

it('refuses a numeric setting that isn\'t a finite number', function(array $step, string $error) {
    expect(patternErrors([jsonField(flow: [$step])]))->toBe([$error]);
})->with([
    'between'  => [['step' => 'between', 'min' => '1e999'], 'fields.0.flow.0.min'],
    'multiply' => [['step' => 'multiply', 'factor' => '-1e999'], 'fields.0.flow.0.factor'],
    'round'    => [['step' => 'round', 'increment' => '1e999'], 'fields.0.flow.0.increment'],
]);
