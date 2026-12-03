<?php

use Dashworthy\Loom\Support\Settings;

it('reads text, lists and objects', function() {
    $settings = ['name' => 'Ada', 'pairs' => ['a' => 1, 'b' => 2], 'pair' => ['from' => 'A']];

    expect(Settings::string($settings, 'name'))->toBe('Ada')
        ->and(Settings::list($settings, 'pairs'))->toBe([1, 2])
        ->and(Settings::object($settings['pair']))->toBe(['from' => 'A']);
});

it('uses the default when a list is missing', function() {
    expect(Settings::list([], 'steps', []))->toBe([]);
});

it('refuses the wrong shape', function(Closure $read, string $message) {
    expect($read)->toThrow(InvalidArgumentException::class, $message);
})->with([
    'text that is a number' => [fn() => Settings::string(['name' => 7], 'name'), '"name" must be text'],
    'a missing list'        => [fn() => Settings::list([], 'pairs'), '"pairs" must be a list'],
    'an object that is not' => [fn() => Settings::object('nope'), 'Expected an object, got string'],
]);

it('reads booleans and integers, with defaults', function() {
    $settings = ['on' => false, 'count' => 3];

    expect(Settings::bool($settings, 'on', true))->toBeFalse()
        ->and(Settings::bool([], 'on', true))->toBeTrue()
        ->and(Settings::int($settings, 'count'))->toBe(3)
        ->and(Settings::int([], 'count', 5))->toBe(5)
        ->and(Settings::string([], 'name', 'x'))->toBe('x');
});

it('refuses a missing integer with no default, and a non-boolean', function() {
    expect(fn() => Settings::int([], 'count'))->toThrow(InvalidArgumentException::class, '"count" must be a whole number')
        ->and(fn() => Settings::bool(['on' => 'yes'], 'on', false))->toThrow(InvalidArgumentException::class, '"on" must be true or false');
});
