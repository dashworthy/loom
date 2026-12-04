<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\TextKind;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Steps\MatchesStep;
use Illuminate\Support\Facades\Validator;

function matches(mixed $input, ?TextKind $kind = null, ?int $min = null, ?int $max = null): mixed
{
    new MatchesStep(kind: $kind, min: $min, max: $max)->apply(new Value($input), new Row([]));

    return $input;
}

it('passes a value that fits through unchanged', function(mixed $input, ?TextKind $kind) {
    expect(matches($input, $kind))->toBe($input);
})->with([
    'digits'       => ['00042', TextKind::Digits],
    'letters'      => ['Zoë', TextKind::Letters],
    'alphanumeric' => ['AB12', TextKind::Alphanumeric],
    'email'        => ['ada@example.com', TextKind::Email],
]);

it('fails a value of the wrong kind', function(string $text, TextKind $kind, string $message) {
    expect(fn() => matches($text, $kind))->toThrow(StepFailed::class, $message);
})->with([
    'digits'       => ['12a', TextKind::Digits, '"12a" must be digits only'],
    'letters'      => ['Ada1', TextKind::Letters, '"Ada1" must be letters only'],
    'alphanumeric' => ['A-1', TextKind::Alphanumeric, '"A-1" must be letters and digits only'],
    'email'        => ['ada@', TextKind::Email, '"ada@" isn\'t an email address'],
]);

it('checks the length', function() {
    expect(fn() => matches('12', min: 3))->toThrow(StepFailed::class, '"12" must be at least 3 characters')
        ->and(fn() => matches('12345', max: 4))->toThrow(StepFailed::class, '"12345" must be at most 4 characters')
        ->and(matches('1234', min: 3, max: 4))->toBe('1234');
});

it('passes blank through, leaving blanks to the require step', function() {
    expect(matches(null, TextKind::Digits))->toBeNull();
});

it('round-trips its settings', function() {
    $settings = ['kind' => 'digits', 'min' => 5, 'max' => 5];

    expect(MatchesStep::type())->toBe('matches')
        ->and(MatchesStep::fromSettings($settings)->settings())->toBe($settings)
        ->and(MatchesStep::fromSettings(['min' => 2])->settings())->toBe(['kind' => null, 'min' => 2, 'max' => null]);
});

it('reads whole number text, as the integer rule does, and refuses a min or max that is not a whole number', function() {
    expect(MatchesStep::fromSettings(['min' => '5'])->min)->toBe(5)
        ->and(fn() => MatchesStep::fromSettings(['min' => 'five']))->toThrow(InvalidArgumentException::class, '"min" must be a whole number')
        ->and(fn() => MatchesStep::fromSettings(['max' => 2.5]))->toThrow(InvalidArgumentException::class, '"max" must be a whole number');
});

it('rejects an unknown kind and lengths out of range', function() {
    $errors = Validator::make(['kind' => 'emoji', 'min' => -1, 'max' => 0], MatchesStep::rules())->errors()->keys();

    expect($errors)->toBe(['kind', 'min', 'max']);
});
