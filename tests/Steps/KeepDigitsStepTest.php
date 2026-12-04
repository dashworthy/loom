<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Steps\KeepDigitsStep;

it('keeps only the digits', function(mixed $cell, ?string $digits) {
    expect(new KeepDigitsStep()->apply(new Value($cell), new Row([]))->cell)->toBe($digits);
})->with([
    'phone'      => ['+1 (555) 010-0199', '15550100199'],
    'postcode'   => ['SW1A 1AA', '11'],
    'number'     => [12345, '12345'],
    'no digits'  => ['none', null],
]);

it('has no settings', function() {
    expect(KeepDigitsStep::type())->toBe('keep_digits')
        ->and(KeepDigitsStep::fromSettings([])->settings())->toBe([]);
});

it('passes blank through and declares no rules', function() {
    expect(new KeepDigitsStep()->apply(new Value(null), new Row([]))->cell)->toBeNull()
        ->and(KeepDigitsStep::rules())->toBe([]);
});
