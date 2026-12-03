<?php

declare(strict_types=1);

namespace Dashworthy\Loom\Enums;

use Dashworthy\Loom\Support\Settings;
use DateTimeImmutable;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use InvalidArgumentException;

enum DateFormat: string
{
    case MonthDayShortYear    = 'm/d/y';
    case MonthDayYear         = 'm/d/Y';
    case DayMonthShortYear    = 'd/m/y';
    case DayMonthYear         = 'd/m/Y';
    case YearMonthDay         = 'Y-m-d';
    case UnpaddedMonthDayYear = 'n/j/Y';

    /**
     * The settings rule for a step that takes a date format.
     *
     * @return array<string, mixed>
     */
    public static function settingRules(): array
    {
        return ['date_format' => ['required', Rule::enum(self::class)]];
    }

    /**
     * @param array<array-key, mixed> $settings
     *
     * @throws InvalidArgumentException when the date format is missing or unknown
     */
    public static function fromSettings(array $settings): self
    {
        $value = Settings::string($settings, 'date_format');

        return self::tryFrom($value) ?? throw new InvalidArgumentException(sprintf('Unknown date format "%s"', $value));
    }

    public function label(): string
    {
        return match ($this) {
            self::MonthDayShortYear    => 'MM/DD/YY',
            self::MonthDayYear         => 'MM/DD/YYYY',
            self::DayMonthShortYear    => 'DD/MM/YY',
            self::DayMonthYear         => 'DD/MM/YYYY',
            self::YearMonthDay         => 'YYYY-MM-DD',
            self::UnpaddedMonthDayYear => 'M/D/YYYY',
        };
    }

    /**
     * Strict: a date that doesn't exist, trailing or partial input, or a two-digit year under a four-digit format
     * gives null.
     */
    public function parse(string $text): ?DateTimeImmutable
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
     * @internal
     */
    public static function strictly(string $format, string $text): ?DateTimeImmutable
    {
        $date   = DateTimeImmutable::createFromFormat($format, $text);
        $errors = DateTimeImmutable::getLastErrors();

        if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return null;
        }

        return $date;
    }
}
