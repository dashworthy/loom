<?php

use Dashworthy\Loom\Enums\FieldErrorCode;
use Dashworthy\Loom\Exceptions\StepFailed;

it('carries its code, parameters and the input that failed', function() {
    $failure = new StepFailed(errorCode: FieldErrorCode::NotInList, parameters: ['input' => 'ZZ'], input: 'ZZ');

    expect($failure->errorCode)->toBe(FieldErrorCode::NotInList)
        ->and($failure->parameters)->toBe(['input' => 'ZZ'])
        ->and($failure->input)->toBe('ZZ');
});

it('uses the English message as its exception message', function() {
    $failure = new StepFailed(errorCode: FieldErrorCode::NotADateInFormat, parameters: ['input' => '13/45/2024', 'format' => 'MM/DD/YYYY'], input: '13/45/2024');

    expect($failure->getMessage())->toBe('"13/45/2024" isn\'t a MM/DD/YYYY date');
});
