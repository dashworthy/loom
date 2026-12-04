<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Steps\BlankIfStep;
use Illuminate\Support\Facades\Validator;

function blankIf(mixed $input): mixed
{
    return new BlankIfStep(values: ['N/A', '-', 'TBD', '0', '0000-00-00'])->apply(new Value($input), new Row([]))->value;
}

it('turns a placeholder into blank, ignoring case and surrounding spaces', function(mixed $input) {
    expect(blankIf($input))->toBeNull();
})->with([
    'exact'       => ['N/A'],
    'other case'  => [' n/a '],
    'a dash'      => ['-'],
    'a zero date' => ['0000-00-00'],
    'a number'    => [0],
]);

it('passes anything else through unchanged', function() {
    expect(blankIf('Ada'))->toBe('Ada')
        ->and(blankIf(10))->toBe(10);
});

it('lets blank through', function() {
    expect(blankIf(''))->toBe('');
});

it('round-trips its settings', function() {
    expect(BlankIfStep::type())->toBe('blank_if')
        ->and(BlankIfStep::fromSettings(['values' => ['N/A', 'none']])->settings())->toBe(['values' => ['N/A', 'none']]);
});

it('needs at least one distinct text value', function(array $settings, array $errors) {
    expect(array_keys(Validator::make($settings, BlankIfStep::rules())->errors()->messages()))->toBe($errors);
})->with([
    'none'       => [['values' => []], ['values']],
    'missing'    => [[], ['values']],
    'not text'   => [['values' => [['N/A']]], ['values.0']],
    'duplicates' => [['values' => ['N/A', ' n/a']], ['values']],
    'valid'      => [['values' => ['N/A', 'TBD']], []],
]);
