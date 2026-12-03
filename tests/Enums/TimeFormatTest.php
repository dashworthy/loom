<?php

use Dashworthy\Loom\Enums\TimeFormat;

it('suggests the time format a locale writes times in', function(string $locale, TimeFormat $format) {
    expect(TimeFormat::suggestFor($locale))->toBe($format);
})->with([
    'US'      => ['en', TimeFormat::TwelveHour],
    'UK'      => ['en_GB', TimeFormat::TwentyFourHour],
    'Germany' => ['de', TimeFormat::TwentyFourHour],
]);
