<?php

use Dashworthy\Loom\Rules\RequiredTargets;
use Illuminate\Support\Facades\Validator;

it('passes when every required target key is mapped', function() {
    $fields = [['target_key' => 'name'], ['target_key' => 'email']];

    expect(Validator::make(['fields' => $fields], ['fields' => [new RequiredTargets(['name', 'email'])]])->passes())->toBeTrue();
});

it('names each required target key that is missing', function() {
    $fields = [['target_key' => 'notes']];

    expect(Validator::make(['fields' => $fields], ['fields' => [new RequiredTargets(['name', 'email'])]])->errors()->get('fields'))
        ->toBe(['"name" must be mapped', '"email" must be mapped']);
});
