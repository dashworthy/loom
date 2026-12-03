<?php

use Dashworthy\ColumnMapping\Row;
use Dashworthy\ColumnMapping\Steps\StepType;
use Dashworthy\ColumnMapping\Steps\TrimStep;
use Dashworthy\ColumnMapping\Value;

it('turns text that is only spaces into blank', function() {
    expect((new TrimStep)->apply(new Value('   '), new Row([]))->cell)->toBeNull();
});

it('removes Unicode whitespace from both ends', function() {
    expect((new TrimStep)->apply(new Value("\u{FEFF}\u{00A0} Acme \t"), new Row([]))->cell)->toBe('Acme');
});

it('leaves numbers alone', function() {
    expect((new TrimStep)->apply(new Value(7), new Row([]))->cell)->toBe(7);
});

it('is a trim step', function() {
    expect((new TrimStep)->type())->toBe(StepType::Trim);
});
