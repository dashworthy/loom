<?php

use Dashworthy\Loom\Data\Value;
use Dashworthy\Loom\Enums\DateFormat;
use Dashworthy\Loom\Support\DateReader;

it('uses a date as it is, with no format', function() {
    $date = new DateTimeImmutable('2024-03-05 14:30:00');

    expect(DateReader::read(new Value($date)))->toBe(['date' => $date, 'format' => null]);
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
