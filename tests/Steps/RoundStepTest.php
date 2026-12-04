<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Steps\RoundStep;
use Illuminate\Support\Facades\Validator;

it('rounds to a multiple of the increment', function(mixed $input, int|float $increment, string $mode, int|float $result) {
    expect(new RoundStep(increment: $increment, mode: $mode)->apply(new Value($input), new Row([]))->value)->toBe($result);
})->with([
    'up to quarters'                  => [2.1, 0.25, 'up', 2.25],
    'down to fives'                   => [7, 5, 'down', 5],
    'half away from zero'             => [2.5, 1, 'nearest', 3],
    'negative half'                   => [-2.5, 1, 'nearest', -3],
    'numeric text'                    => ['12.34', 0.1, 'nearest', 12.3],
    'no float noise'                  => [0.3, 0.1, 'down', 0.3],
    'whole result, decimal increment' => [2.0, 0.5, 'nearest', 2.0],
    'down goes towards minus'         => [-7, 5, 'down', -10],
]);

it('fails something that is not a number', function() {
    new RoundStep()->apply(new Value('lots'), new Row([]));
})->throws(StepFailed::class, '"lots" isn\'t a number');

it('lets blank through', function() {
    expect(new RoundStep()->apply(new Value(null), new Row([]))->value)->toBeNull();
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

it('fails a value that isn\'t a finite number', function(mixed $input) {
    expect(fn() => new RoundStep()->apply(new Value($input), new Row([])))->toThrow(StepFailed::class, 'isn\'t a number');
})->with([
    'text that overflows' => ['1e999'],
    'INF'                 => [INF],
    'NAN'                 => [NAN],
]);

it('gives a whole result beyond the int range as a float, not a wrapped int', function() {
    expect(new RoundStep()->apply(new Value(1e19), new Row([]))->value)->toBe(1e19);
});

it('never gives negative zero', function() {
    expect(json_encode(new RoundStep(increment: 0.5)->apply(new Value(-0.1), new Row([]))->value))->toBe('0');
});

it('fails a result too large to be a finite number', function() {
    expect(fn() => new RoundStep(increment: 0.5)->apply(new Value(PHP_FLOAT_MAX), new Row([])))->toThrow(StepFailed::class, 'isn\'t a number');
});
