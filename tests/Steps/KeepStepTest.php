<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\TextKind;
use Dashworthy\Loom\Steps\KeepStep;
use Illuminate\Support\Facades\Validator;

it('keeps only the characters of its kind', function(TextKind $kind, mixed $input, ?string $kept) {
    expect(new KeepStep($kind)->apply(new Value($input), new Row([]))->value)->toBe($kept);
})->with([
    'digits'             => [TextKind::Digits, '(555) 123-4567', '5551234567'],
    'digits of a number' => [TextKind::Digits, 12345, '12345'],
    'alphanumeric'       => [TextKind::Alphanumeric, 'AB-123/4', 'AB1234'],
    'letters'            => [TextKind::Letters, 'Unit 4B', 'UnitB'],
    'accented letters'   => [TextKind::Letters, 'Zoë-Ann', 'ZoëAnn'],
    'nothing left'       => [TextKind::Digits, 'none', null],
]);

it('lets blank through', function() {
    expect(new KeepStep(TextKind::Digits)->apply(new Value(null), new Row([]))->value)->toBeNull();
});

it('round-trips its settings', function() {
    expect(KeepStep::type())->toBe('keep')
        ->and(KeepStep::fromSettings(['kind' => 'letters'])->settings())->toBe(['kind' => 'letters']);
});

it('needs a kind that is a set of characters', function() {
    expect(Validator::make([], KeepStep::rules())->errors()->keys())->toBe(['kind'])
        ->and(Validator::make(['kind' => 'email'], KeepStep::rules())->errors()->keys())->toBe(['kind'])
        ->and(Validator::make(['kind' => 'alphanumeric'], KeepStep::rules())->errors()->keys())->toBe([])
        ->and(fn() => KeepStep::fromSettings(['kind' => 'email']))->toThrow(InvalidArgumentException::class)
        ->and(fn() => KeepStep::fromSettings(['kind' => 'shout']))->toThrow(InvalidArgumentException::class, 'Unknown text kind "shout"');
});
