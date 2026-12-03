<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Steps\Conversions;

use Dashworthy\Loom\Contracts\Conversion;
use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Support\Settings;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Text → number: reads "1,234.50", "$12", "(45)" (negative) and "12%" (0.12). Whole numbers come back as int.
 */
final readonly class ParseNumberStep implements Conversion
{
    public function __construct(public string $decimal = '.', public bool $stripCurrency = true) {}

    public static function type(): string
    {
        return 'parse_number';
    }

    public static function rules(): array
    {
        return [
            'decimal'        => ['sometimes', Rule::in(['.', ','])],
            'strip_currency' => ['sometimes', 'boolean'],
        ];
    }

    public static function fromSettings(array $settings): static
    {
        return new self(
            decimal: Settings::string($settings, 'decimal', '.') === ',' ? ',' : '.',
            stripCurrency: Settings::bool($settings, 'strip_currency', true),
        );
    }

    public function settings(): array
    {
        return ['decimal' => $this->decimal, 'strip_currency' => $this->stripCurrency];
    }

    public function convert(Value $value, Row $row): Value
    {
        if ($value->isBlank() || is_int($value->cell) || is_float($value->cell)) {
            return $value;
        }

        $number = $this->read($value->asText());

        if ($number === null) {
            throw new StepFailed(messageKey: 'loom::errors.not_a_number', parameters: ['input' => $value->asText()], input: $value->cell);
        }

        return new Value($number);
    }

    private function read(string $text): int|float|null
    {
        $text     = Str::trim($text);
        $negative = preg_match('/^\((.*)\)$/u', $text, $bracketed) === 1;
        $text     = $negative ? $bracketed[1] : $text;
        $percent  = str_ends_with($text, '%');
        $text     = $percent ? substr($text, 0, -1) : $text;

        if ($this->stripCurrency) {
            $text = preg_replace('/\p{Sc}/u', '', $text) ?? $text;
        }

        $thousands = $this->decimal === '.' ? ',' : '.';
        $text      = str_replace([$thousands, ' ', "\u{00A0}", "\u{202F}"], '', $text);
        $text      = str_replace($this->decimal, '.', $text);

        if (preg_match('/^-?(\d+(\.\d+)?|\.\d+)$/', $text) !== 1) {
            return null;
        }

        $number = str_contains($text, '.') ? (float)$text : (int)$text;
        $number = $percent ? $number / 100 : $number;

        return $negative ? -$number : $number;
    }
}
