<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Steps\Transforms\SplitTakeStep;

function splitTake(mixed $cell, string $delimiter, int $part, bool $trim = true): mixed
{
    return new SplitTakeStep(delimiter: $delimiter, part: $part, trim: $trim)->transform(new Value($cell), new Row([]))->cell;
}

it('keeps one part of the split', function() {
    expect(splitTake('Smith, John', ',', 2))->toBe('John')
        ->and(splitTake('Smith, John', ',', 1))->toBe('Smith');
});

it('counts from the end with a negative part', function() {
    expect(splitTake('a/b/c', '/', -1))->toBe('c');
});

it('keeps surrounding spaces when told not to trim', function() {
    expect(splitTake('Smith, John', ',', 2, trim: false))->toBe(' John');
});

it('gives blank when the part does not exist', function() {
    expect(splitTake('Smith', ',', 2))->toBeNull();
});

it('round-trips its settings', function() {
    expect(SplitTakeStep::type())->toBe('split_take')
        ->and(SplitTakeStep::fromSettings(['delimiter' => ',', 'part' => 2])->settings())->toBe(['delimiter' => ',', 'part' => 2, 'trim' => true]);
});
