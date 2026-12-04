<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Steps\NotInStep;
use Illuminate\Support\Facades\Validator;

it('fails a listed value, ignoring case and surrounding spaces', function() {
    new NotInStep(values: ['test', 'unknown'])->apply(new Value(' TEST '), new Row([]));
})->throws(StepFailed::class, '" TEST " isn\'t allowed');

it('passes anything else through unchanged', function() {
    expect(new NotInStep(values: ['test'])->apply(new Value('Ada'), new Row([]))->value)->toBe('Ada');
});

it('lets blank through', function() {
    expect(new NotInStep(values: ['test'])->apply(new Value(null), new Row([]))->value)->toBeNull();
});

it('round-trips its settings', function() {
    expect(NotInStep::type())->toBe('not_in')
        ->and(NotInStep::fromSettings(['values' => ['test']])->settings())->toBe(['values' => ['test']]);
});

it('needs at least one distinct text value', function() {
    expect(Validator::make(['values' => []], NotInStep::rules())->errors()->keys())->toBe(['values'])
        ->and(Validator::make(['values' => ['a', 'A']], NotInStep::rules())->errors()->keys())->toBe(['values'])
        ->and(Validator::make(['values' => ['a', 'b']], NotInStep::rules())->errors()->keys())->toBe([]);
});
