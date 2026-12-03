<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Steps\OneOfStep;

it('passes a value in the list', function() {
    expect(fn() => new OneOfStep(values: ['A', 'I'])->apply(new Value('A'), new Row([])))->not->toThrow(StepFailed::class);
});

it('fails a value that is not in the list', function() {
    new OneOfStep(values: ['A', 'I'])->apply(new Value('Gone'), new Row([]));
})->throws(StepFailed::class, '"Gone" isn\'t in the list');

it('compares exactly unless told to ignore case', function() {
    expect(fn() => new OneOfStep(values: ['A'])->apply(new Value('a'), new Row([])))->toThrow(StepFailed::class)
        ->and(fn() => new OneOfStep(values: ['A'], ignoreCase: true)->apply(new Value(' a '), new Row([])))->not->toThrow(StepFailed::class);
});

it('lets blank through, leaving blanks to require', function() {
    expect(fn() => new OneOfStep(values: ['A'])->apply(new Value(null), new Row([])))->not->toThrow(StepFailed::class);
});

it('round-trips its settings', function() {
    expect(OneOfStep::type())->toBe('one_of')
        ->and(OneOfStep::fromSettings(['values' => ['A', 'I']])->settings())->toBe(['values' => ['A', 'I'], 'ignore_case' => false]);
});
