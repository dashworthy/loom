<?php

use Dashworthy\Loom\Rules\NotBefore;
use Illuminate\Support\Facades\Validator;

function notBeforeErrors(array $data, string $key = 'max'): array
{
    $rule = new NotBefore('min', fn(mixed $min, mixed $max): ?bool => is_numeric($min) && is_numeric($max) ? $min <= $max : null);

    return Validator::make($data, [$key => [$rule]])->errors()->keys();
}

it('fails a setting that comes before the other', function() {
    expect(notBeforeErrors(['min' => 5, 'max' => 1]))->toBe(['max']);
});

it('finds the other setting beside this one inside nested data', function() {
    expect(notBeforeErrors(['steps' => [['min' => 5, 'max' => 1]]], 'steps.*.max'))->toBe(['steps.0.max'])
        ->and(notBeforeErrors(['steps' => [['min' => 1, 'max' => 5]]], 'steps.*.max'))->toBe([]);
});

it('passes when the other setting is missing or blank, or the order cannot be told', function(array $data) {
    expect(notBeforeErrors($data))->toBe([]);
})->with([
    'in order'      => [['min' => 1, 'max' => 5]],
    'equal'         => [['min' => 5, 'max' => 5]],
    'no other'      => [['max' => 1]],
    'a blank other' => [['min' => '', 'max' => 1]],
    'cannot tell'   => [['min' => 'x', 'max' => 1]],
]);
