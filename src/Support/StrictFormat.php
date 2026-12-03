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

    public function parse(string $text): ?CarbonImmutable
    {
        $text = Str::trim($text);

        if (str_contains($this->value, 'Y') && preg_match('/\d{4}/', $text) !== 1) {
            return null;
        }

        return self::strictly('!' . $this->value, $text);
    }

    public function format(DateTimeImmutable $date): string
    {
        return $date->format($this->value);
    }

    /**
     * Parses text in a PHP date format, refusing anything Carbon only accepts by rolling over or ignoring input.
     */
    public static function strictly(string $format, string $text): ?CarbonImmutable
    {
        try {
            $date = CarbonImmutable::createFromFormat($format, $text);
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
