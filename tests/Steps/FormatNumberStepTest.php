<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Steps\FormatNumberStep;
use Illuminate\Support\Facades\Validator;

it('writes a number with fixed decimals and optional thousands separators', function(mixed $cell, int $decimals, string $decimal, bool $thousands, string $text) {
    expect(new FormatNumberStep(decimals: $decimals, decimal: $decimal, thousands: $thousands)->apply(new Value($cell), new Row([]))->cell)->toBe($text);
})->with([
    'plain'          => [1234.5, 2, '.', false, '1234.50'],
    'thousands'      => [1234.5, 2, '.', true, '1,234.50'],
    'comma decimal'  => [1234.5, 1, ',', true, '1.234,5'],
    'whole number'   => [42, 0, '.', false, '42'],
]);

it('fails anything but a number, numeric text included', function(mixed $cell, string $message) {
    expect(fn() => new FormatNumberStep(decimals: 0)->apply(new Value($cell), new Row([])))->toThrow(StepFailed::class, $message);
})->with([
    'a word'       => ['lots', '"lots" isn\'t a number'],
    'numeric text' => ['12', '"12" isn\'t a number'],
    'a yes'        => [true, '"1" isn\'t a number'],
]);

it('round-trips its settings', function() {
    $settings = ['decimals' => 2, 'decimal' => ',', 'thousands' => true];

    expect(FormatNumberStep::type())->toBe('format_number')
        ->and(FormatNumberStep::fromSettings($settings)->settings())->toBe($settings);
});

it('passes blank through', function() {
    expect(new FormatNumberStep(decimals: 2)->apply(new Value(null), new Row([]))->cell)->toBeNull();
});

it('rejects too many decimals, an unknown decimal separator and a non-boolean thousands', function() {
    $errors = Validator::make(['decimals' => 11, 'decimal' => ';', 'thousands' => 'maybe'], FormatNumberStep::rules())->errors()->keys();

    expect($errors)->toBe(['decimals', 'decimal', 'thousands']);
});
