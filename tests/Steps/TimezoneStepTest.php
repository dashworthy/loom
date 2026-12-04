<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\DateFormat;
use Dashworthy\Loom\Exceptions\StepFailed;
use Dashworthy\Loom\Steps\TimezoneStep;
use Illuminate\Support\Facades\Validator;

function timezone(mixed $input, string $to, ?string $from = null, array $formats = []): mixed
{
    return new TimezoneStep(to: $to, from: $from, formats: $formats)->apply(new Value($input), new Row([]))->value;
}

it('converts a vendor\'s local time to UTC', function() {
    expect(timezone('2024-03-05 14:30', to: 'UTC', from: 'America/Chicago'))->toBe('2024-03-05 20:30');
});

it('converts from the app timezone when from is not set', function() {
    expect(timezone('2024-03-05 14:30', to: 'America/Chicago'))->toBe('2024-03-05 08:30');
});

it('gives text back in the format it read', function(string $input, array $formats, string $converted) {
    expect(timezone($input, to: 'UTC', from: 'America/Chicago', formats: $formats))->toBe($converted);
})->with([
    'with seconds'    => ['2024-03-05 14:30:05', [], '2024-03-05 20:30:05'],
    'ISO'             => ['2024-03-05T14:30:05', [], '2024-03-05T20:30:05'],
]);

it('shows the new offset on ISO 8601 text, keeping the offset it read over from', function() {
    expect(timezone('2024-03-05T14:30:00+13:00', to: 'UTC', from: 'America/Chicago'))->toBe('2024-03-05T01:30:00+00:00');
});

it('converts a date and time value to a date and time value', function() {
    $converted = timezone(new DateTimeImmutable('2024-03-05 14:30', new DateTimeZone('UTC')), to: 'America/Chicago');

    expect($converted)->toBeInstanceOf(DateTimeImmutable::class)
        ->and($converted->format('Y-m-d H:i e'))->toBe('2024-03-05 08:30 America/Chicago');
});

it('reinterprets a value\'s clock time in from, over the zone it had', function() {
    $converted = timezone(new DateTimeImmutable('2024-03-05 14:30', new DateTimeZone('UTC')), to: 'UTC', from: 'America/Chicago');

    expect($converted->format('Y-m-d H:i e'))->toBe('2024-03-05 20:30 UTC');
});

it('relabels the clock time with a zone when from and to are the same', function() {
    $converted = timezone(new DateTimeImmutable('2024-03-05 14:30', new DateTimeZone('UTC')), to: 'America/Chicago', from: 'America/Chicago');

    expect($converted->format('Y-m-d H:i e'))->toBe('2024-03-05 14:30 America/Chicago');
});

it('follows daylight saving time across the boundary', function(string $input, string $converted) {
    expect(timezone($input, to: 'UTC', from: 'America/Chicago'))->toBe($converted);
})->with([
    'the day before, CST' => ['2024-03-09 03:30', '2024-03-09 09:30'],
    'the day of, CDT'     => ['2024-03-10 03:30', '2024-03-10 08:30'],
    'a skipped time'      => ['2024-03-10 02:30', '2024-03-10 08:30'],
    'a repeated time'     => ['2024-11-03 01:30', '2024-11-03 06:30'],
]);

it('passes text in a date-only format through, since converting midnight would move the date', function(string $input, array $formats) {
    expect(timezone($input, to: 'Pacific/Auckland', from: 'America/Chicago', formats: $formats))->toBe($input);
})->with([
    'Y-m-d'           => ['2024-03-05', []],
    'a listed format' => ['03/05/2024', [DateFormat::MonthDayYear]],
]);

it('converts a date value even at midnight, since a value never says it has no time', function() {
    $converted = timezone(new DateTimeImmutable('2024-03-05 00:00', new DateTimeZone('America/Chicago')), to: 'UTC');

    expect($converted->format('Y-m-d H:i e'))->toBe('2024-03-05 06:00 UTC');
});

it('converts midnight when the text gives a time', function() {
    expect(timezone('2024-03-05 00:00', to: 'UTC', from: 'America/Chicago'))->toBe('2024-03-05 06:00');
});

it('fails anything it cannot read as a date', function(mixed $input) {
    expect(fn() => timezone($input, to: 'UTC'))->toThrow(StepFailed::class, 'isn\'t a date');
})->with([
    'a word'            => ['soon'],
    'an unlisted order' => ['03/05/2024 14:30'],
    'a number'          => [45356],
]);

it('lets blank through', function() {
    expect(timezone(null, to: 'UTC'))->toBeNull();
});

it('round-trips its settings', function() {
    expect(TimezoneStep::type())->toBe('timezone')
        ->and(TimezoneStep::fromSettings(['to' => 'UTC'])->settings())->toBe(['to' => 'UTC', 'from' => null, 'date_formats' => null])
        ->and(TimezoneStep::fromSettings(['to' => 'UTC', 'from' => 'America/Chicago', 'date_formats' => ['m/d/Y']])->settings())
        ->toBe(['to' => 'UTC', 'from' => 'America/Chicago', 'date_formats' => ['m/d/Y']]);
});

it('needs a known to zone, and a known from zone when it is set', function(array $settings, array $errors) {
    expect(Validator::make($settings, TimezoneStep::rules())->errors()->keys())->toBe($errors);
})->with([
    'missing to'   => [[], ['to']],
    'unknown to'   => [['to' => 'Mars/Olympus'], ['to']],
    'unknown from' => [['to' => 'UTC', 'from' => 'CST6'], ['from']],
    'valid'        => [['to' => 'UTC', 'from' => null, 'date_formats' => ['d/m/Y']], []],
]);

it('loads an empty from, which validation lets through, as no from', function() {
    $settings = ['to' => 'UTC', 'from' => ''];

    expect(Validator::make($settings, TimezoneStep::rules())->errors()->keys())->toBe([])
        ->and(TimezoneStep::fromSettings($settings)->from)->toBeNull();
});

it('refuses an unknown zone when built', function(array $settings) {
    expect(fn() => TimezoneStep::fromSettings($settings))->toThrow(InvalidArgumentException::class);
})->with([
    'to'   => [['to' => 'Mars/Olympus']],
    'from' => [['to' => 'UTC', 'from' => 'Mars/Olympus']],
]);

it('takes text with no offset in the app timezone when from is not set, whatever that zone is', function() {
    expect(inTimezone('America/New_York', fn() => timezone('2024-03-05 14:30', to: 'UTC')))->toBe('2024-03-05 19:30');
});

it('keeps any offset text writes over from, Z and fractional seconds included', function() {
    expect(timezone('2024-03-05T14:30:00.000Z', to: 'America/Chicago', from: 'Asia/Tokyo'))->toBe('2024-03-05T08:30:00.000000-06:00')
        ->and(timezone('2024-03-05 14:30:00+00', to: 'America/Chicago', from: 'Asia/Tokyo'))->toBe('2024-03-05 08:30:00-06:00');
});

it('loads a from of only spaces as no from', function() {
    expect(TimezoneStep::fromSettings(['to' => 'UTC', 'from' => '  '])->from)->toBeNull();
});
