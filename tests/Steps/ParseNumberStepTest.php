<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Steps\ParseNumberStep;
use Illuminate\Support\Facades\Validator;

function parseNumber(mixed $input, string $decimal = '.', bool $stripCurrency = true): mixed
{
    return new ParseNumberStep(decimal: $decimal, stripCurrency: $stripCurrency)->apply(new Value($input), new Row([]))->value;
}

it('reads numbers written the usual ways', function(string $text, int|float $number) {
    expect(parseNumber($text))->toBe($number);
})->with([
    'thousands and decimals' => ['1,234.50', 1234.5],
    'currency sign'          => ['$12', 12],
    'brackets for negative'  => ['(45)', -45],
    'percent'                => ['12%', 0.12],
    'minus sign'             => ['-3.25', -3.25],
    'spaces'                 => [' 1 000 ', 1000],
]);

it('reads a comma as the decimal separator when told', function() {
    expect(parseNumber('1.234,50', decimal: ','))->toBe(1234.5);
});

it('fails on a currency sign when told not to strip it', function() {
    parseNumber('$12', stripCurrency: false);
})->throws(StepFailed::class, '"$12" isn\'t a number');

it('fails on text that is not a number', function() {
    parseNumber('twelve');
})->throws(StepFailed::class, '"twelve" isn\'t a number');

it('passes numbers and blanks through', function() {
    expect(parseNumber(7.5))->toBe(7.5)->and(parseNumber(null))->toBeNull();
});

it('round-trips its settings, with defaults when they are missing', function() {
    expect(ParseNumberStep::type())->toBe('parse_number')
        ->and(ParseNumberStep::fromSettings([])->settings())->toBe(['decimal' => '.', 'strip_currency' => true])
        ->and(ParseNumberStep::fromSettings(['decimal' => ',', 'strip_currency' => false])->settings())->toBe(['decimal' => ',', 'strip_currency' => false]);
});

it('rejects an unknown decimal separator and a non-boolean strip_currency', function() {
    $errors = Validator::make(['decimal' => ';', 'strip_currency' => 'maybe'], ParseNumberStep::rules())->errors()->keys();

    expect($errors)->toBe(['decimal', 'strip_currency']);
});
