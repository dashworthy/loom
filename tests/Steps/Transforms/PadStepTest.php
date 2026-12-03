<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Steps\Transforms\PadStep;

it('puts back the leading zeros a spreadsheet stripped', function() {
    expect(new PadStep(length: 5)->transform(new Value(42), new Row([]))->cell)->toBe('00042');
});

it('pads on the right with any character', function() {
    expect(new PadStep(length: 6, with: '.', side: 'right')->transform(new Value('ab'), new Row([]))->cell)->toBe('ab....');
});

it('leaves text that is already long enough', function() {
    expect(new PadStep(length: 2)->transform(new Value('12345'), new Row([]))->cell)->toBe('12345');
});

it('round-trips its settings, with defaults', function() {
    expect(PadStep::type())->toBe('pad')
        ->and(PadStep::fromSettings(['length' => 5])->settings())->toBe(['length' => 5, 'with' => '0', 'side' => 'left']);
});
