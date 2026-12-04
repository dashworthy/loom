<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Steps\RoundStep;
use Illuminate\Support\Facades\Validator;

it('rounds to a multiple of the increment', function(mixed $cell, int|float $increment, string $mode, int|float $result) {
    expect(new RoundStep(increment: $increment, mode: $mode)->apply(new Value($cell), new Row([]))->cell)->toBe($result);
})->with([
    'up to quarters'                  => [2.1, 0.25, 'up', 2.25],
    'down to fives'                   => [7, 5, 'down', 5],
    'half away from zero'             => [2.5, 1, 'nearest', 3],
    'negative half'                   => [-2.5, 1, 'nearest', -3],
    'to tenths'                       => [12.34, 0.1, 'nearest', 12.3],
    'no float noise'                  => [0.3, 0.1, 'down', 0.3],
    'whole result, decimal increment' => [2.0, 0.5, 'nearest', 2.0],
    'down goes towards minus'         => [-7, 5, 'down', -10],
]);

it('fails anything but a number, numeric text included', function(mixed $cell, string $message) {
    expect(fn() => new RoundStep()->apply(new Value($cell), new Row([])))->toThrow(StepFailed::class, $message);
})->with([
    'a word'       => ['lots', '"lots" isn\'t a number'],
    'numeric text' => ['12', '"12" isn\'t a number'],
    'a yes'        => [true, '"1" isn\'t a number'],
]);

it('lets blank through', function() {
    expect(new RoundStep()->apply(new Value(null), new Row([]))->cell)->toBeNull();
});

it('round-trips its settings', function() {
    expect(RoundStep::type())->toBe('round')
        ->and(RoundStep::fromSettings(['increment' => 0.25, 'mode' => 'up'])->settings())->toBe(['increment' => 0.25, 'mode' => 'up'])
        ->and(RoundStep::fromSettings([])->settings())->toBe(['increment' => 1, 'mode' => 'nearest']);
});

it('needs an increment above zero and a known mode', function() {
    expect(Validator::make(['increment' => 0, 'mode' => 'sideways'], RoundStep::rules())->errors()->keys())->toBe(['increment', 'mode'])
        ->and(Validator::make([], RoundStep::rules())->errors()->keys())->toBe([])
        ->and(fn() => RoundStep::fromSettings(['increment' => -1]))->toThrow(InvalidArgumentException::class)
        ->and(fn() => RoundStep::fromSettings(['mode' => 'sideways']))->toThrow(InvalidArgumentException::class);
});
