<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Steps\IfBoolStep;

it('turns a yes or no into text', function(mixed $cell, mixed $expected) {
    expect(new IfBoolStep(true: 'Y', false: 'N')->apply(new Value($cell), new Row([]))->cell)->toBe($expected);
})->with([
    'true'      => [true, 'Y'],
    'false'     => [false, 'N'],
    'yes text'  => [' Yes ', 'Y'],
    'no text'   => ['n', 'N'],
    'one'       => [1, 'Y'],
    'x'         => ['x', 'Y'],
]);

it('leaves anything that is not a yes or no as it was', function(mixed $cell) {
    expect(new IfBoolStep(true: 'Y', false: 'N')->apply(new Value($cell), new Row([]))->cell)->toBe($cell);
})->with([
    'other text' => ['maybe'],
    'a number'   => [42],
    'blank'      => [null],
]);

it('keeps the value on a side with no text', function() {
    $step = new IfBoolStep(true: 'Yes');

    expect($step->apply(new Value(true), new Row([]))->cell)->toBe('Yes')
        ->and($step->apply(new Value(false), new Row([]))->cell)->toBeFalse();
});

it('tests another column when source_key is set', function(mixed $active, string $expected) {
    $step = new IfBoolStep(true: 'Current', false: 'Former', sourceKey: 'Active');

    expect($step->apply(new Value('Ada'), new Row(['Active' => $active]))->cell)->toBe($expected);
})->with([
    'active'      => ['Y', 'Current'],
    'inactive'    => ['No', 'Former'],
    'not a yes'   => ['?', 'Ada'],
    'blank'       => [null, 'Ada'],
]);

it('round-trips its settings', function() {
    $settings = ['true' => 'Current', 'false' => '', 'source_key' => 'Active'];

    expect(IfBoolStep::type())->toBe('if_bool')
        ->and(IfBoolStep::fromSettings($settings)->settings())->toBe($settings)
        ->and(IfBoolStep::fromSettings([])->settings())->toBe(['true' => null, 'false' => null, 'source_key' => null]);
});

it('declares rules for its settings', function() {
    expect(array_keys(IfBoolStep::rules()))->toBe(['true', 'false', 'source_key']);
});
