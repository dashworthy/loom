<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Steps\LowerStep;

it('lower-cases multibyte text', function() {
    expect((new LowerStep)->apply(new Value('ÉLAN'), new Row([]))->value)->toBe('élan');
});

it('leaves numbers alone', function() {
    expect((new LowerStep)->apply(new Value(42), new Row([]))->value)->toBe(42);
});

it('is a lower step', function() {
    expect(LowerStep::type())->toBe('lower');
});

it('has no settings', function() {
    expect(LowerStep::rules())->toBe([])
        ->and(LowerStep::fromSettings([])->settings())->toBe([]);
});
