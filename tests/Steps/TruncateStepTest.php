<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Steps\TruncateStep;
use Illuminate\Support\Facades\Validator;

it('cuts text to its length, counting characters not bytes', function() {
    expect(new TruncateStep(length: 4)->apply(new Value('Crème brûlée'), new Row([]))->value)->toBe('Crèm')
        ->and(new TruncateStep(length: 40)->apply(new Value('short'), new Row([]))->value)->toBe('short');
});

it('round-trips its settings', function() {
    expect(TruncateStep::type())->toBe('truncate')
        ->and(TruncateStep::fromSettings(['length' => 10])->settings())->toBe(['length' => 10]);
});

it('passes blank through', function() {
    expect(new TruncateStep(length: 4)->apply(new Value(null), new Row([]))->value)->toBeNull();
});

it('rejects a length below one', function() {
    expect(Validator::make(['length' => 0], TruncateStep::rules())->errors()->keys())->toBe(['length']);
});
