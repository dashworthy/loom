<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Steps\RequireStep;

it('fails on blank with a clear message', function(mixed $input) {
    new RequireStep()->apply(new Value($input), new Row([]));
})->with(['null' => [null], 'empty text' => ['']])->throws(StepFailed::class, 'A value is required');

it('passes a value', function() {
    expect(fn() => new RequireStep()->apply(new Value('0'), new Row([])))->not->toThrow(StepFailed::class);
});

it('has no settings', function() {
    expect(RequireStep::type())->toBe('require')
        ->and(RequireStep::fromSettings([])->settings())->toBe([]);
});
