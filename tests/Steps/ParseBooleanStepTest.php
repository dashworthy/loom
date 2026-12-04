<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Steps\ParseBooleanStep;
use Illuminate\Support\Facades\Validator;

function parseBoolean(mixed $input, bool $blankIsFalse = false): mixed
{
    return new ParseBooleanStep(blankIsFalse: $blankIsFalse)->apply(new Value($input), new Row([]))->value;
}

it('reads the usual ways of writing yes and no', function(mixed $input, bool $bool) {
    expect(parseBoolean($input))->toBe($bool);
})->with([
    'Yes' => ['Yes', true], 'y' => ['y', true], 'TRUE' => ['TRUE', true], '1' => ['1', true], 'x' => [' X ', true], 'int 1' => [1, true],
    'No'  => ['No', false], 'n' => ['n', false], 'false' => ['false', false], '0' => ['0', false], 'int 0' => [0, false],
]);

it('treats blank as no only when told', function() {
    expect(parseBoolean(null))->toBeNull()->and(parseBoolean(null, blankIsFalse: true))->toBeFalse();
});

it('fails on anything else', function() {
    parseBoolean('maybe');
})->throws(StepFailed::class, '"maybe" isn\'t yes or no');

it('round-trips its settings', function() {
    expect(ParseBooleanStep::type())->toBe('parse_boolean')
        ->and(ParseBooleanStep::fromSettings([])->settings())->toBe(['blank_is_false' => false]);
});

it('rejects a non-boolean blank_is_false', function() {
    expect(Validator::make(['blank_is_false' => 'maybe'], ParseBooleanStep::rules())->errors()->keys())->toBe(['blank_is_false']);
});
