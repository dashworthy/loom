<?php

use Dashworthy\Loom\Row;
use Dashworthy\Loom\Steps\LowerStep;
use Dashworthy\Loom\Steps\StepType;
use Dashworthy\Loom\Value;

it('lower-cases multibyte text', function() {
    expect((new LowerStep)->apply(new Value('ÉLAN'), new Row([]))->cell)->toBe('élan');
});

it('leaves numbers alone', function() {
    expect((new LowerStep)->apply(new Value(42), new Row([]))->cell)->toBe(42);
});

it('is a lower step', function() {
    expect((new LowerStep)->type())->toBe(StepType::Lower);
});
