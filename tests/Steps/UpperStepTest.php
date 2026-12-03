<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\StepType;
use Dashworthy\Loom\Steps\UpperStep;

it('upper-cases multibyte text', function() {
    expect((new UpperStep)->apply(new Value('élan'), new Row([]))->cell)->toBe('ÉLAN');
});

it('leaves booleans alone', function() {
    expect((new UpperStep)->apply(new Value(true), new Row([]))->cell)->toBeTrue();
});

it('is an upper step', function() {
    expect((new UpperStep)->type())->toBe(StepType::Upper);
});
