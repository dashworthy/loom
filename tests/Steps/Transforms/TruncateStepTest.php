<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Steps\Transforms\TruncateStep;

it('cuts text to its length, counting characters not bytes', function() {
    expect(new TruncateStep(length: 4)->transform(new Value('Crème brûlée'), new Row([]))->cell)->toBe('Crèm')
        ->and(new TruncateStep(length: 40)->transform(new Value('short'), new Row([]))->cell)->toBe('short');
});

it('round-trips its settings', function() {
    expect(TruncateStep::type())->toBe('truncate')
        ->and(TruncateStep::fromSettings(['length' => 10])->settings())->toBe(['length' => 10]);
});
