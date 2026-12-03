<?php

use Dashworthy\Loom\Data\FieldDefinition;

it('describes a field by key, label and whether it is required', function() {
    $field = new FieldDefinition(key: 'starts_on', label: 'Start date', required: true);

    expect($field->key)->toBe('starts_on')
        ->and($field->label)->toBe('Start date')
        ->and($field->required)->toBeTrue();
});
