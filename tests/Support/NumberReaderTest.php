<?php

use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Support\NumberReader;

it('reads a finite number or numeric text', function(mixed $input, int|float $number) {
    expect(NumberReader::read(new Value($input)))->toBe($number);
})->with([
    'an int'       => [42, 42],
    'a float'      => [1.5, 1.5],
    'whole text'   => ['12', 12],
    'decimal text' => ['-0.25', -0.25],
]);

it('reads nothing that isn\'t a finite number', function(mixed $input) {
    expect(NumberReader::read(new Value($input)))->toBeNull();
})->with([
    'a word'              => ['lots'],
    'a bool'              => [true],
    'a date'              => [new DateTimeImmutable('2024-03-05')],
    'text that overflows' => ['1e999'],
    'INF'                 => [INF],
    'NAN'                 => [NAN],
]);

it('gives zero for negative zero, and nothing for a result that isn\'t finite', function() {
    expect(json_encode(NumberReader::finite(-0.0)))->toBe('0')
        ->and(NumberReader::finite(7))->toBe(7)
        ->and(NumberReader::finite(INF))->toBeNull();
});
