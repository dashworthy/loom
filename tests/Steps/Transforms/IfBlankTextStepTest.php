<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Steps\Transforms\IfBlankTextStep;

it('fills a blank value with its text', function() {
    expect((new IfBlankTextStep('new'))->transform(new Value(null), new Row([]))->cell)->toBe('new');
});

it('leaves a present value alone', function() {
    expect((new IfBlankTextStep('new'))->transform(new Value('open'), new Row([]))->cell)->toBe('open');
});

it('is an if-blank text step', function() {
    expect(IfBlankTextStep::type())->toBe('if_blank_text');
});
