<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Steps\MapStep;

it('translates a value, ignoring case and surrounding whitespace', function() {
    expect(new MapStep(pairs: ['Active' => 'A'])->apply(new Value(' active '), new Row([]))->cell)->toBe('A');
});

it('leaves a value it has no pair for as it was', function() {
    expect(new MapStep(pairs: ['Active' => 'A'])->apply(new Value('ZZ'), new Row([]))->cell)->toBe('ZZ');
});

it('maps a boolean to a vendor code', function() {
    $step = new MapStep(pairs: ['1' => 'Y', '0' => 'N']);

    expect($step->apply(new Value(true), new Row([]))->cell)->toBe('Y')
        ->and($step->apply(new Value(false), new Row([]))->cell)->toBe('N');
});

it('uses the first pair when two from-values match', function() {
    expect(new MapStep(pairs: ['A' => 'first', ' a ' => 'second'])->apply(new Value('a'), new Row([]))->cell)->toBe('first');
});

it('passes a blank value through', function() {
    expect(new MapStep(pairs: ['Active' => 'A'])->apply(new Value(null), new Row([]))->cell)->toBeNull();
});

it('round-trips its settings', function() {
    $settings = ['pairs' => [['from' => 'Active', 'to' => 'A']]];

    expect(MapStep::type())->toBe('map')
        ->and(MapStep::fromSettings($settings)->settings())->toBe($settings);
});
