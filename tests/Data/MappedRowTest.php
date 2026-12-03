<?php

use Dashworthy\Loom\Data\FieldError;
use Dashworthy\Loom\Data\MappedRow;

it('has not failed when no column has an error', function() {
    expect(new MappedRow(values: ['name' => 'Ada'], errors: [])->failed())->toBeFalse();
});

it('has failed when any column has an error', function() {
    $error = new FieldError(
        targetKey: 'type',
        stepType: 'map',
        messageKey: 'loom::errors.not_in_list',
        parameters: ['input' => 'ZZ'],
        failedInput: 'ZZ',
    );

    expect(new MappedRow(values: ['type' => 'ZZ'], errors: ['type' => $error])->failed())->toBeTrue();
});
