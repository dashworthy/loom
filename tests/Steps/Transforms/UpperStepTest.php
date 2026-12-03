<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Steps\Transforms\UpperStep;

it('upper-cases multibyte text', function() {
    expect((new UpperStep)->transform(new Value('élan'), new Row([]))->cell)->toBe('ÉLAN');
});

it('leaves booleans alone', function() {
    expect((new UpperStep)->transform(new Value(true), new Row([]))->cell)->toBeTrue();
});

it('is an upper step', function() {
    expect(UpperStep::type())->toBe('upper');
});
