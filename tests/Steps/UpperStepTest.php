<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Steps\UpperStep;

it('upper-cases multibyte text', function() {
    expect((new UpperStep)->apply(new Value('élan'), new Row([]))->value)->toBe('ÉLAN');
});

it('leaves booleans alone', function() {
    expect((new UpperStep)->apply(new Value(true), new Row([]))->value)->toBeTrue();
});

it('is an upper step', function() {
    expect(UpperStep::type())->toBe('upper');
});

it('has no settings', function() {
    expect(UpperStep::rules())->toBe([])
        ->and(UpperStep::fromSettings([])->settings())->toBe([]);
});
