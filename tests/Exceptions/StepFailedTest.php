<?php

use Dashworthy\Loom\Exceptions\StepFailed;

it('carries its code, parameters and the input that failed', function() {
    $failure = new StepFailed(messageKey: 'loom::errors.not_in_list', parameters: ['input' => 'ZZ'], input: 'ZZ');

    expect($failure->messageKey)->toBe('loom::errors.not_in_list')
        ->and($failure->parameters)->toBe(['input' => 'ZZ'])
        ->and($failure->input)->toBe('ZZ');
});

it('uses the English message as its exception message', function() {
    $failure = new StepFailed(messageKey: 'loom::errors.not_a_date_in_format', parameters: ['input' => '13/45/2024', 'format' => 'MM/DD/YYYY'], input: '13/45/2024');

    expect($failure->getMessage())->toBe('"13/45/2024" isn\'t a MM/DD/YYYY date');
});
