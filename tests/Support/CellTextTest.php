<?php

use Dashworthy\Loom\Support\CellText;

it('turns a cell into text', function(mixed $cell, string $text) {
    expect(CellText::fromCell($cell))->toBe($text);
})->with([
    'null'        => [null, ''],
    'text'        => ['Ada', 'Ada'],
    'int'         => [42, '42'],
    'float'       => [1.50, '1.5'],
    'true'        => [true, '1'],
    'false'       => [false, '0'],
    'date'        => [new DateTimeImmutable('2024-03-05 10:15:00'), '2024-03-05'],
    'time of day' => [new DateTimeImmutable('1904-01-01 08:05:09'), '08:05:09'],
]);

it('recognises a time of day by its base date', function(string $date, bool $isTimeOfDay) {
    expect(CellText::isTimeOfDay(new DateTimeImmutable($date)))->toBe($isTimeOfDay);
})->with([
    '1900 base date' => ['1899-12-30 14:30:00', true],
    '1904 base date' => ['1904-01-01 14:30:00', true],
    'a real date'    => ['2024-03-05 14:30:00', false],
]);
