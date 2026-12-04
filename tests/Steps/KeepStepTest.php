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

it('keeps ASCII digits from text that isn\'t valid UTF-8, as keep_digits did', function(string $input, string $kept) {
    expect(new KeepStep(TextKind::Digits)->apply(new Value($input), new Row([]))->value)->toBe($kept);
})->with([
    'a Windows-1252 accent'        => ["T\xE9l: 01 23 45", '012345'],
    'Windows-1252 no-break spaces' => ["555\xA0123\xA04567", '5551234567'],
]);

it('keeps only the ASCII digits matches(digits) accepts', function() {
    expect(new KeepStep(TextKind::Digits)->apply(new Value('０２１３９ or 02139'), new Row([]))->value)->toBe('02139');
});

it('keeps letters around bytes that aren\'t valid UTF-8', function(TextKind $kind, string $kept) {
    expect(new KeepStep($kind)->apply(new Value("Caf\xE9 12"), new Row([]))->value)->toBe($kept);
})->with([
    'letters'      => [TextKind::Letters, 'Caf'],
    'alphanumeric' => [TextKind::Alphanumeric, 'Caf12'],
]);

it('keeps combining marks with their letters', function(TextKind $kind, string $input, string $kept) {
    expect(new KeepStep($kind)->apply(new Value($input), new Row([]))->value)->toBe($kept)
        ->and($kind->fits($kept))->toBeTrue();
})->with([
    'a decomposed accent' => [TextKind::Letters, "Zoe\u{0308}!", "Zoe\u{0308}"],
    'with digits'         => [TextKind::Alphanumeric, "Jose\u{0301} 12", "Jose\u{0301}12"],
    'Devanagari'          => [TextKind::Letters, 'हिन्दी', 'हिन्दी'],
]);
