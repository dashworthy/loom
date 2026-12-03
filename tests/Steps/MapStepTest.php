<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\StepType;
use Dashworthy\Loom\Enums\Unmatched;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Steps\MapStep;

it('matches ignoring case and surrounding whitespace', function() {
    $step = new MapStep(['Active' => 'A'], Unmatched::Fail);

    expect($step->apply(new Value(' active '), new Row([]))->cell)->toBe('A');
});

it('keeps an unmatched value when told to', function() {
    $step = new MapStep(['Active' => 'A'], Unmatched::Keep);

    expect($step->apply(new Value('ZZ'), new Row([]))->cell)->toBe('ZZ');
});

it('blanks an unmatched value when told to', function() {
    $step = new MapStep(['Active' => 'A'], Unmatched::Blank);

    expect($step->apply(new Value('ZZ'), new Row([]))->cell)->toBeNull();
});

it('fails an unmatched value when told to', function() {
    (new MapStep(['Active' => 'A'], Unmatched::Fail))->apply(new Value('ZZ'), new Row([]));
})->throws(StepFailed::class, '"ZZ" isn\'t in the list');

it('maps a boolean to a vendor code', function() {
    $step = new MapStep(['1' => 'Y', '0' => 'N'], Unmatched::Fail);

    expect($step->apply(new Value(true), new Row([]))->cell)->toBe('Y')
        ->and($step->apply(new Value(false), new Row([]))->cell)->toBe('N');
});

it('uses the first pair when two from-values match', function() {
    $step = new MapStep(['A' => 'first', ' a ' => 'second'], Unmatched::Fail);

    expect($step->apply(new Value('a'), new Row([]))->cell)->toBe('first');
});

it('passes a blank value through even when unmatched values fail', function() {
    expect((new MapStep(['Active' => 'A'], Unmatched::Fail))->apply(new Value(null), new Row([]))->cell)->toBeNull();
});

it('is a map step', function() {
    expect((new MapStep([], Unmatched::Keep))->type())->toBe(StepType::Map);
});
