<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Steps\FormatCurrencyStep;
use Illuminate\Support\Facades\Validator;

it('writes money the way the locale does', function(mixed $input, string $currency, string $locale, ?int $precision, string $text) {
    expect(new FormatCurrencyStep(currency: $currency, locale: $locale, precision: $precision)->apply(new Value($input), new Row([]))->value)->toBe($text);
})->with([
    'dollars'           => [1234.5, 'USD', 'en_US', null, '$1,234.50'],
    'euros in German'   => [1234.5, 'EUR', 'de_DE', null, "1.234,50\u{a0}€"],
    'yen, no decimals'  => [1234, 'JPY', 'ja_JP', null, '￥1,234'],
    'negative pounds'   => [-3, 'GBP', 'en_GB', null, '-£3.00'],
    'numeric text'      => ['19.9', 'USD', 'en_US', null, '$19.90'],
    'set precision'     => [1234.5, 'USD', 'en_US', 0, '$1,234'],
]);

it('lets blank through', function() {
    expect(new FormatCurrencyStep(currency: 'USD')->apply(new Value(null), new Row([]))->value)->toBeNull();
});

it('fails on something that is not a number', function() {
    new FormatCurrencyStep(currency: 'USD')->apply(new Value('lots'), new Row([]));
})->throws(StepFailed::class, '"lots" isn\'t a number');

it('round-trips its settings', function() {
    $settings = ['currency' => 'EUR', 'locale' => 'de_DE', 'precision' => 0];

    expect(FormatCurrencyStep::type())->toBe('format_currency')
        ->and(FormatCurrencyStep::fromSettings($settings)->settings())->toBe($settings)
        ->and(FormatCurrencyStep::fromSettings(['currency' => 'USD'])->settings())->toBe(['currency' => 'USD', 'locale' => 'en', 'precision' => null]);
});

it('rejects a currency that is not a three-letter code, and a malformed locale', function() {
    $errors = Validator::make(['currency' => 'usd', 'locale' => 'en US!'], FormatCurrencyStep::rules())->errors()->keys();

    expect($errors)->toBe(['currency', 'locale']);
});
