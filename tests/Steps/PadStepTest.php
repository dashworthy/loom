<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Steps\PadStep;
use Illuminate\Support\Facades\Validator;

it('puts back the leading zeros an ID lost as a number', function() {
    expect(new PadStep(length: 5)->apply(new Value(42), new Row([]))->value)->toBe('00042');
});

it('pads on the right with any character', function() {
    expect(new PadStep(length: 6, with: '.', side: 'right')->apply(new Value('ab'), new Row([]))->value)->toBe('ab....');
});

it('leaves text that is already long enough', function() {
    expect(new PadStep(length: 2)->apply(new Value('12345'), new Row([]))->value)->toBe('12345');
});

it('round-trips its settings, with defaults', function() {
    expect(PadStep::type())->toBe('pad')
        ->and(PadStep::fromSettings(['length' => 5])->settings())->toBe(['length' => 5, 'with' => '0', 'side' => 'left']);
});

it('passes blank through', function() {
    expect(new PadStep(length: 5)->apply(new Value(null), new Row([]))->value)->toBeNull();
});

it('rejects a zero length, more than one pad character and an unknown side', function() {
    $errors = Validator::make(['length' => 0, 'with' => 'ab', 'side' => 'middle'], PadStep::rules())->errors()->keys();

    expect($errors)->toBe(['length', 'with', 'side']);
});
