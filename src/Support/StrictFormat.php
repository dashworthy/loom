<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Support;

use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use DateTimeImmutable;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

/**
 * @phpstan-require-implements \BackedEnum
 */
trait StrictFormat
{
    abstract public function label(): string;

    abstract public static function settingKey(): string;

    abstract public static function localeFormat(): string;

    public static function suggestFor(string $locale): ?static
    {
        $formats = CarbonImmutable::now()->settings(['locale' => $locale])->getIsoFormats();
        $iso     = implode(' ', array_map(fn(string $token): string => is_string($formats[$token] ?? null) ? $formats[$token] : '', explode(' ', static::localeFormat())));

        return static::tryFrom(self::isoToPhp($iso));
    }

    /**
     * @return array<string, mixed>
     */
    public static function settingRules(): array
    {
        return [static::settingKey() => ['required', Rule::enum(static::class)]];
    }

    /**
     * @param array<array-key, mixed> $settings
     */
    public static function fromSettings(array $settings): static
    {
        $value = Settings::string($settings, static::settingKey());

        return static::tryFrom($value)
            ?? throw new InvalidArgumentException(sprintf('Unknown %s "%s"', str_replace('_', ' ', static::settingKey()), $value));
    }

    public function parse(string $text, ?string $timezone = null): ?CarbonImmutable
    {
        $text = Str::trim($text);

        if (str_contains($this->value, 'Y') && preg_match('/\d{4}/', $text) !== 1) {
            return null;
        }

        return self::strictly('!' . $this->value, $text, $timezone);
    }

    public function format(DateTimeImmutable $date): string
    {
        return $date->format($this->value);
    }

    private static function isoToPhp(string $iso): string
    {
        $tokens = ['YYYY' => 'Y', 'YY' => 'y', 'MM' => 'm', 'M' => 'n', 'DD' => 'd', 'D' => 'j', 'HH' => 'H', 'H' => 'G', 'hh' => 'h', 'h' => 'g', 'mm' => 'i', 'ss' => 's', 'A' => 'A', 'a' => 'a'];

        return preg_replace_callback('/YYYY|YY|MM|M|DD|D|HH|H|hh|h|mm|ss|A|a/', fn(array $match): string => $tokens[$match[0]], $iso) ?? $iso;
    }

    public static function strictly(string $format, string $text, ?string $timezone = null): ?CarbonImmutable
    {
        try {
            $date = CarbonImmutable::createFromFormat($format, $text, $timezone);
        } catch (InvalidFormatException) {
            return null;
        }

        $errors = CarbonImmutable::getLastErrors();

        if (!$date instanceof CarbonImmutable || ($errors !== false && $errors['warning_count'] > 0)) {
            return null;
        }

        return $date;
    }
}
