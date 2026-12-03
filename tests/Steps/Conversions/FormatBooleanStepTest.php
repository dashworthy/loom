<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Steps\Conversions\FormatBooleanStep;

it('writes yes and no as the given text', function(mixed $cell, string $text) {
    expect(new FormatBooleanStep(true: 'Y', false: 'N')->convert(new Value($cell), new Row([]))->cell)->toBe($text);
})->with(['true' => [true, 'Y'], 'false' => [false, 'N'], 'int 1' => [1, 'Y'], 'text 0' => ['0', 'N']]);

it('fails on something that is not yes or no', function() {
    new FormatBooleanStep(true: 'Y', false: 'N')->convert(new Value('maybe'), new Row([]));
})->throws(StepFailed::class, '"maybe" isn\'t yes or no');

it('round-trips its settings', function() {
    expect(FormatBooleanStep::type())->toBe('format_boolean')
        ->and(FormatBooleanStep::fromSettings(['true' => 'Yes', 'false' => ''])->settings())->toBe(['true' => 'Yes', 'false' => '']);
});
