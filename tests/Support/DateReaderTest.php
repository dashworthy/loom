<?php

use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\DateFormat;
use Dashworthy\Loom\Support\DateReader;

it('uses a date as it is, with no format', function() {
    $date = new DateTimeImmutable('2024-03-05 14:30:00');

    expect(DateReader::read(new Value($date)))->toBe(['date' => $date, 'format' => null, 'offset' => false]);
});

it('reads text in an unambiguous format and says which', function(string $text, string $format, string $date) {
    $read = DateReader::read(new Value($text));

    expect($read['format'] ?? null)->toBe($format)
        ->and($read['date'] ?? null)->toEqual(new DateTimeImmutable($date));
})->with([
    'Y-m-d'              => ['2024-03-05', 'Y-m-d', '2024-03-05 00:00:00'],
    'Y-m-d H:i'          => ['2024-03-05 14:30', 'Y-m-d H:i', '2024-03-05 14:30:00'],
    'Y-m-d H:i:s'        => ['2024-03-05 14:30:05', 'Y-m-d H:i:s', '2024-03-05 14:30:05'],
    'ISO'                => ['2024-03-05T14:30:05', 'Y-m-d\TH:i:s', '2024-03-05 14:30:05'],
    'ISO with an offset' => ['2024-03-05T14:30:05-05:00', DATE_ATOM, '2024-03-05 14:30:05 -05:00'],
]);

it('reads fractional seconds, and an offset written as Z, ±HH, ±HHMM or ±HH:MM', function(string $text, string $format, string $date) {
    $read = DateReader::read(new Value($text));

    expect($read['format'] ?? null)->toBe($format)
        ->and($read['offset'] ?? null)->toBe(str_ends_with($format, 'P'))
        ->and($read['date'] ?? null)->toEqual(new DateTimeImmutable($date));
})->with([
    'Laravel toJSON()'          => ['2024-03-05T14:30:00.000000Z', 'Y-m-d\TH:i:s.uP', '2024-03-05 14:30:00 UTC'],
    'JavaScript toISOString()'  => ['2024-03-05T14:30:00.123Z', 'Y-m-d\TH:i:s.uP', '2024-03-05 14:30:00.123 UTC'],
    'Z with no fraction'        => ['2024-03-05T14:30:00Z', DATE_ATOM, '2024-03-05 14:30:00 UTC'],
    'MySQL DATETIME(6)'         => ['2024-03-05 14:30:00.123456', 'Y-m-d H:i:s.u', '2024-03-05 14:30:00.123456 UTC'],
    'ISO with a fraction'       => ['2024-03-05T14:30:00.5', 'Y-m-d\TH:i:s.u', '2024-03-05 14:30:00.5 UTC'],
    'Postgres timestamptz'      => ['2024-03-05 14:30:00+00', 'Y-m-d H:i:sP', '2024-03-05 14:30:00 +00:00'],
    'Postgres with a fraction'  => ['2024-03-05 14:30:00.25-05', 'Y-m-d H:i:s.uP', '2024-03-05 14:30:00.25 -05:00'],
    'a four-digit offset'       => ['2024-03-05T14:30:00+0530', DATE_ATOM, '2024-03-05 14:30:00 +05:30'],
]);

it('reads text with no offset in UTC, so a clock time no zone has can be read and written back', function() {
    $read = inTimezone('America/New_York', fn() => DateReader::read(new Value('2024-03-10 02:30')));

    expect($read['offset'] ?? null)->toBeFalse()
        ->and($read['date'] ?? null)->toEqual(new DateTimeImmutable('2024-03-10 02:30', new DateTimeZone('UTC')));
});

it('reads only an offset as a zone, not a zone name or abbreviation', function(string $text) {
    expect(DateReader::read(new Value($text)))->toBeNull();
})->with([
    'a name'          => ['2024-03-05T14:30:00Europe/London'],
    'an abbreviation' => ['2024-03-05T14:30:00EST'],
    'a spaced UTC'    => ['2024-03-05T14:30:00 UTC'],
]);

it('reads a time on its own only when asked', function() {
    expect(DateReader::read(new Value('14:30')))->toBeNull()
        ->and(DateReader::read(new Value('14:30'), times: true)['format'] ?? null)->toBe('H:i')
        ->and(DateReader::read(new Value('14:30:05'), times: true)['format'] ?? null)->toBe('H:i:s');
});

it('tries the step\'s own formats after the fixed ones, in order', function() {
    expect(DateReader::read(new Value('03/05/2024'), [DateFormat::DayMonthYear, DateFormat::MonthDayYear])['date'] ?? null)->toEqual(new DateTimeImmutable('2024-05-03'))
        ->and(DateReader::read(new Value('03/05/2024'), [DateFormat::MonthDayYear])['format'] ?? null)->toBe('m/d/Y');
});

it('never guesses', function(mixed $input) {
    expect(DateReader::read(new Value($input)))->toBeNull();
})->with([
    'an unlisted order' => ['03/05/2024'],
    'a word'            => ['next Tuesday'],
    'an impossible day' => ['2024-02-30'],
    'a two-digit year'  => ['24-03-05'],
    'extra text'        => ['2024-03-05 soon'],
    'a number'          => [45356],
    'a bool'            => [true],
]);
