<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Steps\MultiplyStep;
use Illuminate\Support\Facades\Validator;

it('multiplies a number by the factor', function(mixed $input, int|float $factor, ?int $decimals, int|float $result) {
    expect(new MultiplyStep(factor: $factor, decimals: $decimals)->apply(new Value($input), new Row([]))->value)->toBe($result);
})->with([
    'cents to dollars'      => [1999, 0.01, 2, 19.99],
    'pounds to kilograms'   => [10, 0.45359237, 3, 4.536],
    'percent to fraction'   => ['12.5', 0.01, null, 0.125],
    'whole times whole'     => [12, 3, null, 36],
    'whole text is an int'  => ['12', 3, null, 36],
    'decimals give a float' => [12, 3, 0, 36.0],
]);

it('fails something that is not a number', function() {
    new MultiplyStep(factor: 2)->apply(new Value('lots'), new Row([]));
})->throws(StepFailed::class, '"lots" isn\'t a number');

it('lets blank through', function() {
    expect(new MultiplyStep(factor: 2)->apply(new Value(null), new Row([]))->value)->toBeNull();
});

it('round-trips its settings', function() {
    expect(MultiplyStep::type())->toBe('multiply')
        ->and(MultiplyStep::fromSettings(['factor' => 0.01, 'decimals' => 2])->settings())->toBe(['factor' => 0.01, 'decimals' => 2])
        ->and(MultiplyStep::fromSettings(['factor' => 100])->settings())->toBe(['factor' => 100, 'decimals' => null]);
});

it('needs a numeric factor and decimals from 0 to 10', function() {
    expect(Validator::make(['decimals' => 11], MultiplyStep::rules())->errors()->keys())->toBe(['factor', 'decimals'])
        ->and(Validator::make(['factor' => 'x'], MultiplyStep::rules())->errors()->keys())->toBe(['factor'])
        ->and(Validator::make(['factor' => '0.01', 'decimals' => null], MultiplyStep::rules())->errors()->keys())->toBe([]);
});

it('fails a value or a product that isn\'t a finite number', function(mixed $input, int|float $factor) {
    expect(fn() => new MultiplyStep(factor: $factor)->apply(new Value($input), new Row([])))->toThrow(StepFailed::class, 'isn\'t a number');
})->with([
    'text that overflows' => ['1e999', 2],
    'a product too large' => [1e308, 10],
    'NAN'                 => [NAN, 2],
]);

it('never gives negative zero', function() {
    expect(json_encode(new MultiplyStep(factor: 0)->apply(new Value(-0.5), new Row([]))->value))->toBe('0');
});

it('gives an int only for two ints, as the docblock says', function(mixed $input, int|float $factor, int|float $product) {
    expect(new MultiplyStep(factor: $factor)->apply(new Value($input), new Row([]))->value)->toBe($product);
})->with([
    'int times int'         => [12, 3, 36],
    'whole text times int'  => ['12', 3, 36],
    'a whole float'         => [12.0, 3, 36.0],
    'a whole float factor'  => [12, 3.0, 36.0],
    'beyond the int range'  => [PHP_INT_MAX, 2, (float)PHP_INT_MAX * 2],
]);
