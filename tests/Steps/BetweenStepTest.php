<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Steps\BetweenStep;
use Illuminate\Support\Facades\Validator;

it('passes a number within the bounds through unchanged', function(mixed $input) {
    expect(new BetweenStep(min: 1, max: 99)->apply(new Value($input), new Row([]))->value)->toBe($input);
})->with([
    'int'          => [42],
    'float'        => [1.5],
    'numeric text' => ['99'],
    'the minimum'  => [1],
]);

it('fails a number below min or above max', function() {
    expect(fn() => new BetweenStep(min: 1)->apply(new Value(0), new Row([])))->toThrow(StepFailed::class, '"0" must be at least 1')
        ->and(fn() => new BetweenStep(max: 2.5)->apply(new Value('3'), new Row([])))->toThrow(StepFailed::class, '"3" must be at most 2.5');
});

it('fails something that is not a number', function() {
    new BetweenStep(min: 1)->apply(new Value('lots'), new Row([]));
})->throws(StepFailed::class, '"lots" isn\'t a number');

it('lets blank through', function() {
    expect(new BetweenStep(min: 1)->apply(new Value(null), new Row([]))->value)->toBeNull();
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

it('fails a value that isn\'t a finite number', function(mixed $input) {
    expect(fn() => new BetweenStep(min: 1, max: 9)->apply(new Value($input), new Row([])))->toThrow(StepFailed::class, 'isn\'t a number');
})->with([
    'NAN'                 => [NAN],
    'INF'                 => [INF],
    'text that overflows' => ['1e999'],
]);

it('refuses a min above its max when built', function() {
    expect(fn() => new BetweenStep(min: 5, max: 1))->toThrow(InvalidArgumentException::class, 'min must not be above its max');
});
