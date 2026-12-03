<?php

use Dashworthy\ColumnMapping\Row;
use Dashworthy\ColumnMapping\Steps\LowerStep;
use Dashworthy\ColumnMapping\Steps\StepType;
use Dashworthy\ColumnMapping\Value;

it('lower-cases multibyte text', function() {
    expect((new LowerStep)->apply(new Value('ÉLAN'), new Row([]))->cell)->toBe('élan');
});

it('leaves numbers alone', function() {
    expect((new LowerStep)->apply(new Value(42), new Row([]))->cell)->toBe(42);
});

it('is a lower step', function() {
    expect((new LowerStep)->type())->toBe(StepType::Lower);
});
