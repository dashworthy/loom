<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Loom;
use Dashworthy\Loom\Pattern\PatternJsonAdapter;
use Dashworthy\Loom\Validation\PatternRules;
use Illuminate\Support\Facades\Validator;

function shoutPattern(mixed $times): array
{
    return ['fields' => [[
        'target_key' => 'name',
        'pieces'     => [['type' => 'source', 'source_key' => 'Name', 'steps' => []]],
        'steps'      => [['type' => 'trim'], ['type' => 'shout', 'times' => $times]],
    ]]];
}

beforeEach(function() {
    config()->push('loom.steps', ShoutStep::class);
    app('translator')->addLines(['errors.question' => '":input" is a question, not a shout'], 'en', 'shout');
});

it('validates a registered custom step with the rules it declares', function() {
    $rules = fn(array $data) => app(PatternRules::class)->rules($data);

    expect(Validator::make(shoutPattern(2), $rules(shoutPattern(2)))->passes())->toBeTrue()
        ->and(array_keys(Validator::make(shoutPattern(9), $rules(shoutPattern(9)))->errors()->messages()))->toBe(['fields.0.steps.1.times']);
});

it('loads a custom step from JSON, maps with it and writes it back', function() {
    $adapter = app(PatternJsonAdapter::class);
    $pattern = $adapter->toPattern(json: shoutPattern(2));

    expect(new Loom(pattern: $pattern)->map(row: new Row(cells: ['Name' => ' ada ']))->values['name'])->toBe('ADA!!')
        ->and($adapter->toJson(pattern: $pattern)['fields'][0]['steps'])->toBe([['type' => 'trim'], ['type' => 'shout', 'times' => 2]]);
});

it('reports a custom step failure with its own message', function() {
    $pattern = app(PatternJsonAdapter::class)->toPattern(json: shoutPattern(1));
    $error   = new Loom(pattern: $pattern)->map(row: new Row(cells: ['Name' => 'why?']))->errors['name'];

    expect($error->stepType)->toBe('shout')
        ->and($error->message())->toBe('"why?" is a question, not a shout');
});

it('refuses a step type nobody registered', function() {
    config()->set('loom.steps', array_values(array_diff(config('loom.steps'), [ShoutStep::class])));

    app(PatternJsonAdapter::class)->toPattern(json: shoutPattern(1));
})->throws(InvalidArgumentException::class, 'Unknown step type "shout"');
