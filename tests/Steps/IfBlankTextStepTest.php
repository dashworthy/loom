<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\StepType;
use Dashworthy\Loom\Steps\IfBlankTextStep;

it('fills a blank value with its text', function() {
    expect((new IfBlankTextStep('new'))->apply(new Value(null), new Row([]))->cell)->toBe('new');
});

it('leaves a present value alone', function() {
    expect((new IfBlankTextStep('new'))->apply(new Value('open'), new Row([]))->cell)->toBe('open');
});

it('is an if-blank text step', function() {
    expect((new IfBlankTextStep('new'))->type())->toBe(StepType::IfBlankText);
});
