<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Steps\Transforms\IfBlankSourceStep;

it('fills a blank value from another column', function() {
    $value = (new IfBlankSourceStep('phone'))->transform(new Value(null), new Row(['mobile' => null, 'phone' => '555-0100']));

    expect($value->cell)->toBe('555-0100');
});

it('treats empty text as blank', function() {
    $value = (new IfBlankSourceStep('phone'))->transform(new Value(''), new Row(['phone' => '555-0100']));

    expect($value->cell)->toBe('555-0100');
});

it('leaves a present value alone', function() {
    $value = (new IfBlankSourceStep('phone'))->transform(new Value('555-0199'), new Row(['phone' => '555-0100']));

    expect($value->cell)->toBe('555-0199');
});

it('is an if-blank source step', function() {
    expect(IfBlankSourceStep::type())->toBe('if_blank_source');
});
