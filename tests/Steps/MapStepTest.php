<?php

use Dashworthy\ColumnMapping\Row;
use Dashworthy\ColumnMapping\Steps\MapPair;
use Dashworthy\ColumnMapping\Steps\MapStep;
use Dashworthy\ColumnMapping\Steps\StepFailed;
use Dashworthy\ColumnMapping\Steps\StepType;
use Dashworthy\ColumnMapping\Steps\Unmatched;
use Dashworthy\ColumnMapping\Value;

it('matches ignoring case and surrounding whitespace', function() {
    $step = new MapStep([new MapPair('Active', 'A')], Unmatched::Fail);

    expect($step->apply(new Value(' active '), new Row([]))->cell)->toBe('A');
});

it('keeps an unmatched value when told to', function() {
    $step = new MapStep([new MapPair('Active', 'A')], Unmatched::Keep);

    expect($step->apply(new Value('ZZ'), new Row([]))->cell)->toBe('ZZ');
});

it('blanks an unmatched value when told to', function() {
    $step = new MapStep([new MapPair('Active', 'A')], Unmatched::Blank);

    expect($step->apply(new Value('ZZ'), new Row([]))->cell)->toBeNull();
});

it('fails an unmatched value when told to', function() {
    (new MapStep([new MapPair('Active', 'A')], Unmatched::Fail))->apply(new Value('ZZ'), new Row([]));
})->throws(StepFailed::class, '"ZZ" isn\'t in the list');

it('maps a boolean to a vendor code', function() {
    $step = new MapStep([new MapPair('1', 'Y'), new MapPair('0', 'N')], Unmatched::Fail);

    expect($step->apply(new Value(true), new Row([]))->cell)->toBe('Y')
        ->and($step->apply(new Value(false), new Row([]))->cell)->toBe('N');
});

it('uses the first pair when two from-values match', function() {
    $step = new MapStep([new MapPair('A', 'first'), new MapPair(' a ', 'second')], Unmatched::Fail);

    expect($step->apply(new Value('a'), new Row([]))->cell)->toBe('first');
});

it('passes a blank value through even when unmatched values fail', function() {
    expect((new MapStep([new MapPair('Active', 'A')], Unmatched::Fail))->apply(new Value(null), new Row([]))->cell)->toBeNull();
});

it('is a map step', function() {
    expect((new MapStep([], Unmatched::Keep))->type())->toBe(StepType::Map);
});
