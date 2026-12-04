<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Steps\ReplaceStep;
use Illuminate\Support\Facades\Validator;

function replaceIn(string $text, string $find, string $with, bool $ignoreCase = false): mixed
{
    return new ReplaceStep(find: $find, with: $with, ignoreCase: $ignoreCase)->apply(new Value($text), new Row([]))->value;
}

it('replaces plain text, not patterns', function() {
    expect(replaceIn('Unit 4 / Unit 5', 'Unit', 'Apt'))->toBe('Apt 4 / Apt 5')
        ->and(replaceIn('a.b.c', '.', '-'))->toBe('a-b-c');
});

it('removes every match when replacing with nothing', function() {
    expect(replaceIn('ACME Ltd.', ' Ltd.', ''))->toBe('ACME');
});

it('ignores case when told', function() {
    expect(replaceIn('Street STREET street', 'street', 'St', ignoreCase: true))->toBe('St St St');
});

it('gives blank when everything is removed', function() {
    expect(replaceIn('N/A', 'N/A', ''))->toBeNull();
});

it('round-trips its settings', function() {
    $settings = ['find' => 'Ltd', 'with' => '', 'ignore_case' => true];

    expect(ReplaceStep::type())->toBe('replace')
        ->and(ReplaceStep::fromSettings($settings)->settings())->toBe($settings)
        ->and(ReplaceStep::fromSettings(['find' => 'x'])->settings())->toBe(['find' => 'x', 'with' => '', 'ignore_case' => false]);
});

it('passes blank through', function() {
    expect(new ReplaceStep(find: 'a')->apply(new Value(null), new Row([]))->value)->toBeNull();
});

it('rejects empty find text and a non-boolean ignore_case', function() {
    $errors = Validator::make(['find' => '', 'with' => 7, 'ignore_case' => 'maybe'], ReplaceStep::rules())->errors()->keys();

    expect($errors)->toBe(['find', 'with', 'ignore_case']);
});
