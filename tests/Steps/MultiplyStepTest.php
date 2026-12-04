<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Steps\MultiplyStep;
use Illuminate\Support\Facades\Validator;

it('multiplies a number by the factor', function(mixed $cell, int|float $factor, ?int $decimals, int|float $result) {
    expect(new MultiplyStep(factor: $factor, decimals: $decimals)->apply(new Value($cell), new Row([]))->cell)->toBe($result);
})->with([
    'cents to dollars'      => [1999, 0.01, 2, 19.99],
    'pounds to kilograms'   => [10, 0.45359237, 3, 4.536],
    'percent to fraction'   => [12.5, 0.01, null, 0.125],
    'whole times whole'     => [12, 3, null, 36],
    'decimals give a float' => [12, 3, 0, 36.0],
]);

it('fails anything but a number, numeric text included', function(mixed $cell, string $message) {
    expect(fn() => new MultiplyStep(factor: 2)->apply(new Value($cell), new Row([])))->toThrow(StepFailed::class, $message);
})->with([
    'a word'       => ['lots', '"lots" isn\'t a number'],
    'numeric text' => ['12', '"12" isn\'t a number'],
    'a yes'        => [true, '"1" isn\'t a number'],
]);

it('lets blank through', function() {
    expect(new MultiplyStep(factor: 2)->apply(new Value(null), new Row([]))->cell)->toBeNull();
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
