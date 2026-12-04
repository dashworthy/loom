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
 * Strict parsing and formatting for an enum of PHP date formats, through Carbon: a value that doesn't exist (13/45),
 * trailing or partial input, or a two-digit year under a four-digit format, gives null.
 *
 * @phpstan-require-implements \BackedEnum
 */
trait StrictFormat
{
    /**
     * The format as people write it, e.g. MM/DD/YYYY.
     */
    abstract public function label(): string;

    /**
     * The key a step stores this format under, e.g. 'date_format'.
     */
    abstract public static function settingKey(): string;

    /**
     * The Carbon locale format this enum's values correspond to: 'L' for dates, 'LT' for times, 'L LT' for both.
     */
    abstract public static function localeFormat(): string;

    /**
     * The case matching how a locale writes this kind of value, from Carbon's locale formats, or null when none of
     * this enum's formats matches. Only a suggestion: the stored format is always one of the enum's cases.
     */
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
     *
     * @throws InvalidArgumentException when the format is missing or unknown
     */
    public static function fromSettings(array $settings): static
    {
        $value = Settings::string($settings, static::settingKey());

        return static::tryFrom($value)
            ?? throw new InvalidArgumentException(sprintf('Unknown %s "%s"', str_replace('_', ' ', static::settingKey()), $value));
    }

    /**
     * @param ?string $timezone the zone the text's clock time is in; PHP's default when null
     */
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

    /**
     * Carbon's ISO tokens (MM/DD/YYYY h:mm A) as a PHP date format (m/d/Y g:i A).
     */
    private static function isoToPhp(string $iso): string
    {
        $tokens = ['YYYY' => 'Y', 'YY' => 'y', 'MM' => 'm', 'M' => 'n', 'DD' => 'd', 'D' => 'j', 'HH' => 'H', 'H' => 'G', 'hh' => 'h', 'h' => 'g', 'mm' => 'i', 'ss' => 's', 'A' => 'A', 'a' => 'a'];

        return preg_replace_callback('/YYYY|YY|MM|M|DD|D|HH|H|hh|h|mm|ss|A|a/', fn(array $match): string => $tokens[$match[0]], $iso) ?? $iso;
    }

    /**
     * Parses text in a PHP date format, refusing anything Carbon only accepts by rolling over or ignoring input.
     *
     * @param ?string $timezone the zone the text's clock time is in, unless it writes its own; PHP's default when null
     */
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
