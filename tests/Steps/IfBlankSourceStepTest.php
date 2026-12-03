<?php

use Dashworthy\ColumnMapping\Row;
use Dashworthy\ColumnMapping\Steps\IfBlankSourceStep;
use Dashworthy\ColumnMapping\Steps\StepType;
use Dashworthy\ColumnMapping\Value;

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
