<?php

use Dashworthy\Loom\Enums\TimeFormat;

it('suggests the time format a locale writes times in', function(string $locale, TimeFormat $format) {
    expect(TimeFormat::suggestFor($locale))->toBe($format);
})->with([
    'US'      => ['en', TimeFormat::TwelveHour],
    'UK'      => ['en_GB', TimeFormat::TwentyFourHour],
    'Germany' => ['de', TimeFormat::TwentyFourHour],
]);

it('labels each format the way people write it', function(TimeFormat $format, string $label) {
    expect($format->label())->toBe($label);
})->with([
    '24-hour'         => [TimeFormat::TwentyFourHour, 'HH:MM'],
    '24-hour seconds' => [TimeFormat::TwentyFourHourSeconds, 'HH:MM:SS'],
    '12-hour'         => [TimeFormat::TwelveHour, 'H:MM AM'],
    '12-hour seconds' => [TimeFormat::TwelveHourSeconds, 'H:MM:SS AM'],
]);
