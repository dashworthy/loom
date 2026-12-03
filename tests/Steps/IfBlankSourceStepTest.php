<?php

use Dashworthy\Loom\Row;
use Dashworthy\Loom\Steps\IfBlankSourceStep;
use Dashworthy\Loom\Steps\StepType;
use Dashworthy\Loom\Value;

it('fills a blank value from another column', function() {
    $value = (new IfBlankSourceStep('phone'))->apply(new Value(null), new Row(['mobile' => null, 'phone' => '555-0100']));

    expect($value->cell)->toBe('555-0100');
});

it('treats empty text as blank', function() {
    $value = (new IfBlankSourceStep('phone'))->apply(new Value(''), new Row(['phone' => '555-0100']));

    expect($value->cell)->toBe('555-0100');
});

it('leaves a present value alone', function() {
    $value = (new IfBlankSourceStep('phone'))->apply(new Value('555-0199'), new Row(['phone' => '555-0100']));

    expect($value->cell)->toBe('555-0199');
});

it('is an if-blank source step', function() {
    expect((new IfBlankSourceStep('phone'))->type())->toBe(StepType::IfBlankSource);
});
