<?php

use Dashworthy\Loom\Rules\KnownTarget;
use Illuminate\Support\Facades\Validator;

it('accepts a target key in the list and rejects one that is not', function() {
    $rules = ['key' => [new KnownTarget(['name', 'email'])]];

    expect(Validator::make(['key' => 'email'], $rules)->passes())->toBeTrue()
        ->and(Validator::make(['key' => 'phone'], $rules)->errors()->get('key'))->toBe(['"phone" isn\'t a column you can map to']);
});
