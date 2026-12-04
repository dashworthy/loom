<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps;

use Dashworthy\Loom\Contracts\Step;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Support\Settings;
use Illuminate\Support\Number;
use RuntimeException;

/**
 * Number → money text the way a locale writes it, e.g. 1234.5 → "$1,234.50" (USD, en_US) or "1.234,50 €" (EUR,
 * de_DE), for exports. The locale places the symbol and picks the separators; the currency picks the decimals unless
 * precision is set. Needs PHP's intl extension.
 */
final readonly class FormatCurrencyStep implements Step
{
    public function __construct(public string $currency, public string $locale = 'en', public ?int $precision = null) {}

    public static function type(): string
    {
        return 'format_currency';
    }

    public static function rules(): array
    {
        return [
            'currency'  => ['required', 'string', 'regex:/^[A-Z]{3}$/'],
            'locale'    => ['sometimes', 'string', 'regex:/^[A-Za-z]{2,3}([_-][A-Za-z0-9]{2,8})*$/'],
            'precision' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:10'],
        ];
    }

    public static function fromSettings(array $settings): static
    {
        $precision = $settings['precision'] ?? null;

        return new self(
            currency: Settings::string($settings, 'currency'),
            locale: Settings::string($settings, 'locale', 'en'),
            precision: $precision === null ? null : Settings::int($settings, 'precision'),
        );
    }

    public function settings(): array
    {
        return ['currency' => $this->currency, 'locale' => $this->locale, 'precision' => $this->precision];
    }

    public function apply(Value $value, Row $row): Value
    {
        if ($value->isBlank()) {
            return $value;
        }

        $input = $value->value;

        if (!is_int($input) && !is_float($input) && (!is_string($input) || !is_numeric($input))) {
            throw new StepFailed(messageKey: 'loom::errors.not_a_number', parameters: ['input' => $value->asText()], input: $input);
        }

        $text = Number::currency(is_string($input) ? (float)$input : $input, in: $this->currency, locale: $this->locale, precision: $this->precision);

        return new Value(is_string($text) ? $text : throw new RuntimeException("intl could not format {$this->currency} for {$this->locale}"));
    }
}
