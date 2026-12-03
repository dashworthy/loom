<?php

use Dashworthy\Loom\Data\Value;

it('is blank when null or empty text', function(mixed $cell) {
    expect(new Value($cell)->isBlank())->toBeTrue();
})->with(['null' => [null], 'empty text' => ['']]);

it('is not blank for zero, false or a space', function(mixed $cell) {
    expect(new Value($cell)->isBlank())->toBeFalse();
})->with(['text zero' => ['0'], 'number zero' => [0], 'false' => [false], 'a space' => [' ']]);

it('turns its cell into text by the join rules', function(mixed $cell, string $text) {
    expect(new Value($cell)->asText())->toBe($text);
})->with([
    'null'        => [null, ''],
    'float'       => [3.0, '3'],
    'true'        => [true, '1'],
    'false'       => [false, '0'],
    'date'        => [new DateTimeImmutable('2024-03-05 10:15:00'), '2024-03-05'],
    'time of day' => [new DateTimeImmutable('1899-12-30 14:30:00'), '14:30:00'],
]);
