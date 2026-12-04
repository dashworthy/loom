<?php

use Dashworthy\Loom\Support\ValueList;
use Illuminate\Support\Facades\Validator;

it('matches ignoring case and surrounding whitespace', function() {
    expect(ValueList::normalise('  N/A '))->toBe('n/a')
        ->and(ValueList::set(['N/A', 'TBD']))->toBe(['n/a' => true, 'tbd' => true])
        ->and(ValueList::inSet(ValueList::set(['N/A', 'TBD']), ' tbd'))->toBeTrue()
        ->and(ValueList::inSet(ValueList::set(['N/A']), 'NA'))->toBeFalse();
});

it('reads the stored values as text', function() {
    expect(ValueList::fromSettings(['values' => ['A', 0]]))->toBe(['A', '0']);
});

it('validates a list of distinct values, or allows it to be left out', function() {
    expect(Validator::make(['values' => ['a', 'A ']], ValueList::rules())->errors()->keys())->toBe(['values'])
        ->and(Validator::make(['values' => ['a', 'A']], ValueList::rules(distinct: false))->errors()->keys())->toBe([])
        ->and(Validator::make([], ValueList::rules())->errors()->keys())->toBe(['values'])
        ->and(Validator::make([], ValueList::rules(nullable: true))->errors()->keys())->toBe([])
        ->and(Validator::make(['values' => [str_repeat('x', 256)]], ValueList::rules())->errors()->keys())->toBe(['values.0']);
});
