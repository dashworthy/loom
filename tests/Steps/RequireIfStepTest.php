<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Steps\RequireIfStep;
use Illuminate\Support\Facades\Validator;

it('fails a blank value when the other column is filled in', function() {
    new RequireIfStep(sourceKey: 'Type')->apply(new Value(null), new Row(['Type' => 'Commercial']));
})->throws(StepFailed::class, 'A value is required when "Type" is "Commercial"');

it('fails a blank value when the other column is one of the values', function() {
    new RequireIfStep(sourceKey: 'Type', values: ['commercial'])->apply(new Value(''), new Row(['Type' => ' Commercial ']));
})->throws(StepFailed::class, 'A value is required when "Type" is " Commercial "');

it('passes a blank value when the condition does not hold', function(array $columns, ?array $values) {
    expect(new RequireIfStep(sourceKey: 'Type', values: $values)->apply(new Value(null), new Row($columns))->value)->toBeNull();
})->with([
    'the other column is blank'   => [['Type' => ''], null],
    'the other column is missing' => [[], null],
    'not one of the values'       => [['Type' => 'Residential'], ['Commercial']],
    'blank with values'           => [['Type' => null], ['Commercial']],
]);

it('passes a value through unchanged', function() {
    expect(new RequireIfStep(sourceKey: 'Type')->apply(new Value('Acme'), new Row(['Type' => 'Commercial']))->value)->toBe('Acme');
});

it('round-trips its settings', function() {
    expect(RequireIfStep::type())->toBe('require_if')
        ->and(RequireIfStep::fromSettings(['source_key' => 'Type', 'values' => ['Commercial']])->settings())->toBe(['source_key' => 'Type', 'values' => ['Commercial']])
        ->and(RequireIfStep::fromSettings(['source_key' => 'Type'])->settings())->toBe(['source_key' => 'Type', 'values' => null]);
});

it('needs a source key, and values only when given', function() {
    expect(Validator::make([], RequireIfStep::rules())->errors()->keys())->toBe(['source_key'])
        ->and(Validator::make(['source_key' => 'Type', 'values' => []], RequireIfStep::rules())->errors()->keys())->toBe(['values'])
        ->and(Validator::make(['source_key' => 'Type', 'values' => null], RequireIfStep::rules())->errors()->keys())->toBe([])
        ->and(Validator::make(['source_key' => 'Type', 'values' => ['A']], RequireIfStep::rules())->errors()->keys())->toBe([]);
});
