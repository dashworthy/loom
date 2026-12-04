<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Steps\BetweenStep;
use Illuminate\Support\Facades\Validator;

it('passes a number within the bounds through unchanged', function(mixed $cell) {
    expect(new BetweenStep(min: 1, max: 99)->apply(new Value($cell), new Row([]))->cell)->toBe($cell);
})->with([
    'int'          => [42],
    'float'        => [1.5],
    'the minimum'  => [1],
]);

it('fails a number below min or above max', function() {
    expect(fn() => new BetweenStep(min: 1)->apply(new Value(0), new Row([])))->toThrow(StepFailed::class, '"0" must be at least 1')
        ->and(fn() => new BetweenStep(max: 2.5)->apply(new Value(3), new Row([])))->toThrow(StepFailed::class, '"3" must be at most 2.5');
});

it('fails anything but a number, numeric text included', function(mixed $cell, string $message) {
    expect(fn() => new BetweenStep(min: 1)->apply(new Value($cell), new Row([])))->toThrow(StepFailed::class, $message);
})->with([
    'a word'       => ['lots', '"lots" isn\'t a number'],
    'numeric text' => ['12', '"12" isn\'t a number'],
    'a yes'        => [true, '"1" isn\'t a number'],
]);

it('lets blank through', function() {
    expect(new BetweenStep(min: 1)->apply(new Value(null), new Row([]))->cell)->toBeNull();
});

it('round-trips its settings', function() {
    expect(BetweenStep::type())->toBe('between')
        ->and(BetweenStep::fromSettings(['min' => 1, 'max' => 9.5])->settings())->toBe(['min' => 1, 'max' => 9.5])
        ->and(BetweenStep::fromSettings(['max' => '10'])->settings())->toBe(['min' => null, 'max' => 10]);
});

it('needs at least one bound', function() {
    expect(Validator::make([], BetweenStep::rules())->errors()->keys())->toBe(['min', 'max'])
        ->and(Validator::make(['min' => 'x'], BetweenStep::rules())->errors()->keys())->toBe(['min'])
        ->and(Validator::make(['max' => 5], BetweenStep::rules())->errors()->keys())->toBe([])
        ->and(fn() => BetweenStep::fromSettings([]))->toThrow(InvalidArgumentException::class);
});
