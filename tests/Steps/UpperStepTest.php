<?php

use Dashworthy\ColumnMapping\Row;
use Dashworthy\ColumnMapping\Steps\StepType;
use Dashworthy\ColumnMapping\Steps\UpperStep;
use Dashworthy\ColumnMapping\Value;

it('upper-cases multibyte text', function() {
    expect((new UpperStep)->apply(new Value('élan'), new Row([]))->cell)->toBe('ÉLAN');
});

it('leaves booleans alone', function() {
    expect((new UpperStep)->apply(new Value(true), new Row([]))->cell)->toBeTrue();
});

it('is an upper step', function() {
    expect((new UpperStep)->type())->toBe(StepType::Upper);
});
